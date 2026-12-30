<?php
require_once __DIR__ . '/../../../../nav.php';
require_once __DIR__ . '/../../controller/DonateurController.php';
require_once __DIR__ . '/../../controller/DonController.php';

$donateurCtrl = new DonateurController();
$donCtrl = new DonController();

$errors = [];
$successMessage = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $montant = $_POST['montant'] ?? 0;
    $type_don = trim($_POST['type_don'] ?? '');
    $date_don = date('Y-m-d');

    $errorsDonateur = $donateurCtrl->validerDonnees($nom, $email, $telephone);
    $errorsDon = $donCtrl->validerDonnees($montant, $date_don, $type_don, 1);
    $errors = array_merge($errorsDonateur, $errorsDon);

    if (empty($errors)) {
        $existingDonateur = $donateurCtrl->getDonateurByEmail($email);

        if ($existingDonateur) {
            $id_donateur = (int) $existingDonateur['id_donateur'];
        } else {
            $newDonateur = new Donateur(null, $nom, $email, $telephone);
            $id_donateur = $donateurCtrl->ajouterDonateur($newDonateur);
        }

        if ($id_donateur > 0) {
            $don = new Don(null, (float) $montant, $date_don, $type_don, $id_donateur);
            if ($donCtrl->ajouterDon($don)) {
                $successMessage = "Merci " . htmlspecialchars($nom) . " ! Votre don de " .
                    htmlspecialchars(number_format((float)$montant, 2)) . " TND a bien été enregistré.";
                $_POST = [];
            } else {
                $errors[] = "Une erreur est survenue lors de l'enregistrement de votre don.";
            }
        } else {
            $errors[] = "Impossible d'enregistrer les informations du donateur.";
        }
    }
}

$meilleursDonateurs = $donCtrl->getMeilleursDonateurs(5);
$active = 'don';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faire un Don - Green Tunisia Association</title>
    <link rel="stylesheet" href="../assets/libs/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/libs/bootstrap-icons/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/custom.css">
</head>
<body>
    <?php require_once __DIR__ . '/_navbar.php'; ?>

    <div class="container my-4" style="max-width: 820px;">
        <h1 class="mb-3">Soutenir Green Tunisia Association</h1>

        <div class="alert alert-success">
            <h2 class="h5">Pourquoi faire un don ?</h2>
            <p class="mb-0">
                Vos contributions (financières, matérielles ou en nature) financent directement nos campagnes écologiques,
                la protection de l'environnement et les actions de nos bénévoles sur le terrain.
            </p>
        </div>

        <div class="card border-light shadow-sm p-4 mb-4">
            <h2 class="h5 mb-3">Meilleurs Donateurs</h2>
            <?php if (empty($meilleursDonateurs)): ?>
                <p class="text-muted mb-0">Aucun don enregistré pour le moment. Soyez le premier donateur !</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Rang</th>
                                <th>Nom du donateur</th>
                                <th>Badge</th>
                                <th class="text-end">Montant total donné</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($meilleursDonateurs as $index => $top): ?>
                                <?php
                                $total = (float) $top['total_montant'];
                                $badge = $donCtrl->getBadgeDonateur($total);
                                ?>
                                <tr>
                                    <td>#<?= $index + 1 ?></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($top['nom_donateur']) ?></td>
                                    <td>
                                        <span class="badge <?= $badge['badge_class'] ?>">
                                            <?= htmlspecialchars($badge['label']) ?>
                                        </span>
                                    </td>
                                    <td class="text-end fw-bold text-success">
                                        <?= htmlspecialchars(number_format($total, 2)) ?> TND
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($successMessage)): ?>
            <div class="alert alert-success"><?= $successMessage ?></div>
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

        <div class="card border-light shadow-sm p-4">
            <form id="frontDonForm" method="POST" action="" class="d-flex flex-column gap-3">
                <h3 class="h5 mb-0">Vos coordonnées</h3>

                <div>
                    <label for="nom" class="form-label">Nom complet :</label>
                    <input type="text" class="form-control" id="nom" name="nom" value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>" required>
                </div>

                <div>
                    <label for="email" class="form-label">Adresse email :</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>

                <div>
                    <label for="telephone" class="form-label">Téléphone (8 chiffres) :</label>
                    <input type="text" class="form-control" id="telephone" name="telephone" value="<?= htmlspecialchars($_POST['telephone'] ?? '') ?>" required>
                </div>

                <h3 class="h5 mb-0 mt-2">Détails du don</h3>

                <div>
                    <label for="type_don" class="form-label">Type de don :</label>
                    <?php $selectedType = $_POST['type_don'] ?? 'Financier'; ?>
                    <select class="form-select" id="type_don" name="type_don" required>
                        <option value="Financier" <?= $selectedType === 'Financier' ? 'selected' : '' ?>>Financier</option>
                        <option value="Matériel" <?= $selectedType === 'Matériel' ? 'selected' : '' ?>>Matériel</option>
                        <option value="Nature" <?= $selectedType === 'Nature' ? 'selected' : '' ?>>Nature</option>
                    </select>
                </div>

                <div>
                    <label for="montant" class="form-label">Montant (TND) :</label>
                    <input type="number" step="0.01" min="0.01" class="form-control" id="montant" name="montant" value="<?= htmlspecialchars($_POST['montant'] ?? '') ?>" required>
                </div>

                <button type="submit" class="btn btn-success">Valider mon don</button>
            </form>
        </div>
    </div>

    <script>
        document.getElementById('frontDonForm').addEventListener('submit', function(e) {
            const nom = document.getElementById('nom').value.trim();
            const email = document.getElementById('email').value.trim();
            const tel = document.getElementById('telephone').value.trim();
            const typeDon = document.getElementById('type_don').value;
            const montant = parseFloat(document.getElementById('montant').value);
            const jsErrors = document.getElementById('js-errors');
            let messages = [];

            if (nom.length < 2) {
                messages.push("Veuillez saisir votre nom complet (au moins 2 caractères).");
            }
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                messages.push("Veuillez saisir une adresse email valide.");
            }
            if (!/^[0-9]{8}$/.test(tel)) {
                messages.push("Le numéro de téléphone doit contenir exactement 8 chiffres.");
            }
            if (!typeDon) {
                messages.push("Veuillez choisir un type de don.");
            }
            if (isNaN(montant) || montant <= 0) {
                messages.push("Le montant du don doit être supérieur à 0.");
            }

            if (messages.length > 0) {
                e.preventDefault();
                jsErrors.style.display = 'block';
                jsErrors.innerHTML = '<ul>' + messages.map(m => '<li>' + m + '</li>').join('') + '</ul>';
            } else {
                jsErrors.style.display = 'none';
            }
        });
    </script>
    <script src="../assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>