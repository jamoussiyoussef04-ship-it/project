<?php
require_once __DIR__ . '/../../../nav.php';
// Front Office : liste des articles avec recherche, filtres et tri.
require_once __DIR__ . '/admin/helpers.php';
require_once __DIR__ . '/models/Article.php';
require_once __DIR__ . '/models/Categorie.php';

$get = fn(string $k): string => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
$f = [
    'q'         => mb_substr($get('q'), 0, 100),
    'categorie' => (int) $get('categorie'),
    'note'      => (int) $get('note'),
    'periode'   => in_array($get('periode'), ['7', '30', '365'], true) ? (int) $get('periode') : 0,
    'tri'       => $get('tri') ?: 'recent',
];
$model      = new Article();
$articles   = $model->search($f);
$categories = (new Categorie())->getAll();
$title      = 'Articles';

// "Coup de cœur" : l'article le mieux noté, affiché seulement sans recherche ni filtre.
$vedette = null;
if (!$_GET) {
    $top = $model->search(['tri' => 'note'] + $f);
    $vedette = ($top && $top[0]['nb_avis'] > 0) ? $top[0] : null;
}

/** Affiche une liste déroulante de filtre. */
$select = function (string $name, array $options, $current): void {
    echo '<select name="' . $name . '" aria-label="' . $name . '">';
    foreach ($options as $v => $label) {
        echo '<option value="' . e($v) . '"' . ((string) $v === (string) $current ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    echo '</select>';
};

require __DIR__ . '/front/_header.php';
?>
<h1>Nos articles</h1>

<form method="get" class="card search-bar">
    <input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="🔍 Rechercher un article..." maxlength="100">
    <?php
    $select('categorie', [0 => 'Toutes les catégories'] + array_column($categories, 'nom', 'id_categorie'), $f['categorie']);
    $select('note', [0 => 'Toutes les notes', 4 => '4 ★ et plus', 3 => '3 ★ et plus', 2 => '2 ★ et plus'], $f['note']);
    $select('periode', [0 => 'Toutes les dates', 7 => '7 derniers jours', 30 => '30 derniers jours', 365 => 'Cette dernière année'], $f['periode']);
    $select('tri', ['recent' => 'Plus récents', 'ancien' => 'Plus anciens', 'note' => 'Mieux notés', 'vues' => 'Plus lus', 'comment' => 'Plus commentés'], $f['tri']);
    ?>
    <button class="btn">Rechercher</button>
    <a class="btn btn-light" href="index.php">Réinitialiser</a>
</form>
<p class="muted"><?= count($articles) ?> article(s) trouvé(s)</p>

<?php if ($vedette): ?>
    <a class="featured" href="details.php?id=<?= (int) $vedette['id_article'] ?>">
        🏆 Coup de cœur des lecteurs : <strong><?= e($vedette['titre']) ?></strong> <?= stars((float) $vedette['moyenne']) ?>
    </a>
<?php endif; ?>

<?php if (!$articles): ?>
    <p class="muted">Aucun article ne correspond à votre recherche.</p>
<?php else: ?>
<div class="grid">
    <?php foreach ($articles as $a): ?>
        <?php $img = image_url($a['image'], 'public/images/'); ?>
        <article class="card article-card">
            <?php if ($img): ?>
                <img src="<?= e($img) ?>" alt="<?= e($a['titre']) ?>">
            <?php else: ?>
                <div class="ph">🌿</div>
            <?php endif; ?>
            <div class="body">
                <span class="tag"><?= e($a['nom_categorie']) ?></span>
                <h3><?= e($a['titre']) ?></h3>
                <div><?= stars((float) $a['moyenne']) ?> <small class="muted">(<?= (int) $a['nb_avis'] ?> avis)</small></div>
                <small class="muted"><?= e(fdate($a['date_publication'])) ?> · ⏱ <?= reading_time($a['contenu']) ?> min</small>
                <p><?= e(excerpt($a['contenu'], 110)) ?></p>
                <small class="muted">👁 <?= (int) $a['vues'] ?> · 💬 <?= (int) $a['nb_commentaires'] ?></small>
                <a class="btn btn-small" href="details.php?id=<?= (int) $a['id_article'] ?>">Lire la suite</a>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/front/_footer.php'; ?>
