<?php $user = current_user(); ?>
<header class="navbar">
    <a class="brand" href="/dashboard">Tokantranogest</a>

    <?php
/* Le menu issu de la base sera inséré ici par MenuService à l'étape suivante */
?>

    <div class="navbar-user">
        <span><?= h($user["nom"]) ?> <small>(<?= h($user["role_libelle"]) ?>)</small></span>
        <form method="post" action="/logout">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-light">Déconnexion</button>
        </form>
    </div>
</header>
