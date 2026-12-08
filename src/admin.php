<?php
// Administration du site (/admin/) : articles, galerie de l'atelier, comptes.
// Accès protégé par mot de passe ; premier compte créé avec la clé de storage/setup-key.txt.
declare(strict_types=1);

const ADMIN_SESSION_IDLE   = 43200; // 12 h d'inactivité avant déconnexion (le temps d'écrire un long article)
const ADMIN_LOGIN_ATTEMPTS = 8;     // essais de mot de passe…
const ADMIN_LOGIN_WINDOW   = 900;   // …par adresse IP et par quart d'heure
const ADMIN_PASSWORD_MIN   = 10;

function admin_dispatch(string $path): void
{
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store');
    header('X-Frame-Options: DENY');
    header("Content-Security-Policy: frame-ancestors 'none'; object-src 'none'; base-uri 'self'");

    if (!str_ends_with($path, '/')) {
        redirect($path . '/', 302);
        return;
    }
    admin_session_start();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    // Envoi trop lourd : PHP vide alors $_POST et $_FILES, on le signale clairement.
    if ($method === 'POST' && !$_POST && !$_FILES && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $message = 'Envoi trop lourd (maximum ' . upload_limit_mb() . ' Mo au total). Envoyez moins de photos à la fois.';
        if (str_starts_with($path, '/admin/image/')) {
            admin_json(['error' => $message], 413);
            return;
        }
        admin_flash('error', $message);
        $back = (string) parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_PATH);
        redirect(str_starts_with($back, '/admin/') ? $back : '/admin/', 303);
        return;
    }
    if ($method === 'POST' && !hash_equals(admin_csrf(), (string) ($_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) {
        http_response_code(400);
        admin_render('message', [
            'title'   => 'Session expirée',
            'message' => 'La page a expiré. Revenez en arrière, rechargez la page puis recommencez.',
        ]);
        return;
    }

    if (admin_user_count() === 0) {
        admin_setup();
        return;
    }
    if ($path === '/admin/connexion/') {
        admin_login();
        return;
    }
    $user = admin_current_user();
    if (!$user) {
        redirect('/admin/connexion/', 303);
        return;
    }
    $GLOBALS['admin_user'] = $user;

    if ($path === '/admin/deconnexion/' && $method === 'POST') {
        $_SESSION = [];
        session_destroy();
        redirect('/admin/connexion/', 303);
        return;
    }

    if (str_starts_with($path, '/admin/boutique/')) {
        if (!admin_shop_dispatch($path)) {
            admin_not_found();
        }
        return;
    }

    match (true) {
        $path === '/admin/'                                                    => admin_posts_list(),
        $path === '/admin/articles/nouveau/'                                   => admin_post_edit(null),
        (bool) preg_match('#^/admin/articles/(\d+)/$#', $path, $m)             => admin_post_edit((int) $m[1]),
        (bool) preg_match('#^/admin/articles/(\d+)/apercu/$#', $path, $m)      => admin_post_preview((int) $m[1]),
        (bool) preg_match('#^/admin/articles/(\d+)/supprimer/$#', $path, $m)   => admin_post_delete((int) $m[1]),
        (bool) preg_match('#^/admin/articles/(\d+)/restaurer/$#', $path, $m)   => admin_post_restore((int) $m[1]),
        (bool) preg_match('#^/admin/articles/(\d+)/effacer/$#', $path, $m)     => admin_post_purge((int) $m[1]),
        $path === '/admin/articles/apercu/'                                    => admin_post_preview_unsaved(),
        $path === '/admin/corbeille/'                                          => admin_trash(),
        $path === '/admin/image/'                                              => admin_image_upload(),
        $path === '/admin/medias/'                                             => admin_json(['items' => list_uploads()]),
        $path === '/admin/sauvegarde/'                                         => admin_backup(),
        $path === '/admin/galerie/'                                            => admin_gallery(),
        $path === '/admin/compte/'                                             => admin_account(),
        default                                                                => admin_not_found(),
    };
}

// ---------------------------------------------------------------------------
// Session, sécurité
// ---------------------------------------------------------------------------

function admin_session_start(): void
{
    $https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    // Sessions dans storage/ : la durée de vie n'est pas raccourcie par le nettoyage de l'hébergeur.
    session_save_path(storage_dir('sessions'));
    ini_set('session.gc_maxlifetime', (string) ADMIN_SESSION_IDLE);
    ini_set('session.use_strict_mode', '1');
    session_name('ta_admin');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/admin/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
    if (isset($_SESSION['seen']) && time() - $_SESSION['seen'] > ADMIN_SESSION_IDLE) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['seen'] = time();
}

function admin_csrf(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function admin_csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(admin_csrf()) . '">';
}

function admin_user_count(): int
{
    return (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
}

function admin_current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $stmt = db()->prepare('SELECT id, email, name FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

function admin_log_in(int $user_id): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user_id;
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function admin_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function admin_ip_hash(): string
{
    return hash_hmac('sha256', $_SERVER['REMOTE_ADDR'] ?? '', form_secret());
}

function admin_login_blocked(): bool
{
    $db = db();
    $db->prepare('DELETE FROM login_attempts WHERE created_at < ?')->execute([time() - ADMIN_LOGIN_WINDOW]);
    $stmt = $db->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip_hash = ?');
    $stmt->execute([admin_ip_hash()]);
    return (int) $stmt->fetchColumn() >= ADMIN_LOGIN_ATTEMPTS;
}

// ---------------------------------------------------------------------------
// Premier accès, connexion, compte
// ---------------------------------------------------------------------------

/** Clé de première installation : générée dans storage/setup-key.txt, lisible via le gestionnaire de fichiers d'Hostinger. */
function admin_setup_key(): string
{
    $file = storage_dir() . '/setup-key.txt';
    if (!is_file($file)) {
        $key = implode('-', str_split(strtoupper(bin2hex(random_bytes(8))), 4));
        file_put_contents($file, $key . "\n", LOCK_EX);
        @chmod($file, 0600);
    }
    return trim((string) file_get_contents($file));
}

function admin_setup(): void
{
    $key = admin_setup_key();
    $values = ['name' => '', 'email' => ''];
    $errors = [];
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $values = ['name' => clean_line($_POST['name'] ?? '', 80), 'email' => strtolower(clean_line($_POST['email'] ?? '', 120))];
        if (admin_login_blocked()) {
            $errors[] = 'Trop d’essais. Réessayez dans un quart d’heure.';
        } elseif (!hash_equals($key, strtoupper(trim((string) ($_POST['key'] ?? ''))))) {
            db()->prepare('INSERT INTO login_attempts (ip_hash, created_at) VALUES (?, ?)')->execute([admin_ip_hash(), time()]);
            $errors[] = 'Clé d’installation incorrecte.';
        }
        $errors = array_merge($errors, admin_user_errors($values, (string) ($_POST['password'] ?? ''), (string) ($_POST['password2'] ?? '')));
        if (!$errors) {
            $id = admin_create_user($values, (string) $_POST['password']);
            @unlink(storage_dir() . '/setup-key.txt');
            admin_log_in($id);
            admin_flash('ok', 'Bienvenue ! Votre compte est créé.');
            redirect('/admin/', 303);
            return;
        }
    }
    admin_render('setup', ['title' => 'Première connexion', 'values' => $values, 'errors' => $errors]);
}

function admin_user_errors(array $values, string $password, string $password2, ?int $except_id = null): array
{
    $errors = [];
    if ($values['name'] === '') {
        $errors[] = 'Indiquez un nom.';
    }
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Adresse e-mail invalide.';
    } else {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
        $stmt->execute([$values['email'], $except_id ?? 0]);
        if ($stmt->fetch()) {
            $errors[] = 'Un compte existe déjà avec cette adresse.';
        }
    }
    $errors = array_merge($errors, admin_password_errors($password, $password2));
    return $errors;
}

function admin_password_errors(string $password, string $password2): array
{
    if (mb_strlen($password) < ADMIN_PASSWORD_MIN) {
        return ['Le mot de passe doit contenir au moins ' . ADMIN_PASSWORD_MIN . ' caractères.'];
    }
    if ($password !== $password2) {
        return ['Les deux mots de passe ne sont pas identiques.'];
    }
    return [];
}

function admin_create_user(array $values, string $password): int
{
    db()->prepare('INSERT INTO users (email, name, password_hash, created_at) VALUES (?, ?, ?, ?)')
        ->execute([$values['email'], $values['name'], password_hash($password, PASSWORD_DEFAULT), date('c')]);
    return (int) db()->lastInsertId();
}

function admin_login(): void
{
    if (admin_current_user()) {
        redirect('/admin/', 303);
        return;
    }
    $email = '';
    $error = null;
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $email = strtolower(clean_line($_POST['email'] ?? '', 120));
        if (admin_login_blocked()) {
            $error = 'Trop d’essais. Réessayez dans un quart d’heure.';
        } else {
            $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            // Vérification même si le compte n'existe pas : même durée de réponse.
            $ok = password_verify((string) ($_POST['password'] ?? ''), $user['password_hash'] ?? '$2y$10$' . str_repeat('x', 53));
            if ($user && $ok) {
                if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                    db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                        ->execute([password_hash((string) $_POST['password'], PASSWORD_DEFAULT), $user['id']]);
                }
                db()->prepare('DELETE FROM login_attempts WHERE ip_hash = ?')->execute([admin_ip_hash()]);
                admin_log_in((int) $user['id']);
                redirect('/admin/', 303);
                return;
            }
            db()->prepare('INSERT INTO login_attempts (ip_hash, created_at) VALUES (?, ?)')->execute([admin_ip_hash(), time()]);
            $error = 'E-mail ou mot de passe incorrect.';
        }
    }
    admin_render('login', ['title' => 'Connexion', 'email' => $email, 'error' => $error]);
}

