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
        <div class="dashboard-metrics">
            <section class="card dashboard-metric">
                <p class="metric-label">Solde enveloppes</p>
                <p class="metric-value <?= $soldeTotalEnveloppes >= 0 ? 'is-positive' : 'is-negative' ?>"><?= h(number_format($soldeTotalEnveloppes, 2, ",", " ")) ?> <small><?= h($foyer->devise) ?></small></p>
                <p class="metric-meta">Total disponible</p>
            </section>
            <section class="card dashboard-metric">
                <p class="metric-label">Entrées du mois</p>
                <p class="metric-value is-positive"><?= h(number_format($entreesMois, 2, ",", " ")) ?> <small><?= h($foyer->devise) ?></small></p>
                <p class="metric-meta"><?= h($moisCourant) ?></p>
            </section>
            <section class="card dashboard-metric">
                <p class="metric-label">Sorties du mois</p>
                <p class="metric-value is-negative"><?= h(number_format($sortiesMois, 2, ",", " ")) ?> <small><?= h($foyer->devise) ?></small></p>
                <p class="metric-meta"><?= h($moisCourant) ?></p>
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
