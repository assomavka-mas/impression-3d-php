<?php
// Articles et galerie stockés en base : lecture, nettoyage du HTML saisi dans l'éditeur, images.
declare(strict_types=1);

/** Articles publiés, du plus récent au plus ancien, sous la forme attendue par les gabarits. */
function published_posts(): array
{
    // Publiés, hors corbeille, et dont la date de publication est arrivée (articles programmés).
    $stmt = db()->prepare("SELECT * FROM posts WHERE status = 'published' AND deleted_at IS NULL AND published_at <= ?
        ORDER BY published_at DESC, id DESC");
    $stmt->execute([date('Y-m-d')]);
    $rows = $stmt->fetchAll();
    $posts = [];
    foreach ($rows as $row) {
        $posts[$row['slug']] = post_from_row($row);
    }
    return $posts;
}

function post_from_row(array $row): array
{
    return [
        'id'          => (int) $row['id'],
        'h1'          => $row['h1'],
        'title'       => $row['title'] !== '' ? $row['title'] : $row['h1'],
        'description' => $row['description'] !== '' ? $row['description'] : $row['excerpt'],
        'excerpt'     => $row['excerpt'],
        'date'        => $row['published_at'],
        'updated'     => substr($row['updated_at'], 0, 10),
        'image'       => $row['image'] !== '' ? $row['image'] : config('og_image'),
        'body'        => $row['body'],
        'old_urls'    => array_values(array_filter(explode("\n", $row['old_urls']))),
        'categories'  => array_values(array_filter(explode(',', $row['categories'] ?? ''))),
    ];
}

function posts_in_category(string $category): array
{
    return array_filter($GLOBALS['posts'], fn (array $p) => in_array($category, $p['categories'] ?? [], true));
}

/** Paramètres de page communs à tous les articles. */
function post_page(string $slug, array $post): array
{
    return $post + [
        'template' => 'post',
        'content'  => $slug,
        'band'     => 'Blog',
        'schema'   => ['breadcrumb', 'article'],
        'crumbs'   => [['Blog', '/blog/'], [$post['h1'], null]],
        'og_type'  => 'article',
    ];
}

/** Texte d'un article prêt à afficher : le marqueur [video:ID] devient le lecteur YouTube. */
function render_body(string $html, string $title): string
{
    return preg_replace_callback(
        '#(?:<p>)?\[video:([\w-]{6,20})\](?:</p>)?#',
        fn (array $m) => video_embed($m[1], $title),
        $html
    );
}

/** Photos de la galerie, dans l'ordre choisi. */
function gallery_items(): array
{
    return db()->query('SELECT * FROM gallery ORDER BY position, id')->fetchAll();
}

function gallery_count(): int
{
    static $count = null;
    return $count ??= (int) db()->query('SELECT COUNT(*) FROM gallery')->fetchColumn();
}

/** Adresse lisible à partir d'un titre : « L’été à Garat » → « lete-a-garat ». */
function slugify(string $text): string
{
    $text = str_replace(['’', "'", 'œ', 'Œ', 'æ', 'Æ'], ['', '', 'oe', 'oe', 'ae', 'ae'], $text);
    if (function_exists('transliterator_transliterate')) {
        $text = (string) transliterator_transliterate('Any-Latin; Latin-ASCII', $text);
    } else {
        $text = strtr($text, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ú' => 'u', 'ÿ' => 'y', 'ñ' => 'n', 'À' => 'a', 'Â' => 'a', 'Ç' => 'c', 'É' => 'e', 'È' => 'e', 'Ê' => 'e',
            'Î' => 'i', 'Ô' => 'o', 'Ù' => 'u', 'Û' => 'u',
        ]);
    }
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return substr(trim($text, '-'), 0, 80);
}

