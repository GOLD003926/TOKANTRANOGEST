<div class="modal-page">
    <div class="modal-panel modal-sm">
        <div class="modal-header">
            <div>
                <p class="auth-kicker">Catégorie</p>
                <h1><?= h($title) ?></h1>
                <p class="muted">Classez vos transactions par catégorie.</p>
            </div>
            <a class="modal-close" href="/categories">Fermer</a>
        </div>
        <div class="modal-body">
            <form method="post" action="<?= h($action) ?>" novalidate>
                <?= csrf_field() ?>

                <div class="field">
                    <label for="nom">Nom</label>
                    <input type="text" id="nom" name="nom" value="<?= h(old("nom", $categorie?->nom ?? "")) ?>" maxlength="100" placeholder="Ex. Alimentation" required>
                    <?= error_tag("nom") ?>
                </div>

                <div class="field">
                    <label for="type">Type</label>
                    <select id="type" name="type" required>
                        <?php foreach ($types as $code => $libelle): ?>
                            <option value="<?= h($code) ?>" <?= old("type", $categorie?->type ?? "sortie") === $code ? "selected" : "" ?>><?= h($libelle) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= error_tag("type") ?>
                </div>

                <div class="modal-footer-actions">
                    <a class="btn btn-light" href="/categories">Annuler</a>
                    <button type="submit" class="btn">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>