function admin_account(): void
{
    $me = $GLOBALS['admin_user'];
    $errors = [];
    $new_user = ['name' => '', 'email' => ''];
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $action = $_POST['action'] ?? '';
        if ($action === 'password') {
            $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
            $stmt->execute([$me['id']]);
            if (!password_verify((string) ($_POST['current'] ?? ''), (string) $stmt->fetchColumn())) {
                $errors[] = 'Mot de passe actuel incorrect.';
            }
            $errors = array_merge($errors, admin_password_errors((string) ($_POST['password'] ?? ''), (string) ($_POST['password2'] ?? '')));
            if (!$errors) {
                db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                    ->execute([password_hash((string) $_POST['password'], PASSWORD_DEFAULT), $me['id']]);
                session_regenerate_id(true);
                admin_flash('ok', 'Mot de passe modifié.');
                redirect('/admin/compte/', 303);
                return;
            }
        } elseif ($action === 'add') {
            $new_user = ['name' => clean_line($_POST['name'] ?? '', 80), 'email' => strtolower(clean_line($_POST['email'] ?? '', 120))];
            $errors = admin_user_errors($new_user, (string) ($_POST['password'] ?? ''), (string) ($_POST['password2'] ?? ''));
            if (!$errors) {
                admin_create_user($new_user, (string) $_POST['password']);
                admin_flash('ok', 'Compte créé pour ' . $new_user['name'] . '. Communiquez-lui son mot de passe de vive voix.');
                redirect('/admin/compte/', 303);
                return;
            }
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id !== (int) $me['id']) {
                db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
                admin_flash('ok', 'Compte supprimé.');
            }
            redirect('/admin/compte/', 303);
            return;
        }
    }
    $users = db()->query('SELECT id, name, email, created_at FROM users ORDER BY id')->fetchAll();
    admin_render('account', ['title' => 'Comptes', 'users' => $users, 'errors' => $errors, 'new_user' => $new_user]);
}

