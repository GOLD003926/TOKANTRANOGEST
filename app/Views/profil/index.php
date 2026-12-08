<div class="page-screen">
    <div class="page-header">
        <div>
            <p class="auth-kicker">Compte</p>
            <h1>Mon profil</h1>
            <p class="muted">Vos informations personnelles.</p>
        </div>
        <div class="page-actions">
            <a class="btn" href="/profil/edit">Modifier mon profil</a>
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
                <p style="margin:0;"><?= h($profil->email) ?></p>
            </div>
            <div>
                <p class="muted" style="margin:0 0 0.2rem; font-size:0.85rem;">Rôle</p>
                <p style="margin:0;"><?= h(current_user()["role_libelle"] ?? "—") ?></p>
            </div>
        </div>
    </div>
</div>
