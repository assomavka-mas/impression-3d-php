<?php
/** @var array $page */
$product = $page['product'];
$images = $product['images'] ?: [config('og_image')];
require ROOT_DIR . '/templates/partials/page-header.php';
?>
<section class="section">
    <div class="container">
        <div class="product">
            <div class="product-photos">
                <a class="product-main gallery-link" href="<?= e(asset($images[0])) ?>" data-caption="<?= e($product['name']) ?>">
                    <img src="<?= e(asset($images[0])) ?>" alt="<?= e($product['name']) ?>" width="700" height="700" fetchpriority="high">
                </a>
<?php if (count($images) > 1): ?>
                <ul class="product-thumbs" aria-label="Autres photos">
<?php foreach ($images as $i => $src): ?>
                    <li><button type="button" data-src="<?= e(asset($src)) ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>><img src="<?= e(asset($src)) ?>" alt="Photo <?= $i + 1 ?> : <?= e($product['name']) ?>" width="90" height="90" loading="lazy" decoding="async"></button></li>
<?php endforeach; ?>
                </ul>
<?php endif; ?>
            </div>
            <div class="product-info">
                <h1><?= e($product['name']) ?></h1>
                <p class="price"><?php if ($product['regular_price']): ?><del><?= e(price_fr($product['regular_price'])) ?></del> <?php endif; ?><?= e(price_fr($product['price'])) ?></p>
                <p><span class="stock stock-<?= e($product['stock']) ?>"><?= e(STOCK_LABELS[$product['stock']]) ?></span></p>
<?php if ($product['short'] !== ''): ?>
                <div class="product-short"><?= $product['short'] ?></div>
<?php endif; ?>
<?php if (panier_visible() && $product['stock'] !== 'outofstock' && $product['price']): ?>
                <form method="post" action="/panier/" class="product-order">
                    <input type="hidden" name="action" value="ajouter">
                    <input type="hidden" name="slug" value="<?= e($product['slug']) ?>">
                    <label class="qty-field"><span class="visually-hidden">Quantité</span>
                        <input type="number" name="qte" value="1" min="1" max="<?= PANIER_MAX_QTE ?>"></label>
                    <button type="submit" class="btn">Ajouter au panier</button>
                    <a class="btn btn-outline" href="/contactez-nous/?produit=<?= e($product['slug']) ?>">Une question ?</a>
                </form>
                <p class="note">Fabriqué à la commande dans notre atelier. <?= e(delai_fabrication()) ?> Retrait gratuit possible à Garat, près d’Angoulême.</p>
<?php else: ?>
                <div class="product-order">
<?php if ($product['stock'] === 'outofstock'): ?>
                    <a class="btn" href="/contactez-nous/?produit=<?= e($product['slug']) ?>">Me prévenir / commander à nouveau</a>
<?php else: ?>
                    <a class="btn" href="/contactez-nous/?produit=<?= e($product['slug']) ?>">Commander</a>
<?php endif; ?>
                </div>
                <p class="note">Commande par message : vous recevez une confirmation par e-mail avec le délai de fabrication et les frais de livraison avant tout paiement. Retrait possible près d’Angoulême.</p>
<?php endif; ?>
                <ul class="product-meta">
<?php if ($product['categories']): ?>
                    <li><strong>Catégorie :</strong> <?= implode(', ', array_map(fn ($c) => isset(PRODUCT_CATEGORIES[$c]) ? '<a href="' . e(category_path($c)) . '">' . e(PRODUCT_CATEGORIES[$c][0]) . '</a>' : '', $product['categories'])) ?></li>
<?php endif; ?>
<?php if ($product['creator'] !== '' && $product['creator'] !== 'FiGiKO'): ?>
                    <li><strong>Modèle 3D :</strong> <?= e(preg_replace('/^logo\s+/i', '', $product['creator'])) ?></li>
<?php endif; ?>
                </ul>
            </div>
        </div>
<?php if (trim(strip_tags($product['body'])) !== ''): ?>
        <div class="product-body content">
            <h2>Description</h2>
            <?= render_body($product['body'], $product['name']) ?>
        </div>
<?php endif; ?>
    </div>
</section>