// ---------------------------------------------------------------------------
// Articles
// ---------------------------------------------------------------------------

function admin_posts_list(): void
{
    $posts = db()->query('SELECT id, slug, h1, status, published_at, updated_at, image FROM posts
        WHERE deleted_at IS NULL ORDER BY published_at DESC, id DESC')->fetchAll();
    $trash = (int) db()->query('SELECT COUNT(*) FROM posts WHERE deleted_at IS NOT NULL')->fetchColumn();
    admin_render('posts', ['title' => 'Articles', 'posts' => $posts, 'trash' => $trash]);
}

function admin_find_post(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM posts WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/** Champs du formulaire d'article, nettoyés. */
function admin_post_input(): array
{
    $input = [
        'h1'           => clean_line((string) ($_POST['h1'] ?? ''), 200),
        'slug'         => slugify((string) ($_POST['slug'] ?? '')),
        'excerpt'      => clean_line((string) ($_POST['excerpt'] ?? ''), 400),
        'title'        => clean_line((string) ($_POST['title'] ?? ''), 120),
        'description'  => clean_line((string) ($_POST['description'] ?? ''), 300),
        'status'       => ($_POST['status'] ?? '') === 'published' ? 'published' : 'draft',
        'published_at' => (string) ($_POST['published_at'] ?? ''),
        'body'         => sanitize_html((string) ($_POST['body'] ?? '')),
        'categories'   => implode(',', array_intersect((array) ($_POST['categories'] ?? []), array_keys(POST_CATEGORIES))),
    ];
    if ($input['slug'] === '') {
        $input['slug'] = slugify($input['h1']);
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $input['published_at']) || !strtotime($input['published_at'])) {
        $input['published_at'] = date('Y-m-d');
    }
    return $input;
}

function admin_post_edit(?int $id): void
{
    $row = $id ? admin_find_post($id) : null;
    if ($id && !$row) {
        admin_not_found();
        return;
    }
    $post = $row ?? [
        'id' => null, 'slug' => '', 'h1' => '', 'title' => '', 'description' => '', 'excerpt' => '', 'body' => '',
        'image' => '', 'status' => 'draft', 'published_at' => date('Y-m-d'), 'old_urls' => '', 'categories' => '',
    ];
    $errors = [];

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $input = admin_post_input();
        if ($input['h1'] === '') {
            $errors[] = 'Le titre est obligatoire.';
        }
        if ($input['status'] === 'published' && trim(strip_tags($input['body'])) === '' && !str_contains($input['body'], '[video:')) {
            $errors[] = 'L’article est vide : ajoutez du texte avant de le publier.';
        }
        $errors = array_merge($errors, admin_slug_errors($input['slug'], $id));

        $post = array_merge($post, $input);
        if (!$errors) {
            // Image de couverture
            try {
                // L'ancienne image n'est effacée qu'après l'enregistrement, et seulement si elle ne sert plus ailleurs.
                if (!empty($_POST['remove_image'])) {
                    $post['image'] = '';
                }
                if (($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $post['image'] = save_uploaded_image($_FILES['image'], 'articles', 1200)['src'];
                }
            } catch (RuntimeException $exception) {
                $errors[] = 'Image de couverture : ' . $exception->getMessage();
            }
        }
        if (!$errors) {
            // Adresse modifiée après publication : l'ancienne redirige vers la nouvelle.
            $old_urls = array_filter(explode("\n", $row['old_urls'] ?? ''));
            if ($row && $row['slug'] !== $post['slug'] && $row['status'] === 'published') {
                $old_urls[] = $row['slug'];
            }
            $old_urls = implode("\n", array_unique(array_diff($old_urls, [$post['slug']])));
            $fields = [$post['slug'], $post['h1'], $post['title'], $post['description'], $post['excerpt'], $post['body'],
                $post['image'], $post['status'], $post['published_at'], date('Y-m-d H:i:s'), $old_urls, $post['categories']];
            if ($row) {
                db()->prepare('UPDATE posts SET slug = ?, h1 = ?, title = ?, description = ?, excerpt = ?, body = ?, image = ?,
                    status = ?, published_at = ?, updated_at = ?, old_urls = ?, categories = ? WHERE id = ?')->execute([...$fields, $id]);
            } else {
                db()->prepare('INSERT INTO posts (slug, h1, title, description, excerpt, body, image, status, published_at, updated_at, old_urls, categories)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute($fields);
                $id = (int) db()->lastInsertId();
            }
            // Images retirées de l'article (couverture remplacée, photo supprimée du texte) et utilisées nulle part ailleurs.
            if ($row) {
                $removed = array_diff([$row['image'], ...uploads_in_html($row['body'])], [$post['image'], ...uploads_in_html($post['body'])]);
                delete_unused_uploads($removed);
            }
            $scheduled = $post['status'] === 'published' && $post['published_at'] > date('Y-m-d');
            admin_flash('ok', match (true) {
                $scheduled                        => 'Article enregistré : il sera publié automatiquement le ' . date_fr($post['published_at']) . '.',
                $post['status'] === 'published'   => 'Article enregistré et publié.',
                default                           => 'Brouillon enregistré (pas encore visible sur le site).',
            });
            redirect('/admin/articles/' . $id . '/?enregistre=1', 303);
            return;
        }
    }

    admin_render('edit', [
        'title'       => $id ? 'Modifier l’article' : 'Nouvel article',
        'post'        => $post,
        'editor_body' => body_for_editor($post['body']),
        'errors'      => $errors,
        'saved'       => isset($_GET['enregistre']),
    ]);
}

/** Adresse libre ? Pas de conflit avec une page du site, une redirection ou un autre article. */
function admin_slug_errors(string $slug, ?int $id): array
{
    if ($slug === '') {
        return ['Indiquez une adresse pour l’article.'];
    }
    $static = require ROOT_DIR . '/src/pages.php';
    $taken = isset($static[$slug]) || in_array($slug, ['admin', 'uploads', 'assets', 'sitemap.xml', 'robots.txt'], true)
        || isset((require ROOT_DIR . '/src/redirects.php')[$slug]);
    // Autre article (y compris dans la corbeille), ou ancienne adresse d'un autre article qui redirige vers lui.
    $stmt = db()->prepare("SELECT deleted_at FROM posts WHERE id != :id
        AND (slug = :slug OR instr(char(10) || old_urls || char(10), char(10) || :slug || char(10)) > 0)");
    $stmt->execute(['id' => $id ?? 0, 'slug' => $slug]);
    $other = $stmt->fetch();
    if ($taken || $other) {
        return ['L’adresse « /' . $slug . '/ » est déjà utilisée' . ($other && $other['deleted_at'] ? ' (par un article de la corbeille)' : '')
            . ' : choisissez-en une autre.'];
    }
    return [];
}

/** Dans l'éditeur, le marqueur [video:ID] s'affiche comme une vignette non modifiable. */
function body_for_editor(string $html): string
{
    return preg_replace_callback('#(?:<p>)?\[video:([\w-]{6,20})\](?:</p>)?#', fn (array $m) =>
        '<figure class="video-ph" data-video="' . e($m[1]) . '" contenteditable="false">'
        . '<img src="https://i.ytimg.com/vi/' . e($m[1]) . '/hqdefault.jpg" alt="">'
        . '<figcaption>Vidéo YouTube</figcaption></figure>', $html);
}

function admin_post_preview(int $id): void
{
    $row = admin_find_post($id);
    if (!$row) {
        admin_not_found();
        return;
    }
    $page = post_page($row['slug'], post_from_row($row)) + ['slug' => $row['slug'], 'noindex' => true, 'preview' => $row['status']];
    render('post', $page);
}

/** Aperçu des modifications en cours, sans rien enregistrer (bouton « Aperçu » de l'éditeur). */
function admin_post_preview_unsaved(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        redirect('/admin/', 303);
        return;
    }
    $input = admin_post_input();
    $row = admin_find_post((int) ($_POST['id'] ?? 0));
    $input['image'] = empty($_POST['remove_image']) ? ($row['image'] ?? '') : '';
    $input['h1'] = $input['h1'] !== '' ? $input['h1'] : 'Sans titre';
    $post = post_from_row($input + ['id' => 0, 'updated_at' => date('Y-m-d'), 'old_urls' => '']);
    render('post', post_page($input['slug'], $post) + ['slug' => $input['slug'], 'noindex' => true, 'preview' => 'unsaved']);
}

/** Mise à la corbeille : l'article disparaît du site mais peut être restauré. */
function admin_post_delete(int $id): void
{
    $row = admin_find_post($id);
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $row) {
        db()->prepare('UPDATE posts SET deleted_at = ? WHERE id = ?')->execute([date('Y-m-d H:i:s'), $id]);
        admin_flash('ok', 'Article « ' . $row['h1'] . ' » mis à la corbeille. Vous pouvez le restaurer depuis la corbeille.');
    }
    redirect('/admin/', 303);
}

function admin_post_restore(int $id): void
{
    $row = admin_find_post($id);
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $row) {
        db()->prepare('UPDATE posts SET deleted_at = NULL WHERE id = ?')->execute([$id]);
        admin_flash('ok', 'Article « ' . $row['h1'] . ' » restauré.');
    }
    redirect('/admin/corbeille/', 303);
}

/** Suppression définitive depuis la corbeille (et des photos qui ne servent plus nulle part). */
function admin_post_purge(int $id): void
{
    $row = admin_find_post($id);
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $row && $row['deleted_at']) {
        db()->prepare('DELETE FROM posts WHERE id = ?')->execute([$id]);
        delete_unused_uploads([$row['image'], ...uploads_in_html($row['body'])]);
        admin_flash('ok', 'Article « ' . $row['h1'] . ' » supprimé définitivement.');
    }
    redirect('/admin/corbeille/', 303);
}

