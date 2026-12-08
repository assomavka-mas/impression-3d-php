<?php
/** Formulaire de contact (inclus dans le texte de la page Contact). @var array $page */
$form   = $page['form'];
$v      = $form['values'];
$errors = $form['errors'];
$field = fn (string $name): string => isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="err-' . $name . '"' : '';
$error = fn (string $name): string => isset($errors[$name]) ? '<p class="field-error" id="err-' . $name . '">' . e($errors[$name]) . '</p>' : '';
?>
<?php if ($errors): ?>
        <div class="form-alert" role="alert" tabindex="-1" id="form-alert">
            <?= isset($errors['form']) ? e($errors['form']) : 'Le formulaire contient des erreurs : merci de vérifier les champs indiqués.' ?>
        </div>
<?php endif; ?>

<form class="quote-form" method="post" action="/contactez-nous/" id="formulaire" novalidate>
    <input type="hidden" name="token" value="<?= e($form['token']) ?>">
    <div class="hp-field" aria-hidden="true">
        <label for="website">Ne pas remplir ce champ</label>
        <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
    </div>

    <div class="form-row">
        <div class="form-field">
            <label for="name">Nom <span class="req" aria-hidden="true">*</span></label>
            <input type="text" id="name" name="name" value="<?= e($v['name'] ?? '') ?>" maxlength="100" autocomplete="name" required<?= $field('name') ?>>
            <?= $error('name') ?>
        </div>
        <div class="form-field">
            <label for="phone">Téléphone</label>
            <input type="tel" id="phone" name="phone" value="<?= e($v['phone'] ?? '') ?>" maxlength="30" autocomplete="tel" inputmode="tel"<?= $field('phone') ?>>
            <?= $error('phone') ?>
        </div>
    </div>

    <div class="form-row">
        <div class="form-field">
            <label for="email">E-mail <span class="req" aria-hidden="true">*</span></label>
            <input type="email" id="email" name="email" value="<?= e($v['email'] ?? '') ?>" maxlength="150" autocomplete="email" required<?= $field('email') ?>>
            <?= $error('email') ?>
        </div>
        <div class="form-field">
            <label for="city">Commune</label>
            <input type="text" id="city" name="city" value="<?= e($v['city'] ?? '') ?>" maxlength="100" autocomplete="address-level2" placeholder="ex. Angoulême">
        </div>
    </div>

    <div class="form-field">
        <label for="service">Objet de votre message</label>
        <select id="service" name="service">
            <option value="">— Choisir —</option>
<?php foreach (QUOTE_SERVICES as $key => $label): ?>
            <option value="<?= e($key) ?>"<?= ($v['service'] ?? '') === $key ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
        </select>
    </div>

    <div class="form-field">
        <label for="message">Votre message <span class="req" aria-hidden="true">*</span></label>
        <textarea id="message" name="message" rows="6" maxlength="3000" required<?= $field('message') ?>><?= e($v['message'] ?? '') ?></textarea>
        <?= $error('message') ?>
    </div>

    <div class="form-field form-check">
        <input type="checkbox" id="consent" name="consent" value="1"<?= !empty($v['consent']) ? ' checked' : '' ?> required<?= $field('consent') ?>>
        <label for="consent">J’accepte que les informations saisies soient utilisées pour me recontacter au sujet de mon message. Elles ne sont ni conservées sur le site ni transmises à des tiers (<a href="/politique-de-confidentialite-et-de-cookies/">politique de confidentialité</a>). <span class="req" aria-hidden="true">*</span></label>
        <?= $error('consent') ?>
    </div>

    <p class="form-note"><span class="req" aria-hidden="true">*</span> Champs obligatoires</p>
    <button class="btn" type="submit">Envoyer mon message</button>
</form>
