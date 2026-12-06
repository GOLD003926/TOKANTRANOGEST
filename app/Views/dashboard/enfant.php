<h1>Mon espace</h1>

<p>Bonjour <strong><?= h(current_user()["nom"]) ?></strong>.</p>

<?php if ($foyer): ?>
    <div class="card">
        <p>Foyer : <?= h($foyer->nom) ?></p>
    </div>

    <div class="dashboard-metrics">
        <section class="card dashboard-metric">
            <h2>Mon argent de poche</h2>
            <p><strong><?= h(number_format($soldeArgentPoche, 2, ",", " ")) ?> <?= h($foyer->devise) ?></strong></p>
        </section>
    </div>

    <section class="dashboard-section">
        <h2>Dernières opérations</h2>
        <?php if ($dernieresTransactions->isEmpty()): ?>
            <div class="card"><p>Aucune opération récente.</p></div>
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
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dernieresTransactions as $transaction): ?>
                                <tr>
                                    <td><?= h($transaction->date_transaction) ?></td>
                                    <td><?= h($transaction->description ?: "Sans description") ?></td>
                                    <td><?= $transaction->type === "entree" ? "Entrée" : "Sortie" ?></td>
                                    <td><?= h(number_format((float) $transaction->montant, 2, ",", " ")) ?> <?= h($foyer->devise) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <section class="dashboard-section">
        <h2>Mes demandes d'argent</h2>
        <?php if ($dernieresDemandes->isEmpty()): ?>
            <div class="card"><p>Aucune demande pour le moment.</p></div>
        <?php else: ?>
            <div class="card">
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Motif</th>
                                <th>Montant</th>
                                <th>Statut</th>
                                <th>Commentaire</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dernieresDemandes as $demande): ?>
                                <tr>
                                    <td><?= h($demande->created_at) ?></td>
                                    <td><?= h($demande->motif) ?></td>
                                    <td><?= h(number_format((float) $demande->montant, 2, ",", " ")) ?> <?= h($foyer->devise) ?></td>
                                    <td><?= h($statutsDemandes[$demande->statut] ?? $demande->statut) ?></td>
                                    <td><?= h($demande->commentaire ?: "—") ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
