<?php
require __DIR__ . '/account.php';
$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = Database::getConnection();
    $mdp = (string) ($_POST['mot_de_passe'] ?? '');
    $u = hash_equals($_SESSION['gt_csrf'], (string) ($_POST['csrf'] ?? '')) ? compte($db, strtolower(trim($_POST['email'] ?? ''))) : false;
    if ($u && password_verify($mdp, $u['mot_de_passe'])) ouvrir($db, $u, $mdp);
    $erreur = 'Email ou mot de passe incorrect.';
}
page('Se connecter', ['email' => ['Email', 'email'], 'mot_de_passe' => ['Mot de passe', 'password']], $erreur, '<a href="register.php">Créer un compte</a>');
