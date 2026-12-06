<h1>Administration</h1>

<p>Connecté en tant que <strong><?= h(current_user()["nom"]) ?></strong> (<?= h(current_user()["role_libelle"]) ?>).</p>

<div class="dashboard-metrics">
    <section class="card dashboard-metric">
        <h2>Foyers</h2>
        <p><strong><?= (int) $nombreFoyers ?></strong></p>
        <a href="/admin/foyers">Gérer les foyers</a>
    </section>
    <section class="card dashboard-metric">
        <h2>Utilisateurs actifs</h2>
        <p><strong><?= (int) $utilisateursActifs ?></strong></p>
        <a href="/admin/users">Gérer les utilisateurs</a>
    </section>
</div>

<section class="dashboard-section">
    <h2>Utilisateurs par rôle</h2>
    <?php if ($utilisateursParRole->isEmpty()): ?>
        <div class="card"><p>Aucun rôle enregistré.</p></div>
    <?php else: ?>
        <div class="card">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Rôle</th>
                            <th>Nombre d'utilisateurs</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($utilisateursParRole as $role): ?>
                            <tr>
                                <td><?= h($role->libelle) ?></td>
                                <td><?= (int) $role->users_count ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</section>
