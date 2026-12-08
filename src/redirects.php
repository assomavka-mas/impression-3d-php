<?php
// Redirections 301 des anciennes adresses WordPress / WooCommerce. Les anciennes adresses des articles et des
// créations sont dans la base (old_urls) ; les adresses se terminant par /amp/ sont redirigées automatiquement (bootstrap.php).
declare(strict_types=1);

return [
    // Pages WordPress sans équivalent
    'home'                    => '/',
    'boutique'                => '/shop/',
    'categorie-produit/boutique' => '/shop/',
    'elementor-2747'          => '/shop/',
    'shop-full-width'         => '/shop/',
    'shop-right-sidebar'      => '/shop/',
    'articles-3d-figiko'      => '/blog/',
    'articles'                => '/blog/',
    '3d-reparation'           => '/reparation-3d-objets-figiko-impression-3d/',
    'contact'                 => '/contactez-nous/',
    'privacy-policy'          => '/politique-de-confidentialite-et-de-cookies/',
    'remboursements_retours'  => '/conditions-generales-de-vente/',

    // Panier et compte WooCommerce : commande par le formulaire de contact pour l'instant
    'cart'        => '/shop/',
    'panier'      => '/shop/',
    'checkout'    => '/contactez-nous/',
    'commander'   => '/contactez-nous/',
    'my-account'  => '/contactez-nous/',
    'mon-compte'  => '/contactez-nous/',

    // Anciennes catégories de la boutique
    'categorie-produit/boutique/animes' => '/shop/',
    'categorie-produit/animes'          => '/shop/',
    'categorie-produit/boutique/decorations' => '/categorie-produit/boutique/decors/',
    'category/uncategorized'            => '/blog/',

    // Redirections Rank Math (anciennes fiches produit)
    'produit/slim-credit'               => '/produit/horloge-tour-a-des-steampunk/',
    'produit/station-de-colonie'        => '/produit/tour-a-des-station-de-communication-de-colonie-lointaine/',
    'produit/dark-jacket'               => '/produit/pyramide-en-or/',
    'produit/casual-dress'              => '/produit/tour-de-feu-cristallisee/',
    'produit/tour-cristal'              => '/produit/tour-de-glace-cristallisee/',
    'produit/tour-de-glace-cristallise' => '/produit/tour-de-glace-cristallisee/',

    // Flux WordPress
    'feed'          => '/blog/',
    'comments/feed' => '/blog/',
];
