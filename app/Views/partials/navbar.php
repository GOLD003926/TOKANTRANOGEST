<?php

use App\Services\MenuService;

$user = current_user();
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
?>
<header class="navbar">
    <a class="brand" href="/dashboard">Tokantranogest</a>

    <nav class="navbar-menu" aria-label="Navigation principale">
        <ul class="nav-list">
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
                    <li>
                        <details class="nav-group" <?= $groupeActif ? "open" : "" ?>>
                            <summary class="nav-link<?= $groupeActif ? " is-active" : "" ?>">
                                <?= h($item["libelle"]) ?>
                            </summary>
                            <ul class="nav-submenu">
                                <?php foreach ($item["enfants"] as $enfant): ?>
                                    <?php $actif = $enfant["id"] === $activeMenuId; ?>
                                    <li>
                                        <a
                                            class="nav-link<?= $actif ? " is-active" : "" ?>"
                                            href="<?= h($enfant["url"]) ?>"
                                            <?= $actif ? 'aria-current="page"' : "" ?>
                                        ><?= h($enfant["libelle"]) ?></a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </details>
                    </li>
                <?php else: ?>
                    <?php $actif = $item["id"] === $activeMenuId; ?>
                    <li>
                        <a
                            class="nav-link<?= $actif ? " is-active" : "" ?>"
                            href="<?= h($item["url"]) ?>"
                            <?= $actif ? 'aria-current="page"' : "" ?>
                        ><?= h($item["libelle"]) ?></a>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ul>
    </nav>

    <div class="navbar-user">
        <?php if ($user !== null): ?>
            <span><?= h($user["nom"]) ?> <small>(<?= h($user["role_libelle"]) ?>)</small></span>
            <form method="post" action="/logout">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-light">Déconnexion</button>
            </form>
        <?php endif; ?>
    </div>
</header>
