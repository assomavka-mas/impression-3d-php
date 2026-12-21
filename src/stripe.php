<?php
// Paiement en ligne avec Stripe Checkout (page de paiement hébergée par Stripe : carte, Apple Pay, Google Pay…).
// - Les clés sont dans storage/stripe.json, écrit par l'administration commune (admin.figiko.com) :
//   jamais dans git, jamais dans la base (les sauvegardes de la base ne les contiennent donc pas).
// - Une commande est marquée payée seulement après vérification auprès de Stripe : par le webhook
//   (/stripe/webhook/, signé) ou au retour du client (session relue chez Stripe). Les deux sont idempotents.
declare(strict_types=1);

const STRIPE_API = 'https://api.stripe.com/v1';

function stripe_config(): array
{
    static $config = null;
    if ($config === null) {
        $file = ROOT_DIR . '/storage/stripe.json';
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        $config = is_array($data) ? $data : [];
    }
    return $config;
}

function stripe_actif(): bool
{
    return str_starts_with((string) (stripe_config()['secret'] ?? ''), 'sk_') || str_starts_with((string) (stripe_config()['secret'] ?? ''), 'rk_');
}

/** Appel à l'API Stripe ; renvoie la réponse décodée ou lève une RuntimeException. */
function stripe_api(string $method, string $path, array $params = []): array
{
    $base = rtrim(getenv('STRIPE_API_BASE') ?: STRIPE_API, '/'); // STRIPE_API_BASE : tests locaux uniquement
    $ch = curl_init($base . $path . ($method === 'GET' && $params ? '?' . http_build_query($params) : ''));
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_USERPWD        => stripe_config()['secret'] . ':',
        CURLOPT_HTTPHEADER     => ['Stripe-Version: 2024-06-20'],
    ]);
    if ($method !== 'GET') {
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
    }
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    $data = is_string($body) ? json_decode($body, true) : null;
    if (!is_array($data) || $code >= 400) {
        throw new RuntimeException('Stripe ' . $method . ' ' . $path . ' : ' . ($data['error']['message'] ?? ($err ?: 'HTTP ' . $code)));
    }
    return $data;
}

function commande_url(string $numero): string
{
    return config('base_url') . '/commande/' . rawurlencode($numero) . '/?cle=' . commande_cle($numero);
}

/** Crée une session de paiement Stripe pour la commande et renvoie l'adresse de la page de paiement. */
function stripe_session_paiement(array $c): string
{
    $items = [];
    foreach ($c['lignes'] as $l) {
        $items[] = ['quantity' => (int) $l['qte'], 'price_data' => [
            'currency' => 'eur', 'unit_amount' => (int) round((float) $l['prix'] * 100),
            'product_data' => ['name' => mb_substr((string) $l['nom'], 0, 250)],
        ]];
    }
    if ((float) $c['livraison_prix'] > 0) {
        $items[] = ['quantity' => 1, 'price_data' => [
            'currency' => 'eur', 'unit_amount' => (int) round((float) $c['livraison_prix'] * 100),
            'product_data' => ['name' => 'Livraison : ' . mb_substr((string) $c['livraison_label'], 0, 200)],
        ]];
    }
    $url = commande_url($c['numero']);
    $session = stripe_api('POST', '/checkout/sessions', [
        'mode'                => 'payment',
        'line_items'          => $items,
        'customer_email'      => $c['email'],
        'client_reference_id' => $c['numero'],
        'metadata'            => ['numero' => $c['numero']],
        'payment_intent_data' => ['description' => 'Commande FiGiKO ' . $c['numero'], 'metadata' => ['numero' => $c['numero']]],
        'locale'              => 'fr',
        'success_url'         => $url . '&paiement={CHECKOUT_SESSION_ID}',
        'cancel_url'          => $url . '&paiement=annule',
        'expires_at'          => time() + 3600,
    ]);
    db()->prepare('UPDATE commandes SET paiement_ref = ?, updated_at = ? WHERE numero = ?')
        ->execute([(string) $session['id'], date('Y-m-d H:i:s'), $c['numero']]);
    return (string) $session['url'];
}

/**
 * Enregistre le paiement d'une session Stripe terminée (si elle est bien payée, du bon montant).
 * Renvoie true si la commande est payée (maintenant ou déjà avant).
 */
