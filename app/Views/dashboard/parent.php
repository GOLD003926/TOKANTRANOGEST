<h1>Tableau de bord</h1>

<p>Bienvenue <strong><?= h(current_user()["nom"]) ?></strong>.</p>

<?php if ($foyer): ?>
    <div class="card">
        <h2><?= h($foyer->nom) ?></h2>
        <p>
            Devise : <?= h($foyer->devise) ?><br>
            Adultes : <?= (int) $foyer->nb_adultes ?> | Enfants : <?= (int) $foyer->nb_enfants ?>
        </p>
    </div>
<?php endif; ?>
