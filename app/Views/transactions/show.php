<div class="modal-page">
    <div class="modal-panel">
        <div class="modal-header">
            <div>
                <p class="auth-kicker">Transaction</p>
                <h1>Détail de la transaction</h1>
                <p class="muted">Informations complètes sur cette opération.</p>
            </div>
            <a class="modal-close" href="/transactions">Fermer</a>
        </div>
        <div class="modal-body">
            <?php
            $destination = $transaction->membre !== null
                ? "Argent de poche — " . ($transaction->membre->user?->nom ?? "Membre")
                : ($transaction->enveloppe?->nom ?? "—");
            $auteur = $transaction->auteur?->nom ?? "—";
            ?>

            <div class="card card-compact" style="padding:1rem 1.1rem;">
                <div class="detail-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:1rem;">
                    <div>
                        <p class="muted" style="margin:0 0 0.2rem; font-size:0.85rem;">Type</p>
                        <p style="margin:0;"><span class="badge <?= $transaction->type === "entree" ? "badge-entree" : "badge-sortie" ?>"><?= h($types[$transaction->type] ?? $transaction->type) ?></span></p>
                    </div>
                    <div>
                        <p class="muted" style="margin:0 0 0.2rem; font-size:0.85rem;">Montant</p>
                        <p style="margin:0;"><strong><?= h(number_format((float) $transaction->montant, 2, ",", " ")) ?></strong></p>
                    </div>
                    <div>
                        <p class="muted" style="margin:0 0 0.2rem; font-size:0.85rem;">Date</p>
                        <p style="margin:0;"><?= h($transaction->date_transaction) ?></p>
                    </div>
                    <div>
                        <p class="muted" style="margin:0 0 0.2rem; font-size:0.85rem;">Fréquence</p>
                        <p style="margin:0;"><?= h($frequences[$transaction->frequence] ?? $transaction->frequence) ?></p>
                    </div>
                    <div>
                        <p class="muted" style="margin:0 0 0.2rem; font-size:0.85rem;">Catégorie</p>
                        <p style="margin:0;"><?= h($transaction->categorie?->nom ?? "—") ?></p>
                    </div>
                    <div>
                        <p class="muted" style="margin:0 0 0.2rem; font-size:0.85rem;">Destination</p>
                        <p style="margin:0;"><?= h($destination) ?></p>
                    </div>
                    <div>
                        <p class="muted" style="margin:0 0 0.2rem; font-size:0.85rem;">Membre concerné</p>
                        <p style="margin:0;"><?= h($transaction->membre?->user?->nom ?? "—") ?></p>
                    </div>
                    <div>
                        <p class="muted" style="margin:0 0 0.2rem; font-size:0.85rem;">Enregistrée par</p>
                        <p style="margin:0;"><?= h($auteur) ?></p>
                    </div>
                    <div>
                        <p class="muted" style="margin:0 0 0.2rem; font-size:0.85rem;">Demande liée</p>
                        <p style="margin:0;">
                            <?php if ($transaction->demande_id !== null): ?>
                                <a class="table-link" href="/demandes/<?= (int) $transaction->demande_id ?>">Demande #<?= (int) $transaction->demande_id ?></a>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                <div style="margin-top:1rem;">
                    <p class="muted" style="margin:0 0 0.2rem; font-size:0.85rem;">Description</p>
                    <p style="margin:0;"><?= h($transaction->description ?? "—") ?></p>
                </div>
            </div>

            <div class="modal-footer-actions">
                <a class="btn btn-light" href="/transactions">Retour à la liste</a>
                <?php if (!$isAdo && can("transactions", "modifier")): ?>
                    <a class="btn" href="/transactions/<?= (int) $transaction->id ?>/edit">Modifier</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
