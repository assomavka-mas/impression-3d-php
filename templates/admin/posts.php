<div class="page-head">
    <h1>Articles</h1>
    <a class="button" href="/admin/articles/nouveau/">+ Nouvel article</a>
</div>
<?php $today = date('Y-m-d'); if (!$posts): ?>
<p class="card">Aucun article pour l’instant.</p>
<?php else: ?>
<ul class="post-list">
<?php foreach ($posts as $p): ?>
    <li class="card post-row">
        <a class="post-row-img" href="/admin/articles/<?= (int) $p['id'] ?>/"><?php if ($p['image']): ?><img src="<?= e($p['image']) ?>" alt="" loading="lazy"><?php endif; ?></a>
        <div class="post-row-text">
            <a class="post-row-title" href="/admin/articles/<?= (int) $p['id'] ?>/"><?= e($p['h1']) ?></a>
            <p class="meta">
<?php if ($p['status'] === 'published' && $p['published_at'] > $today): ?>
                <span class="badge badge-scheduled">Programmé</span>
<?php else: ?>
                <span class="badge badge-<?= e($p['status']) ?>"><?= $p['status'] === 'published' ? 'Publié' : 'Brouillon' ?></span>
<?php endif; ?>
                <?= e(date_fr($p['published_at'])) ?>
            </p>
        </div>
        <div class="post-row-actions">
            <a class="button button-light" href="/admin/articles/<?= (int) $p['id'] ?>/">Modifier</a>
<?php if ($p['status'] === 'published' && $p['published_at'] <= $today): ?>
            <a class="button button-light" href="/<?= e($p['slug']) ?>/" target="_blank" rel="noopener">Voir ↗</a>
<?php else: ?>
            <a class="button button-light" href="/admin/articles/<?= (int) $p['id'] ?>/apercu/" target="_blank" rel="noopener">Aperçu ↗</a>
<?php endif; ?>
        </div>
    </li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
<?php if ($trash): ?>
<p class="trash-link"><a href="/admin/corbeille/">🗑 Corbeille (<?= (int) $trash ?>)</a></p>
<?php endif; ?>
