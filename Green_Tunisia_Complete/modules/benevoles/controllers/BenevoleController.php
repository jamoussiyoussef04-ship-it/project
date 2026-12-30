<?php
// Controleur Benevole : CRUD de l'entite Benevole + connexion / deconnexion
class BenevoleController extends Controller
{
    private Benevole $model;

    public function __construct()
    {
        $this->model = new Benevole();
    }

    /* ===================== FRONT OFFICE ===================== */

    // CREATE (front) : creation d'un compte benevole
    public function inscription(): void
    {
        $erreurs = [];
        $old = [];
        if ($this->estPost()) {
            $old = $_POST;
            $erreurs = Benevole::valider($_POST);
            // Unicite de l'e-mail (verifiee seulement si le format est correct)
            if (!isset($erreurs['email']) && $this->model->emailExiste($_POST['email'])) {
                $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
            }
            if (!$erreurs) {
                $id = $this->model->creer($_POST);
                session_regenerate_id(true);
                $_SESSION['benevole_id'] = $id;
                $_SESSION['role'] = 'benevole';
                $this->flash('Votre compte est créé. Bienvenue !');
                $this->redirect('participation', 'mesParticipations');
            }
        }
        $this->render('front/benevole/inscription', compact('erreurs', 'old'));
    }

    // Connexion commune aux benevoles et a l'administrateur
    public function connexion(): void
    {
        $erreurs = [];
        $erreur = '';
        if ($this->estPost()) {
            $email = trim($_POST['email'] ?? '');
            $mdp = $_POST['mot_de_passe'] ?? '';

            // Validation des champs obligatoires et du format
            if ($email === '') {
                $erreurs['email'] = "L'adresse e-mail est obligatoire.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $erreurs['email'] = "L'adresse e-mail n'est pas valide.";
            }
            if ($mdp === '') {
                $erreurs['mot_de_passe'] = 'Le mot de passe est obligatoire.';
            }

            if (!$erreurs) {
                $compte = $this->model->trouverParEmail($email);
                // password_verify compare le mot de passe saisi avec le hache enregistre
                if ($compte && password_verify($mdp, $compte['mot_de_passe'])) {
                    session_regenerate_id(true);
                    $_SESSION['benevole_id'] = (int) $compte['id_benevole'];
                    $_SESSION['role'] = $compte['role'];
                    if ($compte['role'] === 'admin') {
                        $this->redirect('benevole', 'liste');
                    }
                    $this->redirect('participation', 'mesParticipations');
                }
                $erreur = 'E-mail ou mot de passe incorrect.';
            }
        }
        $this->render('front/benevole/connexion', compact('erreurs', 'erreur'));
    }

    public function deconnexion(): void
    {
        unset($_SESSION['benevole_id'], $_SESSION['role']);
        session_regenerate_id(true);
        $this->flash('Vous êtes déconnecté.');
        $this->redirect('benevole', 'connexion');
    }

    // READ + UPDATE (front) : le benevole consulte et modifie son propre profil
    public function profil(): void
    {
        $id = $this->exigerConnexion();
        $benevole = $this->model->trouverParId($id);
        if (!$benevole) {
            unset($_SESSION['benevole_id'], $_SESSION['role']);
            $this->redirect('benevole', 'connexion');
        }

        $erreurs = [];
        $old = $benevole;
        if ($this->estPost()) {
            $old = $_POST;
            $changeMdp = ($_POST['mot_de_passe'] ?? '') !== '';
            $erreurs = Benevole::valider($_POST, $changeMdp);
            if (!isset($erreurs['email']) && $this->model->emailExiste($_POST['email'], $id)) {
                $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
            }
            if (!$erreurs) {
                $this->model->modifier($id, $_POST);
                $this->flash('Votre profil a été mis à jour.');
                $this->redirect('benevole', 'profil');
            }
        }
        $this->render('front/benevole/profil', compact('erreurs', 'old'));
    }

    /* ===================== BACK OFFICE (administrateur) ===================== */

    // READ (back) : liste des benevoles avec recherche
    public function liste(): void
    {
        $this->exigerAdmin();
        $recherche = trim($_GET['q'] ?? '');
        $benevoles = $this->model->tous($recherche);
        $this->render('back/benevole/liste', compact('benevoles', 'recherche'), 'back');
    }

    // CREATE (back) : l'administrateur ajoute un benevole
    public function ajouter(): void
    {
        $this->exigerAdmin();
        $erreurs = [];
        $old = [];
        if ($this->estPost()) {
            $old = $_POST;
            $erreurs = Benevole::valider($_POST);
            if (!isset($erreurs['email']) && $this->model->emailExiste($_POST['email'])) {
                $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
            }
            if (!$erreurs) {
                $this->model->creer($_POST);
                $this->flash('Le bénévole a été ajouté.');
                $this->redirect('benevole', 'liste');
            }
        }
        $this->render('back/benevole/ajouter', compact('erreurs', 'old'), 'back');
    }

    // UPDATE (back) : l'administrateur modifie un benevole
    public function modifier(): void
    {
        $this->exigerAdmin();
        $id = (int) ($_GET['id'] ?? 0);
        $benevole = $this->model->trouverBenevole($id);
        if (!$benevole) {
            $this->flash('Bénévole introuvable.', 'erreur');
            $this->redirect('benevole', 'liste');
        }

        $erreurs = [];
        $old = $benevole;
        if ($this->estPost()) {
            $old = $_POST;
            $changeMdp = ($_POST['mot_de_passe'] ?? '') !== '';
            $erreurs = Benevole::valider($_POST, $changeMdp);
            if (!isset($erreurs['email']) && $this->model->emailExiste($_POST['email'], $id)) {
                $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
            }
            if (!$erreurs) {
                $this->model->modifier($id, $_POST);
                $this->flash('Le bénévole a été modifié.');
                $this->redirect('benevole', 'liste');
            }
        }
        $this->render('back/benevole/edit', compact('erreurs', 'old', 'id'), 'back');
    }

    // DELETE (back) : suppression d'un benevole (formulaire POST uniquement)
    public function supprimer(): void
    {
        $this->exigerAdmin();
        if ($this->estPost()) {
            if ($this->model->supprimer((int) ($_POST['id'] ?? 0))) {
                $this->flash('Le bénévole et ses participations ont été supprimés.');
            } else {
                $this->flash('Bénévole introuvable.', 'erreur');
            }
        }
        $this->redirect('benevole', 'liste');
    }
}
