<h1>Catégories</h1>

<?php if (can("categories", "creer")): ?>
    <p><a class="btn" href="/categories/create">Ajouter une catégorie</a></p>
<?php endif; ?>

<form method="get" action="/categories" class="card">
    <div class="field">
        <label for="type">Filtrer par type</label>
        <select id="type" name="type">
            <option value="">Tous les types</option>
            <?php foreach ($types as $code => $libelle): ?>
                <option value="<?= h($code) ?>" <?= $type === $code ? "selected" : "" ?>>
                    <?= h($libelle) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php if ($erreurFiltre !== null): ?>
        <p class="error"><?= h($erreurFiltre) ?></p>
    <?php endif; ?>
    <button type="submit" class="btn btn-light">Filtrer</button>
    <a class="btn btn-light" href="/categories">Effacer</a>
</form>

<?php if ($categories->isEmpty()): ?>
    <div class="card"><p>Aucune catégorie ne correspond à ce filtre.</p></div>
<?php else: ?>
    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Type</th>
                        <th>Origine</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $categorie): ?>
                        <tr>
                            <td><?= h($categorie->nom) ?></td>
                            <td><?= h($types[$categorie->type] ?? $categorie->type) ?></td>
                            <td><?= $categorie->foyer_id === null ? "Par défaut" : "Foyer" ?></td>
                            <td>
                                <?php if ($categorie->foyer_id !== null): ?>
                                    <?php if (can("categories", "modifier")): ?>
                                        <a href="/categories/<?= (int) $categorie->id ?>/edit">Modifier</a>
                                    <?php endif; ?>
                                    <?php if (can("categories", "supprimer")): ?>
                                        <form
                                            method="post"
                                            action="/categories/<?= (int) $categorie->id ?>/supprimer"
                                            onsubmit="return confirm('Supprimer cette catégorie ?');"
                                        >
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-light">Supprimer</button>
                                        </form>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="muted">Lecture seule</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
