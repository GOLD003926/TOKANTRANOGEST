<div class="page-screen">
    <div class="page-header">
        <div>
            <p class="auth-kicker">Compte</p>
            <h1>Mon profil</h1>
            <p class="muted">Vos informations personnelles.</p>
        </div>
        <div class="page-actions">
            <a class="btn" href="/profil/edit">Modifier mon profil</a>
            <a class="btn btn-light" href="/profil/preferences"><?= h(t("preferences.manage")) ?></a>
            <a class="btn btn-light" href="/profil/mot-de-passe">Changer le mot de passe</a>
        </div>
    </div>

    <div class="card card-compact" style="padding:1rem 1.1rem; max-width:720px;">
        <div class="detail-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:1rem;">
            <div>
                <p class="muted" style="margin:0 0 0.2rem; font-size:0.85rem;">Nom</p>
                <p style="margin:0;"><strong><?= h($profil->nom) ?></strong></p>
            </div>
            <div>
                <p class="muted" style="margin:0 0 0.2rem; font-size:0.85rem;">Adresse e-mail</p>
                <p style="margin:0;">
                    <?= h($profil->email) ?>
                    <?php if ($profil->email_verified_at !== null): ?>
                        <span class="badge badge-success">Vérifiée</span>
                    <?php else: ?>
                        <span class="badge badge-warning">Non vérifiée</span>
                    <?php endif; ?>
                </p>
                <?php if ($profil->pending_email): ?>
                    <p class="muted" style="margin:0.3rem 0 0; font-size:0.85rem;">
                        Nouvelle adresse en attente : <?= h($profil->pending_email) ?>
                        — <a href="/verifier-email">renvoyer le lien</a>
                    </p>
                <?php endif; ?>
            </div>
            <div>
                <p class="muted" style="margin:0 0 0.2rem; font-size:0.85rem;">Rôle</p>
                <p style="margin:0;"><?= h(current_user()["role_libelle"] ?? "—") ?></p>
            </div>
        </div>

        <?php if ($profil->email_verified_at === null): ?>
            <div class="alert alert-warning" style="margin-top:1rem;">
                Votre adresse n’est pas encore vérifiée.
                <a href="/verifier-email">Consulter la page de vérification</a>.
            </div>
        <?php endif; ?>
    </div>
</div>
