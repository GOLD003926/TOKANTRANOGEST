<?php
$user = current_user();
$initials = "?";
if (is_array($user) && isset($user["nom"])) {
    $parts = preg_split('/\s+/u', trim((string) $user["nom"])) ?: [];
    $first = $parts[0] ?? "";
    $last = $parts[count($parts) - 1] ?? "";
    $initials = strtoupper(substr($first, 0, 1) . (count($parts) > 1 ? substr($last, 0, 1) : ""));
    if ($initials === "") {
        $initials = "U";
    }
}
?>
<!DOCTYPE html>
<html lang="<?= h(current_langue()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title ?? "Tokantranogest") ?> - Tokantranogest</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/css/style.css">
</head>
<body class="app-body">
    <div
        id="offline-banner"
        class="offline-banner"
        role="status"
        aria-live="polite"
        hidden
        data-message-offline="<?= h(t("offline.banner")) ?>"
        data-message-failed="<?= h(t("offline.failed")) ?>"
        data-message-online="<?= h(t("offline.back_online")) ?>"
        data-message-sending="<?= h(t("offline.sending")) ?>"
    >
        <span id="offline-message"><?= h(t("offline.banner")) ?></span>
        <button type="button" class="btn btn-light btn-sm" id="offline-retry" hidden><?= h(t("offline.retry")) ?></button>
    </div>
    <div class="app-shell">
        <a class="brand-home" href="/dashboard" aria-label="<?= h(t("app.home")) ?>">
            <img src="/images/logo-maison-numerique.svg" alt="" class="brand-home-logo" width="38" height="38">
            <span class="brand-home-name"><?= h(t("app.name")) ?></span>
        </a>

        <?php if ($user !== null): ?>
            <div class="user-chip" id="user-chip">
                <button type="button" class="user-chip-toggle" id="user-chip-toggle" aria-expanded="false" aria-controls="user-chip-panel">
                    <span class="user-avatar" aria-hidden="true"><?= h($initials) ?></span>
                    <span class="user-chip-label"><?= h($user["nom"]) ?></span>
                </button>
                <div class="user-chip-panel" id="user-chip-panel">
                    <p class="user-chip-name"><?= h($user["nom"]) ?></p>
                    <p class="user-chip-role"><?= h($user["role_libelle"]) ?></p>
                    <a class="btn btn-light btn-sm btn-block" href="/profil" style="margin-bottom:0.5rem; text-align:center;"><?= h(t("common.profile")) ?></a>
                    <form method="post" action="/logout" class="logout-form">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-light btn-sm btn-block"><?= h(t("common.logout")) ?></button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <main id="contenu" class="page-content">
            <div class="content-container">
                <?php require BASE_PATH . "/app/Views/partials/flash.php"; ?>
                <?php
                $breadcrumb = breadcrumb_items();
                if ($breadcrumb !== []) {
                    require BASE_PATH . "/app/Views/partials/breadcrumb.php";
                }
                ?>
                <?= $content ?>
            </div>
        </main>

        <?php require BASE_PATH . "/app/Views/partials/navbar.php"; ?>
    </div>
    <script src="/js/app.js"></script>
</body>
</html>
