<h1>Mon foyer</h1>

<div class="card">
    <h2><?= h($foyer->nom) ?></h2>
    <p>
        Devise : <?= h($foyer->devise) ?><br>
        Adultes : <?= (int) $composition["adultes"] ?> / <?= (int) $foyer->nb_adultes ?><br>
        Enfants : <?= (int) $composition["enfants"] ?> / <?= (int) $foyer->nb_enfants ?>
    </p>

    <?php if (!$complet): ?>
        <p class="alert alert-info">La configuration des membres du foyer est incomplète.</p>
        <?php if (can("membres", "creer")): ?>
            <a class="btn" href="/foyer/setup">Continuer la configuration</a>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (can("foyers", "modifier")): ?>
        <a class="btn btn-light" href="/foyer/edit">Modifier le foyer</a>
    <?php endif; ?>
</div>

