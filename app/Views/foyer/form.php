<div class="modal-page">
    <div class="modal-panel">
        <div class="modal-header">
            <div>
                <p class="auth-kicker">Foyer</p>
                <h1>Modifier le foyer</h1>
                <p class="muted">Mettez à jour les informations de votre foyer.</p>
            </div>
            <a class="modal-close" href="/foyer">Fermer</a>
        </div>
        <div class="modal-body">
            <form method="post" action="/foyer" novalidate>
                <?= csrf_field() ?>

                <div class="field">
                    <label for="nom">Nom du foyer</label>
                    <input type="text" id="nom" name="nom" value="<?= h(old("nom", $foyer->nom)) ?>" maxlength="100" required>
                    <?= error_tag("nom") ?>
                </div>

                <div class="row">
                    <div class="field">
                        <label for="devise">Devise</label>
                        <select id="devise" name="devise" required>
                            <?php foreach (["Ar" => "Ariary (Ar)", "EUR" => "Euro (EUR)", "USD" => "Dollar (USD)"] as $code => $label): ?>
                                <option value="<?= h($code) ?>" <?= old("devise", $foyer->devise) === $code ? "selected" : "" ?>><?= h($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= error_tag("devise") ?>
                    </div>
                    <div class="field">
                        <label for="nb_adultes">Nombre d'adultes</label>
                        <input type="number" id="nb_adultes" name="nb_adultes" min="1" max="10" value="<?= h(old("nb_adultes", (string) $foyer->nb_adultes)) ?>" required>
                        <?= error_tag("nb_adultes") ?>
                    </div>
                    <div class="field">
                        <label for="nb_enfants">Nombre d'enfants</label>
                        <input type="number" id="nb_enfants" name="nb_enfants" min="0" max="15" value="<?= h(old("nb_enfants", (string) $foyer->nb_enfants)) ?>" required>
                        <?= error_tag("nb_enfants") ?>
                    </div>
                </div>

                <div class="modal-footer-actions">
                    <a class="btn btn-light" href="/foyer">Annuler</a>
                    <button type="submit" class="btn">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>
