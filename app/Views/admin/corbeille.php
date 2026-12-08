<div class="page-screen">
    <div class="page-header">
        <div>
            <p class="auth-kicker">Administration</p>
            <h1>Corbeille des transactions</h1>
            <p class="muted">Les transactions supprimées restent consultables ici avant leur suppression définitive.</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-light" href="/admin/foyers">Retour aux foyers</a>
        </div>
    </div>

    <?php foreach ($erreurs as $erreur): ?>
        <p class="error"><?= h($erreur) ?></p>
    <?php endforeach; ?>

    <?php if ($transactions->isEmpty()): ?>
        <div class="card"><p class="muted mb-0">La corbeille est vide.</p></div>
    <?php else: ?>
        <div class="card card-fill">
            <div class="table-wrap">
                <table>
                    <thead><tr>
                        <th>Supprimée le</th>
                        <th>Foyer</th>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Description</th>
                        <th class="table-num">Montant</th>
                        <th>Actions</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($transactions as $transaction): ?>
                        <tr>
                            <td><?= h($transaction->deleted_at?->format("d/m/Y H:i") ?? "—") ?></td>
                            <td><?= h($transaction->foyer?->nom ?? "—") ?></td>
                            <td><?= h($transaction->date_transaction) ?></td>
                            <td><span class="badge <?= $transaction->type === "entree" ? "badge-entree" : "badge-sortie" ?>"><?= $transaction->type === "entree" ? "Entrée" : "Sortie" ?></span></td>
                            <td><?= h($transaction->description ?? "—") ?></td>
                            <td class="table-num"><strong><?= h(number_format((float) $transaction->montant, 2, ",", " ")) ?></strong></td>
                            <td class="table-actions">
                                <div class="table-actions-cell">
                                    <form method="post" action="/admin/corbeille/<?= (int) $transaction->id ?>/restaurer">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-light btn-sm">Restaurer</button>
                                    </form>
                                    <form method="post" action="/admin/corbeille/<?= (int) $transaction->id ?>/supprimer" onsubmit="return confirm('Supprimer définitivement cette transaction ? Cette action est irréversible.');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm">Supprimer définitivement</button>
                                    </form>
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
