<div class="page-screen">
    <div class="page-header">
        <div>
            <p class="auth-kicker">Finances</p>
            <h1>Catégories</h1>
            <p class="muted">Classez vos entrées et sorties.</p>
        </div>
        <div class="page-actions">
            <?php if (can("categories", "creer")): ?>
                <a class="btn" href="/categories/create">Ajouter une catégorie</a>
            <?php endif; ?>
        </div>
    </div>

    <form method="get" action="/categories" class="card card-compact filters-card" style="padding:0.75rem 1rem;" data-live-search>
        <div class="filters-grid" style="grid-template-columns:minmax(160px,220px) minmax(180px,1fr) auto; align-items:end;">
            <div class="field">
                <label for="type">Type</label>
                <select id="type" name="type">
                    <option value="">Tous les types</option>
                    <?php foreach ($types as $code => $libelle): ?>
                        <option value="<?= h($code) ?>" <?= $type === $code ? "selected" : "" ?>><?= h($libelle) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="recherche">Nom</label>
                <input type="search" id="recherche" name="recherche" maxlength="100" value="<?= h($recherche ?? "") ?>" placeholder="Rechercher...">
            </div>
            <div class="filters-actions">
                <button type="submit" class="btn btn-light btn-sm">Filtrer</button>
                <a class="btn btn-light btn-sm" href="/categories">Effacer</a>
            </div>
        </div>
        <?php if ($erreurFiltre !== null): ?><p class="error" style="margin-top:0.5rem;"><?= h($erreurFiltre) ?></p><?php endif; ?>
    </form>

    <?php if ($categories->isEmpty()): ?>
        <div class="card"><p class="muted mb-0">Aucune catégorie ne correspond à ce filtre.</p></div>
    <?php else: ?>
        <div class="card card-fill">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Nom</th><th>Type</th><th>Origine</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($categories as $categorie): ?>
                        <tr>
                            <td><strong><?= h($categorie->nom) ?></strong></td>
                            <td><span class="badge <?= $categorie->type === 'entree' ? 'badge-entree' : 'badge-sortie' ?>"><?= h($types[$categorie->type] ?? $categorie->type) ?></span></td>
                            <td><?= $categorie->foyer_id === null ? '<span class="badge badge-defaut">Par défaut</span>' : '<span class="muted">Foyer</span>' ?></td>
                            <td class="table-actions"><div class="table-actions-cell">
                                <?php if ($categorie->foyer_id !== null): ?>
                                    <?php if (can("categories", "modifier")): ?><a class="table-link" href="/categories/<?= (int) $categorie->id ?>/edit">Modifier</a><?php endif; ?>
                                    <?php if (can("categories", "supprimer")): ?>
                                        <form method="post" action="/categories/<?= (int) $categorie->id ?>/supprimer" onsubmit="return confirm('Supprimer cette catégorie ?');">
                                            <?= csrf_field() ?><button type="submit" class="btn btn-light btn-sm">Supprimer</button>
                                        </form>
                                    <?php endif; ?>
                                <?php else: ?><span class="muted">Lecture seule</span><?php endif; ?>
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
