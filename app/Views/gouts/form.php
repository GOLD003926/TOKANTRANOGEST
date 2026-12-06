<div class="modal-page">
    <div class="modal-panel modal-sm">
        <div class="modal-header">
            <div>
                <p class="auth-kicker">Goût alimentaire</p>
                <h1><?= h($title) ?></h1>
                <p class="muted">Ajoutez un aliment et votre avis.</p>
            </div>
            <a class="modal-close" href="/gouts">Fermer</a>
        </div>
        <div class="modal-body">
            <form method="post" action="<?= h($action) ?>" novalidate>
                <?= csrf_field() ?>

                <div class="field">
                    <label for="aliment">Aliment</label>
                    <input type="text" id="aliment" name="aliment" maxlength="100" value="<?= h(old("aliment", $gout?->aliment ?? "")) ?>" placeholder="Ex. Riz, Tomate..." required>
                    <?= error_tag("aliment") ?>
                </div>

                <div class="field">
                    <label for="avis">Avis</label>
                    <select id="avis" name="avis" required>
                        <?php foreach ($avis as $code => $libelle): ?>
                            <option value="<?= h($code) ?>" <?= old("avis", $gout?->avis ?? "aime") === $code ? "selected" : "" ?>><?= h($libelle) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= error_tag("avis") ?>
                </div>

                <div class="modal-footer-actions">
                    <a class="btn btn-light" href="/gouts">Annuler</a>
                    <button type="submit" class="btn">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>
