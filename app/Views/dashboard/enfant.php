<div class="page-screen">
    <div class="page-header">
        <div>
            <p class="auth-kicker">Mon espace</p>
            <h1>Bonjour, <?= h(current_user()["nom"]) ?></h1>
            <p class="muted">Suis ton argent de poche et tes demandes<?= $foyer ? " · " . h($foyer->nom) : "" ?>.</p>
        </div>
        <div class="page-actions">
            <?php if (can("demandes", "creer")): ?><a class="btn" href="/demandes/create">Faire une demande</a><?php endif; ?>
            <?php if (can("transactions", "creer")): ?><a class="btn btn-light" href="/transactions/create">Noter une dépense</a><?php endif; ?>
        </div>
    </div>

    <?php if ($foyer): ?>
        <div class="dashboard-metrics metrics-3">
            <section class="card dashboard-metric">
                <p class="metric-label">Mon argent de poche</p>
                <p class="metric-value <?= $soldeArgentPoche >= 0 ? 'is-positive' : 'is-negative' ?>"><?= h(number_format($soldeArgentPoche, 2, ",", " ")) ?> <small><?= h($foyer->devise) ?></small></p>
                <p class="metric-meta">Solde disponible</p>
            </section>
            <section class="card dashboard-metric">
                <p class="metric-label">Foyer</p>
                <p class="metric-value"><?= h($foyer->nom) ?></p>
                <p class="metric-meta">Ton espace familial</p>
            </section>
            <section class="card dashboard-metric">
                <p class="metric-label">Mes demandes</p>
                <p class="metric-value"><?= $dernieresDemandes->count() ?></p>
                <p class="metric-meta">Dernières demandes affichées</p>
            </section>
        </div>

        <div class="compact-grid-2">
            <section class="dashboard-section">
                <div class="page-header" style="margin-bottom:0.5rem;"><div><h2 style="font-size:1rem; margin:0;">Dernières opérations</h2></div><?php if (can("transactions", "voir")): ?><div class="page-actions"><a class="btn btn-light btn-sm" href="/transactions">Voir tout</a></div><?php endif; ?></div>
                <?php if ($dernieresTransactions->isEmpty()): ?>
                    <div class="card"><p class="muted mb-0">Aucune opération récente.</p></div>
                <?php else: ?>
                    <div class="card card-fill">
                        <div class="table-wrap"><table>
                            <thead><tr><th>Date</th><th>Description</th><th>Type</th><th class="table-num">Montant</th></tr></thead>
                            <tbody>
                            <?php foreach ($dernieresTransactions as $transaction): ?>
                                <tr>
                                    <td><?= h($transaction->date_transaction) ?></td>
                                    <td><?= h($transaction->description ?: "Sans description") ?></td>
                                    <td><span class="badge <?= $transaction->type === "entree" ? "badge-entree" : "badge-sortie" ?>"><?= $transaction->type === "entree" ? "Entrée" : "Sortie" ?></span></td>
                                    <td class="table-num"><strong><?= h(number_format((float) $transaction->montant, 2, ",", " ")) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table></div>
                    </div>
                <?php endif; ?>
            </section>

            <section class="dashboard-section">
                <div class="page-header" style="margin-bottom:0.5rem;"><div><h2 style="font-size:1rem; margin:0;">Mes demandes</h2></div><?php if (can("demandes", "voir")): ?><div class="page-actions"><a class="btn btn-light btn-sm" href="/demandes">Voir tout</a></div><?php endif; ?></div>
                <?php if ($dernieresDemandes->isEmpty()): ?>
                    <div class="card"><p class="muted mb-0">Aucune demande pour le moment.</p></div>
                <?php else: ?>
                    <div class="card card-fill">
                        <div class="table-wrap"><table>
                            <thead><tr><th>Date</th><th>Motif</th><th class="table-num">Montant</th><th>Statut</th></tr></thead>
                            <tbody>
                            <?php foreach ($dernieresDemandes as $demande): ?>
                                <?php $statut = (string) $demande->statut; $badgeClass = match ($statut) { "accepte" => "badge-accepte", "refuse" => "badge-refuse", default => "badge-en_attente" }; ?>
                                <tr>
                                    <td><?= h($demande->created_at) ?></td>
                                    <td><?= h($demande->motif) ?></td>
                                    <td class="table-num"><strong><?= h(number_format((float) $demande->montant, 2, ",", " ")) ?></strong></td>
                                    <td><span class="badge <?= $badgeClass ?>"><?= h($statutsDemandes[$demande->statut] ?? $demande->statut) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table></div>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    <?php endif; ?>
</div>
