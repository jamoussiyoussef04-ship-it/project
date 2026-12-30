<?php

declare(strict_types=1);

class Convention
{
    public function __construct(private PDO $pdo) {}

    public function getAll(): array
    {
        return $this->pdo->query(
            'SELECT c.*, p.nom AS partenaire_nom
             FROM convention c
             JOIN partenaire p ON p.id_partenaire = c.id_partenaire
             ORDER BY c.date_debut DESC, c.id_convention DESC'
        )->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM convention WHERE id_convention = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO convention (date_debut, date_fin, description, id_partenaire)
             VALUES (:date_debut, :date_fin, :description, :id_partenaire)'
        );
        $stmt->execute($this->parameters($data));
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $parameters = $this->parameters($data);
        $parameters['id'] = $id;
        $stmt = $this->pdo->prepare(
            'UPDATE convention
             SET date_debut = :date_debut, date_fin = :date_fin,
                 description = :description, id_partenaire = :id_partenaire
             WHERE id_convention = :id'
        );
        return $stmt->execute($parameters);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM convention WHERE id_convention = :id');
        return $stmt->execute(['id' => $id]);
    }

    private function parameters(array $data): array
    {
        return [
            'date_debut' => $data['date_debut'],
            'date_fin' => $data['date_fin'] !== '' ? $data['date_fin'] : null,
            'description' => trim($data['description']) !== '' ? trim($data['description']) : null,
            'id_partenaire' => (int) $data['id_partenaire'],
        ];
    }
}
