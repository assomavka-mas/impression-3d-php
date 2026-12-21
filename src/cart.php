<?php
// Panier et commandes en ligne de la boutique.
// - Le panier vit dans un cookie (slug => quantité) : aucune session, aucune donnée personnelle avant la commande.
// - Les prix sont toujours recalculés depuis la base (jamais repris du navigateur).
// - Tant que la boutique en ligne n'est pas ouverte (réglage « panier_actif », admin.figiko.com),
//   le panier n'est visible que sur un navigateur « d'essai » (lien donné par l'administration).
// - Tout est fabriqué à la commande (6 imprimantes) : une commande ne retire rien du stock.
declare(strict_types=1);

const PANIER_COOKIE = 'figiko_panier';
const PANIER_ESSAI_COOKIE = 'figiko_essai';
const PANIER_MAX_LIGNES = 30;
const PANIER_MAX_QTE = 20;

const COMMANDE_STATUTS = [
    'attente_paiement' => 'En attente de paiement',
    'payee'            => 'Payée — à préparer',
    'en_preparation'   => 'En fabrication',
    'expediee'         => 'Expédiée',
    'retiree'          => 'Retirée à l’atelier',
    'annulee'          => 'Annulée',
];

/** Réglage de la boutique (table reglages, modifiée depuis l'administration commune). */
function reglage(string $cle, string $defaut = ''): string
{
    static $cache = null;
    if ($cache === null) {
        try {
            $cache = db()->query('SELECT cle, valeur FROM reglages')->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Throwable) {
            $cache = [];
        }
    }
    return array_key_exists($cle, $cache) ? (string) $cache[$cle] : $defaut;
}

/**
 * Modes de livraison proposés. Un mode n'apparaît que s'il est actif ET a un prix (0 = gratuit).
 * Les prix et l'activation se règlent dans l'administration (réglage JSON « livraison »).
 */
function livraison_modes(bool $tous = false): array
{
    $modes = [
        'retrait' => [
            'label' => 'Retrait à l’atelier, à Garat (16410)', 'detail' => 'Gratuit, sur rendez-vous une fois votre commande prête.',
            'prix' => 0.0, 'actif' => true, 'adresse' => false, 'relais' => false,
        ],
        'chrono_domicile' => [
            'label' => 'Chronopost à domicile', 'detail' => 'Livraison à votre adresse, en France métropolitaine.',
            'prix' => null, 'actif' => false, 'adresse' => true, 'relais' => false,
        ],
        'chrono_relais' => [
            'label' => 'Chronopost en point relais', 'detail' => 'Retrait dans un point Chronopost Pickup proche de chez vous (France métropolitaine).',
            'prix' => null, 'actif' => false, 'adresse' => true, 'relais' => true,
        ],
    ];
    $reglages = json_decode(reglage('livraison', '{}'), true);
    foreach (is_array($reglages) ? $reglages : [] as $code => $r) {
        if (isset($modes[$code]) && is_array($r)) {
            foreach (['label', 'detail'] as $k) {
                if (isset($r[$k]) && trim((string) $r[$k]) !== '') {
                    $modes[$code][$k] = trim((string) $r[$k]);
                }
            }
            if (array_key_exists('prix', $r)) {
                $modes[$code]['prix'] = is_numeric($r['prix']) ? max(0.0, round((float) $r['prix'], 2)) : null;
            }
            if (array_key_exists('actif', $r)) {
                $modes[$code]['actif'] = (bool) $r['actif'];
            }
        }
    }
    return $tous ? $modes : array_filter($modes, fn (array $m) => $m['actif'] && $m['prix'] !== null);
}

/** Délai affiché dans le panier et sur la page de commande. */
function delai_fabrication(): string
{
    return reglage('delai', 'Fabrication et expédition sous 3 jours ouvrés environ. Pour un grand décor, le délai vous est confirmé par message.');
}

// ---------------------------------------------------------------------------
// Ouverture de la boutique en ligne / navigateur d'essai
// ---------------------------------------------------------------------------

function panier_essai_jeton(): string
{
    return substr(hash_hmac('sha256', 'panier-essai', form_secret()), 0, 32);
}

function panier_ouvert(): bool
{
    return reglage('panier_actif') === '1';
}

