<div class="page-screen">
    <div class="page-header">
        <div>
            <p class="auth-kicker">Administration</p>
            <h1>Journal des actions sensibles</h1>
            <p class="muted">Traçabilité des connexions refusées, suppressions et changements d'état des comptes. Aucun mot de passe ni jeton n'y figure.</p>
        </div>
    </div>

    <form method="get" action="/admin/journal" class="card card-compact filters-card" style="padding:0.85rem 1rem;" data-live-search>
        <div class="filters-grid" style="grid-template-columns:minmax(160px,220px) minmax(160px,220px) minmax(130px,160px) minmax(130px,160px) auto; align-items:end;">
            <div class="field">
                <label for="action">Action</label>
                <select id="action" name="action">
                    <option value="">Toutes les actions</option>
                    <?php foreach ($actions as $code => $libelle): ?>
                        <option value="<?= h($code) ?>" <?= $filtres["action"] === $code ? "selected" : "" ?>><?= h($libelle) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="utilisateur_id">Auteur</label>
                <select id="utilisateur_id" name="utilisateur_id">
                    <option value="">Tous les auteurs</option>
                    <?php foreach ($utilisateurs as $utilisateur): ?>
                        <option value="<?= (int) $utilisateur->id ?>" <?= $filtres["utilisateur_id"] === (string) $utilisateur->id ? "selected" : "" ?>><?= h($utilisateur->nom) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="du">Du</label>
                <input type="date" id="du" name="du" value="<?= h($filtres["du"]) ?>">
            </div>
            <div class="field">
                <label for="au">Au</label>
                <input type="date" id="au" name="au" value="<?= h($filtres["au"]) ?>">
            </div>
            <div class="filters-actions">
                <button type="submit" class="btn btn-light btn-sm">Filtrer</button>
                <a class="btn btn-light btn-sm" href="/admin/journal">Effacer</a>
            </div>
        </div>
        <?php foreach ($erreurs as $erreur): ?><p class="error" style="margin-top:0.5rem;"><?= h($erreur) ?></p><?php endforeach; ?>
    </form>

    <?php if ($evenements->isEmpty()): ?>
        <div class="card"><p class="muted mb-0">Aucun événement ne correspond à ces filtres.</p></div>
    <?php else: ?>
        <div class="card card-fill">
            <div class="table-wrap">
                <table>
                    <thead><tr>
                        <th>Date</th>
                        <th>Auteur</th>
                        <th>Action</th>
                        <th>Cible</th>
                        <th>Détails</th>
                        <th>IP</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($evenements as $evenement): ?>
                        <tr>
                            <td><?= h($evenement->created_at?->format("d/m/Y H:i:s") ?? "—") ?></td>
                            <td>
                                <strong><?= h($evenement->acteur_nom ?? "—") ?></strong>
                                <?php if ($evenement->acteur_email !== null && $evenement->acteur_email !== ""): ?>
                                    <br><span class="muted" style="font-size:0.85rem;"><?= h($evenement->acteur_email) ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?= h($actions[$evenement->action] ?? $evenement->action) ?></td>
                            <td>
                                <?php if ($evenement->cible_type !== null): ?>
                                    <?= h($evenement->cible_type) ?><?= $evenement->cible_id !== null ? " #" . (int) $evenement->cible_id : "" ?>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td><?= h($evenement->details ?? "—") ?></td>
                            <td><?= h($evenement->ip ?? "—") ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php require BASE_PATH . "/app/Views/partials/pagination.php"; ?>
        </div>
    <?php endif; ?>
</div>
