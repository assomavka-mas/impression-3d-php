<?php require ROOT_DIR . '/templates/partials/page-header.php'; ?>

<section class="section">
    <div class="container content">
        <h1><?= e($page['h1']) ?></h1>
<?php require ROOT_DIR . '/templates/legal/' . $page['content'] . '.php'; ?>
    </div>
</section>
