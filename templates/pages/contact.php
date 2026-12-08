<?php require ROOT_DIR . '/templates/partials/page-header.php'; ?>
<section class="section">
    <div class="container content">
        <h1><?= e($page['h1']) ?></h1>
<?php require ROOT_DIR . '/templates/content/contactez-nous.php'; ?>
        <ul class="contact-facts">
            <li><strong>Téléphone :</strong> <a href="tel:<?= e(config('phone')) ?>"><?= e(config('phone_display')) ?></a></li>
            <li><strong>E-mail :</strong> <a href="mailto:<?= e(config('email')) ?>"><?= e(config('email')) ?></a></li>
            <li><strong>Atelier :</strong> Garat (16410), près d’Angoulême — retrait des commandes sur rendez-vous</li>
        </ul>
    </div>
</section>