function admin_trash(): void
{
    $posts = db()->query('SELECT id, slug, h1, status, published_at, deleted_at, image FROM posts
        WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC')->fetchAll();
    admin_render('trash', ['title' => 'Corbeille', 'posts' => $posts]);
}

// ---------------------------------------------------------------------------
// Sauvegarde : un fichier ZIP avec la base (articles, comptes, galerie) et toutes les photos envoyées.
// ---------------------------------------------------------------------------

function admin_backup(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        admin_render('backup', ['title' => 'Sauvegarde', 'zip' => class_exists('ZipArchive')]);
        return;
    }
    if (!class_exists('ZipArchive')) {
        admin_flash('error', 'La sauvegarde ZIP n’est pas disponible sur cet hébergement (extension PHP « zip »).');
        redirect('/admin/sauvegarde/', 303);
        return;
    }
    @set_time_limit(300);
    $dir = storage_dir('backup');
    foreach (glob($dir . '/*') ?: [] as $old) {
        @unlink($old); // sauvegardes temporaires précédentes
    }
    $copy = $dir . '/site.sqlite';
    $zip_file = $dir . '/sauvegarde.zip';
    try {
        // Copie cohérente de la base, même pendant une écriture.
        db()->exec("VACUUM INTO '" . str_replace("'", "''", $copy) . "'");
        $zip = new ZipArchive();
        if ($zip->open($zip_file, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('création du fichier ZIP impossible');
        }
        $zip->addFile($copy, 'storage/site.sqlite');
        $uploads = ROOT_DIR . '/public/uploads';
        if (is_dir($uploads)) {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($uploads, FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if ($file->isFile()) {
                    $zip->addFile($file->getPathname(), 'public/uploads/' . substr($file->getPathname(), strlen($uploads) + 1));
                }
            }
        }
        $zip->addFromString('LISEZ-MOI.txt', admin_backup_readme());
        if (!$zip->close()) {
            throw new RuntimeException('écriture du fichier ZIP impossible');
        }
    } catch (Throwable $exception) {
        @unlink($copy);
        @unlink($zip_file);
        admin_flash('error', 'La sauvegarde a échoué : ' . $exception->getMessage());
        redirect('/admin/sauvegarde/', 303);
        return;
    }
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="figiko-sauvegarde-' . date('Y-m-d') . '.zip"');
    header('Content-Length: ' . filesize($zip_file));
    readfile($zip_file);
    @unlink($copy);
    @unlink($zip_file);
}

function admin_backup_readme(): string
{
    return "Sauvegarde du site " . config('brand') . " du " . date('d/m/Y à H:i') . "\n\n"
        . "Contenu :\n"
        . "- storage/site.sqlite : articles, comptes d'administration, galerie\n"
        . "- public/uploads/ : toutes les photos envoyées depuis l'administration\n\n"
        . "Restauration (Hostinger, gestionnaire de fichiers) :\n"
        . "1. Envoyer ce ZIP à la racine du site et l'extraire en remplaçant les fichiers existants.\n"
        . "2. Supprimer, s'ils existent, storage/site.sqlite-wal et storage/site.sqlite-shm.\n"
        . "3. Ouvrir /admin/ et vérifier les articles.\n";
}

/** Image insérée dans le texte d'un article (appel depuis l'éditeur, réponse JSON). */
function admin_image_upload(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        admin_json(['error' => 'Méthode non autorisée.'], 405);
        return;
    }
    try {
        $img = save_uploaded_image($_FILES['image'] ?? [], 'articles', 1200);
        admin_json($img);
    } catch (RuntimeException $exception) {
        admin_json(['error' => $exception->getMessage()], 422);
    }
}

