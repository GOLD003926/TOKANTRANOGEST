<div class="modal-page">
    <div class="modal-panel modal-sm">
        <div class="modal-header">
            <div>
                <p class="auth-kicker">Compte</p>
                <h1>Changer mon mot de passe</h1>
                <p class="muted">Saisissez votre ancien mot de passe puis le nouveau.</p>
            </div>
            <a class="modal-close" href="/profil">Fermer</a>
        </div>
        <div class="modal-body">
            <form method="post" action="/profil/mot-de-passe" novalidate data-loading-form>
                <?= csrf_field() ?>

                <div class="field">
                    <label for="current_password">Ancien mot de passe</label>
                    <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
                    <?= error_tag("current_password") ?>
                </div>

                <div class="field">
                    <label for="password">Nouveau mot de passe</label>
                    <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>
                    <span class="field-hint">8 caractères minimum.</span>
                    <?= error_tag("password") ?>
                </div>

                <div class="field">
                    <label for="password_confirmation">Confirmer le nouveau mot de passe</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
                    <?= error_tag("password_confirmation") ?>
                </div>

                <div class="modal-footer-actions">
                    <a class="btn btn-light" href="/profil">Annuler</a>
                    <button type="submit" class="btn" data-loading-label="Modification...">Modifier le mot de passe</button>
                </div>
            </form>
        </div>
    </div>
</div>
