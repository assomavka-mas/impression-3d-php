<?php
$social_labels = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn'];
$social = array_filter(config('social') ?? []);
$years  = config('since') && (int) config('since') < (int) date('Y') ? config('since') . '–' . date('Y') : date('Y');
?>
    <footer class="site-footer">
        <div class="footer-main">
        <div class="container footer-grid">
            <div class="footer-about">
                <p class="footer-name"><?= e(config('brand')) ?></p>
                <p class="footer-job">Objets 3D & créations sur mesure</p>
<?php if ($social): ?>
                <ul class="footer-social" aria-label="Réseaux sociaux">
<?php foreach ($social as $network => $link): ?>
                    <li><a href="<?= e($link) ?>" target="_blank" rel="noopener me" aria-label="<?= e(config('owner')) ?> sur <?= e($social_labels[$network] ?? $network) ?>"><?= icon($network) ?></a></li>
<?php endforeach; ?>
                </ul>
<?php endif; ?>
                <a class="btn btn-footer" href="/contactez-nous/">Contactez-nous</a>
            </div>
            <nav aria-label="Boutique et services">
                <p class="footer-title">Boutique & services</p>
                <ul class="footer-links">
                    <li><a href="/shop/">Boutique</a></li>
                    <li><a href="/impression-3d/">Impression 3D sur mesure</a></li>
                    <li><a href="/reparation-3d-objets-figiko-impression-3d/">Réparation d’objets</a></li>
                    <li><a href="/blog/">Blog</a></li>
                    <li><a href="/faq/">Questions fréquentes</a></li>
                </ul>
            </nav>
            <div>
                <p class="footer-title">Contact</p>
                <ul class="footer-contact">
                    <li><?= icon('phone') ?><a href="tel:<?= e(config('phone')) ?>"><?= e(config('phone_display')) ?></a></li>
                    <li><?= icon('mail') ?><a href="mailto:<?= e(config('email')) ?>"><?= e(config('email')) ?></a></li>
                    <li><?= icon('map') ?><span>Garat 16410<br>Boutique en ligne</span></li>
                </ul>
            </div>
        </div>
        </div>
        <div class="container footer-bottom">
            <div class="footer-legal">
                <p>© <?= e($years) ?> <?= e(config('brand')) ?></p>
                <ul>
                    <li><a href="/conditions-generales-de-vente/">CGV</a></li>
                    <li><a href="/mentions-legales/">Mentions légales</a></li>
                    <li><a href="/politique-de-confidentialite-et-de-cookies/">Confidentialité</a></li>
                    <li><a href="/mediation-de-la-consommation/">Médiation</a></li>
                    <li><a href="/plan-du-site/">Plan du site</a></li>
                </ul>
            </div>
            <p class="footer-credit">Conception et développement web — <a href="<?= e(config('site_author_url')) ?>" target="_blank" rel="noopener"><?= e(config('site_author')) ?></a></p>
        </div>
    </footer>
