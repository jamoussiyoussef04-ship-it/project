<h1>Modération des commentaires</h1>
<section class="card">
<?php if (!$commentaires): ?>
    <p class="muted">Aucun commentaire.</p>
<?php else: ?>
    <table>
        <thead><tr><th>Article</th><th>Auteur</th><th>Commentaire</th><th>Date</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($commentaires as $m): ?>
            <tr>
                <td><?= e($m['titre']) ?></td>
                <td><?= e($m['auteur']) ?></td>
                <td><?= e($m['contenu']) ?></td>
                <td><?= e(fdate($m['date_commentaire'])) ?></td>
                <td>
                    <form method="post" action="<?= e(url('commentaires')) ?>" onsubmit="return confirm('Supprimer ce commentaire ?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $m['id_commentaire'] ?>">
                        <button class="btn btn-small btn-danger">Supprimer</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
</section>
