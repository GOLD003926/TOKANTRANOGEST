<h1>Créer un foyer</h1>

<form method="post" action="/register" novalidate>
    <?= csrf_field() ?>

    <fieldset>
        <legend>Parent principal</legend>

        <div class="field">
            <label for="nom">Nom</label>
            <input type="text" id="nom" name="nom" value="<?= h(old("nom")) ?>" autofocus required>
            <?= error_tag("nom") ?>
        </div>

        <div class="field">
            <label for="email">Adresse email</label>
            <input type="email" id="email" name="email" value="<?= h(old("email")) ?>" required>
            <?= error_tag("email") ?>
        </div>

        <div class="field">
            <label for="password">Mot de passe (8 caractères minimum)</label>
            <input type="password" id="password" name="password" required>
            <?= error_tag("password") ?>
        </div>

        <div class="field">
            <label for="password_confirmation">Confirmation du mot de passe</label>
            <input type="password" id="password_confirmation" name="password_confirmation" required>
            <?= error_tag("password_confirmation") ?>
        </div>
    </fieldset>

    <fieldset>
        <legend>Foyer</legend>

        <div class="field">
            <label for="foyer_nom">Nom du foyer</label>
            <input type="text" id="foyer_nom" name="foyer_nom" value="<?= h(old("foyer_nom")) ?>" required>
            <?= error_tag("foyer_nom") ?>
        </div>

        <div class="field">
            <label for="devise">Devise</label>
            <select id="devise" name="devise">
                <?php foreach (["Ar" => "Ariary (Ar)", "EUR" => "Euro (EUR)", "USD" => "Dollar (USD)"] as $code => $label): ?>
                    <option value="<?= h($code) ?>" <?= old("devise", "Ar") === $code ? "selected" : "" ?>><?= h($label) ?></option>
                <?php endforeach; ?>
            </select>
            <?= error_tag("devise") ?>
        </div>

        <div class="row">
            <div class="field">
                <label for="nb_adultes">Nombre d'adultes</label>
                <input type="number" id="nb_adultes" name="nb_adultes" min="1" max="10" value="<?= h(old("nb_adultes", "1")) ?>" required>
                <?= error_tag("nb_adultes") ?>
            </div>

            <div class="field">
                <label for="nb_enfants">Nombre d'enfants</label>
                <input type="number" id="nb_enfants" name="nb_enfants" min="0" max="15" value="<?= h(old("nb_enfants", "0")) ?>" required>
                <?= error_tag("nb_enfants") ?>
            </div>
        </div>
    </fieldset>

    <button type="submit" class="btn">Créer le foyer</button>
</form>

<p class="muted">Déjà un compte ? <a href="/login">Se connecter</a></p>
