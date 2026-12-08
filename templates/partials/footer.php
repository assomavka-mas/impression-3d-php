    <footer class="site-footer">
        <div class="container footer-grid">
            <div class="footer-about">
                <p class="footer-name"><?= e(config('brand')) ?></p>
                <p class="footer-job">Objets 3D & créations sur mesure</p>
                <p>Impression 3D, décors et accessoires pour jeux de figurines, prototypes et réparation d’objets, par <?= e(config('owner')) ?>, près d’Angoulême.</p>
                <a class="btn btn-footer" href="/contactez-nous/">Demander un devis</a>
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
                    <li><?= icon('map') ?><span>Garat (16410), près d’Angoulême</span></li>
                </ul>
            </div>
        </div>
        <div class="container footer-bottom">
            <div class="footer-legal">
                <p>© <?= date('Y') ?> <?= e(config('owner')) ?> – <?= e(config('brand')) ?> · Site réalisé par <?= e(config('site_author')) ?></p>
                <ul>
                    <li><a href="/conditions-generales-de-vente/">CGV</a></li>
                    <li><a href="/mentions-legales/">Mentions légales</a></li>
                    <li><a href="/politique-de-confidentialite-et-de-cookies/">Confidentialité</a></li>
                    <li><a href="/mediation-de-la-consommation/">Médiation</a></li>
                    <li><a href="/plan-du-site/">Plan du site</a></li>
                </ul>
            </div>
        </div>
    </footer>
