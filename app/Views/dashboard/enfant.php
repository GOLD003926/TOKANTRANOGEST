<h1>Mon espace</h1>

<p>Bonjour <strong><?= h(current_user()["nom"]) ?></strong>.</p>

<?php if ($foyer): ?>
    <div class="card">
        <p>Foyer : <?= h($foyer->nom) ?></p>
    </div>
<?php endif; ?>
