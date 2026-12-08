<div class="card narrow">
    <img class="guest-logo" src="<?= e(asset(config('logo'))) ?>" alt="<?= e(config('brand')) ?>" width="157" height="72">
    <h1>Première connexion</h1>
    <p>Créez le premier compte d’administration. La <strong>clé d’installation</strong> se trouve dans le fichier
        <code>storage/setup-key.txt</code> du site (Hostinger → Gestionnaire de fichiers). Ce fichier est supprimé automatiquement une fois le compte créé.</p>
<?php foreach ($errors as $error): ?>
    <p class="notice notice-error" role="alert"><?= e($error) ?></p>
<?php endforeach; ?>
    <form method="post" class="stack">
        <?= admin_csrf_field() ?>
        <label>Clé d’installation <input type="text" name="key" autocomplete="off" required placeholder="XXXX-XXXX-XXXX-XXXX"></label>
        <label>Votre nom <input type="text" name="name" value="<?= e($values['name']) ?>" autocomplete="name" required></label>
        <label>E-mail (identifiant de connexion) <input type="email" name="email" value="<?= e($values['email']) ?>" autocomplete="username" required></label>
        <label>Mot de passe (<?= ADMIN_PASSWORD_MIN ?> caractères minimum) <input type="password" name="password" autocomplete="new-password" minlength="<?= ADMIN_PASSWORD_MIN ?>" required></label>
        <label>Mot de passe, encore une fois <input type="password" name="password2" autocomplete="new-password" minlength="<?= ADMIN_PASSWORD_MIN ?>" required></label>
        <button type="submit" class="button">Créer le compte</button>
    </form>
</div>
