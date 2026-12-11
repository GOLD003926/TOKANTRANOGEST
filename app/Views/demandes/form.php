<div class="modal-page">
    <div class="modal-panel modal-sm">
        <div class="modal-header">
            <div>
                <p class="auth-kicker">Demande d'argent</p>
                <h1>Demander de l'argent</h1>
                <p class="muted">Expliquez le montant et le motif de votre demande.</p>
            </div>
            <a class="modal-close" href="/demandes">Fermer</a>
        </div>
        <div class="modal-body">
            <form method="post" action="/demandes" data-offline-form novalidate>
                <?= csrf_field() ?>
                <?= soumission_field("/demandes") ?>

                <div class="field">
                    <label for="montant">Montant demandé</label>
                    <input type="number" id="montant" name="montant" min="0" step="any" value="<?= h(old("montant")) ?>" placeholder="0.00" required>
                    <?= error_tag("montant") ?>
                </div>

                <div class="field">
                    <label for="motif">Motif</label>
                    <input type="text" id="motif" name="motif" maxlength="255" value="<?= h(old("motif")) ?>" placeholder="Ex. Achat de fournitures" required>
                    <?= error_tag("motif") ?>
                </div>

                <div class="modal-footer-actions">
                    <a class="btn btn-light" href="/demandes">Annuler</a>
                    <button type="submit" class="btn">Envoyer la demande</button>
                </div>
            </form>
        </div>
    </div>
</div>
