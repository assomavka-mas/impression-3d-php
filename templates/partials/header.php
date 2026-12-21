<?php
require_once __DIR__ . '/icons.php';

// Menu principal (comme sur WordPress : Home, Shop, Services, FAQ, Blog) ; sous-menus Boutique, Services et Blog.
$shop_menu = ['/shop/' => 'Toutes les créations'];
foreach (PRODUCT_CATEGORIES as $cat_slug => [$cat_label]) {
    $shop_menu[category_path($cat_slug)] = $cat_label;
}
$blog_menu = ['/blog/' => 'Tous les articles'];
foreach (POST_CATEGORIES as $cat_slug => $cat_label) {
    $blog_menu['/category/' . $cat_slug . '/'] = $cat_label;
}
$menu = [
    '/'         => ['Accueil'],
    '/shop/'    => ['Boutique', $shop_menu],
    '/services/' => ['Services', [
        '/impression-3d/'                              => 'Impression 3D sur mesure',
        '/reparation-3d-objets-figiko-impression-3d/'  => 'Réparation d’objets',
        '/a-propos-de-figiko/'                         => 'À propos de FiGiKO',
    ] + (config('has_gallery') ? ['/galerie/' => 'Réalisations sur mesure'] : [])],
    '/faq/'     => ['FAQ'],
    '/blog/'    => ['Blog', $blog_menu],
    '/contactez-nous/' => ['Contact'],
];
$current = page_path($page['slug']);
$is_current = fn (string $href, array $children = []) => $href === $current || isset($children[$current])
    || ($href === '/shop/' && str_starts_with($current, '/produit/'));
?>
    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="/" aria-label="<?= e(config('brand')) ?> – accueil">
                <img src="<?= e(asset(config('logo'))) ?>" alt="" width="84" height="84">
                <span class="brand-text visually-hidden">FiGiKO</span>
            </a>

<?php if (panier_visible()): $nb_panier = panier_nombre(); ?>
            <a class="cart-link" href="/panier/" aria-label="Panier<?= $nb_panier ? ' : ' . $nb_panier . ' article' . ($nb_panier > 1 ? 's' : '') : ' (vide)' ?>">
                <?= icon('cart') ?><?php if ($nb_panier): ?><span class="cart-count"><?= $nb_panier ?></span><?php endif; ?>
            </a>
<?php endif; ?>
            <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="menu-principal">
                <?= icon('menu') ?><span class="visually-hidden">Menu</span>
            </button>

            <nav class="main-nav" id="menu-principal" aria-label="Menu principal">
                <ul>
<?php foreach ($menu as $href => $item): $label = $item[0]; $children = $item[1] ?? []; ?>
                    <li<?= $children ? ' class="has-sub"' : '' ?>>
                        <a href="<?= e($href) ?>"<?= $is_current($href, $children) ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
<?php if ($children): ?>
                        <ul class="sub-menu">
<?php foreach ($children as $child_href => $child_label): ?>
                            <li><a href="<?= e($child_href) ?>"<?= $child_href === $current ? ' aria-current="page"' : '' ?>><?= e($child_label) ?></a></li>
<?php endforeach; ?>
                        </ul>
<?php endif; ?>
                    </li>
<?php endforeach; ?>
                </ul>
            </nav>
        </div>
    </header>
