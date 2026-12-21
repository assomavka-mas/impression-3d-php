<?php
/** @var array $page — formulaire de commande (src/cart.php, handle_checkout). */
$f = $page['form'];
$v = $f['values'];
$err = $f['errors'];
$lignes = $f['lignes'];
$modes = $f['modes'];
$sous_total = round(array_sum(array_column($lignes, 'total')), 2);
$field = fn (string $name) => isset($err[$name]) ? ' aria-invalid="true" aria-describedby="err-' . $name . '"' : '';
$error = fn (string $name) => isset($err[$name]) ? '<p class="field-error" id="err-' . $name . '">' . e($err[$name]) . '</p>' : '';
require ROOT_DIR . '/templates/partials/page-header.php';
?>
<section class="section">
    <div class="container">
        <h1><?= e($page['h1']) ?></h1>
<?php if ($err): ?>
        <p class="form-alert" role="alert">Merci de vérifier les champs signalés ci-dessous.</p>
<?php endif; ?>
        <form method="post" action="/commande/" class="checkout" novalidate>
            <div class="checkout-main">
                <fieldset class="checkout-block">
                    <legend>Vos coordonnées</legend>
                    <div class="form-row">
                        <div class="form-field">
                            <label for="prenom">Prénom</label>
                            <input type="text" id="prenom" name="prenom" value="<?= e($v['prenom'] ?? '') ?>" maxlength="50" autocomplete="given-name" required<?= $field('prenom') ?>>
                            <?= $error('prenom') ?>
                        </div>
                        <div class="form-field">
                            <label for="nom">Nom</label>
                            <input type="text" id="nom" name="nom" value="<?= e($v['nom'] ?? '') ?>" maxlength="50" autocomplete="family-name" required<?= $field('nom') ?>>
                            <?= $error('nom') ?>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-field">
                            <label for="email">E-mail</label>
                            <input type="email" id="email" name="email" value="<?= e($v['email'] ?? '') ?>" autocomplete="email" required<?= $field('email') ?>>
                            <?= $error('email') ?>
                        </div>
                        <div class="form-field">
                            <label for="telephone">Téléphone</label>
                            <input type="tel" id="telephone" name="telephone" value="<?= e($v['telephone'] ?? '') ?>" autocomplete="tel" required<?= $field('telephone') ?>>
                            <?= $error('telephone') ?>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="checkout-block">
                    <legend>Livraison <small>(choisissez un mode)</small></legend>
                    <div class="delivery-choices"<?= isset($err['livraison']) ? ' aria-describedby="err-livraison"' : '' ?>>
<?php foreach ($modes as $code => $m): ?>
                        <label class="delivery-choice">
                            <input type="radio" name="livraison" value="<?= e($code) ?>"<?= ($v['livraison'] ?? '') === $code ? ' checked' : '' ?> data-adresse="<?= $m['adresse'] ? '1' : '0' ?>" data-relais="<?= $m['relais'] ? '1' : '0' ?>">
                            <span><strong><?= e($m['label']) ?></strong><small><?= e($m['detail']) ?></small></span>
                            <span class="delivery-price"><?= $m['prix'] > 0 ? e(price_fr($m['prix'])) : 'Gratuit' ?></span>
                        </label>
<?php endforeach; ?>
                    </div>
                    <?= $error('livraison') ?>
<?php if (!isset($modes['shop2shop']) || !isset($modes['chrono18'])): ?>
                    <p class="form-note">Colis estimé à <?= e(number_format($f['poids'], 1, ',', ' ')) ?> kg : certains modes de livraison ne sont pas disponibles pour ce poids. Pour un envoi particulier, <a href="/contactez-nous/">contactez-nous</a>.</p>
