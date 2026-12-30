<?php
require_once __DIR__ . '/nav.php';
require_once __DIR__ . '/modules/benevoles/config/Database.php';
function h($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
$q = trim((string) ($_GET['q'] ?? ''));
$a = 'modules/articles/articles';
$items = [];
try {
    $db = Database::getConnection();
    $like = '%' . $q . '%';
    foreach ([
        ["SELECT id_article id, titre FROM article WHERE titre LIKE ? OR contenu LIKE ? ORDER BY id_article DESC LIMIT 6", "$a/details.php?id=", 'Article'],
        ["SELECT id_campagne id, titre FROM campagne WHERE titre LIKE ? OR lieu LIKE ? ORDER BY `date` DESC LIMIT 6", 'modules/campagnes/index.php?controller=campagne&action=show&id=', 'Campagne'],
    ] as [$sql, $url, $type]) {
        $s = $db->prepare($sql);
        $s->execute([$like, $like]);
        foreach ($s as $r) $items[] = [$type, $r['titre'], $url . $r['id']];
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
}
$cards = [
    ['campaign', 'Nos campagnes', 'Plantation, nettoyage et sensibilisation.', 'modules/campagnes/index.php'],
    ['donation', 'Faire un don', 'Soutenez les actions pour la nature.', 'modules/dons/view/frontoffice/faire_don.php'],
    ['hero', 'Articles', 'Actualités et conseils écologiques.', "$a/index.php"],
];
?><!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Green Tunisia</title>
<link rel="stylesheet" href="modules/partenaires/public/assets/libs/bootstrap/css/bootstrap.min.css"></head><body>
<section class="gt-hero"><div><h1>Ensemble pour une Tunisie <em>plus verte.</em></h1>
<p>Participez aux campagnes, faites un don et suivez nos actions.</p>
<a class="btn btn-success btn-lg me-2 mb-2" href="modules/campagnes/index.php">Voir les campagnes →</a>
<a class="btn btn-outline-success btn-lg mb-2" href="<?= empty($_SESSION['gt_user']) ? 'register.php">Créer un compte' : 'modules/dons/view/frontoffice/faire_don.php">Faire un don' ?></a></div>
<img src="assets/photos/hero-web.jpg" alt="Paysage de Tunisie"></section>
<main class="gt-wrap">
<form class="gt-search"><input name="q" value="<?= h($q) ?>" placeholder="Rechercher un article ou une campagne…" aria-label="Rechercher"><button class="btn btn-success px-4" type="submit">Rechercher</button></form>
<?php if ($q === ''): ?><div class="gt-grid"><?php foreach ($cards as [$img, $titre, $texte, $url]): ?>
<a class="card" href="<?= h($url) ?>"><img src="assets/photos/<?= $img ?>-web.jpg" alt=""><div><h2 class="h5"><?= h($titre) ?></h2><p class="mb-0"><?= h($texte) ?></p></div></a>
<?php endforeach ?></div><?php endif ?>
<h2 class="h4 mt-4"><?= $q === '' ? 'Dernières publications' : 'Résultats' ?></h2>
<div class="gt-grid"><?php foreach ($items as [$type, $titre, $url]): ?>
<a class="card" href="<?= h($url) ?>"><div><small class="text-success"><?= $type ?></small><h3 class="h5"><?= h($titre) ?></h3></div></a>
<?php endforeach ?></div>
<?php if (!$items): ?><p>Aucun résultat pour le moment.</p><?php endif ?>
</main></body></html>
