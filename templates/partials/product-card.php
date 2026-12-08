<?php /** @var array $product */ ?>
<a class="product-card" href="/produit/<?= e($product['slug']) ?>/">
    <img src="<?= e(asset($product['image'])) ?>" alt="" width="300" height="300" loading="lazy" decoding="async">
    <span class="product-card-body">
        <h3><?= e($product['name']) ?></h3>
<?php if ($product['creator'] !== '' && $product['creator'] !== 'FiGiKO'): ?>
        <span class="creator">Modèle : <?= e(preg_replace('/^logo\s+/i', '', $product['creator'])) ?></span>
<?php endif; ?>
        <span class="price"><?php if ($product['regular_price']): ?><del><?= e(price_fr($product['regular_price'])) ?></del> <?php endif; ?><?= e(price_fr($product['price'])) ?></span>
<?php if ($product['stock'] !== 'instock'): ?>
        <span class="stock stock-<?= e($product['stock']) ?>"><?= e(STOCK_LABELS[$product['stock']]) ?></span>
<?php endif; ?>
    </span>
</a>
