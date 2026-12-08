<div class="page-screen">
    <div class="page-header">
        <div>
            <p class="auth-kicker">Administration</p>
            <h1>Foyers</h1>
            <p class="muted">Gérez les foyers enregistrés sur la plateforme.</p>
        </div>
    </div>

    <form method="get" action="/admin/foyers" class="card card-compact filters-card" style="padding:0.75rem 1rem;" data-live-search>
        <div class="filters-grid" style="grid-template-columns:minmax(200px,320px) auto; align-items:end;">
            <div class="field">
                <label for="recherche">Nom du foyer</label>
                <input type="search" id="recherche" name="recherche" maxlength="100" value="<?= h($filtres["recherche"] ?? "") ?>" placeholder="Rechercher...">
            </div>
            <div class="filters-actions">
                <button type="submit" class="btn btn-light btn-sm">Filtrer</button>
                <a class="btn btn-light btn-sm" href="/admin/foyers">Effacer</a>
            </div>
        </div>
        <?php foreach ($erreurs as $erreur): ?><p class="error" style="margin-top:0.5rem;"><?= h($erreur) ?></p><?php endforeach; ?>
    </form>

    <?php if ($foyers->isEmpty()): ?>
        <div class="card"><p class="muted mb-0">Aucun foyer n'est enregistré.</p></div>
    <?php else: ?>
        <div class="card card-fill">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Foyer</th><th>Devise</th><th class="table-num">Membres</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($foyers as $foyer): ?>
                        <tr>
                            <td><strong><?= h($foyer->nom) ?></strong></td>
                            <td><?= h($foyer->devise) ?></td>
                            <td class="table-num"><?= (int) $foyer->membres_count ?></td>
                            <td class="table-actions"><div class="table-actions-cell">
                                <?php if (can("foyers", "supprimer")): ?>
                                    <form method="post" action="/admin/foyers/<?= (int) $foyer->id ?>/supprimer" onsubmit="return confirm('Supprimer ce foyer, ses données et les comptes de ses membres ?');">
                                        <?= csrf_field() ?><button type="submit" class="btn btn-light btn-sm">Supprimer</button>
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
