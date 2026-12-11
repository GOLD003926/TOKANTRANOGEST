<?php
$tri = $filtres["tri"] ?? "created_at";
$sens = $filtres["sens"] ?? "desc";
$lienTri = static function (string $colonne) use ($filtres, $tri, $sens): string {
    $nouveauSens = ($tri === $colonne && $sens === "asc") ? "desc" : "asc";
    $query = array_filter(
        array_merge($filtres, ["tri" => $colonne, "sens" => $nouveauSens]),
        static fn(string $valeur): bool => $valeur !== "",
    );

    return "/demandes?" . http_build_query($query);
};
$indicateurTri = static function (string $colonne) use ($tri, $sens): string {
    if ($tri !== $colonne) {
        return "";
    }

    return $sens === "asc" ? " ▲" : " ▼";
};
$ariaTri = static function (string $colonne) use ($tri, $sens): string {
    if ($tri !== $colonne) {
        return "none";
    }

    return $sens === "asc" ? "ascending" : "descending";
};
?>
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

    <form method="get" action="/demandes" class="card card-compact filters-card" style="padding:0.85rem 1rem;" data-live-search>
        <input type="hidden" name="tri" value="<?= h($tri) ?>">
        <input type="hidden" name="sens" value="<?= h($sens) ?>">
        <div class="filters-grid" style="grid-template-columns:minmax(160px,220px) minmax(160px,220px) <?= $isParent ? "minmax(180px,260px) " : "" ?>auto; align-items:end;">
            <div class="field">
                <label for="statut">Statut</label>
                <select id="statut" name="statut">
                    <option value="">Tous les statuts</option>
                    <?php foreach ($statuts as $code => $libelle): ?>
                        <option value="<?= h($code) ?>" <?= $filtres["statut"] === $code ? "selected" : "" ?>><?= h($libelle) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="retard">Délai</label>
                <select id="retard" name="retard">
                    <option value="">Toutes les demandes</option>
                    <option value="1" <?= ($filtres["retard"] ?? "") === "1" ? "selected" : "" ?>>En retard (plus de 7 jours)</option>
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
                        <th class="table-num" aria-sort="<?= $ariaTri("montant") ?>"><a class="table-sort" href="<?= h($lienTri("montant")) ?>">Montant<?= $indicateurTri("montant") ?></a></th>
                        <th aria-sort="<?= $ariaTri("motif") ?>"><a class="table-sort" href="<?= h($lienTri("motif")) ?>">Motif<?= $indicateurTri("motif") ?></a></th>
                        <th aria-sort="<?= $ariaTri("statut") ?>"><a class="table-sort" href="<?= h($lienTri("statut")) ?>">Statut<?= $indicateurTri("statut") ?></a></th>
                        <th>Commentaire</th>
                        <th aria-sort="<?= $ariaTri("created_at") ?>"><a class="table-sort" href="<?= h($lienTri("created_at")) ?>">Date<?= $indicateurTri("created_at") ?></a></th>
                        <th>Actions</th>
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
                            <td class="table-actions">
                                <div class="table-actions-cell">
                                    <a class="table-link" href="/demandes/<?= (int) $demande->id ?>">Voir</a>
                                    <?php if ($isParent && $demande->statut === "en_attente" && can("demandes", "valider")): ?>
                                        <form method="post" class="table-actions-cell demande-actions" style="display:inline-flex;">
                                            <?= csrf_field() ?>
                                            <input type="text" name="commentaire" class="input-inline" maxlength="255" value="<?= h(old("commentaire")) ?>" placeholder="Commentaire (facultatif)">
                                            <button type="submit" class="btn btn-sm" formaction="/demandes/<?= (int) $demande->id ?>/accepter">Accepter</button>
                                            <button type="submit" class="btn btn-light btn-sm" formaction="/demandes/<?= (int) $demande->id ?>/refuser">Refuser</button>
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
