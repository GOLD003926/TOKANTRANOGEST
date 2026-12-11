<div class="page-screen">
    <div class="page-header">
        <div>
            <p class="auth-kicker">Finances</p>
            <h1>Enveloppes</h1>
            <p class="muted">Gérez vos enveloppes budgétaires.</p>
        </div>
        <div class="page-actions">
            <?php if (can("enveloppes", "creer")): ?>
                <a class="btn" href="/enveloppes/create">Ajouter une enveloppe</a>
            <?php endif; ?>
        </div>
    </div>

    <form method="get" action="/enveloppes" class="card card-compact filters-card" style="padding:0.75rem 1rem;" data-live-search>
        <div class="filters-grid" style="grid-template-columns:minmax(180px,320px) minmax(180px,240px) auto; align-items:end;">
            <div class="field">
                <label for="recherche">Nom</label>
                <input type="search" id="recherche" name="recherche" maxlength="100" value="<?= h($filtres["recherche"] ?? "") ?>" placeholder="Rechercher une enveloppe...">
            </div>
            <div class="field">
                <label for="alerte">Alerte</label>
                <select id="alerte" name="alerte">
                    <option value="">Toutes les enveloppes</option>
                    <option value="solde_bas" <?= ($filtres["alerte"] ?? "") === "solde_bas" ? "selected" : "" ?>>Solde bas</option>
                </select>
            </div>
            <div class="filters-actions">
                <button type="submit" class="btn btn-light btn-sm">Filtrer</button>
                <a class="btn btn-light btn-sm" href="/enveloppes">Effacer</a>
            </div>
        </div>
        <?php if (($filtres["alerte"] ?? "") === "solde_bas"): ?>
            <p class="muted" style="margin:0.6rem 0 0; font-size:0.85rem;">
                Enveloppes dont le solde est négatif ou inférieur ou égal à 20 % du budget prévu.
            </p>
        <?php endif; ?>
    </form>

    <?php if ($enveloppes->isEmpty()): ?>
        <div class="card"><p class="muted mb-0">Aucune enveloppe ne correspond à ce filtre.</p></div>
    <?php else: ?>
        <div class="card card-fill">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th class="table-num">Budget prévu</th>
                            <th class="table-num">Entrées</th>
                            <th class="table-num">Sorties</th>
                            <th class="table-num">Solde</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($enveloppes as $enveloppe): ?>
                            <tr>
                                <td><strong><?= h($enveloppe->nom) ?></strong></td>
                                <td class="table-num"><?= h(number_format((float) $enveloppe->budget_prevu, 2, ",", " ")) ?></td>
                                <td class="table-num"><?= h(number_format((float) $enveloppe->total_entrees, 2, ",", " ")) ?></td>
                                <td class="table-num"><?= h(number_format((float) $enveloppe->total_sorties, 2, ",", " ")) ?></td>
                                <td class="table-num"><strong class="<?= (float) $enveloppe->solde >= 0 ? 'text-positive' : 'text-negative' ?>"><?= h(number_format((float) $enveloppe->solde, 2, ",", " ")) ?></strong></td>
                                <td class="table-actions">
                                    <div class="table-actions-cell">
                                        <?php if (can("enveloppes", "modifier")): ?>
                                            <a class="table-link" href="/enveloppes/<?= (int) $enveloppe->id ?>/edit">Modifier</a>
                                        <?php endif; ?>
                                        <?php if (can("enveloppes", "supprimer")): ?>
                                            <form method="post" action="/enveloppes/<?= (int) $enveloppe->id ?>/supprimer" onsubmit="return confirm('Supprimer cette enveloppe ?');">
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
