<?php
$pageTitle = 'Nos partenaires';
$activePage = 'partenaires';
require __DIR__ . '/../layout/front_header.php';
?>
<section class="front-hero mb-5">
    <span class="front-eyebrow">GREEN TUNISIA</span>
    <h1>Nos partenaires</h1>
    <p>Découvrez les organisations qui s’engagent à nos côtés pour un avenir plus durable.</p>
    <a class="btn btn-success" href="index.php?page=conventions">Découvrir nos conventions <i class="bi bi-arrow-right ms-1"></i></a>
</section>
<div class="d-flex justify-content-between align-items-end mb-3">
    <div><h2 class="h4 mb-1">Ils agissent avec nous</h2><p class="text-muted mb-0"><?= count($partenaires) ?> partenaire<?= count($partenaires) > 1 ? 's' : '' ?></p></div>
</div>
<div class="row g-4">
    <?php foreach ($partenaires as $partenaire): ?>
    <div class="col-md-6 col-xl-4">
        <article class="card partner-card h-100">
            <div class="card-body p-4">
                <div class="partner-icon mb-3"><i class="bi bi-buildings"></i></div>
                <h3 class="h5"><?= e($partenaire['nom']) ?></h3>
                <p class="text-muted small mb-3"><?= (int) $partenaire['convention_count'] ?> convention<?= (int) $partenaire['convention_count'] === 1 ? '' : 's' ?></p>
                <?php if (!empty($partenaire['email'])): ?>
                    <a class="partner-contact" href="mailto:<?= e($partenaire['email']) ?>"><i class="bi bi-envelope me-2"></i><?= e($partenaire['email']) ?></a>
                <?php endif; ?>
                <?php if (!empty($partenaire['telephone'])): ?>
                    <a class="partner-contact" href="tel:<?= e($partenaire['telephone']) ?>"><i class="bi bi-telephone me-2"></i><?= e($partenaire['telephone']) ?></a>
                <?php endif; ?>
            </div>
        </article>
    </div>
    <?php endforeach; ?>
    <?php if (!$partenaires): ?>
        <div class="col-12"><div class="front-empty"><i class="bi bi-people"></i><h3 class="h5">Les partenaires arrivent bientôt</h3><p class="text-muted mb-0">Aucun partenaire n’est actuellement enregistré.</p></div></div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../layout/front_footer.php'; ?>
