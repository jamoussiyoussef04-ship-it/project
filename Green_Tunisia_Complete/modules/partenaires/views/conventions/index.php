<?php
$pageTitle = 'Nos conventions';
$activePage = 'conventions';
require __DIR__ . '/../layout/front_header.php';
?>
<section class="front-hero mb-5">
    <span class="front-eyebrow">NOS ENGAGEMENTS</span>
    <h1>Conventions de partenariat</h1>
    <p>Parcourez les engagements et les projets menés avec nos partenaires.</p>
    <a class="btn btn-success" href="index.php?page=partenaires">Découvrir les partenaires <i class="bi bi-arrow-right ms-1"></i></a>
</section>
<div class="row g-3">
    <?php foreach ($conventions as $convention): ?>
    <div class="col-12">
        <article class="card convention-card">
            <div class="card-body p-4">
                <div class="d-flex flex-column flex-md-row justify-content-between gap-3">
                    <div>
                        <span class="badge rounded-pill bg-success-subtle text-success-emphasis mb-2"><?= e($convention['partenaire_nom']) ?></span>
                        <h2 class="h5 mb-2"><?= e($convention['description'] ?: 'Convention de partenariat') ?></h2>
                        <p class="text-muted mb-0">
                            <i class="bi bi-calendar3 me-2"></i>
                            Du <?= e(date('d/m/Y', strtotime($convention['date_debut']))) ?>
                            <?php if ($convention['date_fin']): ?>
                                au <?= e(date('d/m/Y', strtotime($convention['date_fin']))) ?>
                            <?php else: ?>
                                · Sans date de fin définie
                            <?php endif; ?>
                        </p>
                    </div>
                    <i class="bi bi-file-earmark-text convention-icon"></i>
                </div>
            </div>
        </article>
    </div>
    <?php endforeach; ?>
    <?php if (!$conventions): ?>
        <div class="col-12"><div class="front-empty"><i class="bi bi-file-earmark-text"></i><h3 class="h5">Aucune convention publiée</h3><p class="text-muted mb-0">Les conventions de nos partenaires seront affichées ici.</p></div></div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../layout/front_footer.php'; ?>
