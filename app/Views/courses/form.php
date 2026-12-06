<div class="modal-page">
    <div class="modal-panel modal-sm">
        <div class="modal-header">
            <div>
                <p class="auth-kicker">Liste de courses</p>
                <h1><?= h($title) ?></h1>
                <p class="muted">Ajoutez un article pour la semaine sélectionnée.</p>
            </div>
            <a class="modal-close" href="/courses?semaine_debut=<?= h($semaineDebut) ?>">Fermer</a>
        </div>
        <div class="modal-body">
            <?php if ($erreurSemaine !== null): ?>
                <p class="error" style="margin-bottom:0.75rem;"><?= h($erreurSemaine) ?></p>
            <?php endif; ?>

            <form method="post" action="<?= h($action) ?>" novalidate>
                <?= csrf_field() ?>

                <div class="field">
                    <label for="article">Article</label>
                    <input type="text" id="article" name="article" maxlength="100" value="<?= h(old("article", $course?->article ?? "")) ?>" placeholder="Ex. Lait, Riz..." required>
                    <?= error_tag("article") ?>
                </div>

                <div class="row">
                    <div class="field">
                        <label for="quantite">Quantité</label>
                        <input type="number" id="quantite" name="quantite" min="0.01" step="any" value="<?= h(old("quantite", (string) ($course?->quantite ?? "1"))) ?>" required>
                        <?= error_tag("quantite") ?>
                    </div>
                    <div class="field">
                        <label for="prix_estime">Prix estimé unitaire</label>
                        <input type="number" id="prix_estime" name="prix_estime" min="0" step="0.01" value="<?= h(old("prix_estime", (string) ($course?->prix_estime ?? "0"))) ?>" required>
                        <?= error_tag("prix_estime") ?>
                    </div>
                </div>

                <div class="field">
                    <label for="semaine_debut">Semaine (lundi)</label>
                    <input type="date" id="semaine_debut" name="semaine_debut" value="<?= h(old("semaine_debut", $semaineDebut)) ?>" required>
                    <span class="field-hint">La date doit correspondre au lundi de la semaine.</span>
                    <?= error_tag("semaine_debut") ?>
                </div>

                <div class="modal-footer-actions">
                    <a class="btn btn-light" href="/courses?semaine_debut=<?= h($semaineDebut) ?>">Annuler</a>
                    <button type="submit" class="btn">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>
