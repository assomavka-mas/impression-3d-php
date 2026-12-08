<?php require ROOT_DIR . '/templates/partials/page-header.php'; ?>

<section class="section">
    <div class="container content">
        <h1><?= e($page['h1']) ?></h1>
        <h2>Pages</h2>
        <ul>
<?php foreach ($GLOBALS['pages'] as $slug => $p): if (($p['template'] ?? '') === 'post' || $slug === 'contactez-nous/merci' || ($slug === 'galerie' && !config('has_gallery'))) continue; ?>
            <li><a href="<?= e(page_path((string) $slug)) ?>"><?= e($p['band']) ?></a></li>
<?php endforeach; ?>
        </ul>
        <h2>Boutique</h2>
        <ul>
<?php foreach (PRODUCT_CATEGORIES as $cat_slug => [$cat_label]): if (!products_in_category($cat_slug)) continue; ?>
            <li><a href="<?= e(category_path($cat_slug)) ?>"><?= e($cat_label) ?></a>
                <ul>
<?php foreach (products_in_category($cat_slug) as $product): ?>
                    <li><a href="/produit/<?= e($product['slug']) ?>/"><?= e($product['name']) ?></a></li>
<?php endforeach; ?>
                </ul>
            </li>
<?php endforeach; ?>
        </ul>
        <h2>Articles</h2>
        <ul>
<?php foreach ($GLOBALS['posts'] as $slug => $post): ?>
            <li><a href="/<?= e($slug) ?>/"><?= e($post['h1']) ?></a></li>
<?php endforeach; ?>
        </ul>
    </div>
</section>
