<?php if ($pagination["lastPage"] > 1): ?>
    <nav class="pagination" aria-label="Pagination">
        <div class="pagination-list">
            <?php if ($pagination["previousUrl"] !== null): ?>
                <a class="btn btn-light btn-sm" href="<?= h($pagination["previousUrl"]) ?>">Précédent</a>
            <?php endif; ?>
            <?php foreach ($pagination["pages"] as $page): ?>
                <a
                    class="btn btn-sm <?= $page === $pagination["currentPage"] ? "" : "btn-light" ?>"
                    href="<?= h($pagination["pageUrls"][$page]) ?>"
                    <?= $page === $pagination["currentPage"] ? 'aria-current="page"' : "" ?>
                ><?= $page ?></a>
            <?php endforeach; ?>
            <?php if ($pagination["nextUrl"] !== null): ?>
                <a class="btn btn-light btn-sm" href="<?= h($pagination["nextUrl"]) ?>">Suivant</a>
            <?php endif; ?>
        </div>
    </nav>
<?php endif; ?>
