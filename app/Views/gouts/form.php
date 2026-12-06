<h1><?= h($title) ?></h1>

<form method="post" action="<?= h($action) ?>" class="card">
    <?= csrf_field() ?>

    <div class="field">
        <label for="aliment">Aliment</label>
        <input
            type="text"
            id="aliment"
            name="aliment"
            maxlength="100"
            value="<?= h(old("aliment", $gout?->aliment ?? "")) ?>"
            required
        >
        <?= error_tag("aliment") ?>
    </div>

    <div class="field">
        <label for="avis">Avis</label>
        <select id="avis" name="avis" required>
            <?php foreach ($avis as $code => $libelle): ?>
                <option
                    value="<?= h($code) ?>"
                    <?= old("avis", $gout?->avis ?? "aime") === $code ? "selected" : "" ?>
                >
                    <?= h($libelle) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= error_tag("avis") ?>
    </div>

    <button type="submit" class="btn">Enregistrer</button>
    <a class="btn btn-light" href="/gouts">Annuler</a>
</form>
