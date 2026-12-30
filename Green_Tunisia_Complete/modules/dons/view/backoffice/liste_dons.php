<?php
require_once __DIR__ . '/../../../../nav.php';
require_once __DIR__ . '/../../controller/DonController.php';
require_once __DIR__ . '/../../controller/DonateurController.php';

$donCtrl = new DonController();
$donateurCtrl = new DonateurController();

$errors = [];
$successMessage = "";
$donToEdit = null;

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    if ($donCtrl->supprimerDon((int) $_GET['delete'])) {
        header("Location: liste_dons.php?msg=deleted");
        exit;
    } else {
        $errors[] = "Erreur lors de la suppression du don.";
    }
}

if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $donToEdit = $donCtrl->getDonById((int) $_GET['edit']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $montant = $_POST['montant'] ?? 0;
    $date_don = $_POST['date_don'] ?? '';
    $type_don = $_POST['type_don'] ?? '';
    $id_donateur = (int) ($_POST['id_donateur'] ?? 0);
    $id = !empty($_POST['id_don']) ? (int) $_POST['id_don'] : null;

    $errors = $donCtrl->validerDonnees($montant, $date_don, $type_don, $id_donateur);

    if (empty($errors)) {
        $don = new Don($id, (float) $montant, $date_don, $type_don, $id_donateur);

        if ($id !== null) {
            if ($donCtrl->modifierDon($don, $id)) {
                header("Location: liste_dons.php?msg=updated");
                exit;
            } else {
                $errors[] = "Erreur lors de la modification.";
            }
        } else {
            if ($donCtrl->ajouterDon($don)) {
                header("Location: liste_dons.php?msg=added");
                exit;
            } else {
                $errors[] = "Erreur lors de l'ajout.";
            }
        }
    }
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'added') $successMessage = "Don enregistré avec succès.";
    if ($_GET['msg'] === 'updated') $successMessage = "Don modifié avec succès.";
    if ($_GET['msg'] === 'deleted') $successMessage = "Don supprimé avec succès.";
}

$donateurs = $donateurCtrl->afficherDonateurs();
$dons = $donCtrl->afficherDons();
$meilleursDonateurs = $donCtrl->getMeilleursDonateurs(5);

$pageTitle = "Dons Reçus";
$pageSubtitle = "Suivi et gestion des contributions financières et matérielles.";
require_once __DIR__ . '/layout/header.php';
?>

