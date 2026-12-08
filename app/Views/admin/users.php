<div class="page-screen">
    <div class="page-header">
        <div>
            <p class="auth-kicker">Administration</p>
            <h1>Utilisateurs</h1>
            <p class="muted">Gérez les comptes de la plateforme.</p>
        </div>
    </div>

    <form method="get" action="/admin/users" class="card card-compact filters-card" style="padding:0.85rem 1rem;" data-live-search>
        <div class="filters-grid" style="grid-template-columns:minmax(150px,200px) minmax(140px,180px) minmax(200px,1fr) auto; align-items:end;">
            <div class="field">
                <label for="role">Rôle</label>
                <select id="role" name="role">
                    <option value="">Tous les rôles</option>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= h($role->code) ?>" <?= $filtres["role"] === $role->code ? "selected" : "" ?>><?= h($role->libelle) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="statut">Statut</label>
                <select id="statut" name="statut">
                    <option value="">Tous</option>
                    <option value="actif" <?= $filtres["statut"] === "actif" ? "selected" : "" ?>>Actif</option>
                    <option value="inactif" <?= $filtres["statut"] === "inactif" ? "selected" : "" ?>>Inactif</option>
                </select>
            </div>
            <div class="field">
                <label for="recherche">Nom ou email</label>
                <input type="search" id="recherche" name="recherche" maxlength="100" value="<?= h($filtres["recherche"]) ?>" placeholder="Rechercher...">
            </div>
            <div class="filters-actions">
                <button type="submit" class="btn btn-light btn-sm">Filtrer</button>
                <a class="btn btn-light btn-sm" href="/admin/users">Effacer</a>
            </div>
        </div>
        <?php foreach ($erreurs as $erreur): ?><p class="error" style="margin-top:0.5rem;"><?= h($erreur) ?></p><?php endforeach; ?>
    </form>

    <?php if ($utilisateurs->isEmpty()): ?>
        <div class="card"><p class="muted mb-0">Aucun utilisateur ne correspond à ces filtres.</p></div>
    <?php else: ?>
        <div class="card card-fill">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Nom</th><th>Email</th><th>Rôle</th><th>Foyer</th><th>Statut</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($utilisateurs as $utilisateur): ?>
                        <tr>
                            <td><strong><?= h($utilisateur->nom) ?></strong></td>
                            <td><?= h($utilisateur->email) ?></td>
                            <td><?= h($utilisateur->role->libelle) ?></td>
                            <td><?= h($utilisateur->membre?->foyer?->nom ?? "—") ?></td>
                            <td><span class="badge <?= $utilisateur->actif ? 'badge-actif' : 'badge-inactif' ?>"><?= $utilisateur->actif ? "Actif" : "Inactif" ?></span></td>
                            <td class="table-actions"><div class="table-actions-cell">
                                <?php if ((int) $utilisateur->id === $idAdminConnecte): ?>
                                    <span class="muted">Compte connecté</span>
                                <?php elseif (can("users", "modifier")): ?>
                                    <form method="post" action="/admin/users/<?= (int) $utilisateur->id ?>/statut" onsubmit="return confirm('<?= $utilisateur->actif ? "Désactiver" : "Activer" ?> ce compte ?');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-light btn-sm"><?= $utilisateur->actif ? "Désactiver" : "Activer" ?></button>
                                    </form>
                                <?php endif; ?>
                            </div></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php require BASE_PATH . "/app/Views/partials/pagination.php"; ?>
        </div>
    <?php endif; ?>
</div>
