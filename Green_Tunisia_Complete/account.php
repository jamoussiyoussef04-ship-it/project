<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/modules/benevoles/config/Database.php';
function h($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
if (empty($_SESSION['gt_csrf'])) $_SESSION['gt_csrf'] = bin2hex(random_bytes(32));

// Ouvre la session pour tous les modules et relie le compte à une fiche bénévole.
function ouvrir(PDO $db, array $u, string $mdp, array $extra = []): void {
    $admin = in_array(strtolower($u['nom_role']), ['admin', 'administrateur'], true);
    $q = $db->prepare('SELECT id_benevole FROM benevole WHERE email = ?');
    $q->execute([$u['email']]);
    $id = $q->fetchColumn();
    if (!$id) {
        $db->prepare('INSERT INTO benevole (nom, prenom, email, telephone, mot_de_passe, role) VALUES (?,?,?,?,?,?)')
           ->execute([$extra['nom'] ?? $u['nom'], $extra['prenom'] ?? '', $u['email'], $extra['telephone'] ?? '', password_hash($mdp, PASSWORD_DEFAULT), $admin ? 'admin' : 'benevole']);
        $id = $db->lastInsertId();
    }
    session_regenerate_id(true);
    $_SESSION = ['gt_user' => true, 'user_id' => (int) $u['id_user'], 'user_name' => $u['nom'], 'user_email' => $u['email'],
        'role' => $admin ? 'admin' : 'benevole', 'role_id' => (int) $u['id_role'], 'benevole_id' => (int) $id];
    header('Location: modules/articles/articles/index.php');
    exit;
}
function compte(PDO $db, string $email): array|false {
    $q = $db->prepare('SELECT u.*, r.nom_role FROM Utilisateur u JOIN Role r ON r.id_role = u.id_role WHERE u.email = ?');
    $q->execute([$email]);
    return $q->fetch();
}
function page(string $titre, array $champs, string $erreur, string $autre): void { ?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($titre) ?> - Green Tunisia</title>
<link rel="stylesheet" href="modules/partenaires/public/assets/libs/bootstrap/css/bootstrap.min.css">
<link rel="stylesheet" href="modules/partenaires/public/assets/css/main.css">
<link rel="stylesheet" href="assets/theme.css"></head><body class="gt-auth">
<main class="container py-5" style="max-width:440px"><div class="card p-4"><a href="index.php"><img src="assets/photos/logo-web.png" alt="Green Tunisia" style="max-width:220px;display:block;margin:auto"></a><p><?= h($titre) ?></p>
<?php if ($erreur): ?><div class="alert alert-danger"><?= h($erreur) ?></div><?php endif ?>
<form method="post"><input type="hidden" name="csrf" value="<?= h($_SESSION['gt_csrf']) ?>">
<?php foreach ($champs as $nom => [$label, $type]): ?>
<label class="form-label" for="<?= $nom ?>"><?= h($label) ?></label>
<input class="form-control mb-3" id="<?= $nom ?>" name="<?= $nom ?>" type="<?= $type ?>" value="<?= $type === 'password' ? '' : h($_POST[$nom] ?? '') ?>" required>
<?php endforeach ?>
<button class="btn btn-success w-100"><?= h($titre) ?></button></form><p class="mt-3 mb-0"><?= $autre ?></p></div></main></body></html>
<?php }
