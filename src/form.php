<?php
// Formulaire de contact : validation, protection anti-spam et envoi par e-mail.
declare(strict_types=1);

const QUOTE_SERVICES = [
    'commande'      => 'Commander une création de la boutique',
    'sur-mesure'    => 'Impression 3D sur mesure / prototype',
    'reparation'    => 'Réparation d’un objet',
    'suivi'         => 'Suivi de commande, retour',
    'collaboration' => 'Proposer une collaboration',
    'question'      => 'Question sur l’impression 3D',
    'autre'         => 'Autre demande',
];

const QUOTE_MIN_SECONDS  = 4;          // un humain met plus de 4 s à remplir le formulaire
const QUOTE_MAX_AGE      = 86400;      // le formulaire affiché reste valable 24 h
const QUOTE_MAX_PER_HOUR = 5;          // envois maximum par adresse IP et par heure

function storage_dir(string $sub = ''): string
{
    $dir = ROOT_DIR . '/storage' . ($sub !== '' ? '/' . $sub : '');
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    return $dir;
}

/** Clé secrète des jetons : variable FORM_SECRET, sinon générée une fois dans storage/ (jamais dans Git). */
function form_secret(): string
{
    if ($env = getenv('FORM_SECRET')) {
        return $env;
    }
    $file = storage_dir() . '/form-secret.key';
    if (!is_file($file)) {
        file_put_contents($file, bin2hex(random_bytes(32)), LOCK_EX);
        chmod($file, 0600);
    }
    return trim((string) file_get_contents($file));
}

/** Jeton signé contenant l'heure d'affichage du formulaire. */
function form_token(): string
{
    $time = (string) time();
    return $time . '.' . hash_hmac('sha256', $time, form_secret());
}

function form_token_is_valid(string $token): bool
{
    [$time, $signature] = array_pad(explode('.', $token, 2), 2, '');
    if (!ctype_digit($time) || !hash_equals(hash_hmac('sha256', $time, form_secret()), $signature)) {
        return false;
    }
    $age = time() - (int) $time;
    return $age >= QUOTE_MIN_SECONDS && $age <= QUOTE_MAX_AGE;
}

/** Limite le nombre d'envois par adresse IP (adresse stockée sous forme de hachage, effacée après 2 h). */
function rate_limit_exceeded(): bool
{
    $dir    = storage_dir('ratelimit');
    $bucket = date('YmdH');
    $file   = $dir . '/' . hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . form_secret()) . '-' . $bucket;

    foreach (glob($dir . '/*') ?: [] as $old) {
        if (filemtime($old) < time() - 7200) {
            unlink($old);
        }
    }

    $count = is_file($file) ? (int) file_get_contents($file) : 0;
    if ($count >= QUOTE_MAX_PER_HOUR) {
        return true;
    }
    file_put_contents($file, (string) ($count + 1), LOCK_EX);
    return false;
}

function clean_line(string $value, int $max): string
{
    $value = trim(preg_replace('/[\r\n\t]+/', ' ', $value));
    return mb_substr($value, 0, $max);
}

/**
 * Gère la page de contact. Renvoie l'état du formulaire à afficher,
 * ou null si la réponse est déjà envoyée (redirection après un envoi réussi).
 */
