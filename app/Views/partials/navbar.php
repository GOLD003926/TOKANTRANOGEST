<?php

use App\Services\MenuService;

$user = $user ?? current_user();
$menu = $user === null ? [] : MenuService::forRole((string) $user["role"]);
$currentPath = parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH);
$currentPath = is_string($currentPath) ? (rtrim($currentPath, "/") ?: "/") : "/";
$activeMenuId = null;
$activePathLength = -1;

foreach ($menu as $item) {
    foreach (array_merge([$item], $item["enfants"]) as $candidate) {
        $candidatePath = parse_url($candidate["url"], PHP_URL_PATH);
        if (!is_string($candidatePath) || $candidatePath === "") {
            continue;
        }

        $candidatePath = rtrim($candidatePath, "/") ?: "/";
        $isCurrentPath = $currentPath === $candidatePath
            || str_starts_with($currentPath, $candidatePath === "/" ? "/" : $candidatePath . "/");

        if ($isCurrentPath && strlen($candidatePath) > $activePathLength) {
            $activeMenuId = $candidate["id"];
            $activePathLength = strlen($candidatePath);
        }
    }
}

$renderIcon = static function (?string $name): string {
    $icons = [
        "home" => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5.5 9.8V21h13V9.8"/><path d="M9.5 21v-6h5v6"/></svg>',
        "house" => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5.5 9.8V21h13V9.8"/><path d="M9.5 21v-6h5v6"/></svg>',
        "users" => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1"/><circle cx="9" cy="7" r="3.2"/><path d="M22 21v-1a4 4 0 0 0-3-3.87"/><path d="M16 3.13a3.2 3.2 0 0 1 0 6.2"/></svg>',
        "wallet" => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7.5A2.5 2.5 0 0 1 5.5 5h13A1.5 1.5 0 0 1 20 6.5V18a2 2 0 0 1-2 2H5.5A2.5 2.5 0 0 1 3 17.5z"/><path d="M3 7.5A2.5 2.5 0 0 0 5.5 10H20"/><circle cx="16.2" cy="14.2" r="0.8" fill="currentColor" stroke="none"/></svg>',
        "cart" => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="20" r="1.5"/><circle cx="17" cy="20" r="1.5"/><path d="M3 4h2l2.1 10.2a1 1 0 0 0 1 .8h8.9a1 1 0 0 0 1-.7L20 7H7"/></svg>',
        "coins" => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="9" r="4.5"/><path d="M14.5 7.2A4.5 4.5 0 1 1 10.2 15"/><path d="M9 7v4l2.2 1.2"/></svg>',
        "heart" => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20.5 4.9 14A4.8 4.8 0 0 1 12 7.8 4.8 4.8 0 0 1 19.1 14z"/></svg>',
        "building" => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 21h16"/><path d="M6 21V7l6-4 6 4v14"/><path d="M9 10h1m4 0h1M9 14h1m4 0h1M10 21v-3h4v3"/></svg>',
        "user" => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="8" r="4"/></svg>',
        "folder" => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7.5A1.5 1.5 0 0 1 4.5 6H9l2 2h8.5A1.5 1.5 0 0 1 21 9.5v8a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 17.5z"/></svg>',
        "list" => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13"/><circle cx="4" cy="6" r="1" fill="currentColor" stroke="none"/><circle cx="4" cy="12" r="1" fill="currentColor" stroke="none"/><circle cx="4" cy="18" r="1" fill="currentColor" stroke="none"/></svg>',
        "journal" => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4.5A1.5 1.5 0 0 1 6.5 3H18v18H6.5A1.5 1.5 0 0 1 5 19.5z"/><path d="M8.5 7.5h6M8.5 11h6M8.5 14.5h4"/></svg>',
        "tag" => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7.5V12l8.9 8.9a1.5 1.5 0 0 0 2.1 0l6.9-6.9a1.5 1.5 0 0 0 0-2.1L12 3H7.5A4.5 4.5 0 0 0 3 7.5z"/><circle cx="8.5" cy="8.5" r="1" fill="currentColor" stroke="none"/></svg>',
        "download" => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12"/><path d="m7 11 5 5 5-5"/><path d="M5 19h14"/></svg>',
    ];
    $key = is_string($name) ? trim($name) : "";
    $svg = $icons[$key] ?? '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="2" fill="currentColor" stroke="none"/></svg>';

    return '<span class="dock-icon">' . $svg . '</span>';
};
?>
<?php if ($menu !== []): ?>
<nav class="app-dock" aria-label="<?= h(t("common.main_navigation")) ?>">
    <div class="dock-inner">
        <?php foreach ($menu as $item): ?>
            <?php if ($item["enfants"] !== []): ?>
                <?php
                $groupeActif = false;
                foreach ($item["enfants"] as $enfant) {
                    if ($enfant["id"] === $activeMenuId) {
                        $groupeActif = true;
                        break;
                    }
                }
                ?>
                <div class="dock-group<?= $groupeActif ? " is-active" : "" ?>">
                    <button
                        type="button"
                        class="dock-item dock-group-toggle<?= $groupeActif ? " is-active" : "" ?>"
                        aria-expanded="false"
                        aria-haspopup="true"
                        data-dock-toggle
                    >
                        <?= $renderIcon($item["icone"] ?? null) ?>
                        <span class="dock-label"><?= h($item["libelle"]) ?></span>
                        <span class="dock-caret" aria-hidden="true"></span>
                    </button>
                    <div class="dock-popover" role="menu">
                        <p class="dock-popover-title"><?= h($item["libelle"]) ?></p>
                        <?php foreach ($item["enfants"] as $enfant): ?>
                            <?php $actif = $enfant["id"] === $activeMenuId; ?>
                            <a
                                class="dock-popover-link<?= $actif ? " is-active" : "" ?>"
                                href="<?= h($enfant["url"]) ?>"
                                role="menuitem"
                                <?= $actif ? 'aria-current="page"' : "" ?>
                            >
                                <?= $renderIcon($enfant["icone"] ?? null) ?>
                                <span><?= h($enfant["libelle"]) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <?php $actif = $item["id"] === $activeMenuId; ?>
                <a
                    class="dock-item<?= $actif ? " is-active" : "" ?>"
                    href="<?= h($item["url"]) ?>"
                    <?= $actif ? 'aria-current="page"' : "" ?>
                    title="<?= h($item["libelle"]) ?>"
                >
                    <?= $renderIcon($item["icone"] ?? null) ?>
                    <span class="dock-label"><?= h($item["libelle"]) ?></span>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</nav>
<?php endif; ?>
