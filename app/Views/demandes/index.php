<div class="page-screen">
    <div class="page-header">
        <div>
            <p class="auth-kicker">Argent de poche</p>
            <h1>Demandes d'argent</h1>
            <p class="muted">Suivez et traitez les demandes.</p>
        </div>
        <div class="page-actions">
            <?php if (can("demandes", "creer")): ?><a class="btn" href="/demandes/create">Faire une demande</a><?php endif; ?>
        </div>
    </div>
    <?= error_tag("commentaire") ?>

    <form method="get" action="/demandes" class="card card-compact filters-card" style="padding:0.85rem 1rem;">
        <div class="filters-grid" style="grid-template-columns:minmax(160px,220px) <?= $isParent ? "minmax(180px,260px) " : "" ?>auto; align-items:end;">
            <div class="field">
                <label for="statut">Statut</label>
                <select id="statut" name="statut">
                    <option value="">Tous les statuts</option>
                    <?php foreach ($statuts as $code => $libelle): ?>
                        <option value="<?= h($code) ?>" <?= $filtres["statut"] === $code ? "selected" : "" ?>><?= h($libelle) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($isParent): ?>
            <div class="field">
                <label for="membre_id">Membre</label>
                <select id="membre_id" name="membre_id">
                    <option value="">Tous les membres</option>
                    <?php foreach ($membres as $membre): ?>
                        <option value="<?= (int) $membre->id ?>" <?= $filtres["membre_id"] === (string) $membre->id ? "selected" : "" ?>><?= h($membre->user->nom) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="filters-actions">
                <button type="submit" class="btn btn-light btn-sm">Filtrer</button>
                <a class="btn btn-light btn-sm" href="/demandes">Effacer</a>
            </div>
        </div>
        <?php foreach ($erreursFiltres as $erreur): ?><p class="error" style="margin-top:0.5rem;"><?= h($erreur) ?></p><?php endforeach; ?>
    </form>

    <?php if ($demandes->isEmpty()): ?>
        <div class="card"><p class="muted mb-0">Aucune demande à afficher.</p></div>
    <?php else: ?>
        <div class="card card-fill">
            <div class="table-wrap">
                <table>
                    <thead><tr>
                        <?php if ($isParent): ?><th>Membre</th><?php endif; ?>
                        <th class="table-num">Montant</th><th>Motif</th><th>Statut</th><th>Commentaire</th><th>Date</th>
                        <?php if ($isParent): ?><th>Actions</th><?php endif; ?>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($demandes as $demande): ?>
                        <?php $badge = match($demande->statut){'accepte'=>'badge-accepte','refuse'=>'badge-refuse',default=>'badge-en_attente'}; ?>
                        <tr>
                            <?php if ($isParent): ?><td><strong><?= h($demande->membre->user?->nom ?? "Membre") ?></strong></td><?php endif; ?>
                            <td class="table-num"><strong><?= h(number_format((float) $demande->montant, 2, ",", " ")) ?></strong></td>
                            <td><?= h($demande->motif) ?></td>
                            <td><span class="badge <?= $badge ?>"><?= h($statuts[$demande->statut] ?? $demande->statut) ?></span></td>
                            <td><?= h($demande->commentaire ?? "—") ?></td>
                            <td><?= h($demande->created_at?->format("d/m/Y H:i") ?? "—") ?></td>
                            <?php if ($isParent): ?>
                            <td class="table-actions">
                                <?php if ($demande->statut === "en_attente" && can("demandes", "valider")): ?>
                                    <form method="post" class="table-actions-cell demande-actions">
                                        <?= csrf_field() ?>
                                        <input type="text" name="commentaire" class="input-inline" maxlength="255" value="<?= h(old("commentaire")) ?>" placeholder="Commentaire (facultatif)">
                                        <button type="submit" class="btn btn-sm" formaction="/demandes/<?= (int) $demande->id ?>/accepter">Accepter</button>
                                        <button type="submit" class="btn btn-light btn-sm" formaction="/demandes/<?= (int) $demande->id ?>/refuser">Refuser</button>
                                    </form>
                                <?php else: ?><span class="muted">—</span><?php endif; ?>
                            </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php require BASE_PATH . "/app/Views/partials/pagination.php"; ?>
        </div>
    <?php endif; ?>
</div>
