<div class="page-screen">
    <div class="page-header">
        <div>
            <p class="auth-kicker">Foyer</p>
            <h1><?= h($foyer->nom) ?></h1>
            <p class="muted">Informations et configuration de votre foyer.</p>
        </div>
        <div class="page-actions">
            <?php if (can("foyers", "modifier")): ?><a class="btn btn-light" href="/foyer/edit">Modifier le foyer</a><?php endif; ?>
            <?php if (!$complet && can("membres", "creer")): ?><a class="btn" href="/foyer/setup">Continuer la configuration</a><?php endif; ?>
        </div>
    </div>

    <div class="dashboard-metrics metrics-3">
        <section class="card dashboard-metric">
            <p class="metric-label">Devise</p>
            <p class="metric-value"><?= h($foyer->devise) ?></p>
            <p class="metric-meta">Devise utilisée dans le foyer</p>
        </section>
        <section class="card dashboard-metric">
            <p class="metric-label">Adultes</p>
            <p class="metric-value"><?= (int) $composition["adultes"] ?> / <?= (int) $foyer->nb_adultes ?></p>
            <p class="metric-meta">Membres adultes configurés</p>
        </section>
        <section class="card dashboard-metric">
            <p class="metric-label">Enfants</p>
            <p class="metric-value"><?= (int) $composition["enfants"] ?> / <?= (int) $foyer->nb_enfants ?></p>
            <p class="metric-meta">Membres enfants configurés</p>
        </section>
    </div>

    <?php if (!$complet): ?>
        <div class="alert alert-info">La configuration des membres du foyer est incomplète. Ajoutez les membres restants pour finaliser le foyer.</div>
    <?php else: ?>
        <div class="card card-compact" style="padding:0.9rem 1rem;">
            <div style="display:flex; align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap;">
                <div>
                    <p class="metric-label" style="margin-bottom:0.25rem;">Statut</p>
                    <p style="margin:0; font-weight:600; color:var(--text);">Configuration du foyer complète</p>
                    <p class="muted" style="margin:0.25rem 0 0; font-size:0.84rem;">Tous les membres prévus ont été configurés.</p>
                </div>
                <span class="badge badge-actif">Complet</span>
            </div>
        </div>
    <?php endif; ?>

    <div class="compact-grid-2" style="flex:1; min-height:0;">
        <section class="card card-compact" style="display:flex; flex-direction:column;">
            <p class="metric-label" style="margin-bottom:0.3rem;">Accès rapides</p>
            <h2 style="font-size:1rem; margin:0 0 0.75rem;">Gérer le foyer</h2>
            <div style="display:flex; flex-wrap:wrap; gap:0.6rem;">
                <?php if (can("membres", "voir")): ?><a class="btn btn-light" href="/membres">Membres</a><?php endif; ?>
                <?php if (can("enveloppes", "voir")): ?><a class="btn btn-light" href="/enveloppes">Enveloppes</a><?php endif; ?>
                <?php if (can("transactions", "voir")): ?><a class="btn btn-light" href="/transactions">Transactions</a><?php endif; ?>
                <?php if (can("courses", "voir")): ?><a class="btn btn-light" href="/courses">Liste de courses</a><?php endif; ?>
                <?php if (can("demandes", "voir")): ?><a class="btn btn-light" href="/demandes">Demandes</a><?php endif; ?>
            </div>
            <p class="muted" style="margin-top:auto; padding-top:0.85rem; font-size:0.82rem;">Utilisez ces raccourcis pour accéder rapidement aux sections du foyer.</p>
        </section>

        <section class="card card-compact" style="display:flex; flex-direction:column;">
            <p class="metric-label" style="margin-bottom:0.3rem;">Résumé</p>
            <h2 style="font-size:1rem; margin:0 0 0.75rem;">Informations utiles</h2>
            <div class="table-wrap" style="overflow:visible;">
                <table>
                    <tbody>
                        <tr><td class="muted">Nom du foyer</td><td><strong><?= h($foyer->nom) ?></strong></td></tr>
                        <tr><td class="muted">Devise</td><td><?= h($foyer->devise) ?></td></tr>
                        <tr><td class="muted">Capacité adultes</td><td><?= (int) $foyer->nb_adultes ?></td></tr>
                        <tr><td class="muted">Capacité enfants</td><td><?= (int) $foyer->nb_enfants ?></td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