/** Identifiant de vidéo à partir d'une adresse YouTube (watch, youtu.be, shorts, embed) ou de l'identifiant seul. */
function youtube_id(string $input): ?string
{
    $input = trim($input);
    if (preg_match('/^[\w-]{11}$/', $input)) {
        return $input;
    }
    if (preg_match('#(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([\w-]{11})#', $input, $m)) {
        return $m[1];
    }
    return null;
}

// ---------------------------------------------------------------------------
// Nettoyage du HTML : seules les balises et attributs ci-dessous sont conservés.
// Tout le reste (scripts, styles, attributs on*, iframes…) est supprimé.
// ---------------------------------------------------------------------------

const HTML_ALLOWED = [
    'p' => [], 'br' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'strong' => [], 'em' => [], 'u' => [], 's' => [],
    'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [], 'hr' => [], 'figure' => [], 'figcaption' => [], 'div' => [], 'small' => [],
    'a'   => ['href', 'title', 'target'],
    'img' => ['src', 'alt', 'width', 'height', 'loading', 'decoding', 'fetchpriority'],
];
const HTML_RENAMED = ['b' => 'strong', 'i' => 'em', 'h1' => 'h2', 'h5' => 'h4', 'h6' => 'h4', 'strike' => 's', 'del' => 's'];
const HTML_DROPPED = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select',
    'svg', 'math', 'template', 'noscript', 'head', 'title', 'meta', 'link', 'video', 'audio', 'canvas'];
// Classes de mise en page du site autorisées : image à côté du texte, galerie, tiret, bouton.
const HTML_CLASSES = ['div' => ['split', 'split-right', 'post-gallery'], 'figure' => ['pic'], 'p' => ['dash', 'cta'], 'a' => ['btn']];

function sanitize_html(string $html): string
{
    $html = trim($html);
    if ($html === '') {
        return '';
    }
    $doc = new DOMDocument();
    $doc->loadHTML(
        '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="root">' . $html . '</div></body></html>',
        LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET
    );
    $root = $doc->getElementById('root');
    if (!$root) {
        return '';
    }
    sanitize_children($root);

    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $doc->saveHTML($child);
    }
    // Paragraphes vides laissés par l'éditeur.
    $out = preg_replace('#<p>(?:\s|&nbsp;|\xC2\xA0|<br>)*</p>#u', '', $out);
    return trim(preg_replace("/\n{3,}/", "\n\n", $out));
}

function sanitize_children(DOMNode $parent): void
{
    // Copie de la liste : on modifie l'arbre pendant le parcours.
    foreach (iterator_to_array($parent->childNodes) as $node) {
        if ($node instanceof DOMText) {
            continue;
        }
        if (!$node instanceof DOMElement) {
            $parent->removeChild($node); // commentaires, instructions…
            continue;
        }
        sanitize_element($node);
    }
}

