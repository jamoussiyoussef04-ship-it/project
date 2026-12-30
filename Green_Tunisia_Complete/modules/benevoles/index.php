<?php
require_once __DIR__ . '/../../nav.php';
// Point d'entree unique (routeur) : index.php?controller=...&action=...
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }

// Fuseau horaire de la Tunisie : utilise pour comparer les dates des campagnes
date_default_timezone_set('Africa/Tunis');

require __DIR__ . '/config/Database.php';
require __DIR__ . '/config/helpers.php';

// Chargement automatique des classes (modeles et controleurs)
spl_autoload_register(function (string $classe) {
    foreach (['models', 'controllers'] as $dossier) {
        $fichier = __DIR__ . "/$dossier/$classe.php";
        if (is_file($fichier)) {
            require $fichier;
            return;
        }
    }
});

// Liste des controleurs autorises
$controllers = [
    'benevole'      => 'BenevoleController',
    'participation' => 'ParticipationController',
    'statistique'   => 'StatistiqueController',
];
$nom    = $_GET['controller'] ?? 'benevole';
$action = $_GET['action'] ?? 'connexion';

if (!isset($controllers[$nom])) {
    http_response_code(404);
    exit('Page introuvable.');
}

$controller = new $controllers[$nom]();

// On refuse les methodes speciales PHP (__construct, ...) et les methodes inexistantes
if (strpos($action, '__') === 0 || !is_callable([$controller, $action])) {
    http_response_code(404);
    exit('Action introuvable.');
}

try {
    $controller->$action();
} catch (PDOException $ex) {
    http_response_code(500);
    exit('Erreur de base de données : ' . e($ex->getMessage()));
}
