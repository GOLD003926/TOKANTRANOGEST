<div class="page-screen">
    <div class="page-header">
        <div>
            <p class="auth-kicker">Transactions</p>
            <h1>Import / Export</h1>
            <p class="muted">Exportez vos transactions ou importez un fichier CSV.</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-light" href="/transactions">Retour aux transactions</a>
        </div>
    </div>

    <div class="import-grid">
        <section class="card import-card">
            <div class="card-title-row">
                <div>
                    <p class="metric-label" style="margin-bottom:0.25rem;">Export</p>
                    <h2>Exporter les transactions</h2>
                </div>
            </div>
            <p>Téléchargez les transactions du foyer au format CSV (compatible Excel). Les filtres appliqués sur la liste des transactions peuvent aussi être exportés depuis cette page.</p>
            <div class="import-format">
                <p class="muted" style="margin:0 0 0.35rem; font-size:0.8rem; font-weight:600;">Colonnes exportées</p>
                <code>date;type;montant;description;enveloppe;categorie</code>
            </div>
            <div style="margin-top:auto; padding-top:0.75rem; display:flex; gap:0.6rem; flex-wrap:wrap;">
                <a class="btn" href="/transactions/export">Exporter tout (CSV)</a>
                <a class="btn btn-light" href="/transactions">Exporter avec filtres</a>
            </div>
        </section>

        <section class="card import-card">
            <div class="card-title-row">
                <div>
                    <p class="metric-label" style="margin-bottom:0.25rem;">Import</p>
                    <h2>Importer un fichier CSV</h2>
                </div>
                <a class="btn btn-light btn-sm" href="/transactions/import/exemple">Exemple CSV</a>
            </div>
            <p>Ajoutez plusieurs transactions en une seule fois. Le fichier est vérifié avant import : en cas d'erreur, rien n'est importé.</p>
            <div class="import-format">
                <p class="muted" style="margin:0 0 0.35rem; font-size:0.8rem; font-weight:600;">Format attendu</p>
                <code>date;type;montant;description;enveloppe;categorie</code>
                <p class="muted" style="margin:0.45rem 0 0; font-size:0.8rem;">Date AAAA-MM-JJ · type <code>entree</code>/<code>sortie</code> · enveloppe et catégorie existantes.</p>
            </div>

            <form method="post" action="/transactions/import" enctype="multipart/form-data" novalidate style="margin-top:auto;">
                <?= csrf_field() ?>
                <div class="field" style="margin-bottom:0.75rem;">
                    <label for="fichier">Fichier CSV (2 Mo max)</label>
                    <input class="file-input" type="file" id="fichier" name="fichier" accept=".csv,text/csv" required>
                    <?= error_tag("fichier") ?>
                </div>
                <div class="modal-footer-actions" style="margin-top:0.75rem; padding-top:0.75rem;">
                    <a class="btn btn-light" href="/transactions">Annuler</a>
                    <button type="submit" class="btn">Vérifier et importer</button>
                </div>
            </form>
        </section>
    </div>
</div>
