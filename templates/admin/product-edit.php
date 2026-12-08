<?php /** @var array $product @var string $editor_body @var string $short_text @var array $errors @var bool $saved */
$id = $product['id'] ? (int) $product['id'] : null;
$fmt = fn (?float $v) => $v === null ? '' : rtrim(rtrim(number_format($v, 2, ',', ''), '0'), ',');
?>
<div class="page-head">
    <h1><?= e($title) ?></h1>
    <a class="link-button" href="/admin/boutique/">← Toute la boutique</a>
</div>
<?php foreach ($errors as $error): ?>
<p class="notice notice-error" role="alert"><?= e($error) ?></p>
<?php endforeach; ?>
<p class="notice notice-warn" id="draft-restore" hidden>
    Une version non enregistrée de cette création a été retrouvée sur cet appareil.
    <button type="button" class="link-button" data-draft="restore">La restaurer</button> ·
    <button type="button" class="link-button" data-draft="discard">L’ignorer</button>
</p>

<form method="post" class="edit-form" id="post-form" data-draft-key="figiko-produit-<?= $id ?? 'nouveau' ?>"<?= $saved ? ' data-saved="1"' : '' ?>>
    <?= admin_csrf_field() ?>
    <div class="edit-main">
        <label class="title-field">
            <span class="visually-hidden">Nom de la création</span>
            <input type="text" name="name" value="<?= e($product['name']) ?>" placeholder="Nom de la création" required maxlength="200" data-title>
        </label>

        <section class="card">
            <h2>Photos</h2>
            <p class="hint">La première photo est la photo principale (boutique, partages). Changez l’ordre avec les flèches.</p>
            <ul class="product-images" id="product-images">
<?php foreach ($product['images'] as $src): ?>
                <li><img src="<?= e($src) ?>" alt=""><input type="hidden" name="images[]" value="<?= e($src) ?>">
                    <span class="image-tools"><button type="button" data-move="-1" title="Avant">←</button><button type="button" data-move="1" title="Après">→</button><button type="button" data-remove title="Retirer" class="danger">✕</button></span></li>
<?php endforeach; ?>
            </ul>
            <button type="button" class="button button-light" id="add-images">+ Ajouter des photos</button>
        </section>

        <section class="card">
            <h2>Description courte</h2>
            <p class="hint">Affichée à côté de la photo, sous le prix. 2 ou 3 phrases ; laissez une ligne vide entre deux paragraphes.</p>
            <textarea name="short" rows="5" maxlength="1500" data-count="300"><?= e($short_text) ?></textarea>
        </section>

        <h2 class="editor-title">Description détaillée <small>(dimensions, matériaux, peinture…)</small></h2>
        <div class="editor" data-upload-url="/admin/image/" data-csrf="<?= e(admin_csrf()) ?>">
            <div class="editor-toolbar" role="toolbar" aria-label="Mise en forme">
                <select data-block aria-label="Type de paragraphe">
                    <option value="p">Texte</option>
                    <option value="h2">Grand titre</option>
                    <option value="h3">Petit titre</option>
                    <option value="blockquote">Citation</option>
                </select>
                <span class="sep"></span>
                <button type="button" data-cmd="bold" title="Gras (Ctrl+B)"><b>G</b></button>
                <button type="button" data-cmd="italic" title="Italique (Ctrl+I)"><i>I</i></button>
                <span class="sep"></span>
                <button type="button" data-cmd="insertUnorderedList" title="Liste à puces">• Liste</button>
                <button type="button" data-action="link" title="Ajouter un lien sur le texte sélectionné">🔗 Lien</button>
                <span class="sep"></span>
                <button type="button" data-action="image" title="Ajouter une photo dans la description">🖼 Photo</button>
                <button type="button" data-action="video" title="Vidéo YouTube">▶ Vidéo</button>
                <span class="sep"></span>
                <button type="button" data-cmd="undo" title="Annuler (Ctrl+Z)">↶</button>
                <button type="button" data-cmd="redo" title="Rétablir (Ctrl+Y)">↷</button>
                <button type="button" data-action="source" title="Voir le code HTML" class="toolbar-right">&lt;/&gt;</button>
            </div>
            <div class="editor-area editor-area-short" contenteditable="true" spellcheck="true" lang="fr" aria-label="Description détaillée"><?= $editor_body ?></div>
            <textarea name="body" class="editor-source" hidden aria-label="Code HTML de la description"><?= e($product['body']) ?></textarea>
            <input type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="editor-file" hidden>
            <p class="editor-status" aria-live="polite"></p>
        </div>
    </div>

    <aside class="edit-side">
        <section class="card">
            <h2>Publication</h2>
            <fieldset class="status-choice">
                <legend class="visually-hidden">Statut</legend>
                <label><input type="radio" name="status" value="draft"<?= $product['status'] !== 'published' ? ' checked' : '' ?>> Brouillon <small>(invisible)</small></label>
                <label><input type="radio" name="status" value="published"<?= $product['status'] === 'published' ? ' checked' : '' ?>> En ligne</label>
            </fieldset>
            <label class="inline"><input type="checkbox" name="hidden" value="1"<?= !empty($product['hidden']) ? ' checked' : '' ?>> Création cachée</label>
            <p class="hint">Absente de la boutique et invisible pour Google : seules les personnes qui ont le lien peuvent la voir et la commander (commande personnalisée, test…).</p>
            <button type="submit" class="button button-wide">Enregistrer</button>
