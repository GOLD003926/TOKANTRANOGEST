<h1>Import et export CSV</h1>

<div class="card">
    <p>Le fichier doit contenir les colonnes suivantes, dans cet ordre :</p>
    <p><code>date;type;montant;description;enveloppe;categorie</code></p>
    <p>Les dates utilisent le format AAAA-MM-JJ. Les noms d'enveloppe et de catégorie doivent correspondre à ceux de votre foyer.</p>
    <p>
        <a class="btn btn-light" href="/transactions/import/exemple">Télécharger un exemple CSV</a>
    </p>
</div>

<form method="post" action="/transactions/import" enctype="multipart/form-data" class="card">
    <?= csrf_field() ?>
    <div class="field">
        <label for="fichier">Fichier CSV (2 Mo maximum)</label>
        <input type="file" id="fichier" name="fichier" accept=".csv,text/csv" required>
    </div>
    <button type="submit" class="btn">Vérifier et importer</button>
</form>

<p><a href="/transactions">Retour aux transactions</a></p>