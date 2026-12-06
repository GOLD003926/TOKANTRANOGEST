<h1>Transactions</h1>

<?php if (can("transactions", "creer")): ?>
    <p><a class="btn" href="/transactions/create">Ajouter une transaction</a></p>
<?php endif; ?>
<?php if (can("import_export", "exporter")): ?>
    <p><a class="btn btn-light" href="<?= h($urlExport) ?>">Exporter les résultats en CSV</a></p>
<?php endif; ?>
<?php if (can("import_export", "importer")): ?>
    <p><a class="btn btn-light" href="/transactions/import">Importer un fichier CSV</a></p>
<?php endif; ?>

<p>
    <?php if ($vue === "semaine"): ?>
        <a class="btn btn-light" href="<?= h($urlListe) ?>">Vue en liste</a>
    <?php else: ?>
        <a class="btn btn-light" href="<?= h($urlSemaine) ?>">Vue par semaine</a>
    <?php endif; ?>
</p>

<form method="get" action="/transactions" class="card">
    <?php if ($vue === "semaine"): ?>
        <input type="hidden" name="vue" value="semaine">
        <input type="hidden" name="type" value="sortie">
        <p>La vue par semaine regroupe uniquement les dépenses.</p>
    <?php elseif ($isAdo): ?>
        <input type="hidden" name="type" value="sortie">
        <p>Type : Dépense</p>
    <?php else: ?>
        <div class="field">
            <label for="type">Type</label>
            <select id="type" name="type">
                <option value="">Tous les types</option>
                <?php foreach ($types as $code => $libelle): ?>
                    <option value="<?= h($code) ?>" <?= $filtres["type"] === $code ? "selected" : "" ?>>
                        <?= h($libelle) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>

    <div class="field">
        <label for="du">Du</label>
        <input type="date" id="du" name="du" value="<?= h($filtres["du"]) ?>">
    </div>
    <div class="field">
        <label for="au">Au</label>
        <input type="date" id="au" name="au" value="<?= h($filtres["au"]) ?>">
    </div>

    <div class="field">
        <label for="categorie_id">Catégorie</label>
        <select id="categorie_id" name="categorie_id">
            <option value="">Toutes les catégories</option>
            <?php foreach ($categories as $categorie): ?>
                <option value="<?= (int) $categorie->id ?>" <?= $filtres["categorie_id"] === (string) $categorie->id ? "selected" : "" ?>>
                    <?= h($categorie->nom) ?> (<?= h($types[$categorie->type] ?? $categorie->type) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <?php if (!$isAdo): ?>
        <div class="field">
            <label for="enveloppe_id">Enveloppe</label>
            <select id="enveloppe_id" name="enveloppe_id">
                <option value="">Toutes les enveloppes</option>
                <?php foreach ($enveloppes as $enveloppe): ?>
                    <option value="<?= (int) $enveloppe->id ?>" <?= $filtres["enveloppe_id"] === (string) $enveloppe->id ? "selected" : "" ?>>
                        <?= h($enveloppe->nom) ?>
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
    <?php endif; ?>

    <div class="field">
        <label for="recherche">Description</label>
        <input type="search" id="recherche" name="recherche" maxlength="100" value="<?= h($filtres["recherche"]) ?>">
    </div>

    <?php foreach ($erreursFiltre as $erreur): ?>
        <p class="error"><?= h($erreur) ?></p>
    <?php endforeach; ?>
    <button type="submit" class="btn btn-light">Filtrer</button>
    <a class="btn btn-light" href="/transactions<?= $vue === "semaine" ? "?vue=semaine" : "" ?>">Effacer</a>
</form>

<?php if ($vue === "semaine"): ?>
    <?php if ($semaines->isEmpty()): ?>
        <div class="card"><p>Aucune dépense ne correspond à ces filtres.</p></div>
    <?php else: ?>
        <?php foreach ($semaines as $semaine): ?>
            <div class="card">
                <h2>Semaine du <?= h($semaine->semaine_debut) ?></h2>
                <p>Total des dépenses : <?= h(number_format((float) $semaine->total, 2, ",", " ")) ?></p>
                <p><?= (int) $semaine->nombre ?> transaction(s)</p>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
<?php elseif ($transactions->isEmpty()): ?>
    <div class="card"><p>Aucune transaction ne correspond à ces filtres.</p></div>
<?php else: ?>
    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Description</th>
                        <th>Catégorie</th>
                        <th>Destination</th>
                        <th>Fréquence</th>
                        <th>Montant</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $transaction): ?>
                        <?php
                        $destination = $transaction->membre !== null
                            ? "Argent de poche — " . ($transaction->membre->user?->nom ?? "Membre")
                            : ($transaction->enveloppe?->nom ?? "—");
                        ?>
                        <tr>
                            <td><?= h($transaction->date_transaction) ?></td>
                            <td><?= h($types[$transaction->type] ?? $transaction->type) ?></td>
                            <td><?= h($transaction->description ?? "—") ?></td>
                            <td><?= h($transaction->categorie?->nom ?? "—") ?></td>
                            <td><?= h($destination) ?></td>
                            <td><?= h($frequences[$transaction->frequence] ?? $transaction->frequence) ?></td>
                            <td><?= h(number_format((float) $transaction->montant, 2, ",", " ")) ?></td>
                            <td>
                                <?php if (!$isAdo && can("transactions", "modifier")): ?>
                                    <a href="/transactions/<?= (int) $transaction->id ?>/edit">Modifier</a>
                                <?php endif; ?>
                                <?php if (!$isAdo && can("transactions", "supprimer")): ?>
                                    <form
                                        method="post"
                                        action="/transactions/<?= (int) $transaction->id ?>/supprimer"
                                        onsubmit="return confirm('Supprimer cette transaction ?');"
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
    <?php require BASE_PATH . "/app/Views/partials/pagination.php"; ?>
<?php endif; ?>
