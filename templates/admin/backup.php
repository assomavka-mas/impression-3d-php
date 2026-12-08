<h1>Sauvegarde</h1>
<div class="grid-2">
    <section class="card">
        <h2>Télécharger une sauvegarde</h2>
        <p>Un fichier ZIP avec <strong>tous les articles, les comptes, la galerie et toutes les photos</strong> envoyées depuis l’administration.
            Les textes des pages (services, à propos…) sont dans le code du site et n’en font pas partie.</p>
        <p class="hint">Conseil : une sauvegarde par mois, et avant chaque mise à jour du site. Gardez-la sur votre ordinateur ou dans Google Drive.</p>
<?php if ($zip): ?>
        <form method="post">
            <?= admin_csrf_field() ?>
            <button type="submit" class="button">Télécharger la sauvegarde (.zip)</button>
        </form>
<?php else: ?>
        <p class="notice notice-error">Sauvegarde indisponible : l’extension PHP « zip » n’est pas activée sur l’hébergement (hPanel → Avancé → Configuration PHP → Extensions).</p>
<?php endif; ?>
    </section>
    <section class="card">
        <h2>Restaurer une sauvegarde</h2>
        <ol class="steps">
            <li>Hostinger → <strong>Gestionnaire de fichiers</strong> → dossier du site (celui qui contient <code>public</code> et <code>storage</code>).</li>
            <li>Envoyer le fichier ZIP de sauvegarde dans ce dossier, puis l’<strong>extraire</strong> en acceptant de remplacer les fichiers.</li>
            <li>Supprimer s’ils existent <code>storage/site.sqlite-wal</code> et <code>storage/site.sqlite-shm</code>.</li>
            <li>Ouvrir <code>/admin/</code> : les articles et photos de la sauvegarde sont de retour. Les mots de passe sont ceux de la date de la sauvegarde.</li>
        </ol>
        <p class="hint">Les sauvegardes automatiques d’Hostinger (hPanel → Fichiers → Sauvegardes) contiennent aussi ces fichiers.</p>
    </section>
</div>
