<?php
// Administration de la boutique (/admin/boutique/) : créations, prix, photos, disponibilité, catégories.
declare(strict_types=1);

function admin_shop_dispatch(string $path): bool
{
    $routes = [
        '#^/admin/boutique/$#'                    => fn () => admin_products_list(false),
        '#^/admin/boutique/corbeille/$#'          => fn () => admin_products_list(true),
        '#^/admin/boutique/nouveau/$#'            => fn () => admin_product_edit(null),
        '#^/admin/boutique/(\d+)/$#'              => fn ($id) => admin_product_edit((int) $id),
        '#^/admin/boutique/(\d+)/(supprimer|restaurer|effacer|dupliquer)/$#' => fn ($id, $action) => admin_product_action((int) $id, $action),
        '#^/admin/boutique/ordre/$#'              => fn () => admin_products_order(),
    ];
    foreach ($routes as $pattern => $handler) {
        if (preg_match($pattern, $path, $m)) {
            $handler(...array_slice($m, 1));
            return true;
        }
    }
    return false;
}

function admin_find_product(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function admin_products_list(bool $trash): void
{
    $rows = db()->query('SELECT * FROM products WHERE deleted_at IS ' . ($trash ? 'NOT ' : '') . 'NULL ORDER BY position, id DESC')->fetchAll();
    $trash_count = (int) db()->query('SELECT COUNT(*) FROM products WHERE deleted_at IS NOT NULL')->fetchColumn();
    admin_render('products', [
        'title'    => $trash ? 'Corbeille de la boutique' : 'Boutique',
        'products' => array_map(fn ($r) => product_from_row($r) + ['status' => $r['status']], $rows),
        'trash'    => $trash,
        'trash_count' => $trash_count,
    ]);
}

/** Texte simple (paragraphes séparés par une ligne vide) → HTML, et inversement. */
function admin_text_to_html(string $text): string
{
    $paras = preg_split('/\n\s*\n/', trim(str_replace("\r\n", "\n", $text)));
    $html = '';
    foreach ($paras as $p) {
        if (trim($p) !== '') {
            $html .= '<p>' . nl2br(e(trim($p)), false) . '</p>';
        }
    }
    return $html;
}

function admin_html_to_text(string $html): string
{
    $html = preg_replace('#<br\s*/?>#i', "\n", $html);
    $html = preg_replace('#</(p|li|h[1-6])>#i', "\n\n", $html);
    return trim(preg_replace("/\n{3,}/", "\n\n", html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8')));
}

function admin_parse_price(string $value): ?float
{
    $value = str_replace([' ', "\u{202F}", "\u{00A0}", '€'], '', str_replace(',', '.', trim($value)));
    return $value === '' || !is_numeric($value) ? null : round(max(0, (float) $value), 2);
}

function admin_product_edit(?int $id): void
{
    $row = $id ? admin_find_product($id) : null;
    if ($id && !$row) {
        admin_not_found();
        return;
    }
    $now = date('Y-m-d H:i:s');
    $product = $row ? product_from_row($row) + ['status' => $row['status']] : [
        'id' => null, 'slug' => '', 'name' => '', 'price' => null, 'regular_price' => null, 'stock' => 'instock',
        'categories' => [], 'creator' => '', 'images' => [], 'short' => '', 'body' => '', 'title' => '', 'description' => '',
        'status' => 'draft', 'old_urls' => [], 'hidden' => false,
    ];
    $errors = [];

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $images = array_values(array_filter(array_map('strval', (array) ($_POST['images'] ?? [])),
            fn ($src) => (bool) preg_match('#^/(uploads|assets/img)/[\w/.-]+\.webp$#', $src)));
        $input = [
            'name'          => clean_line((string) ($_POST['name'] ?? ''), 200),
            'slug'          => slugify((string) ($_POST['slug'] ?? '')),
            'price'         => admin_parse_price((string) ($_POST['price'] ?? '')),
            'regular_price' => admin_parse_price((string) ($_POST['regular_price'] ?? '')),
            'stock'         => array_key_exists($_POST['stock'] ?? '', STOCK_LABELS) ? $_POST['stock'] : 'instock',
            'categories'    => array_values(array_intersect((array) ($_POST['categories'] ?? []), array_keys(PRODUCT_CATEGORIES))),
            'creator'       => clean_line((string) ($_POST['creator'] ?? ''), 100),
            'images'        => array_values(array_unique($images)),
            'short'         => sanitize_html(admin_text_to_html((string) ($_POST['short'] ?? ''))),
            'body'          => sanitize_html((string) ($_POST['body'] ?? '')),
            'title'         => clean_line((string) ($_POST['title'] ?? ''), 120),
            'description'   => clean_line((string) ($_POST['description'] ?? ''), 300),
            'status'        => ($_POST['status'] ?? '') === 'published' ? 'published' : 'draft',
            'hidden'        => !empty($_POST['hidden']),
        ];
        if ($input['slug'] === '') {
            $input['slug'] = slugify($input['name']);
        }
        if ($input['name'] === '') {
            $errors[] = 'Le nom de la création est obligatoire.';
        }
        if ($input['regular_price'] !== null && ($input['price'] === null || $input['regular_price'] <= $input['price'])) {
            $input['regular_price'] = null; // un prix barré n'a de sens que s'il est supérieur au prix
        }
        if ($input['status'] === 'published' && !$input['images']) {
            $errors[] = 'Ajoutez au moins une photo avant de publier la création.';
        }
        if ($input['slug'] === '') {
            $errors[] = 'Indiquez une adresse pour la création.';
        } else {
            $stmt = db()->prepare("SELECT deleted_at FROM products WHERE id != :id
                AND (slug = :slug OR instr(char(10) || old_urls || char(10), char(10) || :slug || char(10)) > 0)");
            $stmt->execute(['id' => $id ?? 0, 'slug' => $input['slug']]);
            if ($other = $stmt->fetch()) {
                $errors[] = 'L’adresse « /produit/' . $input['slug'] . '/ » est déjà utilisée'
                    . ($other['deleted_at'] ? ' (par une création de la corbeille)' : '') . ' : choisissez-en une autre.';
            }
        }
        $product = array_merge($product, $input);
        if (!$errors) {
            $old_urls = $row ? array_filter(explode("\n", $row['old_urls'])) : [];
            if ($row && $row['slug'] !== $input['slug'] && $row['status'] === 'published') {
                $old_urls[] = $row['slug'];
            }
            $old_urls = implode("\n", array_unique(array_diff($old_urls, [$input['slug']])));
            $fields = [
                $input['slug'], $input['name'], $input['price'], $input['regular_price'], $input['stock'], implode(',', $input['categories']),
                $input['creator'], json_encode($input['images'], JSON_UNESCAPED_SLASHES), $input['short'], $input['body'],
                $input['title'], $input['description'], $input['status'], $now, $old_urls, (int) $input['hidden'],
            ];
            if ($row) {
                db()->prepare('UPDATE products SET slug = ?, name = ?, price = ?, regular_price = ?, stock = ?, categories = ?, creator = ?,
                    images = ?, short = ?, body = ?, title = ?, description = ?, status = ?, updated_at = ?, old_urls = ?, hidden = ? WHERE id = ?')
                    ->execute([...$fields, $id]);
                $before = [...(json_decode($row['images'], true) ?: []), ...uploads_in_html($row['body'])];
                $after  = [...$input['images'], ...uploads_in_html($input['body'])];
                delete_unused_uploads(array_diff($before, $after));
            } else {
                db()->exec('UPDATE products SET position = position + 1'); // nouvelle création en tête de la boutique
                db()->prepare('INSERT INTO products (slug, name, price, regular_price, stock, categories, creator, images, short, body,
                    title, description, status, updated_at, old_urls, hidden, created_at, position) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)')
                    ->execute([...$fields, $now]);
                $id = (int) db()->lastInsertId();
            }
            admin_flash('ok', $input['status'] === 'published' ? 'Création enregistrée et visible dans la boutique.' : 'Brouillon enregistré (pas encore visible dans la boutique).');
            redirect('/admin/boutique/' . $id . '/?enregistre=1', 303);
            return;
        }
    }

    admin_render('product-edit', [
        'title'       => $id ? 'Modifier la création' : 'Nouvelle création',
        'product'     => $product,
        'short_text'  => admin_html_to_text($product['short']),
        'editor_body' => body_for_editor($product['body']),
        'errors'      => $errors,
        'saved'       => isset($_GET['enregistre']),
    ]);
}

function admin_product_action(int $id, string $action): void
{
    $row = admin_find_product($id);
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !$row) {
        redirect('/admin/boutique/', 303);
        return;
    }
    $db = db();
    switch ($action) {
        case 'supprimer':
            $db->prepare('UPDATE products SET deleted_at = ? WHERE id = ?')->execute([date('Y-m-d H:i:s'), $id]);
            admin_flash('ok', '« ' . $row['name'] . ' » mis à la corbeille. Vous pouvez la restaurer depuis la corbeille de la boutique.');
            redirect('/admin/boutique/', 303);
            return;
        case 'restaurer':
            $db->prepare('UPDATE products SET deleted_at = NULL WHERE id = ?')->execute([$id]);
            admin_flash('ok', '« ' . $row['name'] . ' » restaurée.');
            redirect('/admin/boutique/corbeille/', 303);
            return;
        case 'effacer':
            if ($row['deleted_at']) {
                $db->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
                delete_unused_uploads([...(json_decode($row['images'], true) ?: []), ...uploads_in_html($row['body'])]);
                admin_flash('ok', '« ' . $row['name'] . ' » supprimée définitivement.');
            }
            redirect('/admin/boutique/corbeille/', 303);
            return;
        case 'dupliquer':
            // Copie en brouillon : pratique pour une variante (autre couleur, autre taille…).
            $slug = $row['slug'] . '-copie';
            for ($n = 2; admin_slug_taken_product($slug); $n++) {
                $slug = $row['slug'] . '-copie-' . $n;
            }
            $now = date('Y-m-d H:i:s');
            $db->exec('UPDATE products SET position = position + 1');
            $db->prepare('INSERT INTO products (slug, name, price, regular_price, stock, categories, creator, images, short, body, title,
                description, status, position, created_at, updated_at, old_urls, hidden) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'\', \'\', \'draft\', 1, ?, ?, \'\', ?)')
                ->execute([$slug, $row['name'] . ' (copie)', $row['price'], $row['regular_price'], $row['stock'], $row['categories'],
                    $row['creator'], $row['images'], $row['short'], $row['body'], $now, $now, $row['hidden']]);
            $new = (int) $db->lastInsertId();
            admin_flash('ok', 'Copie créée en brouillon : modifiez-la puis publiez-la.');
            redirect('/admin/boutique/' . $new . '/', 303);
            return;
    }
    redirect('/admin/boutique/', 303);
}

function admin_slug_taken_product(string $slug): bool
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM products WHERE slug = ?');
    $stmt->execute([$slug]);
    return (int) $stmt->fetchColumn() > 0;
}

/** Ordre de la boutique : flèches haut / bas de la liste. */
function admin_products_order(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && preg_match('/^(up|down):(\d+)$/', (string) ($_POST['move'] ?? ''), $m)) {
        $ids = array_map('intval', db()->query('SELECT id FROM products WHERE deleted_at IS NULL ORDER BY position, id DESC')->fetchAll(PDO::FETCH_COLUMN));
        $i = array_search((int) $m[2], $ids, true);
        $j = $m[1] === 'up' ? $i - 1 : $i + 1;
        if ($i !== false && isset($ids[$j])) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        }
        $stmt = db()->prepare('UPDATE products SET position = ? WHERE id = ?');
        foreach ($ids as $pos => $pid) {
            $stmt->execute([$pos + 1, $pid]);
        }
        redirect('/admin/boutique/#produit-' . $m[2], 303);
        return;
    }
    redirect('/admin/boutique/', 303);
}
