<?php
require_once __DIR__ . '/../../../../nav.php';
require_once __DIR__ . '/../../controller/DonateurController.php';

$controller = new DonateurController();
$errors = [];
$successMessage = "";
$donateurToEdit = null;

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    if ($controller->supprimerDonateur((int) $_GET['delete'])) {
        header("Location: gestion_donateurs.php?msg=deleted");
        exit;
    } else {
        $errors[] = "Erreur lors de la suppression du donateur.";
    }
}

if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $donateurToEdit = $controller->getDonateurById((int) $_GET['edit']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $id = !empty($_POST['id_donateur']) ? (int) $_POST['id_donateur'] : null;

    $errors = $controller->validerDonnees($nom, $email, $telephone);

    if (empty($errors)) {
        $donateur = new Donateur($id, $nom, $email, $telephone);

        if ($id !== null) {
            if ($controller->modifierDonateur($donateur, $id)) {
                header("Location: gestion_donateurs.php?msg=updated");
                exit;
            } else {
                $errors[] = "Erreur lors de la modification.";
            }
        } else {
            if ($controller->ajouterDonateur($donateur) > 0) {
                header("Location: gestion_donateurs.php?msg=added");
                exit;
            } else {
                $errors[] = "Erreur lors de l'ajout.";
            }
        }
    }
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'added') $successMessage = "Donateur ajouté avec succès.";
    if ($_GET['msg'] === 'updated') $successMessage = "Donateur modifié avec succès.";
    if ($_GET['msg'] === 'deleted') $successMessage = "Donateur supprimé avec succès.";
}

$donateurs = $controller->afficherDonateurs();

$pageTitle = "Gestion des Donateurs";
$pageSubtitle = "Consulter et gérer la liste des donateurs de l'association.";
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

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-light shadow-sm p-4">
            <h5 class="mb-3"><?= $donateurToEdit ? 'Modifier le donateur' : 'Nouveau donateur' ?></h5>
            <form id="donateurForm" method="POST" action="">
                <input type="hidden" name="id_donateur" value="<?= htmlspecialchars($donateurToEdit['id_donateur'] ?? '') ?>">

                <div class="mb-3">
                    <label for="nom" class="form-label">Nom complet</label>
                    <input type="text" class="form-control" id="nom" name="nom" value="<?= htmlspecialchars($donateurToEdit['nom'] ?? ($_POST['nom'] ?? '')) ?>" required>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($donateurToEdit['email'] ?? ($_POST['email'] ?? '')) ?>" required>
                </div>

                <div class="mb-3">
                    <label for="telephone" class="form-label">Téléphone (8 chiffres)</label>
                    <input type="text" class="form-control" id="telephone" name="telephone" value="<?= htmlspecialchars($donateurToEdit['telephone'] ?? ($_POST['telephone'] ?? '')) ?>" required>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-success w-100">
                        <i class="bi bi-save me-1"></i> <?= $donateurToEdit ? 'Mettre à jour' : 'Ajouter' ?>
                    </button>
                    <?php if ($donateurToEdit): ?>
                        <a href="gestion_donateurs.php" class="btn btn-outline-secondary">Annuler</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-light shadow-sm p-4">
            <h5 class="mb-3">Liste des donateurs</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Email</th>
                            <th>Téléphone</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($donateurs)): ?>
                            <tr><td colspan="5" class="text-center text-muted">Aucun donateur enregistré.</td></tr>
                        <?php else: ?>
                            <?php foreach ($donateurs as $dn): ?>
                                <tr>
                                    <td>#<?= htmlspecialchars($dn['id_donateur']) ?></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($dn['nom']) ?></td>
                                    <td><?= htmlspecialchars($dn['email']) ?></td>
                                    <td><?= htmlspecialchars($dn['telephone']) ?></td>
                                    <td class="text-end">
                                        <a href="gestion_donateurs.php?edit=<?= $dn['id_donateur'] ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="gestion_donateurs.php?delete=<?= $dn['id_donateur'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Supprimer ce donateur et ses dons associés ?');">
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
document.getElementById('donateurForm').addEventListener('submit', function(e) {
    const nom = document.getElementById('nom').value.trim();
    const email = document.getElementById('email').value.trim();
    const tel = document.getElementById('telephone').value.trim();
    const jsErrors = document.getElementById('js-errors');
    let messages = [];

    if (nom.length < 2) messages.push("Le nom doit contenir au moins 2 caractères.");
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) messages.push("L'email n'est pas valide.");
    if (!/^[0-9]{8}$/.test(tel)) messages.push("Le téléphone doit contenir exactement 8 chiffres.");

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