function sanitize_element(DOMElement $el): void
{
    $doc = $el->ownerDocument;
    $tag = strtolower($el->tagName);

    // Vidéo insérée par l'éditeur : redevient le marqueur [video:ID].
    if (($tag === 'figure' || $tag === 'div') && $el->hasAttribute('data-video')) {
        $id = youtube_id($el->getAttribute('data-video'));
        $p  = $doc->createElement('p');
        if ($id) {
            $p->appendChild($doc->createTextNode('[video:' . $id . ']'));
        }
        $el->parentNode->replaceChild($p, $el);
        return;
    }
    if (in_array($tag, HTML_DROPPED, true)) {
        $el->parentNode->removeChild($el);
        return;
    }
    if (isset(HTML_RENAMED[$tag])) {
        $el  = rename_element($el, HTML_RENAMED[$tag]);
        $tag = HTML_RENAMED[$tag];
    }
    // Les <div> de l'éditeur (Entrée dans Chrome) deviennent des paragraphes,
    // sauf la mise en page « image à côté du texte » (div.split > div).
    if ($tag === 'div') {
        $classes = array_intersect(preg_split('/\s+/', $el->getAttribute('class')), HTML_CLASSES['div']);
        $in_split = $el->parentNode instanceof DOMElement && preg_match('/\bsplit\b/', $el->parentNode->getAttribute('class'));
        if (!$classes && !$in_split) {
            if (has_block_child($el)) {
                unwrap_element($el);
                return;
            }
            $el  = rename_element($el, 'p');
            $tag = 'p';
        }
    }
    if (!isset(HTML_ALLOWED[$tag])) {
        unwrap_element($el); // balise inconnue (span, font…) : on garde le texte
        return;
    }
    // Un titre ou un paragraphe ne peut pas contenir de photo, vidéo ou bloc : on le défait.
    if (in_array($tag, ['p', 'h2', 'h3', 'h4'], true) && has_block_child($el)) {
        unwrap_element($el);
        return;
    }

    // Attributs autorisés uniquement, valeurs vérifiées.
    $keep = [];
    foreach (HTML_ALLOWED[$tag] as $name) {
        if ($el->hasAttribute($name)) {
            $keep[$name] = trim($el->getAttribute($name));
        }
    }
    $class = '';
    if (isset(HTML_CLASSES[$tag]) && $el->hasAttribute('class')) {
        $class = implode(' ', array_intersect(preg_split('/\s+/', $el->getAttribute('class')), HTML_CLASSES[$tag]));
    }
    foreach (iterator_to_array($el->attributes) as $attr) {
        $el->removeAttribute($attr->name);
    }
    if ($tag === 'a') {
        if (!isset($keep['href']) || !safe_url($keep['href'])) {
            unwrap_element($el);
            return;
        }
        $el->setAttribute('href', $keep['href']);
        if (!empty($keep['title'])) {
            $el->setAttribute('title', $keep['title']);
        }
        if (($keep['target'] ?? '') === '_blank' || preg_match('#^https?://#', $keep['href'])) {
            if (!preg_match('#^https?://(www\.)?' . preg_quote(config('production_host'), '#') . '#', $keep['href'])) {
                $el->setAttribute('target', '_blank');
                $el->setAttribute('rel', 'noopener');
            }
        }
    } elseif ($tag === 'img') {
        $src = $keep['src'] ?? '';
        if (!preg_match('#^(/uploads/|/assets/img/|https://)[^"\'<>\s]+$#', $src)) {
            $el->parentNode->removeChild($el);
            return;
        }
        $el->setAttribute('src', $src);
        $el->setAttribute('alt', $keep['alt'] ?? '');
        foreach (['width', 'height'] as $dim) {
            if (isset($keep[$dim]) && ctype_digit($keep[$dim])) {
                $el->setAttribute($dim, $keep[$dim]);
            }
        }
        if (($keep['fetchpriority'] ?? '') === 'high') {
            $el->setAttribute('fetchpriority', 'high');
        } else {
            $el->setAttribute('loading', 'lazy');
            $el->setAttribute('decoding', 'async');
        }
    }
    if ($class !== '') {
        $el->setAttribute('class', $class);
    }
    sanitize_children($el);
}

function safe_url(string $url): bool
{
    return (bool) preg_match('#^(https?://|mailto:|tel:|/(?!/)|\#)#i', $url);
}

function has_block_child(DOMElement $el): bool
{
    foreach ($el->childNodes as $child) {
        if ($child instanceof DOMElement && in_array(strtolower($child->tagName),
            ['p', 'div', 'ul', 'ol', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'figure', 'table', 'hr'], true)) {
            return true;
        }
    }
    return false;
}

function rename_element(DOMElement $el, string $tag): DOMElement
{
    $new = $el->ownerDocument->createElement($tag);
    foreach (iterator_to_array($el->attributes) as $attr) {
        $new->setAttribute($attr->name, $attr->value);
    }
    while ($el->firstChild) {
        $new->appendChild($el->firstChild);
    }
    $el->parentNode->replaceChild($new, $el);
    return $new;
}

