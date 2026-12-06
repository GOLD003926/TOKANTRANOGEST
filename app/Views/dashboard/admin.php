<div class="page-screen">
    <div class="page-header">
        <div>
            <p class="auth-kicker">Administration</p>
            <h1>Vue d'ensemble</h1>
            <p class="muted">Suivez l'activité globale de Tokantranogest.</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-light" href="/admin/foyers">Gérer les foyers</a>
            <a class="btn btn-light" href="/admin/users">Gérer les utilisateurs</a>
        </div>
    </div>

    <?php $totalUtilisateurs = 0; foreach ($utilisateursParRole as $r) { $totalUtilisateurs += (int) $r->users_count; } ?>
    <div class="dashboard-metrics metrics-3">
        <section class="card dashboard-metric">
            <p class="metric-label">Foyers</p>
            <p class="metric-value"><?= (int) $nombreFoyers ?></p>
            <p class="metric-meta">Foyers enregistrés</p>
        </section>
        <section class="card dashboard-metric">
            <p class="metric-label">Utilisateurs actifs</p>
            <p class="metric-value is-positive"><?= (int) $utilisateursActifs ?></p>
            <p class="metric-meta">Comptes actifs</p>
        </section>
        <section class="card dashboard-metric">
            <p class="metric-label">Total utilisateurs</p>
            <p class="metric-value"><?= (int) $totalUtilisateurs ?></p>
            <p class="metric-meta">Tous rôles confondus</p>
        </section>
    </div>

    <section class="dashboard-section">
        <div class="page-header" style="margin-bottom:0.5rem;"><div><h2 style="font-size:1rem; margin:0;">Utilisateurs par rôle</h2><p class="muted">Répartition des comptes.</p></div></div>
        <?php if ($utilisateursParRole->isEmpty()): ?>
            <div class="card"><p class="muted mb-0">Aucun rôle enregistré.</p></div>
        <?php else: ?>
            <div class="card card-fill">
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Rôle</th><th class="table-num">Nombre d'utilisateurs</th></tr></thead>
                        <tbody>
                        <?php foreach ($utilisateursParRole as $role): ?>
                            <tr><td><strong><?= h($role->libelle) ?></strong></td><td class="table-num"><?= (int) $role->users_count ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </section>
</div>
