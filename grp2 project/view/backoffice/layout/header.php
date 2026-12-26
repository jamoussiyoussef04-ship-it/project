<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$pageTitle = $pageTitle ?? 'Green Tunisia - Back Office';
$pageSubtitle = $pageSubtitle ?? 'Administration de l\'association';
$activeMap = [
    'liste_dons.php' => 'dons',
    'gestion_donateurs.php' => 'donateurs',
    'gestion_partenaires.php' => 'partenaires',
    'gestion_conventions.php' => 'conventions',
];
$active = $activeMap[$currentPage] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?> - Green Tunisia Admin</title>
  <link rel="icon" type="image/png" href="assets/images/favicon.ico">
  <link rel="stylesheet" href="assets/libs/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/libs/bootstrap-icons/bootstrap-icons.css">
  <link rel="stylesheet" href="assets/libs/apexcharts/apexcharts.css">
  <link rel="stylesheet" href="assets/libs/flatpickr/flatpickr.min.css">
  <link rel="stylesheet" href="assets/css/main.css">
  <link rel="stylesheet" href="../assets/css/custom.css">
</head>
<body>
  <?php require_once __DIR__ . '/../_sidebar.php'; ?>
  <div class="main-wrapper">
    <header class="navbar-custom">
      <div class="navbar-left">
        <button class="btn-desktop-toggle d-none d-xl-flex align-items-center justify-content-center me-3" id="desktop-sidebar-toggle" aria-label="Minimize Sidebar">
          <i class="bi bi-chevron-bar-left"></i>
        </button>
        <button class="sidebar-toggle-btn me-2" id="sidebar-toggle" aria-label="Toggle Navigation">
          <i class="bi bi-list"></i>
        </button>
      </div>
      <div class="navbar-actions">
        <button class="navbar-action-btn me-1" aria-label="Toggle Fullscreen" id="btn-fullscreen">
          <i class="bi bi-arrows-fullscreen"></i>
        </button>
        <div class="dropdown ms-2">
          <button class="navbar-profile-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <img src="assets/images/spark-admin-free.png" alt="Profile Image" class="navbar-profile-img">
            <span class="navbar-profile-name d-none d-md-inline">Administrateur</span>
            <i class="bi bi-chevron-down navbar-profile-caret"></i>
          </button>
          <ul class="dropdown-menu dropdown-menu-end dropdown-menu-profile">
            <li class="dropdown-header">Green Tunisia Association</li>
            <li><a class="dropdown-item" href="../frontoffice/faire_don.php"><i class="bi bi-box-arrow-up-right"></i> Voir le site</a></li>
          </ul>
        </div>
      </div>
    </header>
    <div class="page-header">
      <div>
        <h1 class="page-title"><?= htmlspecialchars($pageTitle) ?></h1>
        <p class="page-subtitle"><?= htmlspecialchars($pageSubtitle) ?></p>
      </div>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-0">
          <li class="breadcrumb-item"><a href="liste_dons.php" class="text-decoration-none text-muted-green">Accueil</a></li>
          <li class="breadcrumb-item active text-main" aria-current="page"><?= htmlspecialchars($pageTitle) ?></li>
        </ol>
      </nav>
    </div>