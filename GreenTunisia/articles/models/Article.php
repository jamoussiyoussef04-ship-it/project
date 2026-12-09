<?php
require_once __DIR__ . '/../config/database.php';

/**
 * Model Article : accès à la table `article`.
 */
class Article
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    /** Retourne tous les articles avec le nom de leur catégorie. */
    public function getAll(): array
    {
        $sql = 'SELECT a.*, c.nom AS nom_categorie
                FROM article a
                JOIN categorie c ON c.id_categorie = a.id_categorie
                ORDER BY a.date_publication DESC, a.id_article DESC';
        return $this->pdo->query($sql)->fetchAll();
    }

    /** Retourne un article par son id (ou null). */
    public function getById(int $id): ?array
    {
        $sql = 'SELECT a.*, c.nom AS nom_categorie
                FROM article a
                JOIN categorie c ON c.id_categorie = a.id_categorie
                WHERE a.id_article = :id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Retourne les articles d'une catégorie. */
    public function getByCategorie(int $idCategorie): array
    {
        $sql = 'SELECT a.*, c.nom AS nom_categorie
                FROM article a
                JOIN categorie c ON c.id_categorie = a.id_categorie
                WHERE a.id_categorie = :id
                ORDER BY a.date_publication DESC, a.id_article DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $idCategorie]);
        return $stmt->fetchAll();
    }

    /** Recherche, filtres et tri du Front Office. */
    public function search(array $f): array
    {
        $note = '(SELECT COALESCE(AVG(note), 0) FROM avis v WHERE v.id_article = a.id_article)';
        $where  = ['1=1'];
        $params = [];

        if ($f['q'] !== '') {
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $where[] = '(a.titre LIKE :q1 OR a.contenu LIKE :q2)';
            $params += ['q1' => $like, 'q2' => $like];
        }
        if ($f['categorie']) {
            $where[] = 'a.id_categorie = :cat';
            $params['cat'] = $f['categorie'];
        }
        if ($f['note']) {
            $where[] = "$note >= :note";
            $params['note'] = $f['note'];
        }
        if ($f['periode']) {
            $where[] = 'a.date_publication >= :depuis';
            $params['depuis'] = date('Y-m-d', strtotime('-' . $f['periode'] . ' days'));
        }

        // Tri : liste blanche, jamais la valeur brute de l'URL dans le SQL.
        $tris = [
            'recent'  => 'a.date_publication DESC',
            'ancien'  => 'a.date_publication ASC',
            'note'    => 'moyenne DESC, nb_avis DESC',
            'vues'    => 'a.vues DESC',
            'comment' => 'nb_commentaires DESC',
        ];
        $sql = "SELECT a.*, c.nom AS nom_categorie, $note AS moyenne,
                  (SELECT COUNT(*) FROM avis v WHERE v.id_article = a.id_article) AS nb_avis,
                  (SELECT COUNT(*) FROM commentaire m WHERE m.id_article = a.id_article) AS nb_commentaires
                FROM article a
                JOIN categorie c ON c.id_categorie = a.id_categorie
                WHERE " . implode(' AND ', $where) . '
                ORDER BY ' . ($tris[$f['tri']] ?? $tris['recent']) . ', a.id_article DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function addVue(int $id): void
    {
        $this->pdo->prepare('UPDATE article SET vues = vues + 1 WHERE id_article = ?')->execute([$id]);
    }

    /** Ajoute un article. Retourne l'id créé. */
    public function add(string $titre, string $contenu, string $datePublication, ?string $image, int $idCategorie): int
    {
        $sql = 'INSERT INTO article (titre, contenu, date_publication, image, id_categorie)
                VALUES (:titre, :contenu, :date_publication, :image, :id_categorie)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'titre'            => $titre,
            'contenu'          => $contenu,
            'date_publication' => $datePublication,
            'image'            => $image,
            'id_categorie'     => $idCategorie,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /** Modifie un article. */
    public function update(int $id, string $titre, string $contenu, string $datePublication, ?string $image, int $idCategorie): bool
    {
        $sql = 'UPDATE article
                SET titre = :titre, contenu = :contenu, date_publication = :date_publication,
                    image = :image, id_categorie = :id_categorie
                WHERE id_article = :id';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            'titre'            => $titre,
            'contenu'          => $contenu,
            'date_publication' => $datePublication,
            'image'            => $image,
            'id_categorie'     => $idCategorie,
            'id'               => $id,
        ]);
    }

    /** Supprime un article. */
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM article WHERE id_article = :id');
        return $stmt->execute(['id' => $id]);
    }
}
