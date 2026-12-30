<?php
// Modele Participation : requetes SQL sur la table participation
// et regles metiers (doublons, campagnes passees, proprietaire)
class Participation
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    // Date du jour au format AAAA-MM-JJ (meme format que les dates SQL)
    private function aujourdhui(): string
    {
        return date('Y-m-d');
    }

    /* ===================== LECTURE (READ) ===================== */

    // Participations d'un benevole (front office) : jointure participation + campagne
    public function parBenevole(int $idBenevole): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.id_participation, p.id_campagne, p.date_inscription,
                    c.titre, c.`date` AS date_campagne, c.lieu
             FROM participation p
             INNER JOIN campagne c ON c.id_campagne = p.id_campagne
             WHERE p.id_benevole = :id
             ORDER BY c.`date` DESC'
        );
        $stmt->execute(['id' => $idBenevole]);
        return $stmt->fetchAll();
    }

    // Historique complet (back office) : jointure participation + benevole + campagne
    public function historique(?int $idBenevole = null): array
    {
        $sql = 'SELECT p.id_participation, p.date_inscription,
                       b.id_benevole, b.nom, b.prenom, b.email,
                       c.id_campagne, c.titre, c.lieu, c.`date` AS date_campagne
                FROM participation p
                INNER JOIN benevole b ON b.id_benevole = p.id_benevole
                INNER JOIN campagne c ON c.id_campagne = p.id_campagne';
        $params = [];
        if ($idBenevole) {
            $sql .= ' WHERE p.id_benevole = :id';
            $params['id'] = $idBenevole;
        }
        $sql .= ' ORDER BY p.date_inscription DESC, p.id_participation DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // Une participation avec les informations du benevole et de la campagne
    public function trouverParId(int $idParticipation): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.id_participation, p.id_benevole, p.id_campagne, p.date_inscription,
                    b.nom, b.prenom, c.titre, c.lieu, c.`date` AS date_campagne
             FROM participation p
             INNER JOIN benevole b ON b.id_benevole = p.id_benevole
             INNER JOIN campagne c ON c.id_campagne = p.id_campagne
             WHERE p.id_participation = :id'
        );
        $stmt->execute(['id' => $idParticipation]);
        return $stmt->fetch() ?: null;
    }

    // Campagnes a venir auxquelles le benevole n'est pas encore inscrit
    public function campagnesDisponibles(int $idBenevole): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.id_campagne, c.titre, c.`date`, c.lieu
             FROM campagne c
             WHERE c.`date` >= :aujourdhui
               AND c.id_campagne NOT IN (SELECT id_campagne FROM participation WHERE id_benevole = :id)
             ORDER BY c.`date`'
        );
        $stmt->execute(['aujourdhui' => $this->aujourdhui(), 'id' => $idBenevole]);
        return $stmt->fetchAll();
    }

    // Toutes les campagnes a venir (formulaire d'ajout du back office)
    public function campagnesAVenir(): array
    {
        $stmt = $this->db->prepare(
            'SELECT id_campagne, titre, `date`, lieu FROM campagne WHERE `date` >= :aujourdhui ORDER BY `date`'
        );
        $stmt->execute(['aujourdhui' => $this->aujourdhui()]);
        return $stmt->fetchAll();
    }

    /* ===================== REGLES METIERS ===================== */

    // Verifie qu'un benevole peut etre inscrit a une campagne.
    // $exclureParticipation : participation en cours de modification (ignoree pour le test du doublon)
    // Retourne un message d'erreur, ou null si tout est correct.
    private function verifierInscription(int $idBenevole, int $idCampagne, ?int $exclureParticipation = null): ?string
    {
        // 1. Le benevole doit exister (coherence entre les entites)
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM benevole WHERE id_benevole = :id AND role = 'benevole'");
        $stmt->execute(['id' => $idBenevole]);
        if ((int) $stmt->fetchColumn() === 0) {
            return "Ce bénévole n'existe pas.";
        }

        // 2. La campagne doit exister
        $stmt = $this->db->prepare('SELECT `date` FROM campagne WHERE id_campagne = :id');
        $stmt->execute(['id' => $idCampagne]);
        $campagne = $stmt->fetch();
        if (!$campagne) {
            return "Veuillez choisir une campagne valide.";
        }

        // 3. Pas d'inscription a une campagne passee
        if ($campagne['date'] < $this->aujourdhui()) {
            return 'Cette campagne est déjà passée : inscription impossible.';
        }

        // 4. Pas de double inscription a la meme campagne
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM participation
             WHERE id_benevole = :b AND id_campagne = :c AND id_participation <> :exclure'
        );
        $stmt->execute(['b' => $idBenevole, 'c' => $idCampagne, 'exclure' => $exclureParticipation ?? 0]);
        if ((int) $stmt->fetchColumn() > 0) {
            return 'Ce bénévole est déjà inscrit à cette campagne.';
        }
        return null;
    }

    // Verifie qu'une participation existante peut etre modifiee ou supprimee.
    // $idProprietaire : id du benevole connecte (front office) ; null pour l'administrateur.
    private function verifierModifiable(?array $participation, ?int $idProprietaire): ?string
    {
        if (!$participation) {
            return 'Participation introuvable.';
        }
        // Un benevole ne peut agir que sur ses propres participations
        if ($idProprietaire !== null && (int) $participation['id_benevole'] !== $idProprietaire) {
            return "Vous ne pouvez agir que sur vos propres participations.";
        }
        // Une participation a une campagne passee fait partie de l'historique : on la garde
        if ($participation['date_campagne'] < $this->aujourdhui()) {
            return 'Cette campagne est déjà passée : la participation ne peut plus être modifiée ni annulée.';
        }
        return null;
    }

    /* ===================== CREATE / UPDATE / DELETE ===================== */

    // CREATE : inscrit un benevole a une campagne. Retourne un message d'erreur ou null.
    public function inscrire(int $idBenevole, int $idCampagne): ?string
    {
        $erreur = $this->verifierInscription($idBenevole, $idCampagne);
        if ($erreur) {
            return $erreur;
        }
        $this->db->prepare(
            'INSERT INTO participation (id_benevole, id_campagne, date_inscription)
             VALUES (:b, :c, :d)'
        )->execute(['b' => $idBenevole, 'c' => $idCampagne, 'd' => $this->aujourdhui()]);
        return null;
    }

    // UPDATE : change la campagne d'une participation. Retourne un message d'erreur ou null.
    public function modifier(int $idParticipation, int $idCampagne, ?int $idProprietaire = null): ?string
    {
        $participation = $this->trouverParId($idParticipation);
        $erreur = $this->verifierModifiable($participation, $idProprietaire);
        if ($erreur) {
            return $erreur;
        }
        if ((int) $participation['id_campagne'] === $idCampagne) {
            return 'Veuillez choisir une campagne différente de la campagne actuelle.';
        }
        $erreur = $this->verifierInscription((int) $participation['id_benevole'], $idCampagne, $idParticipation);
        if ($erreur) {
            return $erreur;
        }
        $this->db->prepare(
            'UPDATE participation SET id_campagne = :c WHERE id_participation = :p'
        )->execute(['c' => $idCampagne, 'p' => $idParticipation]);
        return null;
    }

    // DELETE : annule (supprime) une participation. Retourne un message d'erreur ou null.
    public function supprimer(int $idParticipation, ?int $idProprietaire = null): ?string
    {
        $erreur = $this->verifierModifiable($this->trouverParId($idParticipation), $idProprietaire);
        if ($erreur) {
            return $erreur;
        }
        $this->db->prepare('DELETE FROM participation WHERE id_participation = :p')
                 ->execute(['p' => $idParticipation]);
        return null;
    }
}
