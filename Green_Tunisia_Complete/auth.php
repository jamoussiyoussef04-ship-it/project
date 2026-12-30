<?php
// Connexion unique : un seul compte pour tous les modules.
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

$script = $_SERVER['SCRIPT_NAME'];
$pos = strpos($script, '/modules/');
$gtBase = $pos === false ? rtrim(dirname($script), '/\\') : substr($script, 0, $pos);
$go = function (string $url) use ($gtBase) { header("Location: $gtBase/$url"); exit; };
$page = $_GET['page'] ?? '';
$action = $_GET['action'] ?? '';
$file = basename($script);

if (in_array($file, ['login.php', 'register.php'], true) && $pos === false) return;
if ($file === 'index.php' && $pos === false && empty($_SESSION['gt_user'])) return;
if ($page === 'logout' || $action === 'deconnexion') { $_SESSION = []; session_destroy(); $go('login.php'); }
if (empty($_SESSION['gt_user'])) $go('login.php');

$isAdmin = $_SESSION['role'] === 'admin';
$adminArea = preg_match('#/(admin|backoffice)/#', $script) || ($_GET['space'] ?? '') === 'back' || $file === 'setup.php';
if ($adminArea && !$isAdmin) { http_response_code(403); exit('Accès réservé à l’administrateur. <a href="' . htmlspecialchars("$gtBase/index.php") . '">Retour</a>'); }

// Les anciennes pages de connexion renvoient vers le compte unique.
if ($page === 'login') $go('index.php');
if (str_contains($script, '/modules/benevoles/') && ($_GET['controller'] ?? 'benevole') === 'benevole'
    && in_array($action, ['', 'connexion', 'inscription'], true)) {
    $go('modules/benevoles/index.php?controller=benevole&action=' . ($isAdmin ? 'liste' : 'profil'));
}