/** Remplace l'élément par son contenu (nettoyé). */
function unwrap_element(DOMElement $el): void
{
    $parent = $el->parentNode;
    $children = iterator_to_array($el->childNodes);
    foreach ($children as $child) {
        $parent->insertBefore($child, $el);
    }
    $parent->removeChild($el);
    foreach ($children as $child) {
        if ($child instanceof DOMElement) {
            sanitize_element($child);
        } elseif (!$child instanceof DOMText) {
            $parent->removeChild($child);
        }
    }
}

// ---------------------------------------------------------------------------
// Images envoyées depuis l'administration : toujours ré-encodées en WebP
// (taille réduite, métadonnées GPS supprimées, aucun fichier exécutable possible).
// ---------------------------------------------------------------------------

/**
 * Enregistre une image envoyée ($_FILES['x']) dans public/uploads/<dossier>/.
 * Renvoie ['src' => '/uploads/…webp', 'width' => …, 'height' => …, 'thumb' => …] ou lève une exception au message lisible.
 */
function save_uploaded_image(array $file, string $folder, int $max_width, int $thumb_width = 0): array
{
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('Image trop lourde (maximum ' . upload_limit_mb() . ' Mo).');
    }
    if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) {
        throw new RuntimeException("L'image n'a pas pu être envoyée.");
    }
    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF];
    if (!$info || !in_array($info[2], $types, true)) {
        throw new RuntimeException('Format non reconnu : utilisez une photo JPEG, PNG ou WebP. '
            . '(Sur iPhone, les photos HEIC sont converties automatiquement si vous les choisissez depuis la galerie.)');
    }
    if ($info[0] * $info[1] > 50_000_000) {
        throw new RuntimeException('Image trop grande (plus de 50 mégapixels).');
    }
    @ini_set('memory_limit', '512M');
    $img = @imagecreatefromstring((string) file_get_contents($file['tmp_name']));
    if (!$img) {
        throw new RuntimeException("L'image est illisible ou endommagée.");
    }
    $img = fix_orientation($img, $file['tmp_name'], $info[2]);

    $dir = ROOT_DIR . '/public/uploads/' . $folder;
    ensure_upload_dir($dir);
    $name = date('Ymd') . '-' . bin2hex(random_bytes(5));

    $main = resize_image($img, $max_width);
    if (!function_exists('imagewebp') || !@imagewebp($main, $dir . '/' . $name . '.webp', 82) || !filesize($dir . '/' . $name . '.webp')) {
        throw new RuntimeException("L'image n'a pas pu être enregistrée sur le serveur (espace disque ou droits d'écriture).");
    }
    $result = [
        'src'    => '/uploads/' . $folder . '/' . $name . '.webp',
        'width'  => imagesx($main),
        'height' => imagesy($main),
    ];
    if ($thumb_width) {
        $thumb = resize_image($img, $thumb_width);
        if (!@imagewebp($thumb, $dir . '/' . $name . '-mini.webp', 78)) {
            @unlink($dir . '/' . $name . '.webp');
            throw new RuntimeException("La miniature n'a pas pu être enregistrée sur le serveur.");
        }
        $result['thumb'] = '/uploads/' . $folder . '/' . $name . '-mini.webp';
    }
    return $result;
}

function resize_image(GdImage $img, int $max_width): GdImage
{
    $w = imagesx($img);
    $h = imagesy($img);
    if ($w <= $max_width) {
        return $img;
    }
    $nh = (int) round($h * $max_width / $w);
    $out = imagecreatetruecolor($max_width, $nh);
    imagealphablending($out, false);
    imagesavealpha($out, true);
    imagecopyresampled($out, $img, 0, 0, 0, 0, $max_width, $nh, $w, $h);
    return $out;
}

/** Photos de téléphone : appliquer la rotation indiquée dans les données EXIF. */
function fix_orientation(GdImage $img, string $path, int $type): GdImage
{
    if ($type !== IMAGETYPE_JPEG || !function_exists('exif_read_data')) {
        return $img;
    }
    $exif = @exif_read_data($path);
    return match ((int) ($exif['Orientation'] ?? 1)) {
        3 => imagerotate($img, 180, 0),
        6 => imagerotate($img, -90, 0),
        8 => imagerotate($img, 90, 0),
        default => $img,
    };
}

