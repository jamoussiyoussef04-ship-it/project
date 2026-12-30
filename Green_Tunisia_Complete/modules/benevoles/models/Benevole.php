<?php
// Modele Benevole : toutes les requetes SQL sur la table benevole
class Benevole
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    // Valide les champs du formulaire. Retourne un tableau d'erreurs (vide si tout est correct).
    // $avecMotDePasse = false : le mot de passe n'est pas verifie (modification sans changement de mot de passe)
    public static function valider(array $d, bool $avecMotDePasse = true): array
    {
        $erreurs = [];

        // Nom et prenom : obligatoires, 2 a 50 lettres (accents, espaces, tirets et apostrophes acceptes)
        $regexNom = "/^[\p{L}][\p{L}\s'\-]{1,49}$/u";
        $nom = trim($d['nom'] ?? '');
        if ($nom === '') {
            $erreurs['nom'] = 'Le nom est obligatoire.';
        } elseif (!preg_match($regexNom, $nom)) {
            $erreurs['nom'] = 'Le nom doit contenir entre 2 et 50 lettres.';
        }

        $prenom = trim($d['prenom'] ?? '');
        if ($prenom === '') {
            $erreurs['prenom'] = 'Le prénom est obligatoire.';
        } elseif (!preg_match($regexNom, $prenom)) {
            $erreurs['prenom'] = 'Le prénom doit contenir entre 2 et 50 lettres.';
        }

        // E-mail : obligatoire et au bon format (l'unicite est verifiee dans le controleur)
        $email = trim($d['email'] ?? '');
        if ($email === '') {
            $erreurs['email'] = "L'adresse e-mail est obligatoire.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $erreurs['email'] = "L'adresse e-mail n'est pas valide.";
        }

        // Telephone tunisien : 8 chiffres, ne commence pas par 0 ou 1
        $tel = preg_replace('/\s+/', '', $d['telephone'] ?? '');
        if ($tel === '') {
            $erreurs['telephone'] = 'Le téléphone est obligatoire.';
        } elseif (!preg_match('/^[2-9][0-9]{7}$/', $tel)) {
            $erreurs['telephone'] = 'Le téléphone doit contenir 8 chiffres (ex : 20123456).';
        }

        // Mot de passe : au moins 8 caracteres, une lettre et un chiffre, + confirmation identique
        if ($avecMotDePasse) {
            $mdp = $d['mot_de_passe'] ?? '';
            if ($mdp === '') {
                $erreurs['mot_de_passe'] = 'Le mot de passe est obligatoire.';
            } elseif (strlen($mdp) < 8 || !preg_match('/[A-Za-z]/', $mdp) || !preg_match('/[0-9]/', $mdp)) {
                $erreurs['mot_de_passe'] = 'Le mot de passe doit contenir au moins 8 caractères, dont une lettre et un chiffre.';
            } elseif ($mdp !== ($d['confirmation'] ?? '')) {
                $erreurs['confirmation'] = 'Les deux mots de passe ne correspondent pas.';
            }
        }
        return $erreurs;
    }

    // Nettoie les donnees avant l'enregistrement
    private function normaliser(array $d): array
    {
        return [
            'nom'       => trim($d['nom']),
            'prenom'    => trim($d['prenom']),
            'email'     => strtolower(trim($d['email'])),
            'telephone' => preg_replace('/\s+/', '', $d['telephone']),
        ];
    }

    // CREATE : ajoute un benevole (le mot de passe est hache avec password_hash)
    public function creer(array $d): int
    {
        $v = $this->normaliser($d);
        $stmt = $this->db->prepare(
            "INSERT INTO benevole (nom, prenom, email, telephone, mot_de_passe, role)
             VALUES (:nom, :prenom, :email, :telephone, :mdp, 'benevole')"
        );
        $stmt->execute($v + ['mdp' => password_hash($d['mot_de_passe'], PASSWORD_DEFAULT)]);
        return (int) $this->db->lastInsertId();
    }

    // READ : un compte par son id (benevole ou admin)
    public function trouverParId(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM benevole WHERE id_benevole = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    // READ : un benevole (role benevole uniquement), utilise par le back office
    public function trouverBenevole(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM benevole WHERE id_benevole = :id AND role = 'benevole'");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    // READ : un compte par son e-mail (utilise pour la connexion)
    public function trouverParEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM benevole WHERE email = :email');
        $stmt->execute(['email' => strtolower(trim($email))]);
        return $stmt->fetch() ?: null;
    }

    // Verifie si l'e-mail est deja utilise par un autre compte ($exclureId = compte en cours de modification)
    public function emailExiste(string $email, ?int $exclureId = null): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM benevole WHERE email = :email AND id_benevole <> :id'
        );
        $stmt->execute(['email' => strtolower(trim($email)), 'id' => $exclureId ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // READ : liste des benevoles avec leur nombre de participations (jointure LEFT JOIN)
    public function tous(string $recherche = ''): array
    {
        $sql = "SELECT b.id_benevole, b.nom, b.prenom, b.email, b.telephone,
                       COUNT(p.id_participation) AS nb_participations
                FROM benevole b
                LEFT JOIN participation p ON p.id_benevole = b.id_benevole
                WHERE b.role = 'benevole'";
        $params = [];
        if ($recherche !== '') {
            $sql .= ' AND (b.nom LIKE :q1 OR b.prenom LIKE :q2 OR b.email LIKE :q3)';
            $params = ['q1' => "%$recherche%", 'q2' => "%$recherche%", 'q3' => "%$recherche%"];
        }
        $sql .= ' GROUP BY b.id_benevole, b.nom, b.prenom, b.email, b.telephone ORDER BY b.nom, b.prenom';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // UPDATE : modifie un compte. Le mot de passe n'est change que s'il est rempli.
    public function modifier(int $id, array $d): void
    {
        $v = $this->normaliser($d);
        $sql = 'UPDATE benevole SET nom = :nom, prenom = :prenom, email = :email, telephone = :telephone';
        $params = $v + ['id' => $id];
        if (!empty($d['mot_de_passe'])) {
            $sql .= ', mot_de_passe = :mdp';
            $params['mdp'] = password_hash($d['mot_de_passe'], PASSWORD_DEFAULT);
        }
        $sql .= ' WHERE id_benevole = :id';
        $this->db->prepare($sql)->execute($params);
    }

    // DELETE : supprime un benevole (jamais un admin). Ses participations sont supprimees en cascade.
    public function supprimer(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM benevole WHERE id_benevole = :id AND role = 'benevole'");
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }
}