<?php if ($id && $product['status'] === 'published'): ?>
            <p class="side-links"><a href="/produit/<?= e($product['slug']) ?>/" target="_blank" rel="noopener"><?= !empty($product['hidden']) ? 'Ouvrir le lien privé ↗' : 'Voir dans la boutique ↗' ?></a></p>
<?php endif; ?>
        </section>

        <section class="card">
            <h2>Prix et stock</h2>
            <label>Prix (€ TTC) <input type="text" name="price" value="<?= e($fmt($product['price'])) ?>" inputmode="decimal" placeholder="ex. 29,90"></label>
            <small class="hint">Vide = « Prix sur demande ».</small>
            <label>Ancien prix, barré <small>(facultatif, pour une promotion)</small> <input type="text" name="regular_price" value="<?= e($fmt($product['regular_price'])) ?>" inputmode="decimal"></label>
            <label>Disponibilité
                <select name="stock">
<?php foreach (STOCK_LABELS as $key => $label): ?>
                    <option value="<?= e($key) ?>"<?= $product['stock'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
                </select>
            </label>
        </section>

        <section class="card">
            <h2>Catégories</h2>
            <fieldset class="checks">
                <legend class="visually-hidden">Catégories</legend>
<?php foreach (PRODUCT_CATEGORIES as $key => [$label]): ?>
                <label class="inline"><input type="checkbox" name="categories[]" value="<?= e($key) ?>"<?= in_array($key, $product['categories'], true) ? ' checked' : '' ?>> <?= e($label) ?></label>
<?php endforeach; ?>
            </fieldset>
            <label>Créateur du modèle 3D <small>(si ce n’est pas FiGiKO)</small> <input type="text" name="creator" value="<?= e($product['creator']) ?>" maxlength="100" placeholder="ex. Fabricator's Lair"></label>
        </section>

        <details class="card">
            <summary><h2>Référencement Google</h2></summary>
            <label>Adresse de la page
                <span class="slug-field"><span>/produit/</span><input type="text" name="slug" value="<?= e($product['slug']) ?>" pattern="[a-z0-9\-]*" maxlength="80" data-slug<?= $id ? '' : ' data-auto="1"' ?>><span>/</span></span>
            </label>
            <label>Titre pour Google <small>(facultatif)</small> <input type="text" name="title" value="<?= e($product['title']) ?>" maxlength="120" data-count="60"></label>
            <label>Description pour Google <small>(facultatif, sinon la description courte)</small>
                <textarea name="description" rows="3" maxlength="300" data-count="155"><?= e($product['description']) ?></textarea></label>
        </details>
    </aside>
</form>

<?php if ($id): ?>
<div class="product-actions-bottom">
    <form method="post" action="/admin/boutique/<?= $id ?>/dupliquer/">
        <?= admin_csrf_field() ?>
        <button type="submit" class="link-button">Dupliquer (pour une variante)</button>
    </form>
    <form method="post" action="/admin/boutique/<?= $id ?>/supprimer/" onsubmit="return confirm('Mettre cette création à la corbeille ? Elle disparaîtra de la boutique, mais pourra être restaurée.');">
        <?= admin_csrf_field() ?>
        <button type="submit" class="link-button danger">Mettre à la corbeille</button>
    </form>
</div>
<?php endif; ?>
<?php require __DIR__ . '/editor-dialogs.php'; ?>
<script src="<?= e(asset('/assets/admin/editor.js')) ?>" defer></script>
<script src="<?= e(asset('/assets/admin/product.js')) ?>" defer></script>
