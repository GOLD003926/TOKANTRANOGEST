<div class="page-screen">
    <div class="page-header">
        <div>
            <p class="auth-kicker">Compte</p>
            <h1>Vérifiez votre adresse e-mail</h1>
            <p class="muted">Une confirmation est nécessaire pour accéder à votre foyer.</p>
        </div>
    </div>

    <div class="card card-compact" style="padding:1.2rem 1.3rem; max-width:720px;">
        <p style="margin-top:0;">
            Un lien de vérification a été envoyé à
            <strong><?= h($profil->pending_email ?: $profil->email) ?></strong>.
            Ouvrez ce lien pour confirmer l’adresse.
        </p>

        <?php if ($profil->pending_email): ?>
            <div class="alert alert-warning">
                Nouvelle adresse en attente de confirmation. L’adresse actuelle
                <strong><?= h($profil->email) ?></strong> reste utilisée jusque-là.
            </div>
        <?php endif; ?>

        <p class="muted" style="margin-bottom:0.8rem;">
            En développement, le lien est disponible dans <code>storage/mail/outbox.log</code>.
            Tant que l’adresse n’est pas confirmée, seuls votre profil et cette page restent accessibles.
        </p>

        <div style="display:flex; gap:0.6rem; flex-wrap:wrap;">
            <form method="post" action="/verifier-email/renvoyer">
                <?= csrf_field() ?>
                <button type="submit" class="btn">Renvoyer le lien</button>
            </form>
            <a class="btn btn-light" href="/profil/edit">Changer d’adresse</a>
        </div>
    </div>
</div>