function ensure_upload_dir(string $dir): void
{
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException("Le dossier des images n'a pas pu être créé.");
    }
    // Par sécurité : aucun script ne peut s'exécuter dans le dossier des images.
    $htaccess = ROOT_DIR . '/public/uploads/.htaccess';
    if (!is_file($htaccess)) {
        file_put_contents($htaccess, "Options -Indexes\n<IfModule mod_php.c>\n    php_flag engine off\n</IfModule>\n"
            . "<FilesMatch \"\\.(php\\d?|phtml|phar|cgi|pl|py|sh)$\">\n    Require all denied\n</FilesMatch>\n");
    }
}

/** Images de public/uploads/ citées dans un texte HTML. */
function uploads_in_html(string $html): array
{
    preg_match_all('#/uploads/[\w/-]+\.webp#', $html, $m);
    return array_values(array_unique($m[0]));
}

/** L'image est-elle encore utilisée (article, y compris corbeille, ou galerie) ? */
function upload_in_use(string $src): bool
{
    $stmt = db()->prepare('SELECT (SELECT COUNT(*) FROM posts WHERE image = :src OR instr(body, :src) > 0)
        + (SELECT COUNT(*) FROM gallery WHERE file = :src)
        + (SELECT COUNT(*) FROM products WHERE instr(images, :src) > 0 OR instr(body, :src) > 0 OR instr(short, :src) > 0)');
    $stmt->execute(['src' => $src]);
    return (int) $stmt->fetchColumn() > 0;
}

/** Supprime les images qui ne sont plus utilisées nulle part. */
function delete_unused_uploads(array $srcs): void
{
    foreach (array_unique($srcs) as $src) {
        if ($src !== '' && !upload_in_use($src)) {
            delete_upload($src);
        }
    }
}

/** Photos déjà envoyées (articles et galerie), les plus récentes d'abord : pour les réutiliser dans un article. */
function list_uploads(int $limit = 300): array
{
    $files = [];
    foreach (['articles', 'galerie'] as $folder) {
        foreach (glob(ROOT_DIR . '/public/uploads/' . $folder . '/*.webp') ?: [] as $file) {
            if (str_ends_with($file, '-mini.webp')) {
                continue;
            }
            $files[$file] = filemtime($file);
        }
    }
    arsort($files);
    $list = [];
    foreach (array_slice(array_keys($files), 0, $limit) as $file) {
        $src = substr($file, strlen(ROOT_DIR . '/public'));
        $mini = preg_replace('/\.webp$/', '-mini.webp', $file);
        [$w, $h] = @getimagesize($file) ?: [0, 0];
        $list[] = ['src' => $src, 'thumb' => is_file($mini) ? substr($mini, strlen(ROOT_DIR . '/public')) : $src, 'width' => $w, 'height' => $h];
    }
    return $list;
}

/** Supprime un fichier de public/uploads/ (et sa miniature). */
function delete_upload(string $src): void
{
    if (!preg_match('#^/uploads/[\w/-]+\.webp$#', $src)) {
        return;
    }
    foreach ([$src, preg_replace('/\.webp$/', '-mini.webp', $src)] as $path) {
        $file = ROOT_DIR . '/public' . $path;
        if (is_file($file)) {
            @unlink($file);
        }
    }
}

function upload_limit_mb(): int
{
    $parse = function (string $v): int {
        $n = (int) $v;
        return match (strtolower(substr(trim($v), -1))) { 'g' => $n * 1024, 'm' => $n, 'k' => max(1, intdiv($n, 1024)), default => max(1, intdiv($n, 1048576)) };
    };
    return min($parse((string) ini_get('upload_max_filesize')), $parse((string) ini_get('post_max_size')));
}
