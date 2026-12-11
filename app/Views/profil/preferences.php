<div class="modal-page">
    <div class="modal-panel modal-sm">
        <div class="modal-header">
            <div>
                <p class="auth-kicker"><?= h(t("preferences.manage")) ?></p>
                <h1><?= h(t("preferences.title")) ?></h1>
                <p class="muted"><?= h(t("preferences.subtitle")) ?></p>
            </div>
            <a class="modal-close" href="/profil"><?= h(t("common.cancel")) ?></a>
        </div>
        <div class="modal-body">
            <form method="post" action="/profil/preferences" novalidate>
                <?= csrf_field() ?>

                <div class="field">
                    <label for="langue"><?= h(t("preferences.language")) ?></label>
                    <select id="langue" name="langue" required>
                        <option value="fr" <?= old("langue", $preference->langue) === "fr" ? "selected" : "" ?>><?= h(t("preferences.french")) ?></option>
                        <option value="en" <?= old("langue", $preference->langue) === "en" ? "selected" : "" ?>><?= h(t("preferences.english")) ?></option>
                    </select>
                    <?= error_tag("langue") ?>
                    <small class="muted"><?= h(t("preferences.language_help")) ?></small>
                </div>

                <div class="field">
                    <label for="notifications"><?= h(t("preferences.notifications")) ?></label>
                    <label class="check-line" for="notifications">
                        <input type="checkbox" id="notifications" name="notifications" value="1" <?= old("notifications", $preference->notifications ? "1" : "0") === "1" ? "checked" : "" ?>>
                        <span><?= h(t("preferences.notifications_help")) ?></span>
                    </label>
                    <small class="muted"><?= h($preference->notifications ? t("preferences.enabled") : t("preferences.disabled")) ?></small>
                </div>

                <div class="modal-footer-actions">
                    <a class="btn btn-light" href="/profil"><?= h(t("common.cancel")) ?></a>
                    <button type="submit" class="btn" data-loading-label="<?= h(t("common.save")) ?>..."><?= h(t("common.save")) ?></button>
                </div>
            </form>
        </div>
    </div>
</div>