<?php endif; ?>
                    <div class="delivery-address" data-adresse-bloc>
                        <div class="form-field" data-relais-bloc>
                            <label for="relais">Point relais Chronopost choisi</label>
                            <ol class="form-note relais-steps">
                                <li>Ouvrez <a href="https://www.chronopost.fr/expeditionAvanceeSec/ounoustrouver.html" target="_blank" rel="noopener">la carte des points relais Chronopost</a> et cherchez votre ville.</li>
                                <li>Copiez la <strong>première ligne</strong> du point choisi, son nom avec le code entre parenthèses, et collez-la ici.<br>
                                    <span class="relais-exemple">TABAC LE CHASSEIGNE <mark>(937CG)</mark></span></li>
                            </ol>
                            <input type="text" id="relais" name="relais" value="<?= e($v['relais'] ?? '') ?>" maxlength="120" autocomplete="off" placeholder="ex. TABAC LE CHASSEIGNE (937CG)"<?= $field('relais') ?>>
                            <?= $error('relais') ?>
                            <p class="form-note relais-adresse-note"><strong>Votre adresse personnelle ci-dessous</strong> (et non celle du point relais) : elle est demandée par Chronopost, qui vous prévient par SMS et e-mail dès que le colis vous attend.</p>
                        </div>
                        <div class="form-field">
                            <label for="adresse">Adresse</label>
                            <input type="text" id="adresse" name="adresse" value="<?= e($v['adresse'] ?? '') ?>" maxlength="38" autocomplete="address-line1"<?= $field('adresse') ?>>
                            <?= $error('adresse') ?>
                        </div>
                        <div class="form-field">
                            <label for="adresse2">Complément d’adresse <small>(facultatif : bâtiment, étage…)</small></label>
                            <input type="text" id="adresse2" name="adresse2" value="<?= e($v['adresse2'] ?? '') ?>" maxlength="38" autocomplete="address-line2"<?= $field('adresse2') ?>>
                            <?= $error('adresse2') ?>
                        </div>
                        <div class="form-row">
                            <div class="form-field">
                                <label for="code_postal">Code postal</label>
                                <input type="text" id="code_postal" name="code_postal" value="<?= e($v['code_postal'] ?? '') ?>" inputmode="numeric" maxlength="5" autocomplete="postal-code"<?= $field('code_postal') ?>>
                                <?= $error('code_postal') ?>
                            </div>
                            <div class="form-field">
                                <label for="ville">Ville</label>
                                <input type="text" id="ville" name="ville" value="<?= e($v['ville'] ?? '') ?>" autocomplete="address-level2"<?= $field('ville') ?>>
                                <?= $error('ville') ?>
                            </div>
                        </div>
                        <p class="form-note">Livraison en France métropolitaine uniquement.</p>
                    </div>
                </fieldset>

                <fieldset class="checkout-block">
                    <legend>Un mot pour l’atelier <small>(facultatif)</small></legend>
                    <div class="form-field">
                        <label for="note" class="visually-hidden">Message</label>
                        <textarea id="note" name="note" rows="3" maxlength="1000" placeholder="Couleur souhaitée, date limite, question…"><?= e($v['note'] ?? '') ?></textarea>
                    </div>
                </fieldset>
            </div>

            <aside class="checkout-summary">
                <h2>Récapitulatif</h2>
                <ul class="summary-lines">
<?php foreach ($lignes as $l): ?>
                    <li><span><?= (int) $l['qte'] ?> × <?= e($l['nom']) ?></span> <strong><?= e(price_fr($l['total'])) ?></strong></li>
<?php endforeach; ?>
                </ul>
                <p class="summary-row"><span>Sous-total</span> <strong><?= e(price_fr($sous_total)) ?></strong></p>
                <p class="summary-row"><span>Livraison</span> <strong data-livraison-prix>—</strong></p>
                <p class="summary-row summary-total"><span>Total TTC</span> <strong data-total><?= e(price_fr($sous_total)) ?></strong></p>
                <p class="form-note">TVA non applicable, art. 293 B du CGI.</p>
                <p class="note"><?= e(delai_fabrication()) ?></p>
                <div class="form-check">
                    <input type="checkbox" id="cgv" name="cgv" value="1"<?= !empty($v['cgv']) ? ' checked' : '' ?><?= $field('cgv') ?>>
                    <label for="cgv">J’ai lu et j’accepte les <a href="/conditions-generales-de-vente/" target="_blank" rel="noopener">conditions générales de vente</a>.</label>
                    <?= $error('cgv') ?>
                </div>
                <button type="submit" class="btn btn-wide">Valider et payer</button>
<?php if (stripe_actif()): ?>
                <p class="form-note">Vous serez redirigé vers la page de paiement sécurisée Stripe (carte bancaire, Apple Pay, Google Pay…).</p>
<?php endif; ?>
                <a class="cart-continue" href="/panier/">← Modifier le panier</a>
            </aside>
        </form>
    </div>
</section>
<script>
(function () {
    var form = document.querySelector('.checkout');
    if (!form) return;
    var bloc = form.querySelector('[data-adresse-bloc]');
    var prix = <?= json_encode(array_map(fn ($m) => $m['prix'], $modes)) ?>;
    var sousTotal = <?= json_encode($sous_total) ?>;
    var fmt = function (n) { return n.toLocaleString('fr-FR', { minimumFractionDigits: n % 1 ? 2 : 0, maximumFractionDigits: 2 }) + ' €'; };
    function maj() {
        var choix = form.querySelector('input[name=livraison]:checked');
        bloc.hidden = !choix || choix.getAttribute('data-adresse') !== '1';
        form.querySelector('[data-relais-bloc]').hidden = !choix || choix.getAttribute('data-relais') !== '1';
        var p = choix ? prix[choix.value] : null;
        form.querySelector('[data-livraison-prix]').textContent = p === null || p === undefined ? '—' : (p > 0 ? fmt(p) : 'Gratuit');
        form.querySelector('[data-total]').textContent = fmt(sousTotal + (p || 0));
    }
    form.addEventListener('change', function (ev) {
        if (ev.target.name === 'livraison') { // le message « Choisissez un mode » disparaît dès qu'un mode est choisi
            var err = form.querySelector('#err-livraison');
            if (err) err.hidden = true;
        }
        maj();
    });
    maj();
})();
</script>
