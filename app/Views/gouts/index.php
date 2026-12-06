<h1>Goûts alimentaires</h1>

<?php if (can("gouts", "creer")): ?>
    <p><a class="btn" href="/gouts/create">Ajouter un goût</a></p>
<?php endif; ?>


<?php if ($isParent): ?>
    <form method="get" action="/gouts" class="card">
        <div class="field">
            <label for="membre_id">Membre</label>
            <select id="membre_id" name="membre_id">
                <option value="">Tous les membres</option>
                <?php foreach ($membres as $membre): ?>
                    <option value="<?= (int) $membre->id ?>" <?= $filtres["membre_id"] === (string) $membre->id ? "selected" : "" ?>>
                        <?= h($membre->user->nom) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="avis">Avis</label>
            <select id="avis" name="avis">
                <option value="">Tous les avis</option>
                <?php foreach ($avis as $code => $libelle): ?>
                    <option value="<?= h($code) ?>" <?= $filtres["avis"] === $code ? "selected" : "" ?>>
                        <?= h($libelle) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php foreach ($erreursFiltres as $erreur): ?>
            <p class="error"><?= h($erreur) ?></p>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-light">Filtrer</button>
        <a class="btn btn-light" href="/gouts">Effacer</a>
    </form>
<?php endif; ?>

<?php if ($gouts->isEmpty()): ?>
    <div class="card"><p>Aucun goût à afficher.</p></div>
<?php else: ?>
    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <?php if ($isParent): ?><th>Membre</th><?php endif; ?>
                        <th>Aliment</th>
                        <th>Avis</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($gouts as $gout): ?>
                        <?php $estMonGout = (int) $gout->membre_id === $membreId; ?>
                        <tr>
                            <?php if ($isParent): ?>
                                <td><?= h($gout->membre->user?->nom ?? "Membre") ?></td>
                            <?php endif; ?>
                            <td><?= h($gout->aliment) ?></td>
                            <td>
                                <?php if ($gout->avis === "allergie"): ?>
                                    <span class="avis-allergie">Allergie</span>
                                <?php else: ?>
                                    <?= h($avis[$gout->avis] ?? $gout->avis) ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($estMonGout && can("gouts", "modifier")): ?>
                                    <a href="/gouts/<?= (int) $gout->id ?>/edit">Modifier</a>
                                <?php endif; ?>
                                <?php if ($estMonGout && can("gouts", "supprimer")): ?>
                                    <form
                                        method="post"
                                        action="/gouts/<?= (int) $gout->id ?>/supprimer"
                                        onsubmit="return confirm('Supprimer ce goût ?');"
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