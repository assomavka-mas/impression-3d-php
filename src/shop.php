<?php
// Boutique : créations en vente (table products), catégories, fiches produit.
// Pas encore de paiement en ligne : le bouton « Commander » ouvre le formulaire de contact prérempli.
declare(strict_types=1);

// Catégories de la boutique (mêmes adresses que WooCommerce : /categorie-produit/boutique/<slug>/).
const PRODUCT_CATEGORIES = [
    'decors'      => ['Décors', 'Décors de wargame et de jeux de figurines imprimés en 3D : ruines, bunkers, tranchées, forteresses.'],
    'figurines'   => ['Figurines', 'Figurines et unités imprimées en 3D, prêtes à peindre ou peintes, pour vos jeux de figurines.'],
    'accessoires' => ['Accessoires', 'Tours à dés, socles, dioramas et objets décoratifs imprimés en 3D.'],
    'jeux'        => ['Jeux', 'Jeux de société imprimés en 3D, originaux et rejouables.'],
    'cosplay'     => ['Cosplay', 'Accessoires de cosplay imprimés en 3D.'],
];

// Catégories du blog (mêmes adresses que WordPress : /category/<slug>/).
const POST_CATEGORIES = [
    'impression_3d'            => 'Impression 3D',
    'figurines-jeux-3d'        => 'Accessoires de jeux et figurines',
    'creations-artistiques-3d' => 'Créations artistiques 3D',
    'prototypes-objets-3d'     => 'Prototypes et objets personnalisés',
    'reparation-3d'            => 'Réparation 3D',
    'evenements_3d'            => 'Événements',
];

const STOCK_LABELS = [
    'instock'     => 'En stock',
    'onbackorder' => 'Sur commande',
    'outofstock'  => 'Épuisé',
];

function product_from_row(array $row): array
{
    $images = json_decode($row['images'], true) ?: [];
    return [
        'id'            => (int) $row['id'],
        'slug'          => $row['slug'],
        'name'          => $row['name'],
        'price'         => $row['price'] !== null ? (float) $row['price'] : null,
        'poids'         => isset($row['poids']) && $row['poids'] !== null ? (float) $row['poids'] : null,
        'regular_price' => $row['regular_price'] !== null ? (float) $row['regular_price'] : null,
        'stock'         => $row['stock'],
        'categories'    => array_values(array_filter(explode(',', $row['categories']))),
        'creator'       => $row['creator'],
        'images'        => $images,
        'image'         => $images[0] ?? config('og_image'),
        'short'         => $row['short'],
        'body'          => $row['body'],
        'title'         => $row['title'],
        'description'   => $row['description'],
        'date'          => substr($row['created_at'], 0, 10),
        'updated'       => substr($row['updated_at'], 0, 10),
        'old_urls'      => array_values(array_filter(explode("\n", $row['old_urls']))),
        'hidden'        => (bool) ($row['hidden'] ?? false),
    ];
}

/** Créations affichées dans la boutique, l'accueil et le plan du site (hors créations cachées). */
function listed_products(): array
{
    return array_filter(published_products(), fn (array $p) => !$p['hidden']);
}

/** Créations visibles dans la boutique, dans l'ordre choisi (les plus récentes d'abord par défaut). */
function published_products(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        $rows = db()->query("SELECT * FROM products WHERE status = 'published' AND deleted_at IS NULL ORDER BY position, id DESC")->fetchAll();
        foreach ($rows as $row) {
            $cache[$row['slug']] = product_from_row($row);
        }
    }
    return $cache;
}

function find_product(string $slug): ?array
{
    try {
        return published_products()[$slug] ?? null;
    } catch (Throwable) {
        return null;
    }
}

function products_in_category(string $category): array
{
    return array_filter(listed_products(), fn (array $p) => in_array($category, $p['categories'], true));
}

/** Prix à la française : 1 234,50 € (sans décimales si le prix est rond). */
function price_fr(?float $price): string
{
    if ($price === null) {
        return 'Prix sur demande';
    }
    $decimals = floor($price) == $price ? 0 : 2;
    return number_format($price, $decimals, ',', "\u{202F}") . "\u{00A0}€";
}

