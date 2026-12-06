<?php if ($pagination["lastPage"] > 1): ?>
    <nav aria-label="Pagination">
        <p>
            <?php if ($pagination["previousUrl"] !== null): ?>
                <a class="btn btn-light" href="<?= h($pagination["previousUrl"]) ?>">Précédent</a>
            <?php endif; ?>
            <?php foreach ($pagination["pages"] as $page): ?>
                <a
                    class="btn <?= $page === $pagination["currentPage"] ? "" : "btn-light" ?>"
                    href="<?= h($pagination["pageUrls"][$page]) ?>"
                    <?= $page === $pagination["currentPage"] ? 'aria-current="page"' : "" ?>
                ><?= $page ?></a>
            <?php endforeach; ?>
            <?php if ($pagination["nextUrl"] !== null): ?>
                <a class="btn btn-light" href="<?= h($pagination["nextUrl"]) ?>">Suivant</a>
            <?php endif; ?>
        </p>
    </nav>
<?php endif; ?>
