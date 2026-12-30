<?php
require __DIR__ . '/account.php';
$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = Database::getConnection();
    $d = array_map(fn($v) => trim((string) $v), $_POST);
    $email = strtolower($d['email'] ?? '');
    $mdp = (string) ($_POST['mot_de_passe'] ?? '');
    $q = $db->prepare('SELECT mot_de_passe FROM benevole WHERE email = ?');
    $q->execute([$email]);
    $ancien = $q->fetchColumn();
    if (!hash_equals($_SESSION['gt_csrf'], $d['csrf'] ?? '')) $erreur = 'Session expirée, réessayez.';
    elseif (empty($d['nom']) || empty($d['prenom']) || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^\d{8}$/', $d['telephone'] ?? '') || strlen($mdp) < 8) $erreur = 'Vérifiez les champs : téléphone à 8 chiffres, mot de passe de 8 caractères minimum.';
    elseif (compte($db, $email)) $erreur = 'Cet email a déjà un compte.';
    elseif ($ancien && !password_verify($mdp, $ancien)) $erreur = 'Cet email est déjà bénévole : utilisez le même mot de passe.';
    else {
        // Le tout premier compte est l'administrateur.
        $role = $db->query('SELECT COUNT(*) FROM Utilisateur')->fetchColumn() ? 'Utilisateur' : 'Administrateur';
        $db->prepare('INSERT IGNORE INTO Role (nom_role) VALUES (?)')->execute([$role]);
        $r = $db->prepare('SELECT id_role FROM Role WHERE nom_role = ?');
        $r->execute([$role]);
        $db->prepare('INSERT INTO Utilisateur (nom, email, mot_de_passe, id_role) VALUES (?,?,?,?)')
           ->execute([$d['nom'] . ' ' . $d['prenom'], $email, password_hash($mdp, PASSWORD_DEFAULT), $r->fetchColumn()]);
        if ($role === 'Administrateur') $db->prepare("UPDATE benevole SET role = 'admin' WHERE email = ?")->execute([$email]);
        ouvrir($db, compte($db, $email), $mdp, $d);
    }
}
page('Créer un compte', ['nom' => ['Nom', 'text'], 'prenom' => ['Prénom', 'text'], 'email' => ['Email', 'email'], 'telephone' => ['Téléphone', 'tel'], 'mot_de_passe' => ['Mot de passe', 'password']], $erreur, '<a href="login.php">J’ai déjà un compte</a>');
