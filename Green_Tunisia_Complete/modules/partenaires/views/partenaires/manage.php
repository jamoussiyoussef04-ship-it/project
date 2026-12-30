<?php
$pageTitle = 'Gestion des partenaires';
$activePage = 'partenaires';
require __DIR__ . '/../layout/header.php';
require __DIR__ . '/../layout/sidebar.php';
?>
<div class="main-wrapper">
<?php require __DIR__ . '/../layout/navbar.php'; ?>
<main class="content-wrapper">
    <div class="page-header d-flex justify-content-between align-items-center">
        <div><h1 class="page-title">Gestion des partenaires</h1><p class="text-muted">Ajouter, modifier ou supprimer les partenaires.</p></div>
        <a class="btn btn-outline-success" href="index.php?page=partenaires" target="_blank"><i class="bi bi-box-arrow-up-right me-1"></i> Voir le site</a>
    </div>
    <?php if ($message = flash('success')): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
    <?php if ($message = flash('error')): ?><div class="alert alert-danger"><?= e($message) ?></div><?php endif; ?>
    <div class="card mb-4"><div class="card-body p-4">
        <h2 class="h5 mb-3">Ajouter un partenaire</h2>
        <form method="post" action="index.php?page=gestion_partenaires" class="row g-3">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="col-md-4"><label class="form-label">Nom</label><input class="form-control" name="nom" maxlength="150" required></div>
            <div class="col-md-4"><label class="form-label">Email</label><input class="form-control" type="email" name="email" maxlength="150"></div>
            <div class="col-md-3"><label class="form-label">Téléphone</label><input class="form-control" name="telephone" maxlength="20"></div>
            <div class="col-md-1 d-flex align-items-end"><button class="btn btn-success w-100" aria-label="Ajouter"><i class="bi bi-plus-lg"></i></button></div>
        </form>
    </div></div>
    <div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>Partenaire</th><th>Email</th><th>Téléphone</th><th>Conventions</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($partenaires as $partenaire): ?>
        <tr>
            <td><?= e($partenaire['nom']) ?></td><td><?= e($partenaire['email'] ?? '') ?></td><td><?= e($partenaire['telephone'] ?? '') ?></td>
            <td><span class="badge bg-secondary"><?= (int) $partenaire['convention_count'] ?></span></td>
            <td class="text-end text-nowrap">
                <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#edit-partenaire-<?= (int) $partenaire['id_partenaire'] ?>" aria-label="Modifier <?= e($partenaire['nom']) ?>"><i class="bi bi-pencil"></i></button>
                <form method="post" action="index.php?page=gestion_partenaires" class="d-inline">
                    <input type="hidden" name="action" value="delete"><input type="hidden" name="id_partenaire" value="<?= (int) $partenaire['id_partenaire'] ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <button class="btn btn-sm btn-outline-danger" data-confirm="Supprimer ce partenaire ? Les partenaires liés à une convention ne peuvent pas être supprimés." aria-label="Supprimer <?= e($partenaire['nom']) ?>"><i class="bi bi-trash"></i></button>
                </form>
            </td>
        </tr>
        <tr class="collapse" id="edit-partenaire-<?= (int) $partenaire['id_partenaire'] ?>"><td colspan="5">
            <form method="post" action="index.php?page=gestion_partenaires" class="row g-2 p-2">
                <input type="hidden" name="action" value="update"><input type="hidden" name="id_partenaire" value="<?= (int) $partenaire['id_partenaire'] ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <div class="col-md-4"><label class="form-label">Nom</label><input class="form-control" name="nom" value="<?= e($partenaire['nom']) ?>" maxlength="150" required></div>
                <div class="col-md-4"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e($partenaire['email'] ?? '') ?>" maxlength="150"></div>
                <div class="col-md-3"><label class="form-label">Téléphone</label><input class="form-control" name="telephone" value="<?= e($partenaire['telephone'] ?? '') ?>" maxlength="20"></div>
                <div class="col-md-1 d-flex align-items-end"><button class="btn btn-primary w-100" aria-label="Enregistrer"><i class="bi bi-check-lg"></i></button></div>
            </form>
        </td></tr>
        <?php endforeach; ?>
        <?php if (!$partenaires): ?><tr><td colspan="5" class="text-center text-muted py-4">Aucun partenaire enregistré.</td></tr><?php endif; ?>
        </tbody>
    </table></div></div>
</main>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
