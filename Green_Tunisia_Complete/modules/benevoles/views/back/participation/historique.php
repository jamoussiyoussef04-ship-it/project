<div class="card border-0 shadow-sm">
  <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
      <h1 class="h4 fw-bold mb-0">Historique des participations</h1>
      <p class="text-muted small mb-0">Jointure participation, bénévole et campagne</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <!-- Export PDF : garde le filtre par benevole s'il est choisi -->
      <a class="btn btn-outline-danger btn-sm px-3 text-nowrap" href="<?= url('participation', 'exporterPdf', $idBenevole ? ['id_benevole' => $idBenevole] : []) ?>">
        <i class="bi bi-file-earmark-pdf me-1"></i> Exporter en PDF
      </a>
      <a class="btn btn-success btn-sm px-3 text-nowrap" href="<?= url('participation', 'ajouter', $idBenevole ? ['id_benevole' => $idBenevole] : []) ?>">
        <i class="bi bi-calendar-plus me-1"></i> Ajouter
      </a>
      <form class="d-flex gap-2" method="get" action="index.php">
        <input type="hidden" name="controller" value="participation">
        <input type="hidden" name="action" value="historique">
        <label for="id_benevole" class="visually-hidden">Bénévole</label>
        <select id="id_benevole" name="id_benevole" class="form-select form-select-sm" style="min-width: 220px;">
          <option value="">Tous les bénévoles</option>
          <?php foreach ($benevoles as $b): ?>
            <option value="<?= (int) $b['id_benevole'] ?>" <?= $idBenevole == $b['id_benevole'] ? 'selected' : '' ?>>
              <?= e($b['nom'] . ' ' . $b['prenom']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <button class="btn btn-outline-success btn-sm px-3 text-nowrap" type="submit">
          <i class="bi bi-funnel me-1"></i> Filtrer
        </button>
      </form>
    </div>
  </div>

  <div class="card-body p-0">
    <?php if (!$participations): ?>
      <div class="p-4 text-center text-muted">Aucune participation enregistrée.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Bénévole</th>
              <th>Campagne</th>
              <th>Lieu</th>
              <th>Date de la campagne</th>
              <th>Date d'inscription</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($participations as $p): ?>
            <tr>
              <td>
                <div class="fw-semibold"><?= e($p['nom'] . ' ' . $p['prenom']) ?></div>
                <div class="text-muted small"><?= e($p['email']) ?></div>
              </td>
              <td><?= e($p['titre']) ?></td>
              <td><?= e($p['lieu']) ?></td>
              <td><?= e(dateFr($p['date_campagne'])) ?></td>
              <td class="text-muted small"><?= e(dateFr($p['date_inscription'])) ?></td>
              <td class="text-end">
                <?php if ($p['date_campagne'] >= $aujourdhui): ?>
                  <div class="d-inline-flex gap-1">
                    <a class="btn btn-outline-primary btn-sm text-nowrap" href="<?= url('participation', 'editer', ['id' => $p['id_participation']]) ?>">
                      <i class="bi bi-pencil"></i> Modifier
                    </a>
                    <form method="post" action="<?= url('participation', 'supprimer') ?>" class="d-inline"
                          onsubmit="return confirm('Supprimer cette participation ?');">
                      <input type="hidden" name="id_participation" value="<?= (int) $p['id_participation'] ?>">
                      <button class="btn btn-outline-danger btn-sm text-nowrap" type="submit">
                        <i class="bi bi-trash"></i> Supprimer
                      </button>
                    </form>
                  </div>
                <?php else: ?>
                  <span class="badge bg-secondary-subtle text-secondary">Terminée</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
