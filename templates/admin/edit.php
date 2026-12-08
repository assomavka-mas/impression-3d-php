<?php /** @var array $post @var string $editor_body @var array $errors @var bool $saved */
$id = $post['id'] ? (int) $post['id'] : null;
?>
<div class="page-head">
    <h1><?= e($title) ?></h1>
    <a class="link-button" href="/admin/">← Tous les articles</a>
</div>
<?php foreach ($errors as $error): ?>
<p class="notice notice-error" role="alert"><?= e($error) ?></p>
<?php endforeach; ?>
<p class="notice notice-warn" id="draft-restore" hidden>
    Une version non enregistrée de cet article a été retrouvée sur cet appareil.
    <button type="button" class="link-button" data-draft="restore">La restaurer</button> ·
    <button type="button" class="link-button" data-draft="discard">L’ignorer</button>
</p>

<form method="post" enctype="multipart/form-data" class="edit-form" id="post-form"
      data-draft-key="ta-article-<?= $id ?? 'nouveau' ?>"<?= $saved ? ' data-saved="1"' : '' ?>>
    <?= admin_csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?? '' ?>">
    <div class="edit-main">
        <label class="title-field">
            <span class="visually-hidden">Titre</span>
            <input type="text" name="h1" value="<?= e($post['h1']) ?>" placeholder="Titre de l’article" required maxlength="200">
        </label>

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
                <button type="button" data-cmd="insertOrderedList" title="Liste numérotée">1. Liste</button>
                <span class="sep"></span>
                <button type="button" data-action="link" title="Ajouter un lien sur le texte sélectionné">🔗 Lien</button>
                <button type="button" data-cmd="unlink" title="Retirer le lien">Retirer le lien</button>
                <span class="sep"></span>
                <button type="button" data-action="image" title="Ajouter une photo (cliquez ensuite sur la photo pour la légende ou la position)">🖼 Photo</button>
                <button type="button" data-action="gallery" title="Plusieurs photos en mosaïque">🖼🖼 Galerie</button>
                <button type="button" data-action="video" title="Vidéo YouTube">▶ Vidéo</button>
                <button type="button" data-action="cta" title="Bouton vers une page (ex. Prendre rendez-vous)">⬭ Bouton</button>
                <span class="sep"></span>
                <button type="button" data-cmd="undo" title="Annuler (Ctrl+Z)">↶</button>
                <button type="button" data-cmd="redo" title="Rétablir (Ctrl+Y)">↷</button>
                <button type="button" data-action="source" title="Voir le code HTML" class="toolbar-right">&lt;/&gt;</button>
            </div>
            <div class="editor-area" contenteditable="true" spellcheck="true" lang="fr" aria-label="Texte de l’article"><?= $editor_body ?></div>
            <textarea name="body" class="editor-source" hidden aria-label="Code HTML de l’article"><?= e($post['body']) ?></textarea>
            <input type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="editor-file" hidden>
            <p class="editor-status" aria-live="polite"></p>
            <p class="editor-help">Astuce : cliquez sur une photo pour modifier sa description, sa légende, le crédit ou sa position.</p>
        </div>
    </div>

    <aside class="edit-side">
        <section class="card">
            <h2>Publication</h2>
            <fieldset class="status-choice">
                <legend class="visually-hidden">Statut</legend>
                <label><input type="radio" name="status" value="draft"<?= $post['status'] !== 'published' ? ' checked' : '' ?>> Brouillon <small>(invisible sur le site)</small></label>
                <label><input type="radio" name="status" value="published"<?= $post['status'] === 'published' ? ' checked' : '' ?>> Publié</label>
            </fieldset>
            <label>Date de publication <input type="date" name="published_at" value="<?= e($post['published_at']) ?>">
                <small>Date future + « Publié » = publication automatique ce jour-là.</small></label>
            <button type="submit" class="button button-wide">Enregistrer</button>
            <button type="submit" class="button button-light button-wide button-preview" formaction="/admin/articles/apercu/" formtarget="_blank" formnovalidate>Aperçu des modifications ↗</button>
<?php if ($id): ?>
            <p class="side-links">
<?php if ($post['status'] === 'published'): ?>
                <a href="/<?= e($post['slug']) ?>/" target="_blank" rel="noopener">Voir sur le site ↗</a>
<?php else: ?>
                <a href="/admin/articles/<?= $id ?>/apercu/" target="_blank" rel="noopener">Aperçu (dernière version enregistrée) ↗</a>
<?php endif; ?>
            </p>
<?php endif; ?>
        </section>

        <section class="card">
            <h2>Image de couverture</h2>
            <p class="hint">Affichée dans la liste des articles et lors des partages.</p>
<?php if ($post['image']): ?>
            <img class="cover-preview" src="<?= e($post['image']) ?>" alt="">
            <label class="inline"><input type="checkbox" name="remove_image" value="1"> Retirer l’image</label>
