<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title ?? "Tokantranogest") ?> - Tokantranogest</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/css/style.css">
</head>
<body class="auth-page">
    <div class="auth-shell">
        <aside class="auth-panel" aria-label="Présentation">
            <div>
                <a class="auth-panel-brand" href="/login">
                    <img src="/images/logo-maison-numerique.svg" alt="" class="brand-home-logo" width="44" height="44" style="border-radius:12px;">
                    <span class="brand-name">Tokantranogest</span>
                </a>
            </div>

            <div class="auth-panel-body">
                <p class="auth-kicker" style="color: rgba(255,255,255,0.75);">Gestion de foyer</p>
                <h1>Pilotez le budget familial en toute clarté.</h1>
                <p>Suivez les dépenses, organisez les enveloppes, gérez l'argent de poche et coordonnez la vie du foyer dans un espace simple et sécurisé.</p>
                <ul class="auth-panel-features">
                    <li><span class="feature-dot" aria-hidden="true"></span><span>Budget, enveloppes et transactions au même endroit.</span></li>
                    <li><span class="feature-dot" aria-hidden="true"></span><span>Accès adapté à chaque membre de la famille.</span></li>
                    <li><span class="feature-dot" aria-hidden="true"></span><span>Suivi des demandes, goûts alimentaires et courses.</span></li>
                </ul>
            </div>

            <p class="auth-panel-footer">Application de gestion de foyer — claire, familiale, sécurisée.</p>
        </aside>

        <main class="auth-card">
            <?php require BASE_PATH . "/app/Views/partials/flash.php"; ?>
            <?= $content ?>
        </main>
    </div>
</body>
</html>
