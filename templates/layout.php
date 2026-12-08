<?php
/** @var array $page @var string $content_template */
$canonical   = url(page_path($page['slug']));
$title       = $page['title'];
$description = $page['description'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <meta name="description" content="<?= e($description) ?>">
<?php if (!empty($page['noindex']) || !is_indexable()): ?>
    <meta name="robots" content="noindex, follow">
<?php else: ?>
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
    <link rel="canonical" href="<?= e($canonical) ?>">
<?php endif; ?>

    <meta property="og:locale" content="fr_FR">
    <meta property="og:type" content="<?= e($page['og_type'] ?? 'website') ?>">
    <meta property="og:site_name" content="<?= e(config('site_name')) ?>">
    <meta property="og:title" content="<?= e($title) ?>">
    <meta property="og:description" content="<?= e($description) ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
<?php if (!empty($page['og_image']) || ($page['og_type'] ?? '') === 'article'): ?>
    <meta property="og:image" content="<?= e(url($page['og_image'] ?? $page['image'])) ?>">
<?php else: ?>
    <meta property="og:image" content="<?= e(url(config('og_image'))) ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
<?php endif; ?>
    <meta name="twitter:card" content="summary_large_image">

    <link rel="icon" type="image/png" sizes="32x32" href="<?= e(asset('/assets/img/favicon-32.png')) ?>">
    <link rel="apple-touch-icon" href="<?= e(asset('/assets/img/apple-touch-icon.png')) ?>">
    <link rel="preload" href="/assets/fonts/artifika-400.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e(asset('/assets/css/style.css')) ?>">
<?= schema_json($page) ?>
</head>
<body>
    <a class="skip-link" href="#contenu">Aller au contenu</a>
<?php require __DIR__ . '/partials/header.php'; ?>
    <main id="contenu">
<?php require $content_template; ?>
    </main>
<?php require __DIR__ . '/partials/footer.php'; ?>
    <script src="<?= e(asset('/assets/js/site.js')) ?>" defer></script>
</body>
</html>