<?php if (!empty($successMessage)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($successMessage) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div id="js-errors" class="alert alert-danger" style="display:none;"></div>

<div class="card border-light shadow-sm p-4 mb-4">
    <h5 class="mb-3"><i class="bi bi-trophy-fill text-warning me-2"></i>Meilleurs Donateurs</h5>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Rang</th>
                    <th>Donateur</th>
                    <th>Badge</th>
                    <th class="text-end">Montant total donné</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($meilleursDonateurs)): ?>
                    <tr><td colspan="4" class="text-center text-muted">Aucun don enregistré.</td></tr>
                <?php else: ?>
                    <?php foreach ($meilleursDonateurs as $idx => $top): ?>
                        <?php
                        $total = (float) $top['total_montant'];
                        $badge = $donCtrl->getBadgeDonateur($total);
                        ?>
                        <tr>
                            <td>#<?= $idx + 1 ?></td>
                            <td class="fw-semibold"><?= htmlspecialchars($top['nom_donateur']) ?></td>
                            <td>
                                <span class="badge <?= $badge['badge_class'] ?>">
                                    <?= htmlspecialchars($badge['label']) ?>
                                </span>
                            </td>
                            <td class="text-end fw-bold text-success"><?= htmlspecialchars(number_format($total, 2)) ?> TND</td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-light shadow-sm p-4">
            <h5 class="mb-3"><?= $donToEdit ? 'Modifier le don' : 'Enregistrer un don' ?></h5>
            <form id="donForm" method="POST" action="">
                <input type="hidden" name="id_don" value="<?= htmlspecialchars($donToEdit['id_don'] ?? '') ?>">

                <div class="mb-3">
                    <label for="id_donateur" class="form-label">Donateur</label>
                    <select class="form-select" id="id_donateur" name="id_donateur" required>
                        <option value="">-- Choisir un donateur --</option>
                        <?php
                        $selectedDonateur = $donToEdit['id_donateur'] ?? ($_POST['id_donateur'] ?? '');
                        foreach ($donateurs as $dn):
                        ?>
                            <option value="<?= $dn['id_donateur'] ?>" <?= ((string)$selectedDonateur === (string)$dn['id_donateur']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($dn['nom']) ?> (<?= htmlspecialchars($dn['email']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="montant" class="form-label">Montant (TND)</label>
                    <input type="number" step="0.01" min="0.01" class="form-control" id="montant" name="montant" value="<?= htmlspecialchars($donToEdit['montant'] ?? ($_POST['montant'] ?? '')) ?>" required>
                </div>

                <div class="mb-3">
                    <label for="type_don" class="form-label">Type de don</label>
                    <?php $selectedType = $donToEdit['type_don'] ?? ($_POST['type_don'] ?? 'Financier'); ?>
                    <select class="form-select" id="type_don" name="type_don" required>
                        <option value="Financier" <?= $selectedType === 'Financier' ? 'selected' : '' ?>>Financier</option>
                        <option value="Matériel" <?= $selectedType === 'Matériel' ? 'selected' : '' ?>>Matériel</option>
                        <option value="Nature" <?= $selectedType === 'Nature' ? 'selected' : '' ?>>Nature</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="date_don" class="form-label">Date du don</label>
                    <input type="date" class="form-control" id="date_don" name="date_don" value="<?= htmlspecialchars($donToEdit['date_don'] ?? ($_POST['date_don'] ?? date('Y-m-d'))) ?>" required>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-success w-100">
                        <i class="bi bi-save me-1"></i> <?= $donToEdit ? 'Mettre à jour' : 'Enregistrer' ?>
                    </button>
                    <?php if ($donToEdit): ?>
                        <a href="liste_dons.php" class="btn btn-outline-secondary">Annuler</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-light shadow-sm p-4">
            <h5 class="mb-3">Liste des dons reçus</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Donateur</th>
                            <th>Montant</th>
                            <th>Type</th>
                            <th>Date</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($dons)): ?>
                            <tr><td colspan="6" class="text-center text-muted">Aucun don enregistré.</td></tr>
                        <?php else: ?>
                            <?php foreach ($dons as $d): ?>
                                <tr>
                                    <td>#<?= htmlspecialchars($d['id_don']) ?></td>
                                    <td>
                                        <div class="fw-semibold"><?= htmlspecialchars($d['nom_donateur']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($d['email_donateur']) ?></small>
                                    </td>
                                    <td><span class="badge bg-success-subtle text-success fs-6"><?= htmlspecialchars(number_format((float)$d['montant'], 2)) ?> TND</span></td>
                                    <td><?= htmlspecialchars($d['type_don']) ?></td>
                                    <td><?= htmlspecialchars($d['date_don']) ?></td>
                                    <td class="text-end">
                                        <a href="liste_dons.php?edit=<?= $d['id_don'] ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="liste_dons.php?delete=<?= $d['id_don'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Supprimer ce don ?');">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('donForm').addEventListener('submit', function(e) {
    const donateur = document.getElementById('id_donateur').value;
    const montant = parseFloat(document.getElementById('montant').value);
    const dateDon = document.getElementById('date_don').value;
    const typeDon = document.getElementById('type_don').value;
    const jsErrors = document.getElementById('js-errors');
    let messages = [];

    if (!donateur) messages.push("Veuillez choisir un donateur.");
    if (isNaN(montant) || montant <= 0) messages.push("Le montant doit être supérieur à 0.");
    if (!typeDon) messages.push("Veuillez choisir un type de don.");
    if (!dateDon) messages.push("Veuillez saisir la date du don.");

    if (messages.length > 0) {
        e.preventDefault();
        jsErrors.style.display = 'block';
        jsErrors.innerHTML = '<ul class="mb-0">' + messages.map(m => '<li>' + m + '</li>').join('') + '</ul>';
    } else {
        jsErrors.style.display = 'none';
    }
});
</script> 

<?php require_once __DIR__ . '/layout/footer.php'; ?>