function handle_contact_form(array $page): ?array
{
    $state = ['values' => [], 'errors' => [], 'token' => form_token()];

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        // Bouton « Commander » d'une fiche produit : objet et message préremplis.
        $slug = (string) ($_GET['produit'] ?? '');
        if ($slug !== '' && ($product = find_product($slug))) {
            $state['values'] = [
                'service' => 'commande',
                'message' => 'Bonjour, je souhaite commander : ' . $product['name'] . ' (' . price_fr($product['price']) . ').' . "\n"
                    . 'Quantité : 1' . "\n" . 'Livraison ou retrait sur place : ',
            ];
        }
        // Bouton « Une question sur cette commande ? » de la page de commande : coordonnées et numéro préremplis
        // (seulement avec la clé secrète du lien de commande, pour ne jamais afficher les données d'un autre client).
        $numero = (string) ($_GET['commande'] ?? '');
        if (preg_match('/^FG-\d{4}-\d{4,}$/', $numero) && function_exists('commande_par_numero')
            && hash_equals(commande_cle($numero), (string) ($_GET['cle'] ?? '')) && ($c = commande_par_numero($numero))) {
            $state['values'] = [
                'name'    => trim(($c['prenom'] ?? '') . ' ' . $c['nom']),
                'email'   => $c['email'],
                'phone'   => $c['telephone'],
                'city'    => $c['ville'],
                'service' => 'suivi',
                'message' => 'Bonjour, j’ai une question sur ma commande ' . $numero . ' :' . "\n",
            ];
            header('Cache-Control: no-store'); // page contenant les coordonnées du client
            header('X-Robots-Tag: noindex');
        }
        return $state;
    }

    $in = fn (string $key): string => is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
    $values = [
        'name'    => clean_line($in('name'), 100),
        'phone'   => clean_line($in('phone'), 30),
        'email'   => clean_line($in('email'), 150),
        'city'    => clean_line($in('city'), 100),
        'service' => array_key_exists($in('service'), QUOTE_SERVICES) ? $in('service') : '',
        'message' => mb_substr(trim(str_replace("\r\n", "\n", $in('message'))), 0, 3000),
        'consent' => $in('consent') === '1',
    ];
    $state['values'] = $values;
    $errors = [];

    // Pièges à robots : champ invisible rempli ou formulaire envoyé trop vite / jeton falsifié.
    $is_bot = $in('website') !== '' || !form_token_is_valid($in('token'));

    if ($values['name'] === '') {
        $errors['name'] = 'Indiquez votre nom.';
    }
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Indiquez une adresse e-mail valide.';
    }
    if ($values['phone'] !== '' && !preg_match('/^\+?[0-9 .()-]{9,20}$/', $values['phone'])) {
        $errors['phone'] = 'Ce numéro de téléphone ne semble pas valide.';
    }
    if (mb_strlen($values['message']) < 10) {
        $errors['message'] = 'Écrivez votre message en quelques mots.';
    }
    if (!$values['consent']) {
        $errors['consent'] = 'Votre accord est nécessaire pour que nous puissions vous recontacter.';
    }

    if (!$errors && !$is_bot && rate_limit_exceeded()) {
        $errors['form'] = 'Trop de demandes ont été envoyées depuis votre connexion. Merci de réessayer plus tard ou de nous appeler.';
    }

    if ($errors) {
        $state['errors'] = $errors;
        http_response_code(422);
        return $state;
    }

    // Un robot reçoit la même réponse qu'un humain, mais aucun e-mail n'est envoyé.
    if ($is_bot || send_quote_email($values)) {
        redirect('/contactez-nous/merci/', 303);
        return null;
    }

    $state['errors']['form'] = 'L’envoi a échoué en raison d’une erreur technique. Merci de nous appeler au '
        . config('phone_display') . ' ou de réessayer dans quelques minutes.';
    http_response_code(500);
    return $state;
}

function send_quote_email(array $values): bool
{
    $service = $values['service'] !== '' ? QUOTE_SERVICES[$values['service']] : 'Non précisé';

    $body = "Nouveau message depuis le site " . config('base_url') . "\n\n"
        . "Nom : {$values['name']}\n"
        . "Téléphone : " . ($values['phone'] ?: 'non indiqué') . "\n"
        . "E-mail : {$values['email']}\n"
        . "Commune : " . ($values['city'] ?: 'non indiquée') . "\n"
        . "Objet : {$service}\n\n"
        . "Message :\n{$values['message']}\n\n"
        . "--\nEnvoyé le " . date('d/m/Y à H:i') . ". Répondez directement à cet e-mail pour écrire au client.\n";

    $subject = 'FiGiKO – ' . $service . ' – ' . $values['name'];
    if (preg_match('/\bFG-\d{4}-\d{4,}\b/', $values['message'], $m)) {
        $subject = 'FiGiKO – Commande ' . $m[0] . ' – ' . $values['name']; // numéro de commande repérable dans la boîte mail
    }
    $from    = config('mail_from');

    $headers = [
        'From'                      => mb_encode_mimeheader(config('brand'), 'UTF-8') . ' <' . $from . '>',
        'Reply-To'                  => $values['email'],
        'MIME-Version'              => '1.0',
        'Content-Type'              => 'text/plain; charset=UTF-8',
        'Content-Transfer-Encoding' => '8bit',
    ];

    return mail(
        config('mail_to'),
        mb_encode_mimeheader($subject, 'UTF-8'),
        $body,
        $headers,
        '-f' . $from
    );
}
