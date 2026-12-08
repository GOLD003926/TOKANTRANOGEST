<?php
$tri = $filtres["tri"] ?? "date_transaction";
$sens = $filtres["sens"] ?? "desc";
$lienTri = static function (string $colonne) use ($filtres, $tri, $sens): string {
    $nouveauSens = ($tri === $colonne && $sens === "asc") ? "desc" : "asc";
    $query = array_filter(
        array_merge($filtres, ["tri" => $colonne, "sens" => $nouveauSens]),
        static fn(string $valeur): bool => $valeur !== "",
    );

    return "/transactions?" . http_build_query($query);
};
$indicateurTri = static function (string $colonne) use ($tri, $sens): string {
    if ($tri !== $colonne) {
        return "";
    }

    return $sens === "asc" ? " ▲" : " ▼";
};
$ariaTri = static function (string $colonne) use ($tri, $sens): string {
    if ($tri !== $colonne) {
        return "none";
    }

    return $sens === "asc" ? "ascending" : "descending";
};
?>
<div class="page-screen">
    <div class="page-header">
        <div>
            <p class="auth-kicker">Finances</p>
            <h1>Transactions</h1>
            <p class="muted">Suivez les entrées et sorties du foyer.</p>
        </div>
        <div class="page-actions">
            <?php if (can("transactions", "creer")): ?>
                <a class="btn" href="/transactions/create">Ajouter</a>
            <?php endif; ?>
            <?php if (can("import_export", "exporter")): ?>
                <a class="btn btn-light" href="<?= h($urlExport) ?>">Exporter CSV</a>
            <?php endif; ?>
            <?php if (can("import_export", "importer")): ?>
                <a class="btn btn-light" href="/transactions/import">Importer CSV</a>
            <?php endif; ?>
            <?php if ($vue === "semaine"): ?>
                <a class="btn btn-light" href="<?= h($urlListe) ?>">Vue liste</a>
            <?php else: ?>
                <a class="btn btn-light" href="<?= h($urlSemaine) ?>">Vue semaine</a>
            <?php endif; ?>
        </div>
    </div>

    <form method="get" action="/transactions" class="card card-compact filters-card" style="padding:0.85rem 1rem;" data-live-search>
        <input type="hidden" name="tri" value="<?= h($tri) ?>">
        <input type="hidden" name="sens" value="<?= h($sens) ?>">
        <div class="filters-grid" style="grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap:0.6rem 0.75rem;">
            <?php if ($vue === "semaine"): ?>
                <input type="hidden" name="vue" value="semaine">
                <input type="hidden" name="type" value="sortie">
            <?php elseif ($isAdo): ?>
                <input type="hidden" name="type" value="sortie">
            <?php else: ?>
                <div class="field">
                    <label for="type">Type</label>
                    <select id="type" name="type">
                        <option value="">Tous</option>
                        <?php foreach ($types as $code => $libelle): ?>
                            <option value="<?= h($code) ?>" <?= $filtres["type"] === $code ? "selected" : "" ?>><?= h($libelle) ?></option>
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
                    <option value="">Toutes</option>
                    <?php foreach ($categories as $categorie): ?>
                        <option value="<?= (int) $categorie->id ?>" <?= $filtres["categorie_id"] === (string) $categorie->id ? "selected" : "" ?>><?= h($categorie->nom) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if (!$isAdo): ?>
                <div class="field">
                    <label for="enveloppe_id">Enveloppe</label>
                    <select id="enveloppe_id" name="enveloppe_id">
                        <option value="">Toutes</option>
                        <?php foreach ($enveloppes as $enveloppe): ?>
                            <option value="<?= (int) $enveloppe->id ?>" <?= $filtres["enveloppe_id"] === (string) $enveloppe->id ? "selected" : "" ?>><?= h($enveloppe->nom) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="membre_id">Membre</label>
                    <select id="membre_id" name="membre_id">
                        <option value="">Tous</option>
                        <?php foreach ($membres as $membre): ?>
                            <option value="<?= (int) $membre->id ?>" <?= $filtres["membre_id"] === (string) $membre->id ? "selected" : "" ?>><?= h($membre->user->nom) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="field">
                <label for="recherche">Description</label>
                <input type="search" id="recherche" name="recherche" maxlength="100" value="<?= h($filtres["recherche"]) ?>" placeholder="Rechercher...">
            </div>

            <div class="field filters-actions" style="flex-direction:row; align-items:flex-end;">
                <button type="submit" class="btn btn-light btn-sm">Filtrer</button>
                <a class="btn btn-light btn-sm" href="/transactions<?= $vue === "semaine" ? "?vue=semaine" : "" ?>">Effacer</a>
            </div>
        </div>
        <?php if ($erreursFiltre !== []): ?>
            <div class="filter-errors" style="margin-top:0.5rem;">
                <?php foreach ($erreursFiltre as $erreur): ?>
                    <p class="error"><?= h($erreur) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </form>

    <?php if ($vue === "semaine"): ?>
        <?php if ($semaines->isEmpty()): ?>
            <div class="card"><p class="muted mb-0">Aucune dépense ne correspond à ces filtres.</p></div>
        <?php else: ?>
            <div class="card card-fill">
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Semaine</th><th class="table-num">Total dépenses</th><th class="table-num">Transactions</th></tr></thead>
                        <tbody>
                        <?php foreach ($semaines as $semaine): ?>
                            <tr>
                                <td>Semaine du <?= h($semaine->semaine_debut) ?></td>
                                <td class="table-num"><strong><?= h(number_format((float) $semaine->total, 2, ",", " ")) ?></strong></td>
                                <td class="table-num"><?= (int) $semaine->nombre ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    <?php elseif ($transactions->isEmpty()): ?>
        <div class="card"><p class="muted mb-0">Aucune transaction ne correspond à ces filtres.</p></div>
    <?php else: ?>
        <div class="card card-fill">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th aria-sort="<?= $ariaTri("date_transaction") ?>"><a class="table-sort" href="<?= h($lienTri("date_transaction")) ?>">Date<?= $indicateurTri("date_transaction") ?></a></th>
                            <th aria-sort="<?= $ariaTri("type") ?>"><a class="table-sort" href="<?= h($lienTri("type")) ?>">Type<?= $indicateurTri("type") ?></a></th>
                            <th aria-sort="<?= $ariaTri("description") ?>"><a class="table-sort" href="<?= h($lienTri("description")) ?>">Description<?= $indicateurTri("description") ?></a></th>
                            <th aria-sort="<?= $ariaTri("categorie") ?>"><a class="table-sort" href="<?= h($lienTri("categorie")) ?>">Catégorie<?= $indicateurTri("categorie") ?></a></th>
                            <th aria-sort="<?= $ariaTri("enveloppe") ?>"><a class="table-sort" href="<?= h($lienTri("enveloppe")) ?>">Destination<?= $indicateurTri("enveloppe") ?></a></th>
                            <th class="table-num" aria-sort="<?= $ariaTri("montant") ?>"><a class="table-sort" href="<?= h($lienTri("montant")) ?>">Montant<?= $indicateurTri("montant") ?></a></th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $transaction): ?>
                            <?php
                            $destination = $transaction->membre !== null
                                ? "Poche — " . ($transaction->membre->user?->nom ?? "Membre")
                                : ($transaction->enveloppe?->nom ?? "—");
                            ?>
                            <tr>
                                <td><?= h($transaction->date_transaction) ?></td>
                                <td><span class="badge <?= $transaction->type === "entree" ? "badge-entree" : "badge-sortie" ?>"><?= h($types[$transaction->type] ?? $transaction->type) ?></span></td>
                                <td><?= h($transaction->description ?? "—") ?></td>
                                <td><?= h($transaction->categorie?->nom ?? "—") ?></td>
                                <td><?= h($destination) ?></td>
                                <td class="table-num"><strong><?= h(number_format((float) $transaction->montant, 2, ",", " ")) ?></strong></td>
                                <td class="table-actions">
                                    <div class="table-actions-cell">
                                        <a class="table-link" href="/transactions/<?= (int) $transaction->id ?>">Voir</a>
                                        <?php if (!$isAdo && can("transactions", "modifier")): ?>
                                            <a class="table-link" href="/transactions/<?= (int) $transaction->id ?>/edit">Modifier</a>
                                        <?php endif; ?>
                                        <?php if (!$isAdo && can("transactions", "supprimer")): ?>
                                            <form method="post" action="/transactions/<?= (int) $transaction->id ?>/supprimer" onsubmit="return confirm('Supprimer cette transaction ?');">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-light btn-sm">Supprimer</button>
                                            </form>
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
