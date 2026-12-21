<?php
// Boutique : toutes les créations ou une catégorie.
$category = $page['category'] ?? null;
try {
    $products = $category ? products_in_category($category) : listed_products();
} catch (Throwable) {
    $products = [];
}
require ROOT_DIR . '/templates/partials/page-header.php';
?>
<section class="section">
    <div class="container">
        <h1><?= e($page['h1']) ?></h1>
        <p><?= e($page['intro'] ?? 'Décors de wargame, figurines, tours à dés, jeux et accessoires : des créations imprimées en 3D et finies à la main près d’Angoulême.') ?></p>
        <ul class="shop-cats" aria-label="Catégories de la boutique">
            <li><a href="/shop/"<?= $category ? '' : ' aria-current="page"' ?>>Toutes</a></li>
<?php foreach (PRODUCT_CATEGORIES as $cat_slug => [$cat_label]): if (!products_in_category($cat_slug)) continue; ?>
            <li><a href="<?= e(category_path($cat_slug)) ?>"<?= $category === $cat_slug ? ' aria-current="page"' : '' ?>><?= e($cat_label) ?></a></li>
<?php endforeach; ?>
        </ul>
        <div class="shop-note">
<?php if (panier_visible()): ?>
            <p><strong>Comment commander ?</strong> Ajoutez vos créations au panier, choisissez la livraison (Chronopost en point relais ou à domicile, ou retrait gratuit à l’atelier) et payez en ligne en toute sécurité. Tout est fabriqué à la commande. Une idée sur mesure ? <a href="/contactez-nous/">Demandez un devis gratuit</a>.</p>
<?php else: ?>
            <p><strong>Comment commander ?</strong> Choisissez une création puis cliquez sur « Commander » : vous recevrez une confirmation par e-mail avec le délai et les frais de livraison. Une idée sur mesure ? <a href="/contactez-nous/">Demandez un devis gratuit</a>.</p>
<?php endif; ?>
        </div>
<?php if (!$products): ?>
        <p>Aucune création dans cette catégorie pour le moment.</p>
<?php else: ?>
        <ul class="product-grid">
<?php foreach ($products as $product): ?>
            <li><?php require ROOT_DIR . '/templates/partials/product-card.php'; ?></li>
<?php endforeach; ?>
        </ul>
<?php endif; ?>
    </div>
</section>
