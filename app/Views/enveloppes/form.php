<h1><?= h($title) ?></h1>

<form method="post" action="<?= h($action) ?>" novalidate>
    <?= csrf_field() ?>

    <div class="field">
        <label for="nom">Nom</label>
        <input
            type="text"
            id="nom"
            name="nom"
            value="<?= h(old("nom", $enveloppe?->nom ?? "")) ?>"
            maxlength="100"
            required
        >
        <?= error_tag("nom") ?>
    </div>

    <div class="field">
        <label for="budget_prevu">Budget prévu</label>
        <input
            type="number"
            id="budget_prevu"
            name="budget_prevu"
            min="0"
            step="0.01"
            value="<?= h(old("budget_prevu", isset($enveloppe) ? (string) $enveloppe->budget_prevu : "0")) ?>"
            required
        >
        <?= error_tag("budget_prevu") ?>
    </div>

    <button type="submit" class="btn">Enregistrer</button>
    <a class="btn btn-light" href="/enveloppes">Annuler</a>
</form>
