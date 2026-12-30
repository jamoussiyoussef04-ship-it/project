<?php

declare(strict_types=1);

class ConventionController
{
    public function __construct(
        private Convention $conventions,
        private Partenaire $partenaires,
        private Activite $activites
    ) {}

    public function index(): void
    {
        $conventions = $this->conventions->getAll();
        require __DIR__ . '/../views/conventions/index.php';
    }

    public function manage(): void
    {
        $conventions = $this->conventions->getAll();
        $partenaires = $this->partenaires->getAll();
        require __DIR__ . '/../views/conventions/manage.php';
    }

    public function store(): void
    {
        if (!$this->validCsrf()) {
            redirect('index.php?page=gestion_conventions');
        }
        $data = $this->validatedData();
        if ($data === null) {
            redirect('index.php?page=gestion_conventions');
        }
        $id = $this->conventions->create($data);
        $this->activites->create((int) $_SESSION['user_id'], 'Ajout de la convention #' . $id);
        flash('success', 'Convention ajoutée avec succès.');
        redirect('index.php?page=gestion_conventions');
    }

    public function update(): void
    {
        if (!$this->validCsrf()) {
            redirect('index.php?page=gestion_conventions');
        }
        $id = (int) ($_POST['id_convention'] ?? 0);
        $data = $this->validatedData();
        if ($id <= 0 || !$this->conventions->getById($id) || $data === null) {
            flash('error', 'Données de la convention invalides.');
            redirect('index.php?page=gestion_conventions');
        }
        $this->conventions->update($id, $data);
        $this->activites->create((int) $_SESSION['user_id'], 'Modification de la convention #' . $id);
        flash('success', 'Convention modifiée avec succès.');
        redirect('index.php?page=gestion_conventions');
    }

    public function delete(): void
    {
        if (!$this->validCsrf()) {
            redirect('index.php?page=gestion_conventions');
        }
        $id = (int) ($_POST['id_convention'] ?? 0);
        if ($id <= 0 || !$this->conventions->getById($id)) {
            flash('error', 'Convention introuvable.');
        } else {
            $this->conventions->delete($id);
            $this->activites->create((int) $_SESSION['user_id'], 'Suppression de la convention #' . $id);
            flash('success', 'Convention supprimée avec succès.');
        }
        redirect('index.php?page=gestion_conventions');
    }

    private function validCsrf(): bool
    {
        if (csrf_verify()) {
            return true;
        }
        flash('error', 'Jeton CSRF invalide.');
        return false;
    }

    private function validatedData(): ?array
    {
        $dateDebut = (string) ($_POST['date_debut'] ?? '');
        $dateFin = (string) ($_POST['date_fin'] ?? '');
        $idPartenaire = (int) ($_POST['id_partenaire'] ?? 0);
        $description = trim((string) ($_POST['description'] ?? ''));
        $validStart = $this->validDate($dateDebut);
        $validEnd = $dateFin === '' || $this->validDate($dateFin);
        if (!$validStart || !$validEnd || ($dateFin !== '' && $dateFin < $dateDebut)
            || !$this->partenaires->getById($idPartenaire)) {
            flash('error', 'Dates ou partenaire invalides pour cette convention.');
            return null;
        }
        return [
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin,
            'description' => $description,
            'id_partenaire' => $idPartenaire,
        ];
    }

    private function validDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
