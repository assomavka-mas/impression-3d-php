<?php
/** @var array $page — bandeau sombre avec le titre court de la page et le fil d'Ariane (comme sur WordPress). */
$crumbs = breadcrumb_items($page);
$last   = array_key_last($crumbs);
?>
<div class="page-band">
    <div class="container band-inner">
        <p class="band-title"><?= e($page['band']) ?></p>
<?php if ($page['slug'] !== ''): ?>
        <nav class="breadcrumb" aria-label="Fil d’Ariane">
            <ol>
<?php foreach ($crumbs as $i => [$label, $href]): ?>
<?php if ($i === $last): ?>
                <li aria-current="page"><?= e(mb_strimwidth($label, 0, 48, '…')) ?></li>
<?php else: ?>
                <li><a href="<?= e($href) ?>"><?= e($label) ?></a></li>
<?php endif; ?>
<?php endforeach; ?>
            </ol>
        </nav>
<?php endif; ?>
    </div>
</div>
