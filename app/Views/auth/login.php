<div class="auth-card-header">
    <p class="auth-kicker">Espace sécurisé</p>
    <h1>Connexion</h1>
    <p>Connectez-vous pour accéder à votre foyer.</p>
</div>

<form method="post" action="/login" class="auth-form" novalidate>
    <?= csrf_field() ?>

    <div class="field">
        <label for="email">Adresse email</label>
        <input type="email" id="email" name="email" value="<?= h(old("email")) ?>" autocomplete="email" placeholder="vous@exemple.com" autofocus required>
        <?= error_tag("email") ?>
    </div>

    <div class="field">
        <label for="password">Mot de passe</label>
        <input type="password" id="password" name="password" autocomplete="current-password" placeholder="Votre mot de passe" required>
        <?= error_tag("password") ?>
    </div>

    <button type="submit" class="btn">Se connecter</button>
</form>

<p class="auth-alt"><a href="/mot-de-passe-oublie">Mot de passe oublié ?</a></p>

<p class="auth-alt">Pas encore de foyer ? <a href="/register">Créer un compte</a></p>
