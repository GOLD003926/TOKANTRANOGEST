<div class="auth-card-header">
    <p class="auth-kicker">Confirmation</p>
    <h1>Vérification de l’adresse</h1>
    <p>Nous confirmons l’adresse e-mail associée à votre compte.</p>
</div>

<form method="post" action="/verification-email" class="auth-form" id="verification-form" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" id="verification-token" name="token" value="<?= h($token) ?>">
    <button type="submit" class="btn">Confirmer mon adresse</button>
</form>

<p class="auth-alt">
    Lien incomplet ?
    <a href="<?= $connecte ? "/verifier-email" : "/login" ?>"><?= $connecte ? "Demander un nouveau lien" : "Retour à la connexion" ?></a>
</p>

<script>
    (() => {
        const champ = document.getElementById("verification-token");
        const formulaire = document.getElementById("verification-form");
        const parametres = new URLSearchParams(window.location.hash.slice(1));
        const jeton = parametres.get("token");

        if (champ && !champ.value && jeton) {
            champ.value = jeton;
        }
        if (jeton) {
            window.history.replaceState(null, "", window.location.pathname);
        }
        if (champ && champ.value && formulaire) {
            formulaire.submit();
        }
    })();
</script>
