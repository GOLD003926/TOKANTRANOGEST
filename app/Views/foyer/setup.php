<div class="modal-page">
    <div class="modal-panel">
        <div class="modal-header">
            <div>
                <p class="auth-kicker">Configuration du foyer</p>
                <h1>Ajouter un membre</h1>
                <p class="muted"><?= h($foyer->nom) ?> · Adultes <?= (int) $composition["adultes"] ?>/<?= (int) $foyer->nb_adultes ?> · Enfants <?= (int) $composition["enfants"] ?>/<?= (int) $foyer->nb_enfants ?></p>
            </div>
            <a class="modal-close" href="/dashboard">Terminer plus tard</a>
        </div>
        <div class="modal-body">
            <form method="post" action="/foyer/setup" data-stepper novalidate>
                <?= csrf_field() ?>

                <div class="form-stepper" aria-label="Étapes">
                    <button type="button" class="form-stepper-btn is-active" data-stepper-btn><span class="step-index">1</span><span>Identité</span></button>
                    <button type="button" class="form-stepper-btn" data-stepper-btn><span class="step-index">2</span><span>Accès</span></button>
                </div>

                <div class="form-step is-active" data-step>
                    <?php if (count($roles) === 1): ?>
                        <input type="hidden" name="role" value="<?= h($roles[0]) ?>">
                        <div class="alert alert-info" style="margin-bottom:1rem;">Rôle : <strong><?= h($roleLabels[$roles[0]]) ?></strong></div>
                    <?php else: ?>
                        <div class="field">
                            <label for="role">Rôle</label>
                            <select id="role" name="role" required>
                                <?php foreach ($roles as $role): ?>
                                    <option value="<?= h($role) ?>" <?= old("role", $roles[0] ?? "") === $role ? "selected" : "" ?>><?= h($roleLabels[$role]) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?= error_tag("role") ?>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="field">
                            <label for="nom">Nom</label>
                            <input type="text" id="nom" name="nom" value="<?= h(old("nom")) ?>" maxlength="100" required>
                            <?= error_tag("nom") ?>
                        </div>
                        <div class="field">
                            <label for="date_naissance">Date de naissance (facultative)</label>
                            <input type="date" id="date_naissance" name="date_naissance" value="<?= h(old("date_naissance")) ?>">
                            <?= error_tag("date_naissance") ?>
                        </div>
                    </div>

                    <div class="field">
                        <label for="email">Adresse email</label>
                        <input type="email" id="email" name="email" value="<?= h(old("email")) ?>" maxlength="150" required>
                        <?= error_tag("email") ?>
                    </div>

                    <div class="step-nav">
                        <span class="muted">Étape 1 sur 2</span>
                        <div class="step-nav-right">
                            <button type="button" class="btn" data-step-next>Continuer</button>
                        </div>
                    </div>
                </div>

                <div class="form-step" data-step>
                    <div class="field">
                        <label for="password">Mot de passe (8 caractères minimum)</label>
                        <input type="password" id="password" name="password" minlength="8" autocomplete="new-password" required>
                        <?= error_tag("password") ?>
                    </div>
                    <div class="field">
                        <label for="password_confirmation">Confirmation du mot de passe</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
                        <?= error_tag("password_confirmation") ?>
                    </div>

                    <div class="step-nav">
                        <div class="step-nav-left">
                            <button type="button" class="btn btn-light" data-step-prev>Retour</button>
                        </div>
                        <div class="step-nav-right">
                            <a class="btn btn-light" href="/dashboard">Terminer plus tard</a>
                            <button type="submit" class="btn">Créer ce membre</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
