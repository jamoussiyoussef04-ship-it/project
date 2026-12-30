<?php
require_once __DIR__ . '/../../../nav.php';
// Front Office : détail d'un article (?id=ID).
require_once __DIR__ . '/admin/helpers.php';
require_once __DIR__ . '/controllers/ArticleController.php';
require_once __DIR__ . '/models/Interaction.php';

$ac      = new ArticleController();
$id      = isset($_GET['id']) && ctype_digit((string) $_GET['id']) ? (int) $_GET['id'] : 0;
$article = $id > 0 ? $ac->show($id) : null;
if ($article === null) {
    http_response_code(404);
}
$title    = $article['titre'] ?? 'Article introuvable';
$visiteur = visitor_id();
$errors   = [];
$auteur   = '';
$texte    = '';

if ($article !== null) {
    $im = new Interaction();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrf_check()) {
            $errors[] = 'Session expirée, réessayez.';
        } elseif (($_POST['action'] ?? '') === 'noter') {
            $note = (int) ($_POST['note'] ?? 0);
            if ($note >= 1 && $note <= 5) {
                $im->noter($id, $visiteur, $note);
                flash('success', 'Merci pour votre avis !');
                redirect('details.php?id=' . $id);
            }
            $errors[] = 'Choisissez une note de 1 à 5.';
        } elseif (($_POST['action'] ?? '') === 'commenter') {
            $auteur = trim((string) ($_POST['auteur'] ?? ''));
            $texte  = trim((string) ($_POST['contenu'] ?? ''));
            if (!empty($_POST['site_web'])) {          // champ piège anti-robots
                redirect('details.php?id=' . $id);
            }
            if (mb_strlen($auteur) < 2 || mb_strlen($auteur) > 60) {
                $errors[] = 'Le nom doit contenir entre 2 et 60 caractères.';
            }
            if (mb_strlen($texte) < 3 || mb_strlen($texte) > 1000) {
                $errors[] = 'Le commentaire doit contenir entre 3 et 1000 caractères.';
            }
            if (!$errors) {
                $im->commenter($id, $auteur, $texte);
                flash('success', 'Commentaire publié.');
                redirect('details.php?id=' . $id);
            }
        }
    } elseif (empty($_SESSION['vus'][$id])) {          // une vue par session
        (new Article())->addVue($id);
        $_SESSION['vus'][$id] = true;
        $article['vues']++;
    }

    $resume       = $im->resume($id);
    $maNote       = $im->maNote($id, $visiteur);
    $commentaires = $im->commentaires($id);
    $similaires   = array_slice(array_filter(
        (new Article())->getByCategorie((int) $article['id_categorie']),
        fn($a) => (int) $a['id_article'] !== $id
    ), 0, 3);
}

require __DIR__ . '/front/_header.php';
?>
<?php if ($article === null): ?>
    <h1>Article introuvable</h1>
    <p><a href="index.php">← Retour aux articles</a></p>
<?php else: ?>
    <p><a href="index.php">← Retour aux articles</a></p>
    <article class="card">
        <?php $img = image_url($article['image'], 'public/images/'); ?>
        <?php if ($img): ?><img class="cover" src="<?= e($img) ?>" alt="<?= e($article['titre']) ?>"><?php endif; ?>
        <span class="tag"><?= e($article['nom_categorie']) ?></span>
        <h1><?= e($article['titre']) ?></h1>
        <p class="muted">Publié le <?= e(fdate($article['date_publication'])) ?>
            · ⏱ <?= reading_time($article['contenu']) ?> min de lecture · 👁 <?= (int) $article['vues'] ?> vues</p>
        <div class="article-content"><?= nl2br(e($article['contenu'])) ?></div>
    </article>

    <?php foreach (get_flash() as $m): ?>
        <div class="alert alert-<?= e($m['type']) ?>"><?= e($m['msg']) ?></div>
    <?php endforeach; ?>
    <?php if ($errors): ?>
        <div class="alert alert-danger"><?= e(implode(' ', $errors)) ?></div>
    <?php endif; ?>

    <section class="card">
        <h2>Votre avis</h2>
        <p><?= stars((float) $resume['moyenne']) ?>
            <strong><?= number_format((float) $resume['moyenne'], 1) ?>/5</strong>
            <span class="muted">(<?= (int) $resume['total'] ?> avis)</span></p>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="noter">
            <div class="rating">
                <?php for ($n = 5; $n >= 1; $n--): ?>
                    <input type="radio" name="note" id="n<?= $n ?>" value="<?= $n ?>" required <?= $maNote === $n ? 'checked' : '' ?>>
                    <label for="n<?= $n ?>" title="<?= $n ?>/5">★</label>
                <?php endfor; ?>
            </div>
            <button class="btn btn-small"><?= $maNote ? 'Modifier ma note' : 'Envoyer' ?></button>
        </form>
    </section>

    <section class="card">
        <h2>💬 Commentaires (<?= count($commentaires) ?>)</h2>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="commenter">
            <input type="text" name="site_web" class="trap" tabindex="-1" autocomplete="off">
            <div class="field"><label for="auteur">Nom</label>
                <input type="text" id="auteur" name="auteur" minlength="2" maxlength="60" required value="<?= e($auteur) ?>"></div>
            <div class="field"><label for="contenu">Commentaire</label>
                <textarea id="contenu" name="contenu" rows="3" minlength="3" maxlength="1000" required
                    oninput="document.getElementById('compteur').textContent = this.value.length"><?= e($texte) ?></textarea>
                <small class="muted"><span id="compteur"><?= mb_strlen($texte) ?></span>/1000</small></div>
            <button class="btn">Publier</button>
        </form>
        <?php if (!$commentaires): ?><p class="muted">Soyez le premier à commenter.</p><?php endif; ?>
        <?php foreach ($commentaires as $m): ?>
            <div class="comment">
                <strong><?= e($m['auteur']) ?></strong>
                <small class="muted"><?= e(date('d/m/Y H:i', strtotime($m['date_commentaire']))) ?></small>
                <p><?= nl2br(e($m['contenu'])) ?></p>
            </div>
        <?php endforeach; ?>
    </section>

    <?php if ($similaires): ?>
        <section class="card">
            <h2>🌱 Articles similaires</h2>
            <?php foreach ($similaires as $s): ?>
                <p><a href="details.php?id=<?= (int) $s['id_article'] ?>"><?= e($s['titre']) ?></a></p>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/front/_footer.php'; ?>
