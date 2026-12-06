<h1><?= h($title) ?></h1>

<form method="post" action="<?= h($action) ?>" novalidate>
    <?= csrf_field() ?>

    <?php if (!$edition): ?>
        <div class="field">
            <label for="role">Rôle</label>
            <select id="role" name="role" required>
                <?php foreach ($roles as $role): ?>
                    <option value="<?= h($role) ?>" <?= old("role", $roles[0] ?? "") === $role ? "selected" : "" ?>>
                        <?= h($roleLabels[$role]) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?= error_tag("role") ?>
        </div>
    <?php else: ?>
        <p>Rôle : <?= h($roleLabels[$membre->user->role->code] ?? $membre->user->role->libelle) ?></p>
    <?php endif; ?>

    <div class="field">
        <label for="nom">Nom</label>
        <input
            type="text"
            id="nom"
            name="nom"
            value="<?= h(old("nom", $membre?->user->nom ?? "")) ?>"
            maxlength="100"
            required
        >
        <?= error_tag("nom") ?>
    </div>

    <div class="field">
        <label for="email">Adresse email</label>
        <input
            type="email"
            id="email"
            name="email"
            value="<?= h(old("email", $membre?->user->email ?? "")) ?>"
            maxlength="150"
            required
        >
        <?= error_tag("email") ?>
    </div>

    <div class="field">
        <label for="date_naissance">Date de naissance (facultative)</label>
        <input
            type="date"
            id="date_naissance"
            name="date_naissance"
            value="<?= h(old("date_naissance", $membre?->date_naissance ?? "")) ?>"
        >
        <?= error_tag("date_naissance") ?>
    </div>

    <div class="field">
        <label for="password">
            <?= $edition ? "Nouveau mot de passe (laisser vide pour le conserver)" : "Mot de passe (8 caractères minimum)" ?>
        </label>
        <input
            type="password"
            id="password"
            name="password"
            <?= $edition ? "" : "required minlength=\"8\"" ?>
        >
        <?= error_tag("password") ?>
    </div>

    <div class="field">
        <label for="password_confirmation">Confirmation du mot de passe</label>
        <input type="password" id="password_confirmation" name="password_confirmation" <?= $edition ? "" : "required" ?>>
        <?= error_tag("password_confirmation") ?>
    </div>

    <button type="submit" class="btn">Enregistrer</button>
    <a class="btn btn-light" href="/membres">Annuler</a>
</form>
