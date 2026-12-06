<h1>Configurer les membres du foyer</h1>
<p>Foyer : <strong><?= h($foyer->nom) ?></strong></p>

<div class="card">
    <p>
        Adultes : <?= (int) $composition["adultes"] ?> / <?= (int) $foyer->nb_adultes ?><br>
        Enfants : <?= (int) $composition["enfants"] ?> / <?= (int) $foyer->nb_enfants ?>
    </p>

    <?php if ($composition["adultes_restants"] > 0): ?>
        <h2>Ajouter un co-parent</h2>
    <?php else: ?>
        <h2>Ajouter un enfant ou un ado</h2>
    <?php endif; ?>

    <form method="post" action="/foyer/setup" novalidate>
        <?= csrf_field() ?>

        <?php if (count($roles) === 1): ?>
            <input type="hidden" name="role" value="<?= h($roles[0]) ?>">
            <p>Rôle : <?= h($roleLabels[$roles[0]]) ?></p>
        <?php else: ?>
            <div class="field">
                <label for="role">Rôle</label>
                <select id="role" name="role" required>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= h($role) ?>" <?= old("role", $roles[0] ?? "") === $role ? "selected" : "" ?>>
                            <?= h($roleLabels[$role]) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <?= error_tag("role") ?>

        <div class="field">
            <label for="nom">Nom</label>
            <input type="text" id="nom" name="nom" value="<?= h(old("nom")) ?>" maxlength="100" required>
            <?= error_tag("nom") ?>
        </div>

        <div class="field">
            <label for="email">Adresse email</label>
            <input type="email" id="email" name="email" value="<?= h(old("email")) ?>" maxlength="150" required>
            <?= error_tag("email") ?>
        </div>

        <div class="field">
            <label for="date_naissance">Date de naissance (facultative)</label>
            <input type="date" id="date_naissance" name="date_naissance" value="<?= h(old("date_naissance")) ?>">
            <?= error_tag("date_naissance") ?>
        </div>

        <div class="field">
            <label for="password">Mot de passe (8 caractères minimum)</label>
            <input type="password" id="password" name="password" minlength="8" required>
            <?= error_tag("password") ?>
        </div>

        <div class="field">
            <label for="password_confirmation">Confirmation du mot de passe</label>
            <input type="password" id="password_confirmation" name="password_confirmation" required>
            <?= error_tag("password_confirmation") ?>
        </div>

        <button type="submit" class="btn">Créer ce membre</button>
    </form>
</div>

<p class="muted">Vous pourrez reprendre cette configuration plus tard.</p>
<a class="btn btn-light" href="/dashboard">Terminer plus tard</a>
