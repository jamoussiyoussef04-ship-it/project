<?php
// Formulaire commun : ajout ($participation = null) ou modification d'une participation
$estModification = $participation !== null;
$urlAction = $estModification
    ? url('participation', 'editer', ['id' => $participation['id_participation']])
    : url('participation', 'ajouter');
?>
<div class="row justify-content-center">
  <div class="col-md-8 col-lg-6">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h1 class="h4 fw-bold mb-0"><?= $estModification ? 'Modifier la participation' : 'Ajouter une participation' ?></h1>
        <a class="btn btn-outline-secondary btn-sm" href="<?= url('participation', 'historique') ?>">
          <i class="bi bi-arrow-left me-1"></i> Retour à l'historique
        </a>
      </div>
      <div class="card-body p-4">
        <?php if ($erreur): ?>
          <div class="alert alert-danger"><?= e($erreur) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= $urlAction ?>" novalidate data-validation="participation">
          <div class="mb-3">
            <label for="id_benevole" class="form-label fw-medium">Bénévole</label>
            <?php if ($estModification): ?>
              <!-- Le benevole d'une participation ne change pas : seule la campagne est modifiable -->
              <input id="id_benevole" type="text" class="form-control" value="<?= e($participation['nom'] . ' ' . $participation['prenom']) ?>" disabled>
            <?php else: ?>
              <select id="id_benevole" name="id_benevole" class="form-select">
                <option value="">-- Choisir un bénévole --</option>
                <?php foreach ($benevoles as $b): ?>
                  <option value="<?= (int) $b['id_benevole'] ?>" <?= $old['id_benevole'] === (int) $b['id_benevole'] ? 'selected' : '' ?>>
                    <?= e($b['nom'] . ' ' . $b['prenom'] . ' (' . $b['email'] . ')') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            <?php endif; ?>
          </div>

          <div class="mb-3">
            <label for="id_campagne" class="form-label fw-medium">Campagne (à venir)</label>
            <select id="id_campagne" name="id_campagne" class="form-select">
              <option value="">-- Choisir une campagne --</option>
              <?php foreach ($campagnes as $c): ?>
                <option value="<?= (int) $c['id_campagne'] ?>" <?= $old['id_campagne'] === (int) $c['id_campagne'] ? 'selected' : '' ?>>
                  <?= e($c['titre'] . ' - ' . $c['lieu'] . ' - ' . dateFr($c['date'])) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="d-flex gap-2 mt-3">
            <button class="btn btn-success px-4 fw-semibold" type="submit">
              <i class="bi bi-check2-circle me-1"></i> <?= $estModification ? 'Enregistrer les modifications' : 'Ajouter la participation' ?>
            </button>
            <a class="btn btn-light border" href="<?= url('participation', 'historique') ?>">Annuler</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
