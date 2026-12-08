<?php require ROOT_DIR . '/templates/partials/page-header.php'; ?>

<section class="section">
    <div class="container content center">
        <h1>Merci, votre message est envoyé</h1>
        <p>William Aubert vous répond rapidement, avec bienveillance.</p>
        <p>Vous pouvez aussi l’appeler au <a href="tel:<?= e(config('phone')) ?>"><strong><?= e(config('phone_display')) ?></strong></a>.</p>
        <p><a class="btn" href="/">Retour à l’accueil</a></p>
    </div>
</section>
