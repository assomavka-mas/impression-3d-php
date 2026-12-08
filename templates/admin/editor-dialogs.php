<?php // Fenêtres de l'éditeur (photo, choix de photos, bouton) : communes aux articles et à la boutique. ?>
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

