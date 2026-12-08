<div class="page-screen">
    <div class="page-header">
        <div>
            <p class="auth-kicker">Tableau de bord</p>
            <h1>Bonjour, <?= h(current_user()["nom"]) ?></h1>
            <p class="muted">Vue d'ensemble de votre foyer<?= $foyer ? " · " . h($foyer->nom) : "" ?>.</p>
        </div>
        <div class="page-actions">
            <?php if (can("transactions", "creer")): ?><a class="btn" href="/transactions/create">Nouvelle transaction</a><?php endif; ?>
            <?php if (can("demandes", "voir")): ?><a class="btn btn-light" href="/demandes">Demandes</a><?php endif; ?>
        </div>
    </div>

    <?php if ($foyer): ?>
        <form method="get" action="/dashboard" class="card card-compact filters-card" style="padding:0.85rem 1rem;" data-live-search>
            <div class="filters-grid" style="grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:0.6rem 0.75rem; align-items:end;">
                <div class="field">
                    <label for="periode">Période</label>
                    <select id="periode" name="periode">
                        <option value="mois" <?= $periode === "mois" ? "selected" : "" ?>>Mois courant</option>
                        <option value="mois_precedent" <?= $periode === "mois_precedent" ? "selected" : "" ?>>Mois précédent</option>
                        <option value="30j" <?= $periode === "30j" ? "selected" : "" ?>>30 derniers jours</option>
                        <option value="personnalise" <?= $periode === "personnalise" ? "selected" : "" ?>>Période personnalisée</option>
                    </select>
                </div>
                <div class="field">
                    <label for="du">Du</label>
                    <input type="date" id="du" name="du" value="<?= h($du) ?>">
                </div>
                <div class="field">
                    <label for="au">Au</label>
                    <input type="date" id="au" name="au" value="<?= h($au) ?>">
                </div>
                <div class="filters-actions">
                    <button type="submit" class="btn btn-light btn-sm">Appliquer</button>
                    <a class="btn btn-light btn-sm" href="/dashboard?periode=mois">Réinitialiser</a>
                </div>
            </div>
            <?php if ($erreurPeriode !== null): ?><p class="error" style="margin-top:0.5rem;"><?= h($erreurPeriode) ?></p><?php endif; ?>
        </form>

        <div class="dashboard-metrics">
            <section class="card dashboard-metric">
                <p class="metric-label">Solde enveloppes</p>
                <p class="metric-value <?= $soldeTotalEnveloppes >= 0 ? 'is-positive' : 'is-negative' ?>"><?= h(number_format($soldeTotalEnveloppes, 2, ",", " ")) ?> <small><?= h($foyer->devise) ?></small></p>
                <p class="metric-meta">Total disponible</p>
            </section>
            <section class="card dashboard-metric">
                <p class="metric-label">Entrées de la période</p>
                <p class="metric-value is-positive"><?= h(number_format($entreesPeriode, 2, ",", " ")) ?> <small><?= h($foyer->devise) ?></small></p>
                <p class="metric-meta"><?= h($libellePeriode) ?></p>
            </section>
            <section class="card dashboard-metric">
                <p class="metric-label">Sorties de la période</p>
                <p class="metric-value is-negative"><?= h(number_format($sortiesPeriode, 2, ",", " ")) ?> <small><?= h($foyer->devise) ?></small></p>
                <p class="metric-meta"><?= h($libellePeriode) ?></p>
            </section>
            <section class="card dashboard-metric">
                <p class="metric-label">Demandes en attente</p>
                <p class="metric-value"><?= (int) $demandesEnAttente ?></p>
                <p class="metric-meta"><?= ((int) $demandesEnAttente > 0) ? "À traiter" : "Rien en attente" ?></p>
            </section>
        </div>

        <section class="dashboard-section">
            <div class="page-header" style="margin-bottom:0.5rem;">
                <div>
                    <h2 style="font-size:1rem; margin:0;">Évolution sur la période</h2>
                    <p class="muted">Entrées et sorties par <?= h($graphiqueUnite) ?>.</p>
                </div>
            </div>
            <?php if ($graphiqueMax <= 0): ?>
                <div class="card"><p class="muted mb-0">Aucune donnée sur cette période.</p></div>
            <?php else: ?>
                <div class="card chart-card">
                    <div class="chart-legend">
                        <span><span class="chart-dot is-entree"></span>Entrées</span>
                        <span><span class="chart-dot is-sortie"></span>Sorties</span>
                    </div>
                    <div class="bar-chart" role="img" aria-label="Évolution des entrées et des sorties sur la période sélectionnée">
                        <?php foreach ($graphique as $point): ?>
                            <?php
                            $hauteurEntrees = $point["entrees"] > 0 ? max(2.0, round($point["entrees"] / $graphiqueMax * 100, 1)) : 0;
                            $hauteurSorties = $point["sorties"] > 0 ? max(2.0, round($point["sorties"] / $graphiqueMax * 100, 1)) : 0;
                            ?>
                            <div class="bar-group">
                                <div class="bar-pair">
                                    <div class="bar bar-entree" style="height:<?= h((string) $hauteurEntrees) ?>%" title="Entrées : <?= h(number_format($point["entrees"], 2, ",", " ")) ?>"></div>
                                    <div class="bar bar-sortie" style="height:<?= h((string) $hauteurSorties) ?>%" title="Sorties : <?= h(number_format($point["sorties"], 2, ",", " ")) ?>"></div>
                                </div>
                                <span class="bar-label"><?= h($point["label"]) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <details class="chart-details">
                        <summary>Voir les valeurs</summary>
                        <div class="table-wrap">
                            <table>
                                <thead><tr><th>Période</th><th class="table-num">Entrées</th><th class="table-num">Sorties</th></tr></thead>
                                <tbody>
                                <?php foreach ($graphique as $point): ?>
                                    <tr>
                                        <td><?= h($point["label"]) ?></td>
                                        <td class="table-num"><?= h(number_format($point["entrees"], 2, ",", " ")) ?></td>
                                        <td class="table-num"><?= h(number_format($point["sorties"], 2, ",", " ")) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </details>
                </div>
            <?php endif; ?>
        </section>

        <section class="dashboard-section">
            <div class="page-header" style="margin-bottom:0.5rem;">
                <div>
                    <h2 style="font-size:1rem; margin:0;">Dernières transactions</h2>
                    <p class="muted">Les mouvements récents du foyer.</p>
                </div>
                <div class="page-actions">
                    <?php if (can("transactions", "voir")): ?><a class="btn btn-light btn-sm" href="/transactions">Voir tout</a><?php endif; ?>
                </div>
            </div>
            <?php if ($dernieresTransactions->isEmpty()): ?>
                <div class="card"><p class="muted mb-0">Aucune transaction récente pour le moment.</p></div>
            <?php else: ?>
                <div class="card card-fill">
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Date</th><th>Description</th><th>Type</th><th class="table-num">Montant</th><th>Cible</th></tr></thead>
                            <tbody>
                            <?php foreach ($dernieresTransactions as $transaction): ?>
                                <?php $cible = $transaction->enveloppe?->nom ?? $transaction->membre?->user?->nom ?? "—"; ?>
                                <tr>
                                    <td><?= h($transaction->date_transaction) ?></td>
                                    <td><?= h($transaction->description ?: "Sans description") ?></td>
                                    <td><span class="badge <?= $transaction->type === "entree" ? "badge-entree" : "badge-sortie" ?>"><?= $transaction->type === "entree" ? "Entrée" : "Sortie" ?></span></td>
                                    <td class="table-num"><strong><?= h(number_format((float) $transaction->montant, 2, ",", " ")) ?></strong> <?= h($foyer->devise) ?></td>
                                    <td><?= h($cible) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>
