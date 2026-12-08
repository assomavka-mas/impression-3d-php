<h1>Comptes</h1>
<?php foreach ($errors as $error): ?>
<p class="notice notice-error" role="alert"><?= e($error) ?></p>
<?php endforeach; ?>
<div class="grid-2">
    <section class="card">
        <h2>Personnes ayant accès</h2>
        <ul class="user-list">
<?php foreach ($users as $u): ?>
            <li>
                <span><strong><?= e($u['name']) ?></strong><br><small><?= e($u['email']) ?></small></span>
<?php if ((int) $u['id'] === (int) $user['id']): ?>
                <small>(vous)</small>
<?php else: ?>
                <form method="post" onsubmit="return confirm('Supprimer le compte de <?= e(addslashes($u['name'])) ?> ?');">
                    <?= admin_csrf_field() ?>
                    <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                    <button type="submit" class="link-button danger">Supprimer</button>
                </form>
<?php endif; ?>
            </li>
<?php endforeach; ?>
        </ul>
        <h3>Ajouter une personne</h3>
        <form method="post" class="stack">
            <?= admin_csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <label>Nom <input type="text" name="name" value="<?= e($new_user['name']) ?>" required></label>
            <label>E-mail <input type="email" name="email" value="<?= e($new_user['email']) ?>" required></label>
            <label>Mot de passe <input type="password" name="password" autocomplete="new-password" minlength="<?= ADMIN_PASSWORD_MIN ?>" required></label>
            <label>Mot de passe, encore une fois <input type="password" name="password2" autocomplete="new-password" minlength="<?= ADMIN_PASSWORD_MIN ?>" required></label>
            <button type="submit" class="button">Créer le compte</button>
        </form>
    </section>
    <section class="card">
        <h2>Changer mon mot de passe</h2>
        <form method="post" class="stack">
            <?= admin_csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <label>Mot de passe actuel <input type="password" name="current" autocomplete="current-password" required></label>
            <label>Nouveau mot de passe (<?= ADMIN_PASSWORD_MIN ?> caractères minimum) <input type="password" name="password" autocomplete="new-password" minlength="<?= ADMIN_PASSWORD_MIN ?>" required></label>
            <label>Nouveau mot de passe, encore une fois <input type="password" name="password2" autocomplete="new-password" minlength="<?= ADMIN_PASSWORD_MIN ?>" required></label>
            <button type="submit" class="button">Enregistrer</button>
        </form>
    </section>
</div>
