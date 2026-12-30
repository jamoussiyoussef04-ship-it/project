<?php
require_once __DIR__ . '/../config/database.php';

/** Model des interactions : avis (étoiles) et commentaires. */
class Interaction
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    private function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /** Un seul avis par visiteur et par article : voter à nouveau modifie la note. */
    public function noter(int $article, string $visiteur, int $note): void
    {
        $this->run('INSERT INTO avis (id_article, visiteur, note) VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE note = VALUES(note)', [$article, $visiteur, $note]);
    }

    public function resume(int $article): array
    {
        return $this->run('SELECT COALESCE(AVG(note), 0) AS moyenne, COUNT(*) AS total
                           FROM avis WHERE id_article = ?', [$article])->fetch();
    }

    public function maNote(int $article, string $visiteur): int
    {
        return (int) $this->run('SELECT note FROM avis WHERE id_article = ? AND visiteur = ?',
            [$article, $visiteur])->fetchColumn();
    }

    public function commenter(int $article, string $auteur, string $contenu): void
    {
        $this->run('INSERT INTO commentaire (id_article, auteur, contenu) VALUES (?, ?, ?)',
            [$article, $auteur, $contenu]);
    }

    public function commentaires(int $article): array
    {
        return $this->run('SELECT * FROM commentaire WHERE id_article = ?
                           ORDER BY id_commentaire DESC', [$article])->fetchAll();
    }

    public function tousCommentaires(): array
    {
        return $this->run('SELECT m.*, a.titre FROM commentaire m
                           JOIN article a ON a.id_article = m.id_article
                           ORDER BY m.id_commentaire DESC')->fetchAll();
    }

    public function supprimerCommentaire(int $id): void
    {
        $this->run('DELETE FROM commentaire WHERE id_commentaire = ?', [$id]);
    }
}
