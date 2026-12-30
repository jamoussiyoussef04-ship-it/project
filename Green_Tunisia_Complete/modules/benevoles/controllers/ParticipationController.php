<?php
// Controleur Participation : CRUD de l'entite Participation (front et back office)
class ParticipationController extends Controller
{
    private Participation $model;

    public function __construct()
    {
        $this->model = new Participation();
    }

    /* ===================== FRONT OFFICE (benevole connecte) ===================== */

    // READ (front) : mes participations + campagnes ouvertes
    public function mesParticipations(): void
    {
        $id = $this->exigerConnexion();
        $participations = $this->model->parBenevole($id);
        $disponibles = $this->model->campagnesDisponibles($id);
        $aujourdhui = date('Y-m-d');
        $this->render('front/benevole/mes_participations', compact('participations', 'disponibles', 'aujourdhui'));
    }

    // CREATE (front) : le benevole s'inscrit a une campagne
    public function inscrire(): void
    {
        $id = $this->exigerConnexion();
        if ($this->estPost()) {
            $erreur = $this->model->inscrire($id, (int) ($_POST['id_campagne'] ?? 0));
            if ($erreur) {
                $this->flash($erreur, 'erreur');
            } else {
                $this->flash('Votre inscription est enregistrée.');
            }
        }
        $this->redirect('participation', 'mesParticipations');
    }

    // UPDATE (front) : le benevole change la campagne d'une de SES participations
    public function modifier(): void
    {
        $idBenevole = $this->exigerConnexion();
        $idParticipation = (int) ($_GET['id'] ?? 0);
        $participation = $this->model->trouverParId($idParticipation);

        // Le formulaire n'est affiche que pour une participation du benevole connecte
        if (!$participation || (int) $participation['id_benevole'] !== $idBenevole) {
            $this->flash("Vous ne pouvez agir que sur vos propres participations.", 'erreur');
            $this->redirect('participation', 'mesParticipations');
        }
        if ($participation['date_campagne'] < date('Y-m-d')) {
            $this->flash('Cette campagne est déjà passée : la participation ne peut plus être modifiée.', 'erreur');
            $this->redirect('participation', 'mesParticipations');
        }

        $erreur = '';
        if ($this->estPost()) {
            $erreur = $this->model->modifier($idParticipation, (int) ($_POST['id_campagne'] ?? 0), $idBenevole);
            if (!$erreur) {
                $this->flash('Votre participation a été modifiée.');
                $this->redirect('participation', 'mesParticipations');
            }
        }
        $campagnes = $this->model->campagnesDisponibles($idBenevole);
        $this->render('front/participation/modifier', compact('participation', 'campagnes', 'erreur'));
    }

    // DELETE (front) : le benevole annule une de SES participations (campagne a venir)
    public function annuler(): void
    {
        $id = $this->exigerConnexion();
        if ($this->estPost()) {
            $erreur = $this->model->supprimer((int) ($_POST['id_participation'] ?? 0), $id);
            if ($erreur) {
                $this->flash($erreur, 'erreur');
            } else {
                $this->flash('Votre participation est annulée.');
            }
        }
        $this->redirect('participation', 'mesParticipations');
    }

    /* ===================== BACK OFFICE (administrateur) ===================== */

    // READ (back) : historique de toutes les participations, filtrable par benevole
    public function historique(): void
    {
        $this->exigerAdmin();
        $idBenevole = (int) ($_GET['id_benevole'] ?? 0) ?: null;
        $participations = $this->model->historique($idBenevole);
        $benevoles = (new Benevole())->tous();
        $aujourdhui = date('Y-m-d');
        $this->render('back/participation/historique', compact('participations', 'benevoles', 'idBenevole', 'aujourdhui'), 'back');
    }

    // Export PDF (back) : historique des participations avec la librairie FPDF
    public function exporterPdf(): void
    {
        $this->exigerAdmin();
        $idBenevole = (int) ($_GET['id_benevole'] ?? 0) ?: null;
        // Memes donnees que la page historique (jointure participation + benevole + campagne)
        $participations = $this->model->historique($idBenevole);

        require_once __DIR__ . '/../libs/fpdf/fpdf.php';
        // La vue construit le PDF et l'envoie au navigateur (pas de layout HTML)
        require __DIR__ . '/../views/back/participation/historique_pdf.php';
        exit;
    }

    // CREATE (back) : l'administrateur inscrit un benevole a une campagne
    public function ajouter(): void
    {
        $this->exigerAdmin();
        $erreur = '';
        $old = ['id_benevole' => (int) ($_GET['id_benevole'] ?? 0), 'id_campagne' => 0];
        if ($this->estPost()) {
            $old = [
                'id_benevole' => (int) ($_POST['id_benevole'] ?? 0),
                'id_campagne' => (int) ($_POST['id_campagne'] ?? 0),
            ];
            $erreur = $this->model->inscrire($old['id_benevole'], $old['id_campagne']);
            if (!$erreur) {
                $this->flash('La participation a été ajoutée.');
                $this->redirect('participation', 'historique');
            }
        }
        $benevoles = (new Benevole())->tous();
        $campagnes = $this->model->campagnesAVenir();
        $participation = null;
        $this->render('back/participation/form', compact('benevoles', 'campagnes', 'erreur', 'old', 'participation'), 'back');
    }

    // UPDATE (back) : l'administrateur change la campagne d'une participation
    public function editer(): void
    {
        $this->exigerAdmin();
        $idParticipation = (int) ($_GET['id'] ?? 0);
        $participation = $this->model->trouverParId($idParticipation);
        if (!$participation) {
            $this->flash('Participation introuvable.', 'erreur');
            $this->redirect('participation', 'historique');
        }
        if ($participation['date_campagne'] < date('Y-m-d')) {
            $this->flash('Cette campagne est déjà passée : la participation ne peut plus être modifiée.', 'erreur');
            $this->redirect('participation', 'historique');
        }

        $erreur = '';
        $old = ['id_benevole' => (int) $participation['id_benevole'], 'id_campagne' => (int) $participation['id_campagne']];
        if ($this->estPost()) {
            $old['id_campagne'] = (int) ($_POST['id_campagne'] ?? 0);
            $erreur = $this->model->modifier($idParticipation, $old['id_campagne']);
            if (!$erreur) {
                $this->flash('La participation a été modifiée.');
                $this->redirect('participation', 'historique');
            }
        }
        $benevoles = [];
        $campagnes = $this->model->campagnesAVenir();
        $this->render('back/participation/form', compact('benevoles', 'campagnes', 'erreur', 'old', 'participation'), 'back');
    }

    // DELETE (back) : l'administrateur supprime une participation (campagne a venir)
    public function supprimer(): void
    {
        $this->exigerAdmin();
        if ($this->estPost()) {
            $erreur = $this->model->supprimer((int) ($_POST['id_participation'] ?? 0));
            if ($erreur) {
                $this->flash($erreur, 'erreur');
            } else {
                $this->flash('La participation a été supprimée.');
            }
        }
        $this->redirect('participation', 'historique');
    }
}
