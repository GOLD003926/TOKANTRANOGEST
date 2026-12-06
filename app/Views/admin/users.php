<h1>Administration des utilisateurs</h1>

<form method="get" action="/admin/users" class="card">
    <div class="row">
        <div class="field">
            <label for="role">Rôle</label>
            <select id="role" name="role">
                <option value="">Tous les rôles</option>
                <?php foreach ($roles as $role): ?>
                    <option value="<?= h($role->code) ?>" <?= $filtres["role"] === $role->code ? "selected" : "" ?>>
                        <?= h($role->libelle) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="statut">Statut</label>
            <select id="statut" name="statut">
                <option value="">Tous les statuts</option>
                <option value="actif" <?= $filtres["statut"] === "actif" ? "selected" : "" ?>>Actif</option>
                <option value="inactif" <?= $filtres["statut"] === "inactif" ? "selected" : "" ?>>Inactif</option>
            </select>
        </div>
        <div class="field">
            <label for="recherche">Nom ou adresse email</label>
            <input
                type="search"
                id="recherche"
                name="recherche"
                maxlength="100"
                value="<?= h($filtres["recherche"]) ?>"
            >
        </div>
    </div>
    <?php foreach ($erreurs as $erreur): ?>
        <p class="error"><?= h($erreur) ?></p>
    <?php endforeach; ?>
    <button type="submit" class="btn btn-light">Filtrer</button>
    <a class="btn btn-light" href="/admin/users">Effacer</a>
</form>

<?php if ($utilisateurs->isEmpty()): ?>
    <div class="card"><p>Aucun utilisateur ne correspond à ces filtres.</p></div>
<?php else: ?>
    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Rôle</th>
                        <th>Foyer</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($utilisateurs as $utilisateur): ?>
                        <tr>
                            <td><?= h($utilisateur->nom) ?></td>
                            <td><?= h($utilisateur->email) ?></td>
                            <td><?= h($utilisateur->role->libelle) ?></td>
                            <td><?= h($utilisateur->membre?->foyer?->nom ?? "—") ?></td>
                            <td><?= $utilisateur->actif ? "Actif" : "Inactif" ?></td>
                            <td>
                                <?php if ((int) $utilisateur->id === $idAdminConnecte): ?>
                                    <span class="muted">Compte connecté</span>
                                <?php elseif (can("users", "modifier")): ?>
                                    <form
                                        method="post"
                                        action="/admin/users/<?= (int) $utilisateur->id ?>/statut"
                                        onsubmit="return confirm('<?= $utilisateur->actif ? "Désactiver" : "Activer" ?> ce compte ?');"
                                    >
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-light">
                                            <?= $utilisateur->actif ? "Désactiver" : "Activer" ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require BASE_PATH . "/app/Views/partials/pagination.php"; ?>