function stripe_enregistrer_paiement(array $session): bool
{
    $numero = (string) ($session['metadata']['numero'] ?? $session['client_reference_id'] ?? '');
    $c = $numero !== '' ? commande_par_numero($numero) : null;
    if (!$c) {
        return false;
    }
    if ($c['statut'] !== 'attente_paiement') {
        return $c['statut'] !== 'annulee';
    }
    if (($session['payment_status'] ?? '') !== 'paid'
        || (int) ($session['amount_total'] ?? 0) !== (int) round((float) $c['total'] * 100)
        || strtolower((string) ($session['currency'] ?? '')) !== 'eur') {
        return false;
    }
    $now = date('Y-m-d H:i:s');
    $ref = (string) (is_string($session['payment_intent'] ?? null) ? $session['payment_intent'] : $session['id']);
    $stmt = db()->prepare("UPDATE commandes SET statut = 'payee', paid_at = ?, paiement_ref = ?, updated_at = ?
        WHERE numero = ? AND statut = 'attente_paiement'");
    $stmt->execute([$now, $ref, $now, $numero]);
    if ($stmt->rowCount() === 1) { // un seul envoi d'e-mails, même si webhook et retour client arrivent ensemble
        commande_emails_paiement(commande_par_numero($numero));
    }
    return true;
}

/** Retour du client depuis Stripe : relit la session chez Stripe (jamais confiance au navigateur). */
function stripe_verifier_retour(array $c, string $session_id): void
{
    if (!stripe_actif() || !preg_match('/^cs_[A-Za-z0-9_]+$/', $session_id) || $c['statut'] !== 'attente_paiement') {
        return;
    }
    try {
        $session = stripe_api('GET', '/checkout/sessions/' . $session_id);
        if ((string) ($session['metadata']['numero'] ?? '') === $c['numero']) {
            stripe_enregistrer_paiement($session);
        }
    } catch (RuntimeException $e) {
        error_log($e->getMessage()); // le webhook prendra le relais
    }
}

/** Point d'entrée du webhook Stripe : signature vérifiée avec le secret créé par l'administration. */
function stripe_webhook(): void
{
    $payload = (string) file_get_contents('php://input');
    $secret = (string) (stripe_config()['webhook_secret'] ?? '');
    $sig = (string) ($_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '');
    $t = null;
    $v1 = [];
    foreach (explode(',', $sig) as $part) {
        [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
        if ($k === 't') {
            $t = (int) $v;
        } elseif ($k === 'v1') {
            $v1[] = $v;
        }
    }
    $attendu = $secret !== '' && $t ? hash_hmac('sha256', $t . '.' . $payload, $secret) : '';
    $ok = $attendu !== '' && abs(time() - $t) < 600 && array_filter($v1, fn ($s) => hash_equals($attendu, $s));
    if (!$ok) {
        http_response_code(400);
        echo 'signature invalide';
        return;
    }
    $event = json_decode($payload, true);
    $type = (string) ($event['type'] ?? '');
    if (in_array($type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)) {
        stripe_enregistrer_paiement((array) ($event['data']['object'] ?? []));
    }
    http_response_code(200);
    echo 'ok';
}

function commande_mail(string $to, string $subject, string $body, string $reply_to): bool
{
    $from = config('mail_from');
    return mail($to, mb_encode_mimeheader($subject, 'UTF-8'), $body, [
        'From'                      => mb_encode_mimeheader(config('brand'), 'UTF-8') . ' <' . $from . '>',
        'Reply-To'                  => $reply_to,
        'MIME-Version'              => '1.0',
        'Content-Type'              => 'text/plain; charset=UTF-8',
        'Content-Transfer-Encoding' => '8bit',
    ], '-f' . $from);
}

/** Récapitulatif texte d'une commande (e-mails). */
function commande_recap(array $c): string
{
    $txt = '';
    foreach ($c['lignes'] as $l) {
        $txt .= '- ' . $l['qte'] . ' × ' . $l['nom'] . ' : ' . price_fr((float) $l['total']) . "\n";
    }
    $txt .= '- ' . $c['livraison_label'] . ' : ' . ((float) $c['livraison_prix'] > 0 ? price_fr((float) $c['livraison_prix']) : 'gratuit') . "\n"
        . 'Total payé : ' . price_fr((float) $c['total']) . " TTC (TVA non applicable, art. 293 B du CGI)\n";
    $nom = trim(($c['prenom'] ?? '') . ' ' . $c['nom']);
    if ($c['adresse'] !== '') {
        $txt .= "\n" . ($c['point_relais'] !== '' ? 'Point relais Chronopost : ' . trim(($c['point_relais_nom'] ?? '') . ' (' . $c['point_relais'] . ')') . "\nCoordonnées : " : 'Livraison à : ')
            . $nom . ', ' . $c['adresse'] . ($c['adresse2'] !== '' ? ', ' . $c['adresse2'] : '') . ', ' . $c['code_postal'] . ' ' . $c['ville'] . "\n";
    }
    return $txt;
}

function commande_emails_paiement(?array $c): void
{
    if (!$c) {
        return;
    }
    $nom = trim(($c['prenom'] ?? '') . ' ' . $c['nom']);
    $recap = commande_recap($c);
    commande_mail($c['email'], 'Votre commande FiGiKO ' . $c['numero'] . ' est confirmée',
        'Bonjour ' . ($c['prenom'] ?: $nom) . ",\n\n"
        . "Merci pour votre commande ! Votre paiement est bien reçu.\n\n"
        . 'Commande ' . $c['numero'] . "\n" . $recap . "\n"
        . delai_fabrication() . "\n"
        . ($c['livraison_code'] === 'retrait'
            ? "Nous vous prévenons dès que votre commande est prête à être retirée à l’atelier (Garat, 16410).\n"
            : "Vous recevrez le numéro de suivi Chronopost dès l’expédition.\n")
        . "\nVotre commande en ligne : " . commande_url($c['numero']) . "\n"
        . "Une question ? Répondez simplement à cet e-mail.\n\n"
        . "À bientôt,\nWilliam — FiGiKO\n" . config('base_url') . "\n",
        config('mail_to'));
    commande_mail(config('mail_to'), 'Nouvelle commande payée ' . $c['numero'] . ' – ' . $nom . ' – ' . price_fr((float) $c['total']),
        'Nouvelle commande payée sur ' . config('base_url') . "\n\n"
        . 'Commande ' . $c['numero'] . "\n" . $recap . "\n"
        . 'Client : ' . $nom . "\nE-mail : " . $c['email'] . "\nTéléphone : " . $c['telephone'] . "\n"
        . ($c['note'] !== '' ? "\nMessage du client :\n" . $c['note'] . "\n" : '')
        . "\nÀ traiter dans l’administration : https://admin.figiko.com/figiko/commandes/\n",
        $c['email']);
}