/** Fiche produit : description courte en texte simple (cartes, Google). */
function product_summary(array $product, int $length = 155): string
{
    $text = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($product['short'] ?: $product['body']), ENT_QUOTES, 'UTF-8')));
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    $cut = mb_substr($text, 0, $length);
    return rtrim(mb_substr($cut, 0, (int) mb_strrpos($cut, ' ')), ' ,;:–-') . '…';
}

function product_page(array $product): array
{
    $cat = $product['categories'][0] ?? null;
    $crumbs = [['Boutique', '/shop/']];
    if ($cat && isset(PRODUCT_CATEGORIES[$cat])) {
        $crumbs[] = [PRODUCT_CATEGORIES[$cat][0], category_path($cat)];
    }
    $crumbs[] = [$product['name'], null];
    return [
        'template'    => 'product',
        'slug'        => 'produit/' . $product['slug'],
        'band'        => 'Boutique',
        'h1'          => $product['name'],
        'title'       => $product['title'] !== '' ? $product['title'] : mb_strimwidth($product['name'], 0, 52, '…') . ' | FiGiKO',
        'description' => $product['description'] !== '' ? $product['description'] : product_summary($product),
        'schema'      => ['breadcrumb', 'product'],
        'crumbs'      => $crumbs,
        'og_type'     => 'product',
        'og_image'    => $product['image'],
        'product'     => $product,
        'noindex'     => $product['hidden'], // création cachée : ni Google, ni boutique, seulement le lien direct
    ];
}

function category_path(string $category): string
{
    return '/categorie-produit/boutique/' . $category . '/';
}

function category_page(string $category): array
{
    [$label, $text] = PRODUCT_CATEGORIES[$category];
    return [
        'template'    => 'shop',
        'slug'        => trim(category_path($category), '/'),
        'band'        => 'Boutique',
        'h1'          => $label . ' imprimés en 3D',
        'intro'       => $text,
        'title'       => $label . ' imprimés en 3D | Boutique FiGiKO',
        'description' => $text . ' Créations FiGiKO, près d’Angoulême.',
        'schema'      => ['breadcrumb'],
        'crumbs'      => [['Boutique', '/shop/'], [$label, null]],
        'category'    => $category,
    ];
}

function blog_category_page(string $category): array
{
    $label = POST_CATEGORIES[$category];
    return [
        'template'    => 'articles',
        'slug'        => 'category/' . $category,
        'band'        => 'Blog',
        'h1'          => $label,
        'title'       => $label . ' – Blog | FiGiKO',
        'description' => 'Articles FiGiKO sur le thème « ' . $label . ' » : projets, tutoriels et astuces d’impression 3D.',
        'schema'      => ['breadcrumb'],
        'crumbs'      => [['Blog', '/blog/'], [$label, null]],
        'category'    => $category,
    ];
}

/** Données structurées Product (prix, disponibilité) pour Google. */
function schema_product(array $page): array
{
    $p = $page['product'];
    $data = [
        '@type'       => 'Product',
        'name'        => $p['name'],
        'description' => product_summary($p, 300),
        'image'       => array_map('url', array_slice($p['images'], 0, 5)) ?: [url(config('og_image'))],
        'brand'       => ['@type' => 'Brand', 'name' => config('brand')],
        'url'         => url(page_path($page['slug'])),
    ];
    if ($p['price'] !== null) {
        $data['offers'] = [
            '@type'         => 'Offer',
            'price'         => number_format($p['price'], 2, '.', ''),
            'priceCurrency' => 'EUR',
            'availability'  => 'https://schema.org/' . match ($p['stock']) { 'outofstock' => 'OutOfStock', 'onbackorder' => 'BackOrder', default => 'InStock' },
            'seller'        => ['@id' => url('/#business')],
            'url'           => url(page_path($page['slug'])),
        ];
    }
    return $data;
}
