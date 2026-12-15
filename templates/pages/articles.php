<?php
// Blog : tous les articles, ou ceux d'une catégorie (/category/<slug>/).
$category = $page['category'] ?? null;
$list = $category ? posts_in_category($category) : $GLOBALS['posts'];
require ROOT_DIR . '/templates/partials/page-header.php';
?>

<section class="section">
    <div class="container">
        <h1><?= e($page['h1']) ?></h1>
        <p>Projets, tutoriels et astuces d’impression 3D : décors de wargame, socles de figurines, prototypage et réparation d’objets du quotidien.</p>
        <ul class="shop-cats" aria-label="Catégories du blog">
            <li><a href="/blog/"<?= $category ? '' : ' aria-current="page"' ?>>Tous</a></li>
<?php foreach (POST_CATEGORIES as $cat_slug => $cat_label): if (!posts_in_category($cat_slug)) continue; ?>
            <li><a href="/category/<?= e($cat_slug) ?>/"<?= $category === $cat_slug ? ' aria-current="page"' : '' ?>><?= e($cat_label) ?></a></li>
<?php endforeach; ?>
        </ul>
        <ul class="post-grid post-grid--featured">
<?php $i = 0; foreach ($list as $slug => $post): $featured = $i === 0; ?>
            <li><?php require ROOT_DIR . '/templates/partials/post-card.php'; ?></li>
<?php $i++; endforeach; ?>
        </ul>
<?php if (!$category): ?>
<?php require ROOT_DIR . '/templates/partials/blog-videos.php'; ?>
<?php endif; ?>
    </div>
</section>
