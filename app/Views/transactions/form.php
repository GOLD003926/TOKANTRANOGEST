<h1><?= h($title) ?></h1>

<?php if ($isAdo): ?>
    <div class="card">
        <p>Solde actuel : <?= h(number_format((float) $solde, 2, ",", " ")) ?></p>
        <p>Vous ne pouvez enregistrer que des dépenses dans votre argent de poche.</p>
    </div>
<?php elseif ($isPersonnelle): ?>
    <div class="card">
        <p>Dépense personnelle de <?= h($transaction->membre->user?->nom ?? "membre") ?>.</p>
    </div>
<?php endif; ?>

<form method="post" action="<?= h($action) ?>" data-transaction-form novalidate>
    <?= csrf_field() ?>

    <?php if ($isPersonnelle): ?>
        <input type="hidden" name="type" value="sortie" data-transaction-type>
        <div class="field">
            <label>Type</label>
            <p>Dépense</p>
        </div>
    <?php else: ?>
        <div class="field">
            <label for="type">Type</label>
            <select id="type" name="type" required data-transaction-type>
                <?php foreach ($types as $code => $libelle): ?>
                    <option
                        value="<?= h($code) ?>"
                        <?= old("type", $transaction?->type ?? "sortie") === $code ? "selected" : "" ?>
                    >
                        <?= h($libelle) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?= error_tag("type") ?>
        </div>
    <?php endif; ?>

    <div class="field">
        <label for="montant">Montant</label>
        <input
            type="number"
            id="montant"
            name="montant"
            min="0"
            step="any"
            value="<?= h(old("montant", $transaction === null ? "" : (string) $transaction->montant)) ?>"
            required
        >
        <?= error_tag("montant") ?>
    </div>

    <div class="field">
        <label for="frequence">Fréquence</label>
        <select id="frequence" name="frequence" required>
            <?php foreach ($frequences as $code => $libelle): ?>
                <option
                    value="<?= h($code) ?>"
                    <?= old("frequence", $transaction?->frequence ?? "ponctuelle") === $code ? "selected" : "" ?>
                >
                    <?= h($libelle) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= error_tag("frequence") ?>
    </div>

    <div class="field">
        <label for="date_transaction">Date</label>
        <input
            type="date"
            id="date_transaction"
            name="date_transaction"
            value="<?= h(old("date_transaction", $transaction?->date_transaction ?? $dateDefaut)) ?>"
            required
        >
        <?= error_tag("date_transaction") ?>
    </div>

    <?php if (!$isPersonnelle): ?>
        <div class="field">
            <label for="enveloppe_id">Enveloppe</label>
            <select id="enveloppe_id" name="enveloppe_id" required>
                <option value="">Choisir une enveloppe</option>
                <?php foreach ($enveloppes as $enveloppe): ?>
                    <option
                        value="<?= (int) $enveloppe->id ?>"
                        <?= old("enveloppe_id", $transaction?->enveloppe_id === null ? "" : (string) $transaction?->enveloppe_id) === (string) $enveloppe->id ? "selected" : "" ?>
                    >
                        <?= h($enveloppe->nom) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?= error_tag("enveloppe_id") ?>
        </div>
    <?php endif; ?>

    <div class="field">
        <label for="categorie_id">Catégorie</label>
        <select id="categorie_id" name="categorie_id" required data-transaction-category>
            <option value="">Choisir une catégorie</option>
            <?php foreach ($categories as $categorie): ?>
                <option
                    value="<?= (int) $categorie->id ?>"
                    data-category-type="<?= h($categorie->type) ?>"
                    <?= old("categorie_id", $transaction?->categorie_id === null ? "" : (string) $transaction?->categorie_id) === (string) $categorie->id ? "selected" : "" ?>
                >
                    <?= h($categorie->nom) ?> (<?= h($types[$categorie->type] ?? $categorie->type) ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <?= error_tag("categorie_id") ?>
    </div>

    <div class="field">
        <label for="description">Description (facultative)</label>
        <input
            type="text"
            id="description"
            name="description"
            maxlength="255"
            value="<?= h(old("description", $transaction?->description ?? "")) ?>"
        >
        <?= error_tag("description") ?>
    </div>

    <button type="submit" class="btn">Enregistrer</button>
    <a class="btn btn-light" href="/transactions">Annuler</a>
</form>