// ---------------------------------------------------------------------------
// Galerie
// ---------------------------------------------------------------------------

function admin_gallery(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $db = db();
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'upload') {
            $files = admin_normalize_files($_FILES['photos'] ?? []);
            $position = (int) $db->query('SELECT COALESCE(MAX(position), 0) FROM gallery')->fetchColumn();
            $added = 0;
            foreach ($files as $file) {
                if ($file['error'] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                try {
                    $img = save_uploaded_image($file, 'galerie', 1600, 600);
                    $db->prepare('INSERT INTO gallery (file, thumb, width, height, caption, position, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)')
                        ->execute([$img['src'], $img['thumb'], $img['width'], $img['height'], '', ++$position, date('c')]);
                    $added++;
                } catch (RuntimeException $exception) {
                    admin_flash('error', ($file['name'] ?? 'Photo') . ' : ' . $exception->getMessage());
                }
            }
            if ($added) {
                admin_flash('ok', $added === 1 ? '1 photo ajoutée.' : $added . ' photos ajoutées.');
            } elseif (!$files) {
                admin_flash('error', 'Choisissez au moins une photo.');
            }
        } elseif ($action === 'save') {
            admin_gallery_save_captions();
            admin_flash('ok', 'Légendes enregistrées.');
        } elseif (preg_match('/^(up|down|delete):(\d+)$/', $action, $m)) {
            admin_gallery_save_captions(); // ne pas perdre les légendes en cours de saisie
            $id = (int) $m[2];
            if ($m[1] === 'delete') {
                $stmt = $db->prepare('SELECT file FROM gallery WHERE id = ?');
                $stmt->execute([$id]);
                if ($file = $stmt->fetchColumn()) {
                    $db->prepare('DELETE FROM gallery WHERE id = ?')->execute([$id]);
                    delete_unused_uploads([$file]); // gardée si un article l'utilise
                    admin_flash('ok', 'Photo supprimée.');
                }
            } else {
                // Échange avec la photo voisine, puis renumérotation 1, 2, 3…
                $ids = array_column(gallery_items(), 'id');
                $i = array_search($id, array_map('intval', $ids), true);
                $j = $m[1] === 'up' ? $i - 1 : $i + 1;
                if ($i !== false && isset($ids[$j])) {
                    [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
                }
                $stmt = $db->prepare('UPDATE gallery SET position = ? WHERE id = ?');
                foreach ($ids as $pos => $gid) {
                    $stmt->execute([$pos + 1, $gid]);
                }
            }
        }
        redirect('/admin/galerie/' . (isset($id) ? '#photo-' . $id : ''), 303);
        return;
    }
    admin_render('gallery', ['title' => 'Galerie', 'items' => gallery_items()]);
}

