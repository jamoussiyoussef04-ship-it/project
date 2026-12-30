<?php
// Classe mere de tous les controleurs : fonctions communes
abstract class Controller
{
    // Affiche une vue entre l'en-tete et le pied de page (layout front ou back)
    protected function render(string $vue, array $donnees = [], string $layout = 'front'): void
    {
        extract($donnees);
        require __DIR__ . '/../views/layout/header.php';
        require __DIR__ . "/../views/$vue.php";
        require __DIR__ . '/../views/layout/footer.php';
    }

    // Redirige vers une autre page puis arrete le script
    protected function redirect(string $controller, string $action, array $params = []): void
    {
        header('Location: ' . url($controller, $action, $params));
        exit;
    }

    // Message affiche une seule fois sur la page suivante
    protected function flash(string $message, string $type = 'succes'): void
    {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
    }

    protected function estPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    // Front office : retourne l'id du benevole connecte, sinon redirige vers la connexion
    protected function exigerConnexion(): int
    {
        if (empty($_SESSION['benevole_id'])) {
            $this->flash('Connectez-vous pour accéder à cette page.', 'erreur');
            $this->redirect('benevole', 'connexion');
        }
        // Un administrateur n'a pas d'espace benevole : on l'envoie au back office
        if (estAdmin()) {
            $this->redirect('benevole', 'liste');
        }
        return (int) $_SESSION['benevole_id'];
    }

    // Back office : seul un administrateur connecte peut continuer
    protected function exigerAdmin(): void
    {
        if (!estAdmin()) {
            $this->flash('Accès réservé à l\'administrateur. Veuillez vous connecter.', 'erreur');
            $this->redirect('benevole', 'connexion');
        }
    }
}
