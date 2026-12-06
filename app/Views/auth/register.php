<div class="auth-card-header">
    <p class="auth-kicker">Première configuration</p>
    <h1>Créer un foyer</h1>
    <p>Créez le compte du parent principal et configurez votre espace familial.</p>
</div>

<form method="post" action="/register" class="auth-form auth-form-register" data-stepper novalidate>
    <?= csrf_field() ?>

    <div class="form-stepper" aria-label="Étapes">
        <button type="button" class="form-stepper-btn is-active" data-stepper-btn>
            <span class="step-index">1</span><span>Parent principal</span>
        </button>
        <button type="button" class="form-stepper-btn" data-stepper-btn>
            <span class="step-index">2</span><span>Foyer</span>
        </button>
    </div>

    <div class="form-step is-active" data-step>
        <fieldset>
            <legend>Parent principal</legend>
            <p class="fieldset-hint">Ce compte administrera le foyer.</p>

            <div class="field">
                <label for="nom">Nom complet</label>
                <input type="text" id="nom" name="nom" value="<?= h(old("nom")) ?>" autocomplete="name" placeholder="Votre nom" autofocus required>
                <?= error_tag("nom") ?>
            </div>

            <div class="field">
                <label for="email">Adresse email</label>
                <input type="email" id="email" name="email" value="<?= h(old("email")) ?>" autocomplete="email" placeholder="vous@exemple.com" required>
                <?= error_tag("email") ?>
            </div>

            <div class="row">
                <div class="field">
                    <label for="password">Mot de passe</label>
                    <input type="password" id="password" name="password" autocomplete="new-password" placeholder="8 caractères minimum" required>
                    <?= error_tag("password") ?>
                </div>

                <div class="field">
                    <label for="password_confirmation">Confirmation</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" placeholder="Répétez le mot de passe" required>
                    <?= error_tag("password_confirmation") ?>
                </div>
            </div>
        </fieldset>

        <div class="step-nav">
            <span class="muted">Étape 1 sur 2</span>
            <div class="step-nav-right">
                <button type="button" class="btn" data-step-next>Continuer</button>
            </div>
        </div>
    </div>

    <div class="form-step" data-step>
        <fieldset>
            <legend>Foyer</legend>
            <p class="fieldset-hint">Ces informations permettront de personnaliser votre espace.</p>

            <div class="field">
                <label for="foyer_nom">Nom du foyer</label>
                <input type="text" id="foyer_nom" name="foyer_nom" value="<?= h(old("foyer_nom")) ?>" placeholder="Ex. Famille Rakoto" required>
                <?= error_tag("foyer_nom") ?>
            </div>

            <div class="row">
                <div class="field">
                    <label for="devise">Devise</label>
                    <select id="devise" name="devise">
                        <?php foreach (["Ar" => "Ariary (Ar)", "EUR" => "Euro (EUR)", "USD" => "Dollar (USD)"] as $code => $label): ?>
                            <option value="<?= h($code) ?>" <?= old("devise", "Ar") === $code ? "selected" : "" ?>><?= h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= error_tag("devise") ?>
                </div>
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

        <div class="step-nav">
            <div class="step-nav-left">
                <button type="button" class="btn btn-light" data-step-prev>Retour</button>
            </div>
            <div class="step-nav-right">
                <button type="submit" class="btn">Créer le foyer</button>
            </div>
        </div>
    </div>
</form>

<p class="auth-alt">Déjà un compte ? <a href="/login">Se connecter</a></p>
