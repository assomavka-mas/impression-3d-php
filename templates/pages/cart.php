<?php
/** @var array $page — panier : lignes recalculées depuis la base (src/cart.php). */
$lignes = $page['lignes'];
$sous_total = round(array_sum(array_column($lignes, 'total')), 2);
$ajoute = (string) ($_GET['ajoute'] ?? '');
require ROOT_DIR . '/templates/partials/page-header.php';
?>
<section class="section">
    <div class="container">
        <h1><?= e($page['h1']) ?></h1>
<?php if ($ajoute !== '' && ($p = published_products()[$ajoute] ?? null)): ?>
        <p class="cart-added" role="status">✓ « <?= e($p['name']) ?> » a été ajouté à votre panier.</p>
<?php endif; ?>
<?php if (!$lignes): ?>
        <p>Votre panier est vide.</p>
        <p><a class="btn" href="/shop/">Voir la boutique</a></p>
<?php else: ?>
        <div class="cart">
            <ul class="cart-lines">
<?php foreach ($lignes as $l): ?>
                <li class="cart-line">
                    <a class="cart-img" href="/produit/<?= e($l['slug']) ?>/"><?php if ($l['image']): ?><img src="<?= e(asset($l['image'])) ?>" alt="" width="96" height="96" loading="lazy"><?php endif; ?></a>
                    <div class="cart-name">
                        <a href="/produit/<?= e($l['slug']) ?>/"><?= e($l['nom']) ?></a>
                        <span class="cart-unit"><?= e(price_fr($l['prix'])) ?> l’unité</span>
                    </div>
                    <form method="post" action="/panier/" class="cart-qty">
                        <input type="hidden" name="action" value="quantite">
                        <input type="hidden" name="slug" value="<?= e($l['slug']) ?>">
                        <label class="visually-hidden" for="qte-<?= e($l['slug']) ?>">Quantité</label>
                        <input type="number" id="qte-<?= e($l['slug']) ?>" name="qte" value="<?= (int) $l['qte'] ?>" min="0" max="<?= PANIER_MAX_QTE ?>" onchange="this.form.submit()">
                        <button type="submit" class="link-like">Mettre à jour</button>
                    </form>
                    <strong class="cart-total"><?= e(price_fr($l['total'])) ?></strong>
                    <form method="post" action="/panier/" class="cart-remove">
                        <input type="hidden" name="action" value="retirer">
                        <input type="hidden" name="slug" value="<?= e($l['slug']) ?>">
                        <button type="submit" class="link-like" aria-label="Retirer <?= e($l['nom']) ?> du panier">Retirer</button>
                    </form>
                </li>
<?php endforeach; ?>
            </ul>
            <aside class="cart-summary">
                <p class="cart-subtotal"><span>Sous-total</span> <strong><?= e(price_fr($sous_total)) ?></strong></p>
                <p class="form-note">Frais de livraison calculés à l’étape suivante (retrait gratuit à l’atelier possible).</p>
                <p class="note"><?= e(delai_fabrication()) ?></p>
                <a class="btn btn-wide" href="/commande/">Passer la commande</a>
                <a class="cart-continue" href="/shop/">← Continuer mes achats</a>
            </aside>
        </div>
<?php endif; ?>
    </div>
</section>
