<?php
// Référencement : données structurées schema.org, plan du site et robots.txt.
declare(strict_types=1);

function schema_business(): array
{
    $address = config('address');
    $data = [
        '@type'       => 'Store',
        '@id'         => url('/#business'),
        'name'        => config('brand') . ' – ' . config('owner'),
        'alternateName' => config('site_name'),
        'description' => config('description'),
        'url'         => url('/'),
        'logo'        => url(config('logo')),
        'image'       => url(config('og_image')),
        'telephone'   => config('phone'),
        'priceRange'  => config('price_range'),
        'founder'     => ['@id' => url('/#person')],
        'address'     => array_filter([
            '@type'           => 'PostalAddress',
            'streetAddress'   => $address['street'],
            'postalCode'      => $address['postal'],
            'addressLocality' => $address['city'],
            'addressRegion'   => $address['region'],
            'addressCountry'  => $address['country'],
        ]),
        'geo' => ['@type' => 'GeoCoordinates', 'latitude' => config('geo')['lat'], 'longitude' => config('geo')['lng']],
        'areaServed' => array_map(
            fn (string $place) => ['@type' => $place === 'Charente' ? 'AdministrativeArea' : 'City', 'name' => $place],
            config('area_served')
        ),
    ];
    if ($hours = config('opening_hours')) {
        $data['openingHoursSpecification'] = [[
            '@type' => 'OpeningHoursSpecification', 'dayOfWeek' => $hours['days'], 'opens' => $hours['opens'], 'closes' => $hours['closes'],
        ]];
    }
    return $data;
}

function schema_person(): array
{
    return [
        '@type'    => 'Person',
        '@id'      => url('/#person'),
        'name'     => config('owner'),
        'jobTitle' => config('job'),
        'image'    => url('/assets/img/william-photo.webp'),
        'url'      => url('/a-propos-de-figiko/'),
        'worksFor' => ['@id' => url('/#business')],
    ];
}

function schema_website(): array
{
    return [
        '@type'     => 'WebSite',
        '@id'       => url('/#website'),
        'url'       => url('/'),
        'name'      => config('site_name'),
        'inLanguage' => 'fr-FR',
        'publisher' => ['@id' => url('/#business')],
    ];
}

/** Fil d'Ariane : clé 'crumbs' de la page, sinon Accueil › Services › page (pages services). */
function breadcrumb_items(array $page): array
{
    $crumbs = $page['crumbs'] ?? [[$page['band'] ?? $page['title'], null]];
    return array_merge([['Accueil', '/']], $crumbs);
}

function schema_breadcrumb(array $page): array
{
    $items = array_map(
        fn (array $c) => [$c[0], url($c[1] ?? page_path($page['slug']))],
        breadcrumb_items($page)
    );
    return [
        '@type' => 'BreadcrumbList',
        'itemListElement' => array_map(
            fn (array $item, int $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $item[0], 'item' => $item[1]],
            $items,
            array_keys($items)
        ),
    ];
}

function schema_article(array $page): array
{
    return [
        '@type'            => 'BlogPosting',
        'headline'         => $page['h1'],
        'description'      => $page['description'],
        'image'            => url($page['image']),
        'datePublished'    => $page['date'],
        'dateModified'     => $page['updated'] ?? $page['date'],
        'inLanguage'       => 'fr-FR',
        'mainEntityOfPage' => url(page_path($page['slug'])),
        'author'           => ['@type' => 'Person', 'name' => config('owner'), 'url' => url('/a-propos-de-figiko/')],
        'publisher'        => ['@type' => 'Organization', 'name' => config('brand'), 'logo' => url(config('logo'))],
    ];
}

function schema_service(array $page): array
{
    return [
        '@type'       => 'Service',
        'name'        => $page['service'],
        'serviceType' => 'Impression 3D',
        'description' => $page['description'],
        'url'         => url(page_path($page['slug'])),
        'provider'    => ['@id' => url('/#business')],
        'areaServed'  => ['@type' => 'AdministrativeArea', 'name' => 'Charente'],
    ];
}

