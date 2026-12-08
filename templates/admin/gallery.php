<div class="page-head">
    <h1>Réalisations</h1>
    <a class="button button-light" href="/galerie/" target="_blank" rel="noopener">Voir la page ↗</a>
</div>
<p class="hint">Ces photos forment la page <strong>« Réalisations sur mesure »</strong> du site (adresse <code>/galerie/</code>), accessible depuis le menu
    « Services » dès qu’il y a au moins une photo : pièces réparées, prototypes, commandes personnalisées… Pour mettre des photos <em>dans un article</em>, utilisez plutôt le bouton « Galerie » de l’éditeur d’article.</p>
<form method="post" enctype="multipart/form-data" class="card upload-box">
    <?= admin_csrf_field() ?>
    <input type="hidden" name="action" value="upload">
    <label class="drop">
        <strong>Ajouter des photos</strong>
        <span>JPEG, PNG ou WebP · plusieurs photos à la fois (jusqu’à <?= (int) ini_get('max_file_uploads') ?: 20 ?>, <?= upload_limit_mb() ?> Mo au total)</span>
        <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple required>
    </label>
    <button type="submit" class="button">Envoyer</button>
</form>
<?php if (!$items): ?>
<p class="hint">La galerie est vide : la page « Réalisations » n’apparaît pas encore dans le menu du site. Elle s’affichera dès la première photo.</p>
<?php else: ?>
<form method="post" class="gallery-admin">
    <?= admin_csrf_field() ?>
    <button type="submit" name="action" value="save" class="default-submit" tabindex="-1" aria-hidden="true">Enregistrer</button>
    <ul>
<?php foreach ($items as $i => $item): ?>
        <li class="card" id="photo-<?= (int) $item['id'] ?>">
            <img src="<?= e($item['thumb']) ?>" alt="" loading="lazy">
            <label>Légende <input type="text" name="caption[<?= (int) $item['id'] ?>]" value="<?= e($item['caption']) ?>" maxlength="200" placeholder="ex. Atelier pastel du mercredi"></label>
            <div class="gallery-tools">
                <button type="submit" name="action" value="up:<?= (int) $item['id'] ?>" class="button button-light" title="Déplacer avant"<?= $i === 0 ? ' disabled' : '' ?>>←</button>
                <button type="submit" name="action" value="down:<?= (int) $item['id'] ?>" class="button button-light" title="Déplacer après"<?= $i === count($items) - 1 ? ' disabled' : '' ?>>→</button>
                <button type="submit" name="action" value="delete:<?= (int) $item['id'] ?>" class="link-button danger" onclick="return confirm('Supprimer cette photo ?');">Supprimer</button>
            </div>
        </li>
<?php endforeach; ?>
    </ul>
    <p class="sticky-save"><button type="submit" name="action" value="save" class="button">Enregistrer les légendes</button></p>
</form>
<?php endif; ?>