function admin_gallery_save_captions(): void
{
    $stmt = db()->prepare('UPDATE gallery SET caption = ? WHERE id = ?');
    foreach ((array) ($_POST['caption'] ?? []) as $id => $caption) {
        $stmt->execute([clean_line((string) $caption, 200), (int) $id]);
    }
}

/** $_FILES['x'] d'un champ multiple → liste de fichiers. */
function admin_normalize_files(array $field): array
{
    if (!isset($field['name']) || !is_array($field['name'])) {
        return $field ? [$field] : [];
    }
    $files = [];
    foreach (array_keys($field['name']) as $i) {
        $files[] = array_combine(array_keys($field), array_column(array_map(fn ($v) => (array) $v, $field), $i));
    }
    return $files;
}

// ---------------------------------------------------------------------------
// Affichage
// ---------------------------------------------------------------------------

function admin_render(string $template, array $vars): void
{
    header('Content-Type: text/html; charset=UTF-8');
    $flash = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    $user = $GLOBALS['admin_user'] ?? null;
    extract($vars, EXTR_SKIP);
    $view = ROOT_DIR . '/templates/admin/' . $template . '.php';
    require ROOT_DIR . '/templates/admin/layout.php';
}

function admin_json(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function admin_not_found(): void
{
    http_response_code(404);
    admin_render('message', ['title' => 'Page introuvable', 'message' => 'Cette page de l’administration n’existe pas.']);
}
