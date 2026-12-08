<div class="page-screen">
    <div class="page-header">
        <div>
            <p class="auth-kicker">Foyer</p>
            <h1>Membres du foyer</h1>
            <p class="muted">Gérez les comptes des membres de votre foyer.</p>
        </div>
        <div class="page-actions">
            <?php if ($peutAjouter && can("membres", "creer")): ?>
                <a class="btn" href="/membres/create">Ajouter un membre</a>
            <?php endif; ?>
        </div>
    </div>

    <form method="get" action="/membres" class="card card-compact filters-card" style="padding:0.75rem 1rem;" data-live-search>
        <div class="filters-grid" style="grid-template-columns:minmax(180px,1fr) minmax(160px,220px) auto; align-items:end;">
            <div class="field">
                <label for="recherche">Nom</label>
                <input type="search" id="recherche" name="recherche" maxlength="100" value="<?= h($filtres["recherche"] ?? "") ?>" placeholder="Rechercher un membre...">
            </div>
            <div class="field">
                <label for="role">Rôle</label>
                <select id="role" name="role">
                    <option value="">Tous les rôles</option>
                    <?php foreach ($roleLabels as $code => $libelle): ?>
                        <option value="<?= h($code) ?>" <?= ($filtres["role"] ?? "") === $code ? "selected" : "" ?>><?= h($libelle) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filters-actions">
                <button type="submit" class="btn btn-light btn-sm">Filtrer</button>
                <a class="btn btn-light btn-sm" href="/membres">Effacer</a>
            </div>
        </div>
    </form>

    <?php if ($membres->isEmpty()): ?>
        <div class="card"><p class="muted mb-0">Aucun membre ne correspond à ce filtre.</p></div>
    <?php else: ?>
        <div class="card card-fill">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Rôle</th>
                            <th>Date de naissance</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($membres as $membre): ?>
                            <?php $estCourant = (int) $membre->user_id === $userId; $roleCode = $membre->user->role->code; ?>
                            <tr>
                                <td><strong><?= h($membre->user->nom) ?></strong></td>
                                <td><?= h($roleLabels[$roleCode] ?? $membre->user->role->libelle) ?></td>
                                <td><?= h($membre->date_naissance ?? "—") ?></td>
                                <td>
                                    <?php if ($membre->user->actif): ?>
                                        <span class="badge badge-actif">Actif</span>
                                    <?php else: ?>
                                        <span class="badge badge-inactif">Désactivé</span>
                                    <?php endif; ?>
                                </td>
                                <td class="table-actions">
                                    <div class="table-actions-cell">
                                        <?php if ($estCourant): ?>
                                            <span class="muted">Compte courant</span>
                                        <?php else: ?>
                                            <?php if (can("membres", "modifier")): ?>
                                                <a class="table-link" href="/membres/<?= (int) $membre->id ?>/edit">Modifier</a>
                                                <?php if ($membre->user->actif): ?>
                                                    <form method="post" action="/membres/<?= (int) $membre->id ?>/desactiver" onsubmit="return confirm('Désactiver ce compte ?');">
                                                        <?= csrf_field() ?>
                                                        <button type="submit" class="btn btn-light btn-sm">Désactiver</button>
                                                    </form>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                            <?php if (can("membres", "supprimer")): ?>
                                                <form method="post" action="/membres/<?= (int) $membre->id ?>/supprimer" onsubmit="return confirm('Supprimer ce membre ? Un compte avec historique sera désactivé.');">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn btn-light btn-sm">Supprimer</button>
                                                </form>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php require BASE_PATH . "/app/Views/partials/pagination.php"; ?>
        </div>
    <?php endif; ?>
</div>
