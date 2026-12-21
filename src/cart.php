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

/** Tranches de poids des tarifs Chronopost Pro (kg, borne haute incluse). */
const LIVRAISON_TRANCHES = [1, 3, 10, 20, 30];

/**
 * Modes de livraison, avec les tarifs clients par tranche de poids (TTC, € — réglés dans l'administration).
 * produit = code produit Chronopost Pro pour l'import de fichier (5E = Shop2Shop, 9C = Chrono 18).
 * max = poids maximal accepté par le service (kg).
 */
function livraison_config(): array
{
    $modes = [
        'shop2shop' => [
            'label' => 'Chronopost Shop2Shop — en point relais', 'detail' => 'Livraison dans le point relais Pickup de votre choix, sous 2 à 4 jours après l’expédition.',
            'actif' => true, 'tarifs' => [5.90, 8.50, 13.50, 22.00, null], 'adresse' => true, 'relais' => true, 'produit' => '5E', 'max' => 20,
        ],
        'chrono18' => [
            'label' => 'Chronopost Chrono 18 — à domicile', 'detail' => 'Livraison à votre adresse le lendemain de l’expédition, avant 18 h.',
            'actif' => true, 'tarifs' => [19.90, 22.50, 25.90, 38.90, 51.90], 'adresse' => true, 'relais' => false, 'produit' => '9C', 'max' => 30,
        ],
        'retrait' => [
            'label' => 'Retrait à l’atelier, à Garat (16410)', 'detail' => 'Gratuit, sur rendez-vous une fois votre commande prête.',
            'actif' => true, 'tarifs' => [0, 0, 0, 0, 0], 'adresse' => false, 'relais' => false, 'produit' => '', 'max' => 1000,
        ],
    ];
    $reglages = json_decode(reglage('livraison', '{}'), true);
    foreach (is_array($reglages) ? $reglages : [] as $code => $r) {
        if (!isset($modes[$code]) || !is_array($r)) {
            continue;
        }
        foreach (['label', 'detail'] as $k) {
            if (isset($r[$k]) && trim((string) $r[$k]) !== '') {
                $modes[$code][$k] = trim((string) $r[$k]);
            }
        }
        if (array_key_exists('actif', $r)) {
            $modes[$code]['actif'] = (bool) $r['actif'];
        }
        if (isset($r['tarifs']) && is_array($r['tarifs'])) {
            foreach (array_keys(LIVRAISON_TRANCHES) as $i) {
                $v = $r['tarifs'][$i] ?? null;
                $modes[$code]['tarifs'][$i] = is_numeric($v) ? max(0.0, round((float) $v, 2)) : null;
            }
        }
    }
    return $modes;
}

/** Prix d'un mode pour un poids donné, ou null si le service ne prend pas ce poids. */
function livraison_prix(array $mode, float $poids): ?float
{
    if ($poids > $mode['max']) {
        return null;
    }
    foreach (LIVRAISON_TRANCHES as $i => $borne) {
        if ($poids <= $borne) {
            return $mode['tarifs'][$i] === null ? null : (float) $mode['tarifs'][$i];
        }
    }
    return null;
}

/** Modes proposés pour un panier de ce poids (actifs, avec un prix), avec leur 'prix'. */
function livraison_modes(float $poids): array
{
    $modes = [];
    foreach (livraison_config() as $code => $m) {
        $prix = livraison_prix($m, $poids);
        if ($m['actif'] && $prix !== null) {
            $modes[$code] = $m + ['prix' => $prix];
        }
    }
    return $modes;
}

/** Poids utilisé pour une création sans poids renseigné (kg). */
function poids_par_defaut(): float
{
    $v = reglage('poids_defaut', '1');
    return is_numeric($v) && (float) $v > 0 ? (float) $v : 1.0;
}

