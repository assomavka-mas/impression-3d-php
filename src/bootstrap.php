<?php
// Point de départ commun : configuration, fonctions utilitaires et routage.
declare(strict_types=1);

const ROOT_DIR = __DIR__ . '/..';

// Heure française : dates de publication, articles programmés.
date_default_timezone_set('Europe/Paris');

$GLOBALS['config']    = require __DIR__ . '/config.php';
$GLOBALS['pages']     = require __DIR__ . '/pages.php';
$GLOBALS['redirects'] = require __DIR__ . '/redirects.php';

require __DIR__ . '/seo.php';
require __DIR__ . '/form.php';
require __DIR__ . '/content.php';
require __DIR__ . '/shop.php';
require __DIR__ . '/db.php';
require __DIR__ . '/cart.php';
require __DIR__ . '/stripe.php';

// Articles : écrits dans l'administration commune (admin.figiko.com), enregistrés en base SQLite.
// Si la base est inaccessible, le site affiche les articles d'origine (src/posts.php) plutôt qu'une erreur.
try {
    $GLOBALS['posts'] = published_posts();
    $has_gallery = gallery_count() > 0;
} catch (Throwable $exception) {
    error_log('FiGiKO : base indisponible, articles d’origine affichés. ' . $exception->getMessage());
    $GLOBALS['posts'] = [];
    foreach (require __DIR__ . '/posts.php' as $post_slug => $post) {
        $GLOBALS['posts'][$post_slug] = ['image' => $post['image'] !== '' ? '/assets/img/' . $post['image'] . '.webp' : config('og_image'), 'body' => null] + $post;
    }
    $has_gallery = false;
}
// Galerie vide : page non indexée et absente du menu, jusqu'à l'ajout des premières photos.
$GLOBALS['config']['has_gallery'] = $has_gallery;
if (!$has_gallery) {
    $GLOBALS['pages']['galerie']['noindex'] = true;
}

// Chaque article devient une page /<slug>/ (mêmes adresses que sur WordPress) ;
// ses anciennes adresses éventuelles redirigent vers elle.
foreach ($GLOBALS['posts'] as $post_slug => $post) {
    $GLOBALS['pages'][$post_slug] = post_page($post_slug, $post);
    foreach ($post['old_urls'] ?? [] as $old) {
        $GLOBALS['redirects'][$old] ??= '/' . $post_slug . '/';
    }
}

// Anciennes adresses des créations de la boutique (sauf si une autre création porte aujourd'hui cette adresse).
try {
    $current_products = published_products();
    foreach ($current_products as $product_slug => $product) {
        foreach ($product['old_urls'] as $old) {
            if (isset($current_products[$old])) {
                continue;
            }
            $GLOBALS['redirects']['produit/' . $old] ??= '/produit/' . $product_slug . '/';
        }
    }
} catch (Throwable) {
    // base indisponible : boutique vide
}

// Fil d'Ariane des pages filles (ex. séances individuelles › Services).
foreach ($GLOBALS['pages'] as $slug => &$p) {
    if (isset($p['parent']) && !isset($p['crumbs'])) {
        $parent = $GLOBALS['pages'][$p['parent']];
        $p['crumbs'] = [[$parent['band'], page_path($p['parent'])], [$p['band'], null]];
    } elseif (!isset($p['crumbs']) && $slug !== '') {
        $p['crumbs'] = [[$p['band'], null]];
    }
}
unset($p);

function config(string $key): mixed
{
    return $GLOBALS['config'][$key] ?? null;
}

/** Le site peut-il être indexé ? Uniquement sur le domaine de production (voir config.php). */
function is_indexable(): bool
{
    if (getenv('SITE_NOINDEX')) {
        return false;
    }
    $host = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
    return $host === config('production_host');
}

/** Échappe une valeur pour l'afficher dans du HTML. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Adresse absolue d'une page, ex. url('/faq/'). */
function url(string $path = '/'): string
{
    return config('base_url') . $path;
}

/** Chemin d'un fichier statique avec sa date de modification, pour vider le cache du navigateur après une mise à jour. */
function asset(string $path): string
{
    $file = ROOT_DIR . '/public' . $path;
    return is_file($file) ? $path . '?v=' . filemtime($file) : $path;
}

/** Date AAAA-MM-JJ en toutes lettres, ex. « 26 octobre 2024 ». */
function date_fr(string $date): string
{
    $months = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    [$y, $m, $d] = array_map('intval', explode('-', $date));
    return $d . ' ' . $months[$m - 1] . ' ' . $y;
}

