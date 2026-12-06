<h1>Enveloppes</h1>

<?php if (can("enveloppes", "creer")): ?>
    <p><a class="btn" href="/enveloppes/create">Ajouter une enveloppe</a></p>
<?php endif; ?>

<?php if ($enveloppes->isEmpty()): ?>
    <div class="card"><p>Aucune enveloppe n'est créée pour ce foyer.</p></div>
<?php else: ?>
    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Budget prévu</th>
                        <th>Total des entrées</th>
                        <th>Total des sorties</th>
                        <th>Solde</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($enveloppes as $enveloppe): ?>
                        <tr>
                            <td><?= h($enveloppe->nom) ?></td>
                            <td><?= h(number_format((float) $enveloppe->budget_prevu, 2, ",", " ")) ?></td>
                            <td><?= h(number_format((float) $enveloppe->total_entrees, 2, ",", " ")) ?></td>
                            <td><?= h(number_format((float) $enveloppe->total_sorties, 2, ",", " ")) ?></td>
                            <td><?= h(number_format((float) $enveloppe->solde, 2, ",", " ")) ?></td>
                            <td>
                                <?php if (can("enveloppes", "modifier")): ?>
                                    <a href="/enveloppes/<?= (int) $enveloppe->id ?>/edit">Modifier</a>
                                <?php endif; ?>
                                <?php if (can("enveloppes", "supprimer")): ?>
                                    <form
                                        method="post"
                                        action="/enveloppes/<?= (int) $enveloppe->id ?>/supprimer"
                                        onsubmit="return confirm('Supprimer cette enveloppe ?');"
                                    >
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-light">Supprimer</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
