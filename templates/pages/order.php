<?php
/** @var array $page — confirmation d'une commande (lien secret donné après la commande). */
$c = $page['commande'];
require ROOT_DIR . '/templates/partials/page-header.php';
?>
<section class="section">
    <div class="container content">
        <h1><?= e($page['h1']) ?></h1>
<?php if ($c['statut'] === 'attente_paiement'): $retour = $page['retour'] ?? ''; ?>
<?php if (str_starts_with($retour, 'cs_')): ?>
        <p class="note"><strong>Paiement en cours de vérification.</strong> Si vous avez payé, la confirmation arrive dans quelques instants : <a href="<?= e(commande_url($c['numero'])) ?>">actualiser la page</a>. Vous recevrez aussi un e-mail.</p>
<?php elseif ($retour === 'annule'): ?>
        <p class="note"><strong>Le paiement n’a pas été effectué.</strong> Votre commande est conservée : vous pouvez la payer ci-dessous quand vous le souhaitez.</p>
<?php elseif ($retour === 'erreur'): ?>
        <p class="note"><strong>Le paiement en ligne est momentanément indisponible.</strong> Réessayez dans quelques minutes, ou contactez-nous.</p>
<?php else: ?>
        <p class="note"><strong>Commande enregistrée, en attente de paiement.</strong><?= stripe_actif() ? '' : ' Le paiement en ligne sera disponible très prochainement ; en attendant, FiGiKO vous contacte pour finaliser la commande.' ?></p>
<?php endif; ?>
<?php if (stripe_actif()): ?>
        <form method="post" action="<?= e(commande_url($c['numero'])) ?>" class="order-pay">
            <input type="hidden" name="action" value="payer">
            <button type="submit" class="btn">Payer <?= e(price_fr((float) $c['total'])) ?> en ligne</button>
            <small>Paiement sécurisé par Stripe : carte bancaire, Apple Pay, Google Pay…</small>
        </form>
<?php endif; ?>
<?php elseif ($c['statut'] === 'annulee'): ?>
        <p class="note">Cette commande a été annulée.</p>
<?php else: ?>
        <p class="cart-added">✓ Merci ! Votre paiement est confirmé. Un e-mail de confirmation vous a été envoyé.</p>
        <p><strong>Suivi :</strong> <?= e(COMMANDE_STATUTS[$c['statut']] ?? $c['statut']) ?><?= $c['suivi'] !== '' ? ' — n° de suivi Chronopost ' . e($c['suivi']) : '' ?></p>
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
        <p><strong><?= $c['point_relais'] !== '' ? 'Point relais Chronopost : ' . e(trim(($c['point_relais_nom'] ?? '') . ' (' . $c['point_relais'] . ')')) . '<br>Vos coordonnées :' : 'Livraison à :' ?></strong> <?= e(trim(($c['prenom'] ?? '') . ' ' . $c['nom'])) ?>, <?= e($c['adresse']) ?><?= ($c['adresse2'] ?? '') !== '' ? ', ' . e($c['adresse2']) : '' ?>, <?= e($c['code_postal']) ?> <?= e($c['ville']) ?></p>
<?php endif; ?>
        <p class="order-question"><a class="btn btn-outline" href="/contactez-nous/?commande=<?= e(rawurlencode($c['numero'])) ?>&amp;cle=<?= e(commande_cle($c['numero'])) ?>#formulaire">Une question sur cette commande ?</a>
            <small>Vos coordonnées et le numéro de commande seront déjà remplis.</small></p>
    </div>
</section>
