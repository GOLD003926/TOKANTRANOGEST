<h1>Demandes d'argent</h1>
<?= error_tag("commentaire") ?>

<?php if (can("demandes", "creer")): ?>
    <p><a class="btn" href="/demandes/create">Faire une demande</a></p>
<?php endif; ?>

<?php if ($isParent): ?>
    <form method="get" action="/demandes" class="card">
        <div class="field">
            <label for="statut">Statut</label>
            <select id="statut" name="statut">
                <option value="">Tous les statuts</option>
                <?php foreach ($statuts as $code => $libelle): ?>
                    <option value="<?= h($code) ?>" <?= $filtres["statut"] === $code ? "selected" : "" ?>>
                        <?= h($libelle) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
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
        <?php foreach ($erreursFiltres as $erreur): ?>
            <p class="error"><?= h($erreur) ?></p>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-light">Filtrer</button>
        <a class="btn btn-light" href="/demandes">Effacer</a>
    </form>
<?php endif; ?>

<?php if ($demandes->isEmpty()): ?>
    <div class="card"><p>Aucune demande à afficher.</p></div>
<?php else: ?>
    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <?php if ($isParent): ?><th>Membre</th><?php endif; ?>
                        <th>Montant</th>
                        <th>Motif</th>
                        <th>Statut</th>
                        <th>Commentaire du parent</th>
                        <th>Date</th>
                        <?php if ($isParent): ?><th>Actions</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($demandes as $demande): ?>
                        <tr>
                            <?php if ($isParent): ?>
                                <td><?= h($demande->membre->user?->nom ?? "Membre") ?></td>
                            <?php endif; ?>
                            <td><?= h(number_format((float) $demande->montant, 2, ",", " ")) ?></td>
                            <td><?= h($demande->motif) ?></td>
                            <td><?= h($statuts[$demande->statut] ?? $demande->statut) ?></td>
                            <td><?= h($demande->commentaire ?? "—") ?></td>
                            <td><?= h($demande->created_at?->format("d/m/Y H:i") ?? "—") ?></td>
                            <?php if ($isParent): ?>
                                <td>
                                    <?php if ($demande->statut === "en_attente" && can("demandes", "valider")): ?>
                                        <form method="post" action="/demandes/<?= (int) $demande->id ?>/accepter">
                                            <?= csrf_field() ?>
                                            <div class="field">
                                                <label for="commentaire-accepter-<?= (int) $demande->id ?>">Commentaire (facultatif)</label>
                                                <input
                                                    type="text"
                                                    id="commentaire-accepter-<?= (int) $demande->id ?>"
                                                    name="commentaire"
                                                    maxlength="255"
                                                    value="<?= h(old("commentaire")) ?>"
                                                >
                                            </div>
                                            <button type="submit" class="btn">Accepter</button>
                                        </form>
                                        <form method="post" action="/demandes/<?= (int) $demande->id ?>/refuser">
                                            <?= csrf_field() ?>
                                            <div class="field">
                                                <label for="commentaire-refuser-<?= (int) $demande->id ?>">Commentaire (facultatif)</label>
                                                <input
                                                    type="text"
                                                    id="commentaire-refuser-<?= (int) $demande->id ?>"
                                                    name="commentaire"
                                                    maxlength="255"
                                                    value="<?= h(old("commentaire")) ?>"
                                                >
                                            </div>
                                            <button type="submit" class="btn btn-light">Refuser</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>