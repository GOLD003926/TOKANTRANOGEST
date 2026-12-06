<div class="error-page">
    <p class="error-code">Erreur 500</p>
    <h1>Erreur serveur</h1>
    <p>Une erreur inattendue est survenue. Veuillez réessayer plus tard.</p>

    <?php if (!empty($debug) && isset($exception) && $exception instanceof Throwable): ?>
        <details style="text-align:left; margin: 1rem 0; color: var(--text-muted);">
            <summary style="cursor:pointer; font-weight:600; color: var(--text);">Détails de l'erreur (mode debug)</summary>
            <p style="margin-top:0.75rem;"><?= h($exception->getMessage()) ?></p>
            <pre style="white-space:pre-wrap; font-size:0.82rem; background:#f7f9f8; padding:0.75rem; border-radius:6px; overflow:auto;"><?= h($exception->getTraceAsString()) ?></pre>
        </details>
    <?php endif; ?>

    <a class="btn" href="/">Retour à l'accueil</a>
</div>
