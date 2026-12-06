<h1>Membres du foyer</h1>

<?php if ($peutAjouter && can("membres", "creer")): ?>
    <p><a class="btn" href="/membres/create">Ajouter un membre</a></p>
<?php endif; ?>


<?php if ($membres->isEmpty()): ?>
    <div class="card"><p>Aucun membre n'est enregistré.</p></div>
<?php else: ?>
    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Rôle</th>
                        <th>Date de naissance</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($membres as $membre): ?>
                        <?php
                        $estCourant = (int) $membre->user_id === $userId;
                        $roleCode = $membre->user->role->code;
                        ?>
                        <tr>
                            <td><?= h($membre->user->nom) ?></td>
                            <td><?= h($roleLabels[$roleCode] ?? $membre->user->role->libelle) ?></td>
                            <td><?= h($membre->date_naissance ?? "—") ?></td>
                            <td><?= $membre->user->actif ? "Actif" : "Désactivé" ?></td>
                            <td>
                                <?php if ($estCourant): ?>
                                    <span class="muted">Compte courant</span>
                                <?php else: ?>
                                    <?php if (can("membres", "modifier")): ?>
                                        <a href="/membres/<?= (int) $membre->id ?>/edit">Modifier</a>
                                        <?php if ($membre->user->actif): ?>
                                            <form
                                                method="post"
                                                action="/membres/<?= (int) $membre->id ?>/desactiver"
                                                onsubmit="return confirm('Désactiver ce compte ?');"
                                            >
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-light">Désactiver</button>
                                            </form>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <?php if (can("membres", "supprimer")): ?>
                                        <form
                                            method="post"
                                            action="/membres/<?= (int) $membre->id ?>/supprimer"
                                            onsubmit="return confirm('Supprimer ce membre ? Un compte avec historique sera désactivé.');"
                                        >
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-light">Supprimer</button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
