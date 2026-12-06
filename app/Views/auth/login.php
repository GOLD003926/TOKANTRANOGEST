<h1>Connexion</h1>

<form method="post" action="/login" novalidate>
    <?= csrf_field() ?>

    <div class="field">
        <label for="email">Adresse email</label>
        <input type="email" id="email" name="email" value="<?= h(old("email")) ?>" autofocus required>
        <?= error_tag("email") ?>
    </div>

    <div class="field">
        <label for="password">Mot de passe</label>
        <input type="password" id="password" name="password" required>
        <?= error_tag("password") ?>
    </div>

    <button type="submit" class="btn">Se connecter</button>
</form>

<p class="muted">Pas encore de foyer ? <a href="/register">Créer un compte</a></p>
