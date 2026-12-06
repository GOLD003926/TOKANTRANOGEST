<div class="page-screen">
    <div class="page-header">
        <div>
            <p class="auth-kicker">Courses</p>
            <h1>Liste de courses</h1>
            <p class="muted">Semaine du <?= h($semaineDebut) ?> au <?= h($semaineFin) ?>.</p>
        </div>
        <div class="page-actions">
            <?php if (can("courses", "creer")): ?><a class="btn" href="/courses/create?semaine_debut=<?= h($semaineDebut) ?>">Ajouter un article</a><?php endif; ?>
            <a class="btn btn-light" href="/gouts">Goûts du foyer</a>
        </div>
    </div>

    <?php if ($erreurSemaine !== null): ?><p class="error"><?= h($erreurSemaine) ?></p><?php endif; ?>

    <div class="card card-compact" style="padding:0.75rem 1rem;">
        <div class="course-week-nav" style="margin:0; padding:0; border:0; box-shadow:none; background:transparent;">
            <a class="btn btn-light btn-sm" href="/courses?semaine_debut=<?= h($semainePrecedente) ?>">Semaine précédente</a>
            <div style="text-align:center;">
                <strong>Du <?= h($semaineDebut) ?> au <?= h($semaineFin) ?></strong>
                <span class="muted" style="margin-left:0.75rem;">Total estimé : <strong style="color:var(--text);"><?= h(number_format((float) $totalEstime, 2, ",", " ")) ?></strong></span>
            </div>
            <a class="btn btn-light btn-sm" href="/courses?semaine_debut=<?= h($semaineSuivante) ?>">Semaine suivante</a>
        </div>
    </div>

    <?php if ($courses->isEmpty()): ?>
        <div class="card"><p class="muted mb-0">Aucun article pour cette semaine.</p></div>
    <?php else: ?>
        <div class="card card-fill">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Article</th><th>Qté</th><th class="table-num">Prix unitaire</th><th class="table-num">Total</th><th>Statut</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($courses as $course): ?>
                        <tr class="<?= $course->achete ? "course-achete" : "" ?>">
                            <td><strong><?= h($course->article) ?></strong></td>
                            <td><?= h($course->quantite) ?></td>
                            <td class="table-num"><?= h(number_format((float) $course->prix_estime, 2, ",", " ")) ?></td>
                            <td class="table-num"><?= h(number_format((float) $course->quantite * (float) $course->prix_estime, 2, ",", " ")) ?></td>
                            <td>
                                <?php if (can("courses", "modifier")): ?>
                                    <form method="post" action="/courses/<?= (int) $course->id ?>/achete" class="course-status-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="achete" value="0">
                                        <label class="checkbox-inline" for="achete-<?= (int) $course->id ?>">
                                            <input type="checkbox" id="achete-<?= (int) $course->id ?>" name="achete" value="1" <?= $course->achete ? "checked" : "" ?> onchange="this.form.submit()">
                                            <span class="badge <?= $course->achete ? 'badge-actif' : 'badge-muted' ?>"><?= $course->achete ? "Acheté" : "À acheter" ?></span>
                                        </label>
                                    </form>
                                <?php else: ?>
                                    <span class="badge <?= $course->achete ? 'badge-actif' : 'badge-muted' ?>"><?= $course->achete ? "Acheté" : "À acheter" ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="table-actions"><div class="table-actions-cell">
                                <?php if (can("courses", "modifier")): ?><a class="table-link" href="/courses/<?= (int) $course->id ?>/edit">Modifier</a><?php endif; ?>
                                <?php if (can("courses", "supprimer")): ?>
                                    <form method="post" action="/courses/<?= (int) $course->id ?>/supprimer" onsubmit="return confirm('Supprimer cet article ?');">
                                        <?= csrf_field() ?><button type="submit" class="btn btn-light btn-sm">Supprimer</button>
                                    </form>
                                <?php endif; ?>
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
