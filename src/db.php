<?php
// Base de données SQLite (fichier storage/site.sqlite, hors Git) : articles, galerie, comptes.
// Créée et remplie automatiquement au premier accès avec les articles d'origine (src/posts.php).
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }
    $file = storage_dir() . '/site.sqlite';
    $pdo = new PDO('sqlite:' . $file, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON; PRAGMA journal_mode = WAL; PRAGMA busy_timeout = 3000;');
    // Mises à jour du schéma, numérotées, appliquées une seule fois et sans rien effacer :
    // les articles, comptes et photos déjà enregistrés sont conservés.
    $version = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
    $migrations = [
        1 => function (PDO $pdo) { // base neuve : tables et import des articles d'origine
            db_migrate($pdo);
            db_seed_posts($pdo);
        },
        2 => function (PDO $pdo) { // corbeille : un article supprimé peut être restauré
            $pdo->exec('ALTER TABLE posts ADD COLUMN deleted_at TEXT');
        },
        3 => function (PDO $pdo) { // boutique et catégories du blog
            $pdo->exec("ALTER TABLE posts ADD COLUMN categories TEXT NOT NULL DEFAULT ''");
            $pdo->exec(<<<'SQL'
                CREATE TABLE IF NOT EXISTS products (
                    id            INTEGER PRIMARY KEY,
                    slug          TEXT NOT NULL UNIQUE,
                    name          TEXT NOT NULL,
                    price         REAL,
                    regular_price REAL,
                    stock         TEXT NOT NULL DEFAULT 'instock' CHECK (stock IN ('instock', 'onbackorder', 'outofstock')),
                    categories    TEXT NOT NULL DEFAULT '',
                    creator       TEXT NOT NULL DEFAULT '',
                    images        TEXT NOT NULL DEFAULT '[]',
                    short         TEXT NOT NULL DEFAULT '',
                    body          TEXT NOT NULL DEFAULT '',
                    title         TEXT NOT NULL DEFAULT '',
                    description   TEXT NOT NULL DEFAULT '',
                    status        TEXT NOT NULL DEFAULT 'draft' CHECK (status IN ('draft', 'published')),
                    position      INTEGER NOT NULL DEFAULT 0,
                    created_at    TEXT NOT NULL,
                    updated_at    TEXT NOT NULL,
                    old_urls      TEXT NOT NULL DEFAULT '',
                    deleted_at    TEXT
                );
            SQL);
            db_seed_post_categories($pdo);
            db_seed_products($pdo);
        },
        4 => function (PDO $pdo) { // création cachée : visible seulement avec le lien direct (commande personnalisée, test)
            $pdo->exec('ALTER TABLE products ADD COLUMN hidden INTEGER NOT NULL DEFAULT 0');
        },
    ];
    foreach ($migrations as $target => $migrate) {
        if ($version < $target) {
            $pdo->beginTransaction();
            $migrate($pdo);
            $pdo->exec('PRAGMA user_version = ' . $target);
            $pdo->commit();
            $version = $target;
        }
    }
    @chmod($file, 0600);
    return $pdo;
}

function db_migrate(PDO $pdo): void
{
    $pdo->exec(<<<'SQL'
        CREATE TABLE IF NOT EXISTS users (
            id            INTEGER PRIMARY KEY,
            email         TEXT NOT NULL UNIQUE,
            name          TEXT NOT NULL,
            password_hash TEXT NOT NULL,
            created_at    TEXT NOT NULL
        );
        CREATE TABLE IF NOT EXISTS posts (
            id           INTEGER PRIMARY KEY,
            slug         TEXT NOT NULL UNIQUE,
            h1           TEXT NOT NULL,
            title        TEXT NOT NULL DEFAULT '',
            description  TEXT NOT NULL DEFAULT '',
            excerpt      TEXT NOT NULL DEFAULT '',
            body         TEXT NOT NULL DEFAULT '',
            image        TEXT NOT NULL DEFAULT '',
            status       TEXT NOT NULL DEFAULT 'draft' CHECK (status IN ('draft', 'published')),
            published_at TEXT NOT NULL,
            updated_at   TEXT NOT NULL,
            old_urls     TEXT NOT NULL DEFAULT ''
        );
        CREATE TABLE IF NOT EXISTS login_attempts (
            ip_hash    TEXT NOT NULL,
            created_at INTEGER NOT NULL
        );
        CREATE TABLE IF NOT EXISTS gallery (
            id         INTEGER PRIMARY KEY,
            file       TEXT NOT NULL,
            thumb      TEXT NOT NULL,
            width      INTEGER NOT NULL,
            height     INTEGER NOT NULL,
            caption    TEXT NOT NULL DEFAULT '',
            position   INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL
        );
    SQL);
}

/** Catégories des articles d'origine (src/posts.php). */
function db_seed_post_categories(PDO $pdo): void
{
    $update = $pdo->prepare('UPDATE posts SET categories = ? WHERE slug = ?');
    foreach (require __DIR__ . '/posts.php' as $slug => $post) {
        $update->execute([implode(',', $post['categories'] ?? []), $slug]);
    }
}

/** Créations d'origine de la boutique WooCommerce (src/products.php). */
function db_seed_products(PDO $pdo): void
{
    $insert = $pdo->prepare('INSERT OR IGNORE INTO products
        (slug, name, price, regular_price, stock, categories, creator, images, short, body, status, position, created_at, updated_at, old_urls)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'published\', ?, ?, ?, ?)');
    $position = 0;
    foreach (require __DIR__ . '/products.php' as $slug => $p) {
        $insert->execute([
            $slug, $p['name'], $p['price'], $p['regular_price'], $p['stock'], implode(',', $p['categories']), $p['creator'],
            json_encode($p['images'], JSON_UNESCAPED_SLASHES), sanitize_html($p['short']), sanitize_html($p['body']),
            ++$position, $p['date'], $p['date'], implode("\n", $p['old_urls']),
        ]);
    }
}

/** Importe les articles d'origine : métadonnées de src/posts.php, texte rendu depuis templates/posts/. */
function db_seed_posts(PDO $pdo): void
{
    $insert = $pdo->prepare('INSERT OR IGNORE INTO posts
        (slug, h1, title, description, excerpt, body, image, status, published_at, updated_at, old_urls)
        VALUES (?, ?, ?, ?, ?, ?, ?, \'published\', ?, ?, ?)');
    foreach (require __DIR__ . '/posts.php' as $slug => $post) {
        $file = ROOT_DIR . '/templates/posts/' . $slug . '.php';
        if (!is_file($file)) {
            continue;
        }
        ob_start();
        require $file;
        $html = (string) ob_get_clean();
        // Vidéos : marqueur [video:ID] ; images du site : adresse sans le paramètre de cache.
        $html = preg_replace('#<div class="video" data-video="([\w-]+)">.*?</a></div>#s', '<p>[video:$1]</p>', $html);
        $html = preg_replace('#(/assets/img/[\w-]+\.webp)\?v=\d+#', '$1', $html);
        $insert->execute([
            $slug, $post['h1'], $post['title'], $post['description'], $post['excerpt'],
            sanitize_html($html), $post['image'] !== '' ? '/assets/img/' . $post['image'] . '.webp' : '',
            $post['date'], $post['date'], implode("\n", $post['old_urls'] ?? []),
        ]);
    }
}
