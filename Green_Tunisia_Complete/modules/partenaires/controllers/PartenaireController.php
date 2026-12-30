<?php

declare(strict_types=1);

class PartenaireController
{
    public function __construct(
        private Partenaire $partenaires,
        private Activite $activites
    ) {}

    public function index(): void
    {
        $partenaires = $this->partenaires->getAll();
        require __DIR__ . '/../views/partenaires/index.php';
    }

    public function manage(): void
    {
        $partenaires = $this->partenaires->getAll();
        require __DIR__ . '/../views/partenaires/manage.php';
    }

    public function store(): void
    {
        if (!$this->validCsrf()) {
            redirect('index.php?page=gestion_partenaires');
        }
        $data = $this->validatedData();
        if ($data === null) {
            redirect('index.php?page=gestion_partenaires');
        }
        $id = $this->partenaires->create($data);
        $this->activites->create((int) $_SESSION['user_id'], 'Ajout du partenaire #' . $id);
        flash('success', 'Partenaire ajouté avec succès.');
        redirect('index.php?page=gestion_partenaires');
    }

    public function update(): void
    {
        if (!$this->validCsrf()) {
            redirect('index.php?page=gestion_partenaires');
        }
        $id = (int) ($_POST['id_partenaire'] ?? 0);
        $data = $this->validatedData();
        if ($id <= 0 || !$this->partenaires->getById($id) || $data === null) {
            flash('error', 'Données du partenaire invalides.');
            redirect('index.php?page=gestion_partenaires');
        }
        $this->partenaires->update($id, $data);
        $this->activites->create((int) $_SESSION['user_id'], 'Modification du partenaire #' . $id);
        flash('success', 'Partenaire modifié avec succès.');
        redirect('index.php?page=gestion_partenaires');
    }

    public function delete(): void
    {
        if (!$this->validCsrf()) {
            redirect('index.php?page=gestion_partenaires');
        }
        $id = (int) ($_POST['id_partenaire'] ?? 0);
        if ($id <= 0 || !$this->partenaires->getById($id)) {
            flash('error', 'Partenaire introuvable.');
        } elseif ($this->partenaires->getConventionCount($id) > 0) {
            flash('error', 'Ce partenaire ne peut pas être supprimé car il possède des conventions.');
        } else {
            $this->partenaires->delete($id);
            $this->activites->create((int) $_SESSION['user_id'], 'Suppression du partenaire #' . $id);
            flash('success', 'Partenaire supprimé avec succès.');
        }
        redirect('index.php?page=gestion_partenaires');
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
        $data = [
            'nom' => trim((string) ($_POST['nom'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'telephone' => trim((string) ($_POST['telephone'] ?? '')),
        ];
        if ($data['nom'] === '' || ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL))) {
            flash('error', 'Le nom du partenaire est obligatoire et son email doit être valide.');
            return null;
        }
        return $data;
    }
}
