<div class="page-screen">
    <div class="page-header">
        <div>
            <p class="auth-kicker">Alimentation</p>
            <h1>Goûts alimentaires</h1>
            <p class="muted">Notez les préférences et allergies.</p>
        </div>
        <div class="page-actions">
            <?php if (can("gouts", "creer")): ?><a class="btn" href="/gouts/create">Ajouter un goût</a><?php endif; ?>
        </div>
    </div>

    <?php if ($isParent): ?>
    <form method="get" action="/gouts" class="card card-compact filters-card" style="padding:0.85rem 1rem;">
        <div class="filters-grid" style="grid-template-columns:minmax(160px,240px) minmax(160px,220px) auto; align-items:end;">
            <div class="field">
                <label for="membre_id">Membre</label>
                <select id="membre_id" name="membre_id">
                    <option value="">Tous les membres</option>
                    <?php foreach ($membres as $membre): ?>
                        <option value="<?= (int) $membre->id ?>" <?= $filtres["membre_id"] === (string) $membre->id ? "selected" : "" ?>><?= h($membre->user->nom) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="avis">Avis</label>
                <select id="avis" name="avis">
                    <option value="">Tous les avis</option>
                    <?php foreach ($avis as $code => $libelle): ?>
                        <option value="<?= h($code) ?>" <?= $filtres["avis"] === $code ? "selected" : "" ?>><?= h($libelle) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filters-actions">
                <button type="submit" class="btn btn-light btn-sm">Filtrer</button>
                <a class="btn btn-light btn-sm" href="/gouts">Effacer</a>
            </div>
        </div>
        <?php foreach ($erreursFiltres as $erreur): ?><p class="error" style="margin-top:0.5rem;"><?= h($erreur) ?></p><?php endforeach; ?>
    </form>
    <?php endif; ?>

    <?php if ($gouts->isEmpty()): ?>
        <div class="card"><p class="muted mb-0">Aucun goût à afficher.</p></div>
    <?php else: ?>
        <div class="card card-fill">
            <div class="table-wrap">
                <table>
                    <thead><tr><?php if ($isParent): ?><th>Membre</th><?php endif; ?><th>Aliment</th><th>Avis</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($gouts as $gout): ?>
                        <?php $estMonGout = (int) $gout->membre_id === $membreId; $badge = match($gout->avis){'allergie'=>'badge-allergie','aime'=>'badge-aime','pas_aime'=>'badge-pas_aime',default=>'badge-muted'}; ?>
                        <tr>
                            <?php if ($isParent): ?><td><strong><?= h($gout->membre->user?->nom ?? "Membre") ?></strong></td><?php endif; ?>
                            <td><?= h($gout->aliment) ?></td>
                            <td><span class="badge <?= $badge ?>"><?= h($avis[$gout->avis] ?? $gout->avis) ?></span></td>
                            <td class="table-actions"><div class="table-actions-cell">
                                <?php if ($estMonGout && can("gouts", "modifier")): ?><a class="table-link" href="/gouts/<?= (int) $gout->id ?>/edit">Modifier</a><?php endif; ?>
                                <?php if ($estMonGout && can("gouts", "supprimer")): ?>
                                    <form method="post" action="/gouts/<?= (int) $gout->id ?>/supprimer" onsubmit="return confirm('Supprimer ce goût ?');">
                                        <?= csrf_field() ?><button type="submit" class="btn btn-light btn-sm">Supprimer</button>
                                    </form>
                                <?php endif; ?>
                                <?php if (!$estMonGout): ?><span class="muted">—</span><?php endif; ?>
                            </div></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php require BASE_PATH . "/app/Views/partials/pagination.php"; ?>
        </div>
    <?php endif; ?>
</div>
