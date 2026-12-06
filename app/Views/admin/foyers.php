<h1>Administration des foyers</h1>

<?php foreach ($erreurs as $erreur): ?>
    <p class="error"><?= h($erreur) ?></p>
<?php endforeach; ?>

<?php if ($foyers->isEmpty()): ?>
    <div class="card"><p>Aucun foyer n'est enregistré.</p></div>
<?php else: ?>
    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Foyer</th>
                        <th>Devise</th>
                        <th>Membres</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($foyers as $foyer): ?>
                        <tr>
                            <td><?= h($foyer->nom) ?></td>
                            <td><?= h($foyer->devise) ?></td>
                            <td><?= (int) $foyer->membres_count ?></td>
                            <td>
                                <?php if (can("foyers", "supprimer")): ?>
                                    <form
                                        method="post"
                                        action="/admin/foyers/<?= (int) $foyer->id ?>/supprimer"
                                        onsubmit="return confirm('Supprimer ce foyer, ses données et les comptes de ses membres ?');"
                                    >
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-light">Supprimer</button>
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