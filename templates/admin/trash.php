<div class="page-head">
    <h1>Corbeille</h1>
    <a class="link-button" href="/admin/">← Tous les articles</a>
</div>
<?php if (!$posts): ?>
<p class="card">La corbeille est vide.</p>
<?php else: ?>
<p class="hint">Les articles de la corbeille ne sont plus visibles sur le site. Restaurés, ils retrouvent leur statut d’avant (publié ou brouillon).</p>
<ul class="post-list">
<?php foreach ($posts as $p): ?>
    <li class="card post-row">
        <span class="post-row-img"><?php if ($p['image']): ?><img src="<?= e($p['image']) ?>" alt="" loading="lazy"><?php endif; ?></span>
        <div class="post-row-text">
            <span class="post-row-title"><?= e($p['h1']) ?></span>
            <p class="meta">Mis à la corbeille le <?= e(date_fr(substr($p['deleted_at'], 0, 10))) ?></p>
        </div>
        <div class="post-row-actions">
            <form method="post" action="/admin/articles/<?= (int) $p['id'] ?>/restaurer/">
                <?= admin_csrf_field() ?>
                <button type="submit" class="button button-light">Restaurer</button>
            </form>
            <form method="post" action="/admin/articles/<?= (int) $p['id'] ?>/effacer/" onsubmit="return confirm('Supprimer définitivement cet article ? Cette action est irréversible.');">
                <?= admin_csrf_field() ?>
                <button type="submit" class="link-button danger">Supprimer définitivement</button>
            </form>
        </div>
    </li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