/** Poids total du colis (kg) : somme des créations, au minimum 0,1 kg. */
function panier_poids(array $lignes): float
{
    return max(0.1, round(array_sum(array_map(fn ($l) => ($l['poids'] ?? poids_par_defaut()) * $l['qte'], $lignes)), 2));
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
            'poids' => $p['poids'] ?? null,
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

/**
 * Point relais saisi par le client : « TABAC LE CHASSEIGNE (937CG) » → ['937CG', 'TABAC LE CHASSEIGNE'].
 * Le code seul (« 937CG ») est aussi accepté. Renvoie ['', ''] si aucun code valable n'est trouvé.
 */
function relais_analyser(string $saisie): array
{
    $saisie = trim($saisie);
    if (preg_match_all('/\(\s*([A-Za-z0-9]{4,8})\s*\)/', $saisie, $m)) {
        $code = strtoupper(end($m[1]));
        $nom = trim(preg_replace('/\s+/', ' ', substr($saisie, 0, (int) strrpos($saisie, '('))), " \t-–—,");
        return [$code, mb_substr($nom, 0, 80)];
    }
    if (preg_match('/^[A-Za-z0-9]{4,8}$/', $saisie)) {
        return [strtoupper($saisie), ''];
    }
    return ['', ''];
}

/** Formulaire de commande (page /commande/) : renvoie l'état du formulaire, ou null après redirection. */
function handle_checkout(array $page): ?array
{
    $lignes = panier_lignes();
    $poids = panier_poids($lignes);
    $modes = livraison_modes($poids);
    // Aucun mode présélectionné : le client choisit lui-même (évite un « retrait à l'atelier » coché par mégarde).
    $state = ['values' => ['livraison' => ''], 'errors' => [], 'lignes' => $lignes, 'modes' => $modes, 'poids' => $poids];
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return $state;
    }
    if (!$lignes) {
        redirect('/panier/', 303);
        return null;
    }

    $in = fn (string $k) => (string) ($_POST[$k] ?? '');
    $v = [
        'prenom'      => clean_line($in('prenom'), 50),
        'nom'         => clean_line($in('nom'), 50),
        'email'       => clean_line($in('email'), 80),
        'telephone'   => clean_line($in('telephone'), 20),
        'adresse'     => clean_line($in('adresse'), 38),
        'adresse2'    => clean_line($in('adresse2'), 38),
        'code_postal' => clean_line($in('code_postal'), 5),
        'ville'       => clean_line($in('ville'), 50),
        'relais'      => clean_line($in('relais'), 120), // ligne copiée depuis la carte, ex. « TABAC LE CHASSEIGNE (937CG) »
        'livraison'   => $in('livraison'),
        'note'        => trim(mb_substr(str_replace("\r\n", "\n", $in('note')), 0, 1000)),
        'cgv'         => $in('cgv') === '1',
    ];
    $state['values'] = $v;
    $e = [];
    $mode = $modes[$v['livraison']] ?? null;

    if ($v['prenom'] === '') {
        $e['prenom'] = 'Indiquez votre prénom.';
    }
    if ($v['nom'] === '') {
        $e['nom'] = 'Indiquez votre nom.';
    }
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
        $e['email'] = 'Indiquez une adresse e-mail valide : la confirmation y sera envoyée.';
    }
    $tel = preg_replace('/[^\d+]/', '', $v['telephone']);
    if (!preg_match('/^(?:0[1-9]\d{8}|\+33[1-9]\d{8})$/', $tel)) {
        $e['telephone'] = 'Indiquez un numéro de téléphone français (ex. 06 12 34 56 78) : le transporteur vous préviendra.';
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
        [$relais_code, $relais_nom] = relais_analyser($v['relais']);
        if ($mode['relais'] && $relais_code === '') {
            $e['relais'] = 'Copiez la première ligne du point relais choisi sur la carte : son nom avec le code entre parenthèses, ex. TABAC LE CHASSEIGNE (937CG).';
        }
    }
    // Chronopost n'accepte que l'alphabet latin (une saisie automatique du navigateur en cyrillique, par ex., rendrait l'étiquette impossible).
    $champs_latins = ['prenom' => 'Prénom', 'nom' => 'Nom', 'adresse' => 'Adresse', 'adresse2' => 'Complément d’adresse', 'ville' => 'Ville'];
    foreach ($champs_latins as $k => $libelle) {
        if (!isset($e[$k]) && ($v[$k] ?? '') !== '' && preg_match('/[^\p{Latin}\p{Common}\p{Inherited}]/u', $v[$k])) {
            $e[$k] = $libelle . ' : merci d’écrire en lettres latines (alphabet français), comme sur une enveloppe.';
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
    $avec_adresse = $mode['adresse'];
    $now = date('Y-m-d H:i:s');
    $db = db();
    $db->beginTransaction();
    $numero = commande_numero();
    $db->prepare('INSERT INTO commandes (numero, statut, prenom, nom, email, telephone, adresse, adresse2, code_postal, ville, pays,
            livraison_code, livraison_label, livraison_prix, point_relais, point_relais_nom, poids, lignes, sous_total, total, note, created_at, updated_at)
        VALUES (?, \'attente_paiement\', ?, ?, ?, ?, ?, ?, ?, ?, \'FR\', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([
            $numero, $v['prenom'], $v['nom'], $v['email'], $tel,
            $avec_adresse ? $v['adresse'] : '', $avec_adresse ? $v['adresse2'] : '',
            $avec_adresse ? $v['code_postal'] : '', $avec_adresse ? $v['ville'] : '',
            $v['livraison'], $mode['label'], $mode['prix'], $mode['relais'] ? $relais_code : '', $mode['relais'] ? $relais_nom : '', $poids,
            json_encode($lignes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $sous_total, round($sous_total + $mode['prix'], 2), $v['note'], $now, $now,
        ]);
    $db->commit();

    // Le panier devient une commande : il est vidé (la commande reste payable depuis sa page).
    panier_ecrire([]);
    if (stripe_actif()) {
        try {
            redirect(stripe_session_paiement(commande_par_numero($numero)), 303); // page de paiement Stripe
            return null;
        } catch (RuntimeException $e) {
            error_log($e->getMessage());
            redirect(commande_url($numero) . '&paiement=erreur', 303);
            return null;
        }
    }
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
