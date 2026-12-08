<div class="page-head">
    <h1><?= e($title) ?></h1>
<?php if ($trash): ?>
    <a class="link-button" href="/admin/boutique/">← Toute la boutique</a>
<?php else: ?>
    <a class="button" href="/admin/boutique/nouveau/">+ Nouvelle création</a>
<?php endif; ?>
</div>
<?php if (!$products): ?>
<p class="card"><?= $trash ? 'La corbeille est vide.' : 'Aucune création pour l’instant.' ?></p>
<?php else: ?>
<?php if (!$trash): ?>
<p class="hint">Les créations s’affichent dans la boutique dans cet ordre : utilisez les flèches pour mettre en avant les nouveautés.</p>
<?php endif; ?>
<form method="post" action="/admin/boutique/ordre/">
    <?= admin_csrf_field() ?>
    <ul class="post-list">
<?php foreach ($products as $i => $p): ?>
        <li class="card post-row product-row" id="produit-<?= (int) $p['id'] ?>">
            <a class="post-row-img" href="/admin/boutique/<?= (int) $p['id'] ?>/"><?php if ($p['images']): ?><img src="<?= e($p['images'][0]) ?>" alt="" loading="lazy"><?php endif; ?></a>
            <div class="post-row-text">
                <a class="post-row-title" href="/admin/boutique/<?= (int) $p['id'] ?>/"><?= e($p['name']) ?></a>
                <p class="meta">
                    <span class="badge badge-<?= e($p['status']) ?>"><?= $p['status'] === 'published' ? 'En ligne' : 'Brouillon' ?></span>
                    <?= $p['hidden'] ? '<span class="badge badge-scheduled">Cachée</span>' : '' ?>
                    <strong><?= e(price_fr($p['price'])) ?></strong> · <?= e(STOCK_LABELS[$p['stock']]) ?>
                    <?= $p['categories'] ? ' · ' . e(implode(', ', array_map(fn ($c) => PRODUCT_CATEGORIES[$c][0] ?? $c, $p['categories']))) : '' ?>
                </p>
            </div>
            <div class="post-row-actions">
<?php if ($trash): ?>
                <button type="submit" class="button button-light" formaction="/admin/boutique/<?= (int) $p['id'] ?>/restaurer/">Restaurer</button>
                <button type="submit" class="link-button danger" formaction="/admin/boutique/<?= (int) $p['id'] ?>/effacer/" onclick="return confirm('Supprimer définitivement cette création ?');">Supprimer définitivement</button>
<?php else: ?>
                <button type="submit" name="move" value="up:<?= (int) $p['id'] ?>" class="button button-light" title="Monter"<?= $i === 0 ? ' disabled' : '' ?>>↑</button>
                <button type="submit" name="move" value="down:<?= (int) $p['id'] ?>" class="button button-light" title="Descendre"<?= $i === count($products) - 1 ? ' disabled' : '' ?>>↓</button>
                <a class="button button-light" href="/admin/boutique/<?= (int) $p['id'] ?>/">Modifier</a>
<?php if ($p['status'] === 'published'): ?>
                <a class="button button-light" href="/produit/<?= e($p['slug']) ?>/" target="_blank" rel="noopener">Voir ↗</a>
<?php endif; ?>
<?php endif; ?>
            </div>
        </li>
<?php endforeach; ?>
    </ul>
</form>
<?php endif; ?>
<?php if (!$trash && $trash_count): ?>
<p class="trash-link"><a href="/admin/boutique/corbeille/">🗑 Corbeille (<?= (int) $trash_count ?>)</a></p>
<?php endif; ?>