/** Le panier est-il visible pour ce visiteur ? (boutique ouverte, ou navigateur d'essai) */
function panier_visible(): bool
{
    static $visible = null;
    return $visible ??= panier_ouvert()
        || hash_equals(panier_essai_jeton(), (string) ($_COOKIE[PANIER_ESSAI_COOKIE] ?? ''));
}

// ---------------------------------------------------------------------------
// Contenu du panier (cookie)
// ---------------------------------------------------------------------------

/** @return array<string,int> slug => quantité */
function panier_lire(): array
{
    $data = json_decode((string) ($_COOKIE[PANIER_COOKIE] ?? ''), true);
    $panier = [];
    foreach (is_array($data) ? $data : [] as $slug => $qte) {
        if (is_string($slug) && preg_match('/^[\w-]{1,120}$/', $slug) && is_numeric($qte) && (int) $qte > 0) {
            $panier[$slug] = min(PANIER_MAX_QTE, (int) $qte);
        }
        if (count($panier) >= PANIER_MAX_LIGNES) {
            break;
        }
    }
    return $panier;
}

function panier_ecrire(array $panier): void
{
    $valeur = $panier ? json_encode($panier, JSON_UNESCAPED_SLASHES) : '';
    setcookie(PANIER_COOKIE, $valeur, [
        'expires'  => $panier ? time() + 60 * 86400 : time() - 3600,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE[PANIER_COOKIE] = $valeur;
}

/** Lignes du panier avec les prix actuels de la base. Les créations disparues ou sans prix sont ignorées. */
function panier_lignes(?array $panier = null): array
{
    $produits = published_products();
    $lignes = [];
    foreach ($panier ?? panier_lire() as $slug => $qte) {
        $p = $produits[$slug] ?? null;
        if (!$p || $p['price'] === null || $p['price'] <= 0) {
            continue;
        }
        $lignes[] = [
            'slug'  => $slug,
            'nom'   => $p['name'],
            'image' => $p['images'][0] ?? '',
            'prix'  => (float) $p['price'],
            'qte'   => $qte,
            'total' => round((float) $p['price'] * $qte, 2),
        ];
    }
    return $lignes;
}

function panier_nombre(): int
{
    return array_sum(panier_lire());
}

/** Formulaires du panier : ajouter, changer une quantité, retirer. Répond par une redirection. */
function handle_cart_post(): void
{
    $panier = panier_lire();
    $slug = (string) ($_POST['slug'] ?? '');
    $action = (string) ($_POST['action'] ?? '');
    $existe = $slug !== '' && isset(published_products()[$slug]);
    $message = '';

    if ($action === 'ajouter' && $existe) {
        $qte = max(1, min(PANIER_MAX_QTE, (int) ($_POST['qte'] ?? 1)));
        if (isset($panier[$slug]) || count($panier) < PANIER_MAX_LIGNES) {
            $panier[$slug] = min(PANIER_MAX_QTE, ($panier[$slug] ?? 0) + $qte);
            $message = 'ajoute';
        }
    } elseif ($action === 'quantite' && isset($panier[$slug])) {
        $qte = (int) ($_POST['qte'] ?? 1);
        if ($qte <= 0) {
            unset($panier[$slug]);
        } else {
            $panier[$slug] = min(PANIER_MAX_QTE, $qte);
        }
    } elseif ($action === 'retirer') {
        unset($panier[$slug]);
    }
    panier_ecrire($panier);
    redirect('/panier/' . ($message ? '?' . $message . '=' . rawurlencode($slug) : ''), 303);
}

// ---------------------------------------------------------------------------
// Commande
// ---------------------------------------------------------------------------

/** Numéro lisible et unique : FG-2026-0001, FG-2026-0002… */
function commande_numero(): string
{
    $annee = date('Y');
    $max = (string) db()->query("SELECT COALESCE(MAX(numero), '') FROM commandes WHERE numero LIKE 'FG-$annee-%'")->fetchColumn();
    $suivant = $max === '' ? 1 : (int) substr($max, -4) + 1;
    return sprintf('FG-%s-%04d', $annee, $suivant);
}

/** Formulaire de commande (page /commande/) : renvoie l'état du formulaire, ou null après redirection. */
function handle_checkout(array $page): ?array
{
    $lignes = panier_lignes();
    $modes = livraison_modes();
    $state = ['values' => ['livraison' => array_key_first($modes) ?? ''], 'errors' => [], 'lignes' => $lignes, 'modes' => $modes];
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return $state;
    }
    if (!$lignes) {
        redirect('/panier/', 303);
        return null;
    }

    $in = fn (string $k) => (string) ($_POST[$k] ?? '');
    $v = [
        'nom'         => clean_line($in('nom'), 120),
        'email'       => clean_line($in('email'), 150),
        'telephone'   => clean_line($in('telephone'), 30),
        'adresse'     => trim(mb_substr(str_replace("\r\n", "\n", $in('adresse')), 0, 300)),
        'code_postal' => clean_line($in('code_postal'), 10),
        'ville'       => clean_line($in('ville'), 100),
        'livraison'   => $in('livraison'),
        'note'        => trim(mb_substr(str_replace("\r\n", "\n", $in('note')), 0, 1000)),
        'cgv'         => $in('cgv') === '1',
    ];
    $state['values'] = $v;
    $e = [];
    $mode = $modes[$v['livraison']] ?? null;

    if ($v['nom'] === '') {
        $e['nom'] = 'Indiquez votre nom et prénom.';
    }
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
        $e['email'] = 'Indiquez une adresse e-mail valide : la confirmation y sera envoyée.';
    }
    if (!preg_match('/^\+?[0-9 .()-]{9,20}$/', $v['telephone'])) {
        $e['telephone'] = 'Indiquez un numéro de téléphone (utile au transporteur et pour vous prévenir).';
    }
    if (!$mode) {
        $e['livraison'] = 'Choisissez un mode de livraison.';
    } elseif ($mode['adresse']) {
        if ($v['adresse'] === '') {
            $e['adresse'] = 'Indiquez votre adresse.';
        }
        if (!preg_match('/^(?:0[1-9]|[1-8]\d|9[0-5])\d{3}$/', $v['code_postal'])) {
            $e['code_postal'] = 'Code postal de France métropolitaine (5 chiffres).';
        }
        if ($v['ville'] === '') {
            $e['ville'] = 'Indiquez la ville.';
        }
    }
    if (!$v['cgv']) {
        $e['cgv'] = 'Merci d’accepter les conditions générales de vente.';
    }
    if ($e) {
        $state['errors'] = $e;
        http_response_code(422);
        return $state;
    }

    $sous_total = round(array_sum(array_column($lignes, 'total')), 2);
    $now = date('Y-m-d H:i:s');
    $db = db();
    $db->beginTransaction();
    $numero = commande_numero();
    $db->prepare('INSERT INTO commandes (numero, statut, nom, email, telephone, adresse, code_postal, ville, pays,
            livraison_code, livraison_label, livraison_prix, lignes, sous_total, total, note, created_at, updated_at)
        VALUES (?, \'attente_paiement\', ?, ?, ?, ?, ?, ?, \'FR\', ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([
            $numero, $v['nom'], $v['email'], $v['telephone'],
            $mode['adresse'] ? $v['adresse'] : '', $mode['adresse'] ? $v['code_postal'] : '', $mode['adresse'] ? $v['ville'] : '',
            $v['livraison'], $mode['label'], $mode['prix'], json_encode($lignes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $sous_total, round($sous_total + $mode['prix'], 2), $v['note'], $now, $now,
        ]);
    $db->commit();

    // Paiement : branché à l'étape suivante (Stripe Checkout). En attendant, page de confirmation.
    redirect('/commande/' . rawurlencode($numero) . '/?cle=' . commande_cle($numero), 303);
    return null;
}

/** Clé secrète d'une commande : seule la personne qui a commandé peut revoir sa page de confirmation. */
function commande_cle(string $numero): string
{
    return substr(hash_hmac('sha256', 'commande:' . $numero, form_secret()), 0, 24);
}

function commande_par_numero(string $numero): ?array
{
    $stmt = db()->prepare('SELECT * FROM commandes WHERE numero = ?');
    $stmt->execute([$numero]);
    $c = $stmt->fetch();
    if (!$c) {
        return null;
    }
    $c['lignes'] = json_decode($c['lignes'], true) ?: [];
    return $c;
}
