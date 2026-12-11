<?php
// Données du site FiGiKO : utilisées dans les pages, le pied de page et les données structurées (schema.org).
declare(strict_types=1);

return [
    'base_url'        => rtrim(getenv('SITE_URL') ?: 'https://figiko.com', '/'),
    // Seul ce domaine est indexé ; toute autre adresse (sous-domaine de test, ordinateur local) est en « noindex ».
    'production_host' => 'figiko.com',
    'admin_url'       => 'https://admin.figiko.com/figiko/', // administration commune des sites
    'site_name'   => 'FiGiKO – Objets 3D & créations sur mesure',
    'brand'       => 'FiGiKO',
    'owner'       => 'William Aubert',
    'site_author' => 'Larysa MAS',
    'site_author_url' => 'https://www.linkedin.com/in/larysa-mas-b5730094/',
    // Année de lancement (© 2024–<année en cours>) et réseaux sociaux (icônes du pied de page, affichées si renseignées).
    'since'  => 2024,
    'social' => [
        'facebook'  => 'https://www.facebook.com/william.aubert.50/',
        'instagram' => '',
        'youtube'   => 'https://www.youtube.com/@FigikoWill',
        'linkedin'  => 'https://www.linkedin.com/in/aubert-william',
    ],
    'job'         => 'Créateur, impression 3D',
    'description' => 'FiGiKO, impression 3D près d’Angoulême : objets personnalisés, décors et accessoires pour jeux de figurines, prototypes et réparation d’objets. Boutique et devis sur mesure.',

    'phone'         => '+33626425769',
    'phone_display' => '06 26 42 57 69',
    'email'         => getenv('PUBLIC_EMAIL') ?: 'contact@figiko.com',

    // Formulaire de contact : destinataire et expéditeur (boîte existante du domaine, exigé par Hostinger).
    'mail_to'   => getenv('MAIL_TO') ?: 'contact@figiko.com',   // boîte Hostinger ; les redirections se règlent dans hPanel
    'mail_from' => getenv('MAIL_FROM') ?: 'contact@figiko.com',

    'address' => [
        'street'  => '',
        'postal'  => '16410',
        'city'    => 'Garat',
        'region'  => 'Charente',
        'country' => 'FR',
    ],
    'geo' => ['lat' => 45.617889612517466, 'lng' => 0.2661421741094301],
    'area_served' => ['Angoulême', 'Garat', 'GrandAngoulême', 'Charente'],
    'price_range' => '€',

    // Informations légales (mentions légales de figiko.com, mars 2026).
    'legal' => [
        'name'       => 'William Aubert',
        'status'     => 'Entrepreneur individuel (EI)',
        'trade_name' => 'FiGiKO',
        'siret'      => '984 874 750 00016',
        'mediator'   => null,
    ],
    'host' => [
        'name'    => 'Hostinger International Ltd',
        'address' => '61 Lordou Vironos Street, 6023 Larnaca, Chypre',
        'url'     => 'https://www.hostinger.fr',
    ],

    'logo'     => '/assets/img/logo-figiko.webp',
    'og_image' => '/assets/img/og-figiko.jpg',
];
