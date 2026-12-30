<?php
$pageTitle = 'Gestion des conventions';
$activePage = 'conventions';
require __DIR__ . '/../layout/header.php';
require __DIR__ . '/../layout/sidebar.php';
?>
<div class="main-wrapper">
<?php require __DIR__ . '/../layout/navbar.php'; ?>
<main class="content-wrapper">
    <div class="page-header d-flex justify-content-between align-items-center">
        <div><h1 class="page-title">Gestion des conventions</h1><p class="text-muted">Gérer les engagements avec les partenaires.</p></div>
        <a class="btn btn-outline-success" href="index.php?page=conventions" target="_blank"><i class="bi bi-box-arrow-up-right me-1"></i> Voir le site</a>
    </div>
    <?php if ($message = flash('success')): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
    <?php if ($message = flash('error')): ?><div class="alert alert-danger"><?= e($message) ?></div><?php endif; ?>
    <?php if (!$partenaires): ?><div class="alert alert-warning">Ajoutez d’abord un partenaire pour pouvoir créer une convention.</div><?php endif; ?>
    <div class="card mb-4"><div class="card-body p-4">
        <h2 class="h5 mb-3">Ajouter une convention</h2>
        <form method="post" action="index.php?page=gestion_conventions" class="row g-3">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="col-md-4"><label class="form-label">Partenaire</label><select class="form-select" name="id_partenaire" required <?= !$partenaires ? 'disabled' : '' ?>><option value="">Choisir un partenaire</option><?php foreach ($partenaires as $partenaire): ?><option value="<?= (int) $partenaire['id_partenaire'] ?>"><?= e($partenaire['nom']) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-3"><label class="form-label">Date de début</label><input class="form-control" type="date" name="date_debut" required <?= !$partenaires ? 'disabled' : '' ?>></div>
            <div class="col-md-3"><label class="form-label">Date de fin</label><input class="form-control" type="date" name="date_fin" <?= !$partenaires ? 'disabled' : '' ?>></div>
            <div class="col-md-2"><label class="form-label">Description</label><input class="form-control" name="description" <?= !$partenaires ? 'disabled' : '' ?>></div>
            <div class="col-12"><button class="btn btn-success" <?= !$partenaires ? 'disabled' : '' ?>><i class="bi bi-plus-lg me-1"></i> Ajouter la convention</button></div>
        </form>
    </div></div>
    <div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>Partenaire</th><th>Début</th><th>Fin</th><th>Description</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($conventions as $convention): ?>
        <tr>
            <td><?= e($convention['partenaire_nom']) ?></td><td><?= e(date('d/m/Y', strtotime($convention['date_debut']))) ?></td>
            <td><?= $convention['date_fin'] ? e(date('d/m/Y', strtotime($convention['date_fin']))) : '—' ?></td>
            <td><?= e($convention['description'] ?? '') ?></td>
            <td class="text-end text-nowrap">
                <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#edit-convention-<?= (int) $convention['id_convention'] ?>" aria-label="Modifier la convention"><i class="bi bi-pencil"></i></button>
                <form method="post" action="index.php?page=gestion_conventions" class="d-inline">
                    <input type="hidden" name="action" value="delete"><input type="hidden" name="id_convention" value="<?= (int) $convention['id_convention'] ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <button class="btn btn-sm btn-outline-danger" data-confirm="Supprimer cette convention ?" aria-label="Supprimer la convention"><i class="bi bi-trash"></i></button>
                </form>
            </td>
        </tr>
        <tr class="collapse" id="edit-convention-<?= (int) $convention['id_convention'] ?>"><td colspan="5">
            <form method="post" action="index.php?page=gestion_conventions" class="row g-2 p-2">
                <input type="hidden" name="action" value="update"><input type="hidden" name="id_convention" value="<?= (int) $convention['id_convention'] ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <div class="col-md-3"><label class="form-label">Partenaire</label><select class="form-select" name="id_partenaire" required><?php foreach ($partenaires as $partenaire): ?><option value="<?= (int) $partenaire['id_partenaire'] ?>" <?= (int) $convention['id_partenaire'] === (int) $partenaire['id_partenaire'] ? 'selected' : '' ?>><?= e($partenaire['nom']) ?></option><?php endforeach; ?></select></div>
                <div class="col-md-2"><label class="form-label">Début</label><input class="form-control" type="date" name="date_debut" value="<?= e($convention['date_debut']) ?>" required></div>
                <div class="col-md-2"><label class="form-label">Fin</label><input class="form-control" type="date" name="date_fin" value="<?= e($convention['date_fin'] ?? '') ?>"></div>
                <div class="col-md-4"><label class="form-label">Description</label><input class="form-control" name="description" value="<?= e($convention['description'] ?? '') ?>"></div>
                <div class="col-md-1 d-flex align-items-end"><button class="btn btn-primary w-100" aria-label="Enregistrer"><i class="bi bi-check-lg"></i></button></div>
            </form>
        </td></tr>
        <?php endforeach; ?>
        <?php if (!$conventions): ?><tr><td colspan="5" class="text-center text-muted py-4">Aucune convention enregistrée.</td></tr><?php endif; ?>
        </tbody>
    </table></div></div>
</main>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
