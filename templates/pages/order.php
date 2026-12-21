<?php
/** @var array $page — confirmation d'une commande (lien secret donné après la commande). */
$c = $page['commande'];
require ROOT_DIR . '/templates/partials/page-header.php';
?>
<section class="section">
    <div class="container content">
        <h1><?= e($page['h1']) ?></h1>
<?php if ($c['statut'] === 'attente_paiement'): ?>
        <p class="note"><strong>Commande enregistrée, en attente de paiement.</strong> Le paiement en ligne sera disponible très prochainement ; en attendant, FiGiKO vous contacte pour finaliser la commande.</p>
<?php elseif ($c['statut'] === 'annulee'): ?>
        <p class="note">Cette commande a été annulée.</p>
<?php else: ?>
        <p class="cart-added">✓ Merci ! Votre paiement est confirmé. Vous allez recevoir un e-mail de confirmation.</p>
        <p><strong>Suivi :</strong> <?= e(COMMANDE_STATUTS[$c['statut']] ?? $c['statut']) ?><?= $c['suivi'] !== '' ? ' — n° de suivi ' . e($c['suivi']) : '' ?></p>
<?php endif; ?>
        <h2>Récapitulatif</h2>
        <ul class="summary-lines">
<?php foreach ($c['lignes'] as $l): ?>
            <li><span><?= (int) $l['qte'] ?> × <?= e($l['nom']) ?></span> <strong><?= e(price_fr((float) $l['total'])) ?></strong></li>
<?php endforeach; ?>
        </ul>
        <p class="summary-row"><span><?= e($c['livraison_label']) ?></span> <strong><?= (float) $c['livraison_prix'] > 0 ? e(price_fr((float) $c['livraison_prix'])) : 'Gratuit' ?></strong></p>
        <p class="summary-row summary-total"><span>Total TTC</span> <strong><?= e(price_fr((float) $c['total'])) ?></strong></p>
<?php if ($c['adresse'] !== ''): ?>
        <p><strong><?= $c['point_relais'] !== '' ? 'Point relais ' . e($c['point_relais']) . ' — coordonnées :' : 'Livraison à :' ?></strong> <?= e(trim(($c['prenom'] ?? '') . ' ' . $c['nom'])) ?>, <?= e($c['adresse']) ?><?= ($c['adresse2'] ?? '') !== '' ? ', ' . e($c['adresse2']) : '' ?>, <?= e($c['code_postal']) ?> <?= e($c['ville']) ?></p>
<?php endif; ?>
        <p class="order-question"><a class="btn btn-outline" href="/contactez-nous/?commande=<?= e(rawurlencode($c['numero'])) ?>&amp;cle=<?= e(commande_cle($c['numero'])) ?>#formulaire">Une question sur cette commande ?</a>
            <small>Vos coordonnées et le numéro de commande seront déjà remplis.</small></p>
    </div>
</section>
