<h1>Demander de l'argent</h1>

<form method="post" action="/demandes" class="card">
    <?= csrf_field() ?>

    <div class="field">
        <label for="montant">Montant demandé</label>
        <input
            type="number"
            id="montant"
            name="montant"
            min="0"
            step="any"
            value="<?= h(old("montant")) ?>"
            required
        >
        <?= error_tag("montant") ?>
    </div>

    <div class="field">
        <label for="motif">Motif</label>
        <input
            type="text"
            id="motif"
            name="motif"
            maxlength="255"
            value="<?= h(old("motif")) ?>"
            required
        >
        <?= error_tag("motif") ?>
    </div>

    <button type="submit" class="btn">Envoyer la demande</button>
    <a class="btn btn-light" href="/demandes">Annuler</a>
</form>