/** Questions de la FAQ, lues dans le texte de la page (blocs <details>). */
function schema_faq(): array
{
    $html = (string) file_get_contents(ROOT_DIR . '/templates/content/faq.php');
    preg_match_all('#<details><summary><h3>(.*?)</h3></summary><div class="accordion-body">(.*?)</div></details>#s', $html, $m, PREG_SET_ORDER);
    $items = array_map(fn (array $x) => ['q' => html_entity_decode($x[1], ENT_QUOTES, 'UTF-8'), 'a' => $x[2]], $m);
    return [
        '@type'      => 'FAQPage',
        'mainEntity' => array_map(fn (array $item) => [
            '@type'          => 'Question',
            'name'           => $item['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim(preg_replace('/\s+/', ' ', strip_tags($item['a'])))],
        ], $items),
    ];
}

function schema_json(array $page): string
{
    $graph = [];
    foreach ($page['schema'] ?? [] as $type) {
        $graph[] = match ($type) {
            'business'   => schema_business(),
            'website'    => schema_website(),
            'breadcrumb' => schema_breadcrumb($page),
            'service'    => schema_service($page),
            'faq'        => schema_faq(),
            'article'    => schema_article($page),
            'person'     => schema_person(),
            'product'    => schema_product($page),
        };
    }
    if (!$graph) {
        return '';
    }
    $json = json_encode(
        ['@context' => 'https://schema.org', '@graph' => $graph],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_PRETTY_PRINT
    );
    return '<script type="application/ld+json">' . "\n" . $json . "\n</script>\n";
}

function send_sitemap(): void
{
    header('Content-Type: application/xml; charset=UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
    foreach ($GLOBALS['pages'] as $slug => $page) {
        if (!empty($page['noindex'])) {
            continue;
        }
        // Date de modification : article (base), fichier du texte (service) ou, à défaut, gabarit de la page.
        if ($page['template'] === 'post') {
            $lastmod = $page['updated'] ?? $page['date'];
        } else {
            $file = match ($page['template']) {
                'content' => ROOT_DIR . '/templates/content/' . $page['content'] . '.php',
                default   => ROOT_DIR . '/templates/pages/' . $page['template'] . '.php',
            };
            $lastmod = date('Y-m-d', filemtime($file));
        }
        echo "  <url>\n";
        echo '    <loc>', e(url(page_path((string) $slug))), "</loc>\n";
        echo '    <lastmod>', e($lastmod), "</lastmod>\n";
        echo '    <priority>', e($page['priority'] ?? '0.7'), "</priority>\n";
        echo "  </url>\n";
    }
    // Boutique : catégories et fiches produit ; blog : catégories.
    $extra = [];
    try {
        foreach (array_keys(PRODUCT_CATEGORIES) as $cat) {
            if (products_in_category($cat)) {
                $extra[] = [category_path($cat), date('Y-m-d'), '0.7'];
            }
        }
        foreach (published_products() as $product) {
            $extra[] = ['/produit/' . $product['slug'] . '/', $product['updated'], '0.8'];
        }
    } catch (Throwable) {
        // base indisponible : pages seules
    }
    foreach (array_keys(POST_CATEGORIES) as $cat) {
        if (posts_in_category($cat)) {
            $extra[] = ['/category/' . $cat . '/', date('Y-m-d'), '0.5'];
        }
    }
    foreach ($extra as [$loc, $lastmod, $priority]) {
        echo "  <url>\n    <loc>", e(url($loc)), "</loc>\n    <lastmod>", e($lastmod), "</lastmod>\n    <priority>", $priority, "</priority>\n  </url>\n";
    }
    echo '</urlset>', "\n";
}

function send_robots(): void
{
    header('Content-Type: text/plain; charset=UTF-8');
    echo "User-agent: *\n";
    if (!is_indexable()) {
        // Version de test : rien ne doit être exploré ni indexé avant la mise en ligne officielle.
        echo "Disallow: /\n";
        return;
    }
    echo "Allow: /\n";
    echo "Disallow: /admin/\n\n";
    echo 'Sitemap: ', url('/sitemap.xml'), "\n";
}
