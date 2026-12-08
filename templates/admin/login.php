<div class="card narrow">
    <img class="guest-logo" src="<?= e(asset(config('logo'))) ?>" alt="<?= e(config('brand')) ?>" width="157" height="72">
    <h1>Connexion</h1>
<?php if ($error): ?>
    <p class="notice notice-error" role="alert"><?= e($error) ?></p>
<?php endif; ?>
    <form method="post" class="stack">
        <?= admin_csrf_field() ?>
        <label>E-mail <input type="email" name="email" value="<?= e($email) ?>" autocomplete="username" required autofocus></label>
        <label>Mot de passe <input type="password" name="password" autocomplete="current-password" required></label>
        <button type="submit" class="button">Se connecter</button>
    </form>
    <p class="hint">Mot de passe oublié ? Demandez à l’autre administrateur de vous créer un nouveau compte (page « Comptes »).</p>
</div>
