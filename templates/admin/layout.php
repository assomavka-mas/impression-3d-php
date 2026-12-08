<?php /** @var string $title @var string $view @var array $flash @var ?array $user */
$nav = ['/admin/' => 'Articles', '/admin/boutique/' => 'Boutique', '/admin/galerie/' => 'Réalisations', '/admin/compte/' => 'Comptes', '/admin/sauvegarde/' => 'Sauvegarde'];
$current_path = parse_url($_SERVER['REQUEST_URI'] ?? '/admin/', PHP_URL_PATH);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($title) ?> · Administration <?= e(config('brand')) ?></title>
    <link rel="icon" type="image/png" sizes="32x32" href="<?= e(asset('/assets/img/favicon-32.png')) ?>">
    <link rel="stylesheet" href="<?= e(asset('/assets/admin/admin.css')) ?>">
</head>
<body class="admin<?= $user ? '' : ' admin-guest' ?>">
<?php if ($user): ?>
    <header class="admin-header">
        <a class="admin-brand" href="/admin/"><img src="<?= e(asset(config('logo'))) ?>" alt="" width="70" height="32"> Administration</a>
        <nav aria-label="Administration">
<?php foreach ($nav as $href => $label):
    $active = $href === '/admin/' ? ($current_path === '/admin/' || str_starts_with($current_path, '/admin/articles/') || $current_path === '/admin/corbeille/') : str_starts_with($current_path, $href); ?>
            <a href="<?= e($href) ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
<?php endforeach; ?>
            <a href="/" target="_blank" rel="noopener">Voir le site ↗</a>
        </nav>
        <form method="post" action="/admin/deconnexion/" class="admin-logout">
            <?= admin_csrf_field() ?>
            <span><?= e($user['name']) ?></span>
            <button type="submit" class="link-button">Se déconnecter</button>
        </form>
    </header>
<?php endif; ?>
    <main class="admin-main">
<?php foreach ($flash as [$type, $message]): ?>
        <p class="notice notice-<?= e($type) ?>" role="status"><?= e($message) ?></p>
<?php endforeach; ?>
<?php require $view; ?>
    </main>
</body>
</html>
