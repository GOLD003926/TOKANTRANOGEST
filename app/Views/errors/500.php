<h1>Erreur serveur</h1>
<p>Une erreur inattendue est survenue. Veuillez réessayer plus tard.</p>

<?php if ($debug && $exception instanceof Throwable): ?>
    <details>
        <summary>Détails de l'erreur (mode debug)</summary>
        <p><?= h($exception->getMessage()) ?></p>
        <pre><?= h($exception->getTraceAsString()) ?></pre>
    </details>
<?php endif; ?>

<a class="btn" href="/">Retour à l'accueil</a>
