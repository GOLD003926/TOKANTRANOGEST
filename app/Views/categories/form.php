<h1><?= h($title) ?></h1>

<form method="post" action="<?= h($action) ?>" novalidate>
    <?= csrf_field() ?>

    <div class="field">
        <label for="nom">Nom</label>
        <input
            type="text"
            id="nom"
            name="nom"
            value="<?= h(old("nom", $categorie?->nom ?? "")) ?>"
            maxlength="100"
            required
        >
        <?= error_tag("nom") ?>
    </div>

    <div class="field">
        <label for="type">Type</label>
        <select id="type" name="type" required>
            <?php foreach ($types as $code => $libelle): ?>
                <option
                    value="<?= h($code) ?>"
                    <?= old("type", $categorie?->type ?? "sortie") === $code ? "selected" : "" ?>
                >
                    <?= h($libelle) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= error_tag("type") ?>
    </div>

    <button type="submit" class="btn">Enregistrer</button>
    <a class="btn btn-light" href="/categories">Annuler</a>
</form>