<?php endif; ?>
            <label><?= $post['image'] ? 'Remplacer par' : 'Choisir une image' ?> <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif"></label>
        </section>

        <section class="card">
            <h2>Résumé</h2>
            <label><span class="visually-hidden">Résumé</span>
                <textarea name="excerpt" rows="4" maxlength="400" data-count="200" placeholder="2 phrases qui donnent envie de lire l’article (affichées sous le titre dans la liste)."><?= e($post['excerpt']) ?></textarea>
            </label>
        </section>

        <details class="card"<?= $errors && str_contains(implode(' ', $errors), 'adresse') ? ' open' : '' ?>>
            <summary><h2>Référencement Google</h2></summary>
            <label>Adresse de la page
                <span class="slug-field"><span>/</span><input type="text" name="slug" value="<?= e($post['slug']) ?>" pattern="[a-z0-9\-]*" maxlength="80" data-slug<?= $id ? '' : ' data-auto="1"' ?>><span>/</span></span>
            </label>
<?php if ($id && $post['status'] === 'published'): ?>
            <p class="hint">Si vous changez l’adresse, l’ancienne redirigera automatiquement vers la nouvelle.</p>
<?php endif; ?>
            <label>Titre pour Google <small>(facultatif, sinon le titre de l’article)</small>
                <input type="text" name="title" value="<?= e($post['title']) ?>" maxlength="120" data-count="60">
            </label>
            <label>Description pour Google <small>(facultatif, sinon le résumé)</small>
                <textarea name="description" rows="3" maxlength="300" data-count="155"><?= e($post['description']) ?></textarea>
            </label>
        </details>
    </aside>
</form>

<?php if ($id): ?>
<form method="post" action="/admin/articles/<?= $id ?>/supprimer/" class="delete-form" onsubmit="return confirm('Mettre cet article à la corbeille ? Il disparaîtra du site, mais pourra être restauré.');">
    <?= admin_csrf_field() ?>
    <button type="submit" class="link-button danger">Mettre à la corbeille</button>
</form>
<?php endif; ?>
<dialog class="modal" id="image-dialog" aria-labelledby="image-dialog-title">
    <form method="dialog" class="stack">
        <h2 id="image-dialog-title">Photo</h2>
        <img class="modal-preview" src="" alt="">
        <label>Description de la photo <small>(lue par Google et par les personnes malvoyantes ; elle ne s’affiche pas)</small>
            <input type="text" name="alt" maxlength="200" placeholder="ex. Enfant peignant avec des pastels secs"></label>
        <label>Légende <small>(affichée sous la photo, facultatif)</small>
            <input type="text" name="caption" maxlength="200"></label>
        <label>Crédit photo <small>(facultatif, ex. « Larysa MAS »)</small>
            <input type="text" name="credit" maxlength="100"></label>
        <fieldset class="layout-choice" data-layout-choice>
            <legend>Position</legend>
            <label><input type="radio" name="layout" value="full"> Toute la largeur</label>
            <label><input type="radio" name="layout" value="left"> À gauche du texte</label>
            <label><input type="radio" name="layout" value="right"> À droite du texte</label>
        </fieldset>
        <div class="modal-actions">
            <button type="submit" value="ok" class="button">Valider</button>
            <button type="submit" value="cancel" class="button button-light">Annuler</button>
            <button type="submit" value="add" class="button button-light" data-gallery-only>+ Ajouter des photos à cette galerie</button>
            <button type="submit" value="delete" class="link-button danger">Retirer la photo</button>
        </div>
    </form>
</dialog>

<dialog class="modal modal-wide" id="picker-dialog" aria-labelledby="picker-title">
    <div class="stack">
        <div class="page-head">
            <h2 id="picker-title">Choisir une photo</h2>
            <button type="button" class="link-button" data-picker="close">Fermer</button>
        </div>
        <p><button type="button" class="button" data-picker="upload">Envoyer depuis l’ordinateur ou le téléphone…</button></p>
        <p class="hint">… ou réutiliser une photo déjà envoyée<span data-multi-hint> (cliquez pour en choisir plusieurs)</span> :</p>
        <ul class="picker-grid"></ul>
        <p class="modal-actions" data-multi-hint>
            <button type="button" class="button" data-picker="insert" disabled>Insérer la sélection</button>
        </p>
    </div>
</dialog>

<dialog class="modal" id="cta-dialog" aria-labelledby="cta-title">
    <form method="dialog" class="stack">
        <h2 id="cta-title">Bouton</h2>
        <label>Texte du bouton <input type="text" name="text" value="Demander un devis" maxlength="60" required></label>
        <label>Lien du bouton
            <small>Collez l’adresse d’un site (partenaire, inscription…) ou choisissez une page ci-dessous.</small>
            <input type="text" name="url" value="/contactez-nous/" required placeholder="https://www.exemple.fr">
        </label>
        <div class="chips" data-cta-presets>
            <button type="button" data-url="/contactez-nous/">Contact</button>
            <button type="button" data-url="/shop/">Boutique</button>
            <button type="button" data-url="/impression-3d/">Impression 3D</button>
            <button type="button" data-url="/reparation-3d-objets-figiko-impression-3d/">Réparation</button>
            <button type="button" data-url="tel:<?= e(config('phone') ?? '') ?>">Téléphone</button>
        </div>
        <p class="hint">Les liens vers un autre site s’ouvrent dans un nouvel onglet.</p>
        <div class="modal-actions">
            <button type="submit" value="ok" class="button" data-cta-submit>Insérer</button>
            <button type="submit" value="remove" class="link-button danger" formnovalidate data-cta-remove hidden>Retirer le bouton</button>
            <button type="submit" value="cancel" class="button button-light" formnovalidate>Annuler</button>
        </div>
    </form>
</dialog>

<script src="<?= e(asset('/assets/admin/editor.js')) ?>" defer></script>
