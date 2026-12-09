<?php

declare(strict_types=1);

class Partenaire
{
    public function __construct(private PDO $pdo) {}

    public function getAll(): array
    {
        return $this->pdo->query(
            'SELECT p.*, COUNT(c.id_convention) AS convention_count
             FROM partenaire p
             LEFT JOIN convention c ON c.id_partenaire = p.id_partenaire
             GROUP BY p.id_partenaire, p.nom, p.email, p.telephone
             ORDER BY p.nom'
        )->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM partenaire WHERE id_partenaire = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function getConventionCount(int $id): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM convention WHERE id_partenaire = :id');
        $stmt->execute(['id' => $id]);
        return (int) $stmt->fetchColumn();
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO partenaire (nom, email, telephone)
             VALUES (:nom, :email, :telephone)'
        );
        $stmt->execute([
            'nom' => trim($data['nom']),
            'email' => $data['email'] !== '' ? trim($data['email']) : null,
            'telephone' => $data['telephone'] !== '' ? trim($data['telephone']) : null,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE partenaire SET nom = :nom, email = :email, telephone = :telephone
             WHERE id_partenaire = :id'
        );
        return $stmt->execute([
            'id' => $id,
            'nom' => trim($data['nom']),
            'email' => $data['email'] !== '' ? trim($data['email']) : null,
            'telephone' => $data['telephone'] !== '' ? trim($data['telephone']) : null,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM partenaire WHERE id_partenaire = :id');
        return $stmt->execute(['id' => $id]);
    }
}
