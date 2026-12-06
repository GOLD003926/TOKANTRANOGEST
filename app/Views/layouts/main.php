<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title ?? "Tokantranogest") ?> - Tokantranogest</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <?php require BASE_PATH . "/app/Views/partials/navbar.php"; ?>
    <main class="container">
        <?php require BASE_PATH . "/app/Views/partials/flash.php"; ?>
        <?= $content ?>
    </main>
    <script src="/js/app.js"></script>
</body>
</html>
