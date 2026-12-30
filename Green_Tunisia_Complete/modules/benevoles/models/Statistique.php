<?php
// Modele Statistique : requetes de comptage pour le tableau de bord du back office
// (lecture seule, aucune modification de la base)
class Statistique
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    // Nombre total de benevoles (les comptes administrateurs ne sont pas comptes)
    public function nombreBenevoles(): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM benevole WHERE role = 'benevole'");
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    // Nombre total de participations
    public function nombreParticipations(): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM participation');
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    // Benevoles actifs = benevoles inscrits a au moins une campagne
    // COUNT(DISTINCT ...) : un benevole avec 3 participations n'est compte qu'une fois
    public function nombreBenevolesActifs(): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(DISTINCT p.id_benevole)
             FROM participation p
             INNER JOIN benevole b ON b.id_benevole = p.id_benevole
             WHERE b.role = 'benevole'"
        );
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    // Nombre de participations par campagne (donnees du graphique)
    // LEFT JOIN : les campagnes sans participant apparaissent aussi (avec 0)
    public function participationsParCampagne(): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.titre, COUNT(p.id_participation) AS nb_participations
             FROM campagne c
             LEFT JOIN participation p ON p.id_campagne = c.id_campagne
             GROUP BY c.id_campagne, c.titre, c.`date`
             ORDER BY c.`date`'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
