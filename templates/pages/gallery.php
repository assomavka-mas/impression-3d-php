<?php
$items = [];
try {
    $items = gallery_items();
} catch (Throwable) {
    // base indisponible : galerie vide
}
require ROOT_DIR . '/templates/partials/page-header.php';
?>

<section class="section">
    <div class="container content">
        <h1><?= e($page['h1']) ?></h1>
<?php if (!$items): ?>
        <p>Les photos des réalisations arrivent bientôt.</p>
<?php else: ?>
        <ul class="gallery-grid">
<?php foreach ($items as $i => $item): ?>
            <li>
                <figure>
                    <a href="<?= e($item['file']) ?>" class="gallery-link" data-caption="<?= e($item['caption']) ?>">
                        <img src="<?= e($item['thumb']) ?>" alt="<?= e($item['caption']) ?>" width="<?= (int) $item['width'] ?>" height="<?= (int) $item['height'] ?>"<?= $i < 6 ? '' : ' loading="lazy"' ?> decoding="async">
                    </a>
<?php if ($item['caption'] !== ''): ?>
                    <figcaption><?= e($item['caption']) ?></figcaption>
<?php endif; ?>
                </figure>
            </li>
<?php endforeach; ?>
        </ul>
<?php endif; ?>
        <p class="post-contact"><a class="btn" href="/contactez-nous/">Prendre contact</a></p>
    </div>
</section>
