<h1>Liste de courses</h1>

<p>
    <?php if (can("courses", "creer")): ?>
        <a
            class="btn"
            href="/courses/create?semaine_debut=<?= h($semaineDebut) ?>"
        >Ajouter un article</a>
    <?php endif; ?>
    <a class="btn btn-light" href="/gouts">Voir les goûts du foyer</a>
</p>

<?php if ($erreurSemaine !== null): ?>
    <p class="error"><?= h($erreurSemaine) ?></p>
<?php endif; ?>

<nav class="course-week-nav" aria-label="Navigation entre les semaines">
    <a class="btn btn-light" href="/courses?semaine_debut=<?= h($semainePrecedente) ?>">Semaine précédente</a>
    <strong>Du <?= h($semaineDebut) ?> au <?= h($semaineFin) ?></strong>
    <a class="btn btn-light" href="/courses?semaine_debut=<?= h($semaineSuivante) ?>">Semaine suivante</a>
</nav>

<div class="card">
    <strong>Total estimé de la semaine :</strong>
    <?= h(number_format((float) $totalEstime, 2, ",", " ")) ?>
</div>

<?php if ($courses->isEmpty()): ?>
    <div class="card"><p>Aucun article pour cette semaine.</p></div>
<?php else: ?>
    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Article</th>
                        <th>Quantité</th>
                        <th>Prix estimé unitaire</th>
                        <th>Total estimé</th>
                        <th>Acheté</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($courses as $course): ?>
                        <tr class="<?= $course->achete ? "course-achete" : "" ?>">
                            <td><?= h($course->article) ?></td>
                            <td><?= h($course->quantite) ?></td>
                            <td><?= h(number_format((float) $course->prix_estime, 2, ",", " ")) ?></td>
                            <td><?= h(number_format((float) $course->quantite * (float) $course->prix_estime, 2, ",", " ")) ?></td>
                            <td>
                                <?php if (can("courses", "modifier")): ?>
                                    <form method="post" action="/courses/<?= (int) $course->id ?>/achete" class="course-status-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="achete" value="0">
                                        <label class="checkbox-inline" for="achete-<?= (int) $course->id ?>">
                                            <input
                                                type="checkbox"
                                                id="achete-<?= (int) $course->id ?>"
                                                name="achete"
                                                value="1"
                                                <?= $course->achete ? "checked" : "" ?>
                                                onchange="this.form.submit()"
                                            >
                                            <span><?= $course->achete ? "Acheté" : "À acheter" ?></span>
                                        </label>
                                        <button type="submit" class="btn btn-light">Enregistrer</button>
                                    </form>
                                <?php else: ?>
                                    <?= $course->achete ? "Oui" : "Non" ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (can("courses", "modifier")): ?>
                                    <a href="/courses/<?= (int) $course->id ?>/edit">Modifier</a>
                                <?php endif; ?>
                                <?php if (can("courses", "supprimer")): ?>
                                    <form
                                        method="post"
                                        action="/courses/<?= (int) $course->id ?>/supprimer"
                                        onsubmit="return confirm('Supprimer cet article ?');"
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