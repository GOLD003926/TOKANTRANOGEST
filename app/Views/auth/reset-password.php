<div class="auth-card-header">
    <p class="auth-kicker">Récupération du compte</p>
    <h1>Nouveau mot de passe</h1>
    <p>Choisissez un nouveau mot de passe d’au moins 8 caractères.</p>
</div>

<form method="post" action="/reinitialiser-mot-de-passe" class="auth-form" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" id="reset-token" name="token" value="<?= h($token) ?>">

    <div class="field">
        <label for="password">Nouveau mot de passe</label>
        <input type="password" id="password" name="password" autocomplete="new-password" required>
        <?= error_tag("password") ?>
    </div>

    <div class="field">
        <label for="password_confirmation">Confirmer le mot de passe</label>
        <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
        <?= error_tag("password_confirmation") ?>
    </div>

    <button type="submit" class="btn">Modifier le mot de passe</button>
</form>

<script>
    (() => {
        const champ = document.getElementById("reset-token");
        const parametres = new URLSearchParams(window.location.hash.slice(1));
        const jeton = parametres.get("token");

        if (champ && !champ.value && jeton) {
            champ.value = jeton;
        }
        if (jeton) {
            window.history.replaceState(null, "", window.location.pathname);
        }
    })();
</script>
