<div class="row justify-content-center">
  <div class="col-md-8 col-lg-6">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h1 class="h5 fw-bold mb-0"><i class="bi bi-pencil-square text-success me-2"></i>Modifier ma participation</h1>
        <a class="btn btn-outline-secondary btn-sm" href="<?= url('participation', 'mesParticipations') ?>">
          <i class="bi bi-arrow-left me-1"></i> Retour
        </a>
      </div>
      <div class="card-body p-4">
        <p class="text-muted mb-4">
          Campagne actuelle : <strong><?= e($participation['titre']) ?></strong>
          (<?= e($participation['lieu']) ?>, le <?= e(dateFr($participation['date_campagne'])) ?>)
        </p>

        <?php if (!$campagnes): ?>
          <div class="alert alert-light border mb-0">Aucune autre campagne à venir n'est disponible pour le moment.</div>
        <?php else: ?>
        <form method="post" action="<?= url('participation', 'modifier', ['id' => $participation['id_participation']]) ?>" novalidate data-validation="participation">
          <div class="mb-3">
            <label for="id_campagne" class="form-label fw-medium">Nouvelle campagne</label>
            <select id="id_campagne" name="id_campagne" class="form-select<?= $erreur ? ' is-invalid' : '' ?>">
              <option value="">-- Choisir une campagne --</option>
              <?php foreach ($campagnes as $c): ?>
                <option value="<?= (int) $c['id_campagne'] ?>" <?= (int) ($_POST['id_campagne'] ?? 0) === (int) $c['id_campagne'] ? 'selected' : '' ?>>
                  <?= e($c['titre'] . ' - ' . $c['lieu'] . ' - ' . dateFr($c['date'])) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <?php if ($erreur): ?>
              <div class="invalid-feedback d-block"><?= e($erreur) ?></div>
            <?php endif; ?>
          </div>
          <div class="d-flex gap-2">
            <button class="btn btn-success px-4 fw-semibold" type="submit">
              <i class="bi bi-check2-circle me-1"></i> Enregistrer
            </button>
            <a class="btn btn-light border" href="<?= url('participation', 'mesParticipations') ?>">Annuler</a>
          </div>
        </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
