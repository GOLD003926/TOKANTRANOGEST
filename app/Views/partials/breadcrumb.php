<?php
$items = $breadcrumb ?? [];
if (!is_array($items) || $items === []) {
    return;
}
?>
<nav class="breadcrumb" aria-label="Fil d'Ariane">
    <ol class="breadcrumb-list">
        <?php foreach ($items as $index => $item): ?>
            <?php $isLast = $index === array_key_last($items); ?>
            <li class="breadcrumb-item<?= $isLast ? ' is-current' : '' ?>">
                <?php if (!$isLast && !empty($item['url'])): ?>
                    <a href="<?= h((string) $item['url']) ?>"><?= h((string) ($item['label'] ?? '')) ?></a>
                <?php else: ?>
                    <span aria-current="<?= $isLast ? 'page' : 'false' ?>"><?= h((string) ($item['label'] ?? '')) ?></span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
