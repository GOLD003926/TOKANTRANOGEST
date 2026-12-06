<h1>Tableau de bord</h1>

<p>Bienvenue <strong><?= h(current_user()["nom"]) ?></strong>.</p>

<?php if ($foyer): ?>
    <div class="card">
        <h2><?= h($foyer->nom) ?></h2>
        <p>Adultes : <?= (int) $foyer->nb_adultes ?> | Enfants : <?= (int) $foyer->nb_enfants ?></p>
    </div>

    <div class="dashboard-metrics">
        <section class="card dashboard-metric">
            <h2>Solde total des enveloppes</h2>
            <p><strong><?= h(number_format($soldeTotalEnveloppes, 2, ",", " ")) ?> <?= h($foyer->devise) ?></strong></p>
        </section>
        <section class="card dashboard-metric">
            <h2>Entrées en <?= h($moisCourant) ?></h2>
            <p><strong><?= h(number_format($entreesMois, 2, ",", " ")) ?> <?= h($foyer->devise) ?></strong></p>
        </section>
        <section class="card dashboard-metric">
            <h2>Sorties en <?= h($moisCourant) ?></h2>
            <p><strong><?= h(number_format($sortiesMois, 2, ",", " ")) ?> <?= h($foyer->devise) ?></strong></p>
        </section>
        <section class="card dashboard-metric">
            <h2>Demandes en attente</h2>
            <p><strong><?= (int) $demandesEnAttente ?></strong></p>
        </section>
    </div>

    <section class="dashboard-section">
        <h2>Dernières transactions</h2>
        <?php if ($dernieresTransactions->isEmpty()): ?>
            <div class="card"><p>Aucune transaction récente.</p></div>
        <?php else: ?>
            <div class="card">
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Description</th>
                                <th>Type</th>
                                <th>Montant</th>
                                <th>Enveloppe ou membre</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dernieresTransactions as $transaction): ?>
                                <?php
                                $cible = $transaction->enveloppe?->nom
                                    ?? $transaction->membre?->user?->nom
                                    ?? "—";
                                ?>
                                <tr>
                                    <td><?= h($transaction->date_transaction) ?></td>
                                    <td><?= h($transaction->description ?: "Sans description") ?></td>
                                    <td><?= $transaction->type === "entree" ? "Entrée" : "Sortie" ?></td>
                                    <td><?= h(number_format((float) $transaction->montant, 2, ",", " ")) ?> <?= h($foyer->devise) ?></td>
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
