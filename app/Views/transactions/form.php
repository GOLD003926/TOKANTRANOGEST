<div class="modal-page">
    <div class="modal-panel">
        <div class="modal-header">
            <div>
                <p class="auth-kicker">Transaction</p>
                <h1><?= h($title) ?></h1>
                <p class="muted">Renseignez les informations de la transaction.</p>
            </div>
            <a class="modal-close" href="/transactions">Fermer</a>
        </div>
        <div class="modal-body">
            <?php if ($isAdo): ?>
                <div class="alert alert-info" style="margin-bottom:1rem;">
                    Solde actuel : <strong><?= h(number_format((float) $solde, 2, ",", " ")) ?></strong>. Vous ne pouvez enregistrer que des dépenses dans votre argent de poche.
                </div>
            <?php elseif ($isPersonnelle): ?>
                <div class="alert alert-info" style="margin-bottom:1rem;">
                    Dépense personnelle de <?= h($transaction->membre->user?->nom ?? "membre") ?>.
                </div>
            <?php endif; ?>

            <form method="post" action="<?= h($action) ?>" data-transaction-form data-stepper data-offline-form novalidate>
                <?= csrf_field() ?>
                <?php if ($transaction === null): ?>
                    <?= soumission_field("/transactions") ?>
                <?php endif; ?>

                <div class="form-stepper" aria-label="Étapes">
                    <button type="button" class="form-stepper-btn is-active" data-stepper-btn><span class="step-index">1</span><span>Détails</span></button>
                    <button type="button" class="form-stepper-btn" data-stepper-btn><span class="step-index">2</span><span>Affectation</span></button>
                </div>

                <div class="form-step is-active" data-step>
                    <?php if ($isPersonnelle): ?>
                        <input type="hidden" name="type" value="sortie" data-transaction-type>
                    <?php else: ?>
                        <div class="row">
                            <div class="field">
                                <label for="type">Type</label>
                                <select id="type" name="type" required data-transaction-type>
                                    <?php foreach ($types as $code => $libelle): ?>
                                        <option value="<?= h($code) ?>" <?= old("type", $transaction?->type ?? "sortie") === $code ? "selected" : "" ?>><?= h($libelle) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?= error_tag("type") ?>
                            </div>
                            <div class="field">
                                <label for="frequence">Fréquence</label>
                                <select id="frequence" name="frequence" required>
                                    <?php foreach ($frequences as $code => $libelle): ?>
                                        <option value="<?= h($code) ?>" <?= old("frequence", $transaction?->frequence ?? "ponctuelle") === $code ? "selected" : "" ?>><?= h($libelle) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?= error_tag("frequence") ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="field">
                            <label for="montant">Montant</label>
                            <input type="number" id="montant" name="montant" min="0" step="any" value="<?= h(old("montant", $transaction === null ? "" : (string) $transaction->montant)) ?>" placeholder="0.00" required>
                            <?= error_tag("montant") ?>
                        </div>
                        <div class="field">
                            <label for="date_transaction">Date</label>
                            <input type="date" id="date_transaction" name="date_transaction" value="<?= h(old("date_transaction", $transaction?->date_transaction ?? $dateDefaut)) ?>" required>
                            <?= error_tag("date_transaction") ?>
                        </div>
                    </div>

                    <?php if ($isPersonnelle): ?>
                        <div class="field">
                            <label for="frequence">Fréquence</label>
                            <select id="frequence" name="frequence" required>
                                <?php foreach ($frequences as $code => $libelle): ?>
                                    <option value="<?= h($code) ?>" <?= old("frequence", $transaction?->frequence ?? "ponctuelle") === $code ? "selected" : "" ?>><?= h($libelle) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?= error_tag("frequence") ?>
                        </div>
                    <?php endif; ?>

                    <div class="step-nav">
                        <span class="muted">Étape 1 sur 2</span>
                        <div class="step-nav-right">
                            <button type="button" class="btn" data-step-next>Continuer</button>
                        </div>
                    </div>
                </div>

                <div class="form-step" data-step>
                    <?php if (!$isPersonnelle): ?>
                        <div class="field">
                            <label for="enveloppe_id">Enveloppe</label>
                            <select id="enveloppe_id" name="enveloppe_id" required>
                                <option value="">Choisir une enveloppe</option>
                                <?php foreach ($enveloppes as $enveloppe): ?>
                                    <option value="<?= (int) $enveloppe->id ?>" <?= old("enveloppe_id", $transaction?->enveloppe_id === null ? "" : (string) $transaction?->enveloppe_id) === (string) $enveloppe->id ? "selected" : "" ?>><?= h($enveloppe->nom) ?></option>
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
                                <option value="<?= (int) $categorie->id ?>" data-category-type="<?= h($categorie->type) ?>" <?= old("categorie_id", $transaction?->categorie_id === null ? "" : (string) $transaction?->categorie_id) === (string) $categorie->id ? "selected" : "" ?>><?= h($categorie->nom) ?> (<?= h($types[$categorie->type] ?? $categorie->type) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <?= error_tag("categorie_id") ?>
                    </div>

                    <div class="field">
                        <label for="description">Description (facultative)</label>
                        <input type="text" id="description" name="description" maxlength="255" value="<?= h(old("description", $transaction?->description ?? "")) ?>" placeholder="Ex. Courses du week-end">
                        <?= error_tag("description") ?>
                    </div>

                    <div class="step-nav">
                        <div class="step-nav-left">
                            <button type="button" class="btn btn-light" data-step-prev>Retour</button>
                        </div>
                        <div class="step-nav-right">
                            <a class="btn btn-light" href="/transactions">Annuler</a>
                            <button type="submit" class="btn">Enregistrer</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
