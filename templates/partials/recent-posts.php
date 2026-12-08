<?php
// Derniers articles (remplace le diaporama « wpucv » de WordPress). $exclude : article en cours.
$recent = array_slice(array_filter(
    $GLOBALS['posts'],
    fn (string $slug) => $slug !== ($exclude ?? null),
    ARRAY_FILTER_USE_KEY
), 0, 3, true);
?>
<section class="recent-posts" aria-labelledby="recent-title">
    <h2 id="recent-title">Articles récents</h2>
    <ul class="post-grid">
<?php foreach ($recent as $slug => $post): ?>
        <li><?php require __DIR__ . '/post-card.php'; ?></li>
<?php endforeach; ?>
    </ul>
</section>
