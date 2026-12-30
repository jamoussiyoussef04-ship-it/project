<?php
// Controleur Statistique : tableau de bord du back office (administrateur uniquement)
class StatistiqueController extends Controller
{
    private Statistique $model;

    public function __construct()
    {
        $this->model = new Statistique();
    }

    public function index(): void
    {
        $this->exigerAdmin();

        $nbBenevoles      = $this->model->nombreBenevoles();
        $nbParticipations = $this->model->nombreParticipations();
        $nbActifs         = $this->model->nombreBenevolesActifs();

        // Donnees du graphique : deux tableaux (noms des campagnes et nombres)
        $parCampagne = $this->model->participationsParCampagne();
        $titres  = array_column($parCampagne, 'titre');
        $valeurs = array_map('intval', array_column($parCampagne, 'nb_participations'));

        $this->render(
            'back/statistique/index',
            compact('nbBenevoles', 'nbParticipations', 'nbActifs', 'titres', 'valeurs'),
            'back'
        );
    }
}
