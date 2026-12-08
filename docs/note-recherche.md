# Note de recherche — Tokantranogest

Cette note rassemble les sources utilisées pour les choix techniques du projet. Les liens renvoient vers la documentation officielle ou des références reconnues.

## 1. Micro-framework et routage

Le projet repose sur FlightPHP, un micro-framework PHP qui associe une route à une fonction ou à une méthode de contrôleur. FlightPHP fournit le routage, les vues et la gestion des requêtes sans imposer une architecture complète.

- FlightPHP — documentation officielle : <https://flightphp.com/learn>
- FlightPHP — guide de démarrage : <https://flightphp.com/learn/>

**Choix retenu :** FlightPHP plutôt qu'un framework complet, pour garder un code lisible et proche de PHP natif, tout en bénéficiant d'un routeur et d'une couche de vues.

## 2. Accès à la base de données et modèles

La couche base de données s'appuie sur Illuminate Database (le composant Eloquent utilisé par Laravel), installé via Composer.

- Illuminate Database sur Packagist : <https://packagist.org/packages/illuminate/database>
- Laravel — documentation Eloquent : <https://laravel.com/docs/11.x/eloquent>
- Laravel — suppression logique (`SoftDeletes`) : <https://laravel.com/docs/11.x/eloquent#soft-deleting>

**Choix retenu :** les modèles Eloquent simplifient les relations (foyer, membre, catégorie, enveloppe) et permettent une suppression logique sans réécrire les requêtes.

## 3. Base de données SQLite

SQLite stocke la base dans un fichier unique, ce qui simplifie l'installation et la sauvegarde pour un projet pédagogique.

- SQLite — documentation officielle : <https://www.sqlite.org/docs.html>
- SQLite — clés étrangères et actions `ON DELETE` : <https://www.sqlite.org/foreignkeys.html>

**Choix retenu :** SQLite pour ne pas dépendre d'un serveur MySQL. Les clés étrangères sont déclarées dans `database/schema.sql` avec des règles `ON DELETE CASCADE` ou `ON DELETE SET NULL` selon les cas.

## 4. Authentification et mots de passe

- PHP — `password_hash` : <https://www.php.net/manual/fr/function.password-hash.php>
- PHP — `password_verify` : <https://www.php.net/manual/fr/function.password-verify.php>
- OWASP — Password Storage Cheat Sheet : <https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html>

**Choix retenu :** hachage avec `PASSWORD_DEFAULT`, vérification avec `password_verify`, jamais de mot de passe stocké en clair. Le changement de mot de passe exige l'ancien mot de passe.

## 5. Sécurité des formulaires

- OWASP — Cross-Site Request Forgery Prevention Cheat Sheet : <https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html>
- OWASP — Input Validation Cheat Sheet : <https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html>

**Choix retenu :** jeton CSRF par session sur tous les formulaires POST, validation serveur systématique, listes blanches pour les colonnes de tri et les filtres, requêtes préparées via Eloquent.

## 6. Accessibilité et contraste

- WCAG 2.2 — critère 1.4.3 « Contraste (minimum) » : <https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html>
- MDN — `<input type="search">` : <https://developer.mozilla.org/fr/docs/Web/HTML/Element/input/search>
- MDN — événement `input` : <https://developer.mozilla.org/fr/docs/Web/API/HTMLElement/input_event>

**Choix retenu :** contraste du texte normal au moins égal à 4,5:1, tri indiqué par une flèche et `aria-sort`, recherche avec un délai de 450 ms pour éviter les requêtes à chaque frappe.

## 7. Graphique et périodes

- PHP — `DateTimeImmutable` : <https://www.php.net/manual/fr/class.datetimeimmutable.php>
- W3C — motif ARIA « Table » (`aria-sort`) : <https://www.w3.org/WAI/ARIA/apg/patterns/table/>

**Choix retenu :** graphique en barres CSS, sans bibliothèque externe, avec un tableau de valeurs accessible en complément et un état vide si aucune donnée n'est disponible sur la période.
