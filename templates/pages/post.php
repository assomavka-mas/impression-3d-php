<?php require ROOT_DIR . '/templates/partials/page-header.php'; ?>

<article class="section">
    <div class="container content">
<?php if (!empty($page['preview'])): ?>
        <p class="info-box"><strong>Aperçu</strong> — <?= match ($page['preview']) { 'published' => 'version publiée.', 'unsaved' => 'modifications pas encore enregistrées. Fermez cet onglet pour revenir à l’éditeur.', default => 'brouillon, invisible pour les visiteurs.' } ?> <?php if ($page['preview'] !== 'unsaved'): ?><a href="<?= e(config('admin_url')) ?>">Retour à l’administration</a><?php endif; ?></p>
<?php endif; ?>
        <h1><?= e($page['h1']) ?></h1>
        <p class="post-meta">Publié le <time datetime="<?= e($page['date']) ?>"><?= e(date_fr($page['date'])) ?></time> par <a href="/a-propos-de-figiko/"><?= e(config('owner')) ?></a></p>
<?php if (isset($page['body'])): ?>
<?= render_body($page['body'], $page['h1']) ?>

<?php else: /* base indisponible : texte d'origine */ require ROOT_DIR . '/templates/posts/' . $page['content'] . '.php'; endif; ?>
        <p class="post-contact"><a class="btn" href="/contactez-nous/">Prendre contact</a></p>
<?php $exclude = $page['slug']; require ROOT_DIR . '/templates/partials/recent-posts.php'; ?>
    </div>
</article>