/** Vidéo YouTube sans cookie : vignette cliquable, le lecteur n'est chargé qu'au clic (voir site.js). */
function video_embed(string $id, string $title = 'Vidéo'): string
{
    $id = preg_replace('/[^\w-]/', '', $id);
    return '<div class="video" data-video="' . e($id) . '">'
        . '<a href="https://www.youtube.com/watch?v=' . e($id) . '" target="_blank" rel="noopener">'
        . '<img src="https://i.ytimg.com/vi/' . e($id) . '/hqdefault.jpg" alt="' . e($title) . '" width="480" height="360" loading="lazy">'
        . '<span class="video-play" aria-hidden="true"></span><span class="visually-hidden">Lire la vidéo sur YouTube</span></a></div>';
}

/** Chemin public d'une page à partir de sa clé dans pages.php. */
function page_path(string $slug): string
{
    return $slug === '' ? '/' : '/' . $slug . '/';
}

function render(string $template, array $page, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: text/html; charset=UTF-8');
    $content_template = ROOT_DIR . '/templates/pages/' . $template . '.php';
    require ROOT_DIR . '/templates/layout.php';
}

function redirect(string $location, int $status = 301): void
{
    header('Location: ' . $location, true, $status);
}

function dispatch(string $path): void
{
    $path = '/' . ltrim(rawurldecode($path), '/');

    if (!is_indexable()) {
        header('X-Robots-Tag: noindex, nofollow');
    }

    if ($path === '/sitemap.xml') {
        send_sitemap();
        return;
    }
    if ($path === '/robots.txt') {
        send_robots();
        return;
    }

    // L'administration est commune aux sites de William : admin.figiko.com.
    if ($path === '/admin' || str_starts_with($path, '/admin/')) {
        redirect(config('admin_url'), 302);
        return;
    }
    // Aperçu d'un article envoyé par l'administration commune (admin.figiko.com).
    if (preg_match('#^/apercu/([a-f0-9]{32})/$#', $path, $m)) {
        send_preview($m[1]);
        return;
    }

    // Panier et commande (boutique en ligne) : invisibles tant que la boutique n'est pas ouverte,
    // sauf sur un navigateur d'essai (lien /panier/essai/<jeton>/ donné par l'administration).
    if (preg_match('#^/panier/essai/([a-f0-9]{32})/$#', $path, $m) && hash_equals(panier_essai_jeton(), $m[1])) {
        setcookie(PANIER_ESSAI_COOKIE, $m[1], ['expires' => time() + 30 * 86400, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
        redirect('/panier/', 303);
        return;
    }
    // Webhook Stripe (paiement confirmé) : toujours accessible, la signature fait foi.
    if ($path === '/stripe/webhook/' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        header('Cache-Control: no-store');
        stripe_webhook();
        return;
    }
    // Page d'une commande existante : accessible même boutique fermée (lien des e-mails), avec la clé secrète.
    if (preg_match('#^/commande/(FG-\d{4}-\d{4,})/$#', $path, $m)
        && ($commande = commande_par_numero($m[1]))
        && hash_equals(commande_cle($m[1]), (string) ($_GET['cle'] ?? ''))) {
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'payer'
            && $commande['statut'] === 'attente_paiement' && stripe_actif()) {
            try {
                redirect(stripe_session_paiement($commande), 303);
            } catch (RuntimeException $e) {
                error_log($e->getMessage());
                redirect(commande_url($m[1]) . '&paiement=erreur', 303);
            }
            return;
        }
        $retour = (string) ($_GET['paiement'] ?? '');
        if (str_starts_with($retour, 'cs_')) {
            stripe_verifier_retour($commande, $retour);
            $commande = commande_par_numero($m[1]);
        }
        render('order', ['noindex' => true, 'description' => '', 'schema' => [], 'slug' => 'commande/' . $m[1], 'band' => 'Commande ' . $m[1],
            'title' => 'Commande ' . $m[1] . ' | FiGiKO', 'h1' => 'Commande ' . $m[1], 'crumbs' => [['Commande', null]],
            'commande' => $commande, 'retour' => $retour]);
        return;
    }
    if (preg_match('#^/(panier|commande)(/|$)#', $path) && panier_visible()) {
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow');
        $base = ['noindex' => true, 'description' => '', 'schema' => []];
        if ($path === '/panier' || $path === '/commande') {
            redirect($path . '/', 301);
        } elseif ($path === '/panier/') {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                handle_cart_post();
                return;
            }
            render('cart', $base + ['slug' => 'panier', 'band' => 'Panier', 'title' => 'Votre panier | FiGiKO', 'h1' => 'Votre panier',
                'lignes' => panier_lignes()]);
        } elseif ($path === '/commande/') {
            $page = $base + ['slug' => 'commande', 'band' => 'Commande', 'title' => 'Commande | FiGiKO', 'h1' => 'Votre commande',
                'crumbs' => [['Panier', '/panier/'], ['Commande', null]]];
            $page['form'] = handle_checkout($page);
            if ($page['form'] !== null) {
                if (!$page['form']['lignes']) {
                    redirect('/panier/', 303);
                    return;
                }
                render('checkout', $page, http_response_code() ?: 200);
            }
        } else {
            render('404', ['slug' => trim($path, '/'), 'title' => 'Page introuvable | ' . config('brand'), 'description' => '', 'noindex' => true], 404);
        }
        return;
    }

    $slug = trim($path, '/');

    if ($slug === 'index.php') {
        redirect('/');
        return;
    }
    // Anciennes pages AMP de WordPress : même page sans /amp/
    if (str_ends_with($slug, '/amp') || $slug === 'amp') {
        $target = substr($slug, 0, -4);
        redirect(isset($GLOBALS['redirects'][$target]) ? $GLOBALS['redirects'][$target] : page_path($target));
        return;
    }
    if (isset($GLOBALS['redirects'][$slug])) {
        redirect($GLOBALS['redirects'][$slug]);
        return;
    }

    // Boutique : fiches produit et catégories ; blog : catégories.
    $dynamic = null;
    if (preg_match('#^produit/([\w-]+)$#', $slug, $m) && ($product = find_product($m[1]))) {
        $dynamic = product_page($product);
    } elseif (preg_match('#^categorie-produit/(?:boutique/)?([\w-]+)$#', $slug, $m) && isset(PRODUCT_CATEGORIES[$m[1]])) {
        $dynamic = category_page($m[1]);
    } elseif (preg_match('#^category/([\w-]+)$#', $slug, $m) && isset(POST_CATEGORIES[$m[1]])) {
        $dynamic = blog_category_page($m[1]);
    }
    if ($dynamic) {
        if ($path !== page_path($dynamic['slug'])) {
            redirect(page_path($dynamic['slug']));
            return;
        }
        render($dynamic['template'], $dynamic);
        return;
    }

    if (isset($GLOBALS['pages'][$slug])) {
        // Une seule adresse par page, avec la barre finale comme sur l'ancien site WordPress.
        if ($path !== page_path($slug)) {
            redirect(page_path($slug));
            return;
        }
        $page = $GLOBALS['pages'][$slug] + ['slug' => $slug];
        // Page avec traitement (formulaire) : le gestionnaire peut répondre lui-même (redirection).
        if (isset($page['handler'])) {
            $page['form'] = ($page['handler'])($page);
            if ($page['form'] === null) {
                return;
            }
        }
        render($page['template'], $page, http_response_code() ?: 200);
        return;
    }

    render('404', [
        'slug'        => $slug,
        'title'       => 'Page introuvable | ' . config('brand'),
        'description' => "Cette page n'existe pas ou a été déplacée.",
        'noindex'     => true,
    ], 404);
}

/**
 * Aperçu préparé par l'administration commune : storage/previews/<jeton>.json, valable une heure.
 * Le jeton (32 caractères aléatoires) n'est connu que de la personne connectée à l'administration.
 */
function send_preview(string $token): void
{
    $file = storage_dir('previews') . '/' . $token . '.json';
    $data = is_file($file) && filemtime($file) > time() - 3600 ? json_decode((string) file_get_contents($file), true) : null;
    if (!is_array($data) || ($data['type'] ?? '') !== 'post' || !isset($data['slug'], $data['h1'])) {
        render('404', [
            'slug'        => 'apercu',
            'title'       => 'Aperçu expiré | ' . config('brand'),
            'description' => 'Cet aperçu a expiré : relancez-le depuis l’administration.',
            'noindex'     => true,
        ], 404);
        return;
    }
    header('Cache-Control: no-store');
    $status = (string) ($data['preview'] ?? 'unsaved');
    unset($data['type'], $data['preview']);
    render('post', post_page($data['slug'], post_from_row($data)) + ['slug' => $data['slug'], 'noindex' => true, 'preview' => $status]);
}
