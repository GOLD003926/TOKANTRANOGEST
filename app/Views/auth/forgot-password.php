<div class="auth-card-header">
    <p class="auth-kicker">Récupération du compte</p>
    <h1>Mot de passe oublié</h1>
    <p>Indiquez l’adresse e-mail associée à votre compte.</p>
</div>

<form method="post" action="/mot-de-passe-oublie" class="auth-form" novalidate>
    <?= csrf_field() ?>

    <div class="field">
        <label for="email">Adresse e-mail</label>
        <input type="email" id="email" name="email" value="<?= h(old("email")) ?>" autocomplete="email" required>
        <?= error_tag("email") ?>
    </div>

    <button type="submit" class="btn">Recevoir un lien</button>
</form>

<p class="auth-alt"><a href="/login">Retour à la connexion</a></p>
