<div class="modal-page">
    <div class="modal-panel">
        <div class="modal-header">
            <div>
                <p class="auth-kicker">Argent de poche</p>
                <h1>Détail de la demande</h1>
                <p class="muted">Informations complètes sur cette demande.</p>
            </div>
            <a class="modal-close" href="/demandes">Fermer</a>
        </div>
        <div class="modal-body">
            <?php $badge = match($demande->statut){'accepte'=>'badge-accepte','refuse'=>'badge-refuse',default=>'badge-en_attente'}; ?>

            <div class="card card-compact" style="padding:1rem 1.1rem;">
                <div class="detail-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:1rem;">
                    <div>
                        <p class="muted" style="margin:0 0 0.2rem; font-size:0.85rem;">Membre</p>
                        <p style="margin:0;"><strong><?= h($demande->membre->user?->nom ?? "Membre") ?></strong></p>
                    </div>
                    <div>
                        <p class="muted" style="margin:0 0 0.2rem; font-size:0.85rem;">Montant</p>
                        <p style="margin:0;"><strong><?= h(number_format((float) $demande->montant, 2, ",", " ")) ?></strong></p>
                    </div>
                    <div>
                        <p class="muted" style="margin:0 0 0.2rem; font-size:0.85rem;">Statut</p>
                        <p style="margin:0;"><span class="badge <?= $badge ?>"><?= h($statuts[$demande->statut] ?? $demande->statut) ?></span></p>
                    </div>
                    <div>
                        <p class="muted" style="margin:0 0 0.2rem; font-size:0.85rem;">Date de demande</p>
                        <p style="margin:0;"><?= h($demande->created_at?->format("d/m/Y H:i") ?? "—") ?></p>
                    </div>
                    <div>
                        <p class="muted" style="margin:0 0 0.2rem; font-size:0.85rem;">Date de traitement</p>
                        <p style="margin:0;"><?= h($demande->date_traitement ?? "—") ?></p>
                    </div>
                    <div>
                        <p class="muted" style="margin:0 0 0.2rem; font-size:0.85rem;">Traité par</p>
                        <p style="margin:0;"><?= h($demande->traiteur?->nom ?? "—") ?></p>
                    </div>
                    <div>
                        <p class="muted" style="margin:0 0 0.2rem; font-size:0.85rem;">Transaction liée</p>
                        <p style="margin:0;">
                            <?php if ($demande->transaction !== null): ?>
                                <a class="table-link" href="/transactions/<?= (int) $demande->transaction->id ?>">Transaction #<?= (int) $demande->transaction->id ?></a>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                <div style="margin-top:1rem;">
                    <p class="muted" style="margin:0 0 0.2rem; font-size:0.85rem;">Motif</p>
                    <p style="margin:0;"><?= h($demande->motif) ?></p>
                </div>
                <div style="margin-top:1rem;">
                    <p class="muted" style="margin:0 0 0.2rem; font-size:0.85rem;">Commentaire</p>
                    <p style="margin:0;"><?= h($demande->commentaire ?? "—") ?></p>
                </div>
            </div>

            <div class="card card-compact" style="padding:1rem 1.1rem; margin-top:1rem;">
                <p style="margin:0 0 0.75rem; font-weight:600;">Historique du statut</p>
                <?php if ($demande->historique->isEmpty()): ?>
                    <p class="muted" style="margin:0;">Aucun événement enregistré pour cette demande.</p>
                <?php else: ?>
                    <ol class="timeline" style="margin:0; padding-left:1.2rem;">
                        <?php foreach ($demande->historique as $evenement): ?>
                            <li style="margin-bottom:0.6rem;">
                                <?php if ($evenement->ancien_statut === null): ?>
                                    Demande créée avec le statut
                                    <span class="badge <?= "badge-" . $evenement->nouveau_statut ?>"><?= h($statuts[$evenement->nouveau_statut] ?? $evenement->nouveau_statut) ?></span>
                                <?php else: ?>
                                    Statut modifié de
                                    <span class="badge <?= "badge-" . $evenement->ancien_statut ?>"><?= h($statuts[$evenement->ancien_statut] ?? $evenement->ancien_statut) ?></span>
                                    vers
                                    <span class="badge <?= "badge-" . $evenement->nouveau_statut ?>"><?= h($statuts[$evenement->nouveau_statut] ?? $evenement->nouveau_statut) ?></span>
                                <?php endif; ?>
                                <span class="muted" style="font-size:0.85rem;">
                                    le <?= h($evenement->created_at?->format("d/m/Y H:i") ?? "—") ?>
                                    par <?= h($evenement->utilisateur?->nom ?? "ancien compte") ?>
                                </span>
                                <?php if ($evenement->commentaire !== null && $evenement->commentaire !== ""): ?>
                                    <br><span class="muted" style="font-size:0.88rem;">« <?= h($evenement->commentaire) ?> »</span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </div>

            <?php if ($isParent && $demande->statut === "en_attente" && can("demandes", "valider")): ?>
                <div class="card card-compact" style="padding:1rem 1.1rem; margin-top:1rem;">
                    <p style="margin:0 0 0.75rem; font-weight:600;">Traiter la demande</p>
                    <form method="post" class="table-actions-cell demande-actions">
                        <?= csrf_field() ?>
                        <input type="text" name="commentaire" class="input-inline" maxlength="255" value="<?= h(old("commentaire")) ?>" placeholder="Commentaire (facultatif)">
                        <button type="submit" class="btn btn-sm" formaction="/demandes/<?= (int) $demande->id ?>/accepter">Accepter</button>
                        <button type="submit" class="btn btn-light btn-sm" formaction="/demandes/<?= (int) $demande->id ?>/refuser">Refuser</button>
                    </form>
                </div>
            <?php endif; ?>

            <div class="modal-footer-actions">
                <a class="btn btn-light" href="/demandes">Retour à la liste</a>
            </div>
        </div>
    </div>
</div>
