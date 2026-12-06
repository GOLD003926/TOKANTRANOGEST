<div class="modal-page">
    <div class="modal-panel modal-sm">
        <div class="modal-header">
            <div>
                <p class="auth-kicker">Enveloppe</p>
                <h1><?= h($title) ?></h1>
                <p class="muted">Définissez un budget prévu pour cette enveloppe.</p>
            </div>
            <a class="modal-close" href="/enveloppes">Fermer</a>
        </div>
        <div class="modal-body">
            <form method="post" action="<?= h($action) ?>" novalidate>
                <?= csrf_field() ?>

                <div class="field">
                    <label for="nom">Nom</label>
                    <input type="text" id="nom" name="nom" value="<?= h(old("nom", $enveloppe?->nom ?? "")) ?>" maxlength="100" placeholder="Ex. Courses, Santé..." required>
                    <?= error_tag("nom") ?>
                </div>

                <div class="field">
                    <label for="budget_prevu">Budget prévu</label>
                    <input type="number" id="budget_prevu" name="budget_prevu" min="0" step="0.01" value="<?= h(old("budget_prevu", isset($enveloppe) ? (string) $enveloppe->budget_prevu : "0")) ?>" required>
                    <?= error_tag("budget_prevu") ?>
                </div>

                <div class="modal-footer-actions">
                    <a class="btn btn-light" href="/enveloppes">Annuler</a>
                    <button type="submit" class="btn">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>
