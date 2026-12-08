<?php
// Accueil : mêmes sections que la page WordPress (bandeaux photo, présentation, créations, services).
$img = fn (string $name): string => asset('/assets/img/' . $name . '.webp');
$latest = array_slice(listed_products(), 0, 4, true);
$best = array_filter(array_map(fn ($s) => listed_products()[$s] ?? null, [
    'tour-de-glace-cristallisee', 'tour-a-des-station-de-communication-de-colonie-lointaine', 'tour-de-feu-cristallisee', 'pyramide-en-or',
]));
?>
<section class="hero" style="background-image: url('<?= e($img('img-20240816-234408-scaled-1')) ?>')">
    <div class="container">
        <div class="hero-text">
            <p class="hero-kicker">Impression 3D</p>
            <h1>Boutique d’objets 3D</h1>
            <a class="btn" href="/shop/">Voir la boutique</a>
        </div>
    </div>
</section>

<section class="section">
    <div class="container home-intro">
        <figure class="pic"><img src="<?= e($img('william-photo')) ?>" alt="William Aubert, créateur de FiGiKO" width="359" height="457" loading="lazy" decoding="async"></figure>
        <div>
            <h2>Bienvenue sur FiGiKO, votre espace dédié à l’univers de l’impression 3D !</h2>
            <p>Passionné par la création et les possibilités infinies offertes par l’impression 3D, je suis William Aubert, un créateur et joueur de jeux de figurines basé près d’Angoulême. FiGiKO est né de mon envie de partager des astuces, des idées et des projets liés à l’impression 3D à la demande, aussi bien dans le domaine des jeux de figurines comme <em>Star Wars: Légion</em> ou <em>Space Hulk</em> que dans la réparation et l’amélioration d’objets, en passant par l’architecture.</p>
            <p>Avec ma créativité et mon expérience, je me spécialise dans la conception de socles personnalisés, de décors et d’accessoires thématiques, adaptés aux figurines et aux tables de jeu. Mon objectif : rendre l’impression 3D accessible à tous, débutant ou expert, en alliant esthétique et fonctionnalité.</p>
            <p>Sur ce site, vous trouverez :</p>
            <ul>
                <li><strong>des guides pratiques</strong> pour créer vos propres modèles en impression 3D FDM ;</li>
                <li><strong>des ressources</strong> : fichiers STL, inspirations et idées pour vos projets ;</li>
                <li><strong>des conseils pour les joueurs de figurines</strong> : des accessoires uniques et immersifs pour vos parties.</li>
            </ul>
            <p>FiGiKO est avant tout une communauté : partagez vos créations, posez vos questions, échangez vos expériences. Ensemble, donnons vie à nos univers miniatures, une couche de filament à la fois.</p>
            <p><strong>Transformez vos idées et sauvez vos objets : l’aventure de l’impression 3D commence ici !</strong></p>
        </div>
    </div>
</section>

<section class="section" style="padding-top: 0">
    <div class="container">
        <h2 class="section-title"><small>Nouveautés</small><span>Figurines · Accessoires · Décors</span></h2>
        <ul class="product-grid">
<?php foreach ($latest as $product): ?>
            <li><?php require ROOT_DIR . '/templates/partials/product-card.php'; ?></li>
<?php endforeach; ?>
        </ul>
        <p class="cta"><a class="btn" href="/shop/">Toute la boutique</a></p>
    </div>
</section>

<section class="hero hero-left hero-small" style="background-image: url('<?= e($img('img-20240803-143130-y4ljjnkvq5smljbw-scaled-1')) ?>')">
    <div class="container">
        <div class="hero-text">
            <p class="hero-kicker">Objets personnalisés</p>
            <h2>Création d’objets 3D</h2>
            <p class="hero-lead">L’impression 3D personnalisée, la solution à tous vos projets.</p>
            <a class="btn" href="/limpression-3d-chez-figiko/">Création d’objets</a>
        </div>
    </div>
</section>

<?php if ($best): ?>
<section class="section">
    <div class="container">
        <h2 class="section-title"><small>Découvrez nos</small><span>Meilleures ventes</span></h2>
        <ul class="product-grid">
<?php foreach ($best as $product): ?>
            <li><?php require ROOT_DIR . '/templates/partials/product-card.php'; ?></li>
<?php endforeach; ?>
        </ul>
    </div>
</section>
<?php endif; ?>

<section class="hero hero-small" style="background-image: url('<?= e($img('whatsapp-image-2024-12-02-a-09-35-51-1a9a534e-1')) ?>')">
    <div class="container">
        <div class="hero-text">
            <p class="hero-kicker">Au-delà de l’impression</p>
            <h2>FiGiKO</h2>
            <p class="hero-lead">Ma philosophie de la création 3D partagée.</p>
            <a class="btn" href="/services/">De l’idée à l’objet</a>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="feature">
            <img src="<?= e($img('img-20240816-234408-scaled-1')) ?>" alt="Décor de jeu de figurines imprimé en 3D et peint" width="1400" height="1050" loading="lazy" decoding="async">
            <div>
                <h2>Impression 3D sur mesure</h2>
                <p>Nous transformons vos idées en prototypes 3D précis, en décorations uniques, en objets personnalisés et en pièces pour expositions, et bien plus encore. De la conception à la fabrication additive finale, donnez vie à tous vos besoins créatifs et fonctionnels.</p>
                <a class="btn" href="/impression-3d/">Impression 3D</a>
            </div>
        </div>
        <div class="feature feature-reverse">
            <img src="<?= e($img('photo-2024-10-08-20-54-47-e1730196520730-1')) ?>" alt="Pièce de réparation imprimée en 3D" width="804" height="601" loading="lazy" decoding="async">
            <div>
                <h2>Réparation d’objets</h2>
                <p>Un objet cassé ? Une pièce manquante ? L’impression 3D permet de réparer vos objets et de leur donner une seconde vie : FiGiKO reproduit les pièces manquantes sur mesure, pour transformer le déchet en durabilité.</p>
                <a class="btn" href="/reparation-3d-objets-figiko-impression-3d/">Plus de détails</a>
            </div>
        </div>
<?php require ROOT_DIR . '/templates/partials/recent-posts.php'; ?>
    </div>
</section>
