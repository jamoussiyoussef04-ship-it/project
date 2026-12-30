<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'GREEN TUNISIA') ?></title>
    <link rel="icon" type="image/x-icon" href="assets/images/favicon.ico">
    <link rel="stylesheet" href="assets/libs/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/libs/bootstrap-icons/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/app.css">
    <?php if (!empty($pageStylesheet)): ?>
        <link rel="stylesheet" href="<?= e($pageStylesheet) ?>">
    <?php endif; ?>
</head>
<body class="front-office">
<nav class="front-nav navbar navbar-expand-lg">
    <div class="container">
        <a class="front-brand" href="index.php?page=partenaires"><i class="bi bi-leaf-fill"></i> GREEN TUNISIA</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#front-navigation" aria-controls="front-navigation" aria-expanded="false" aria-label="Afficher le menu">
            <i class="bi bi-list"></i>
        </button>
        <div class="collapse navbar-collapse" id="front-navigation">
            <div class="navbar-nav ms-lg-4">
                <a class="nav-link <?= $activePage === 'partenaires' ? 'active' : '' ?>" href="index.php?page=partenaires">Partenaires</a>
                <a class="nav-link <?= $activePage === 'conventions' ? 'active' : '' ?>" href="index.php?page=conventions">Conventions</a>
                <a class="nav-link <?= $activePage === 'chatbot' ? 'active' : '' ?>" href="index.php?page=chatbot">GREEN AI</a>
            </div>
            <div class="navbar-nav ms-auto align-items-lg-center">
                <?php if (!empty($_SESSION['user_id'])): ?>
                    <?php if (is_admin()): ?>
                        <a class="nav-link" href="index.php?page=dashboard">Administration</a>
                    <?php else: ?>
                        <a class="nav-link" href="index.php?page=profil">Mon profil</a>
                    <?php endif; ?>
                    <a class="nav-link" href="index.php?page=logout">Déconnexion</a>
                <?php else: ?>
                    <a class="btn btn-outline-success btn-sm" href="index.php?page=login">Connexion</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<main class="front-content container py-5">
    <?php if ($message = flash('success')): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
    <?php if ($message = flash('error')): ?><div class="alert alert-danger"><?= e($message) ?></div><?php endif; ?>
