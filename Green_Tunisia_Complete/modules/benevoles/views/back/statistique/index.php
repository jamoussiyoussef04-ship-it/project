<div class="mb-4">
  <h1 class="h4 fw-bold mb-0">Statistiques</h1>
  <p class="text-muted small mb-0">Chiffres calculés à partir de la base de données</p>
</div>

<!-- Cartes des chiffres cles -->
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="bg-success-subtle text-success rounded-circle d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
          <i class="bi bi-people fs-4"></i>
        </div>
        <div>
          <div class="text-muted small">Total des bénévoles</div>
          <div class="h3 fw-bold mb-0"><?= (int) $nbBenevoles ?></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
          <i class="bi bi-calendar-check fs-4"></i>
        </div>
        <div>
          <div class="text-muted small">Total des participations</div>
          <div class="h3 fw-bold mb-0"><?= (int) $nbParticipations ?></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="bg-warning-subtle text-warning rounded-circle d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
          <i class="bi bi-person-check fs-4"></i>
        </div>
        <div>
          <div class="text-muted small">Bénévoles actifs</div>
          <div class="h3 fw-bold mb-0"><?= (int) $nbActifs ?></div>
          <div class="text-muted small">Inscrits à au moins une campagne</div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Graphique Chart.js -->
<div class="card border-0 shadow-sm">
  <div class="card-header bg-white border-bottom py-3">
    <h2 class="h5 fw-bold mb-0">Participations par campagne</h2>
  </div>
  <div class="card-body">
    <?php if (!$titres): ?>
      <div class="p-4 text-center text-muted">Aucune campagne enregistrée.</div>
    <?php else: ?>
      <!-- Les donnees PHP sont transmises au JavaScript en JSON dans des attributs data- -->
      <canvas id="graphiqueParticipations" height="110"
              data-titres="<?= e(json_encode($titres)) ?>"
              data-valeurs="<?= e(json_encode($valeurs)) ?>"></canvas>
    <?php endif; ?>
  </div>
</div>

<script src="assets/libs/chartjs/chart.umd.min.js"></script>
<script src="assets/js/statistiques.js"></script>
