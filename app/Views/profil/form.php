<div class="modal-page">
    <div class="modal-panel modal-sm">
        <div class="modal-header">
            <div>
                <p class="auth-kicker">Compte</p>
                <h1>Modifier mon profil</h1>
                <p class="muted">Mettez à jour votre nom et votre adresse e-mail.</p>
            </div>
            <a class="modal-close" href="/profil">Fermer</a>
        </div>
        <div class="modal-body">
            <form method="post" action="/profil" novalidate data-loading-form>
                <?= csrf_field() ?>

                <div class="field">
                    <label for="nom">Nom</label>
                    <input type="text" id="nom" name="nom" maxlength="100" value="<?= h(old("nom", $profil->nom)) ?>" required>
                    <?= error_tag("nom") ?>
                </div>

                <div class="field">
                    <label for="email">Adresse e-mail</label>
                    <input type="email" id="email" name="email" maxlength="150" value="<?= h(old("email", $profil->email)) ?>" required>
                    <?= error_tag("email") ?>
                    <small class="muted">Une nouvelle adresse ne remplace l’actuelle qu’après confirmation par lien.</small>
                </div>

                <p class="muted" style="font-size:0.85rem; margin-top:0.5rem;">Le rôle est géré par l'administrateur et ne peut pas être modifié ici.</p>

                <div class="modal-footer-actions">
                    <a class="btn btn-light" href="/profil">Annuler</a>
                    <button type="submit" class="btn" data-loading-label="Enregistrement...">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>
