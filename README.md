# Tokantranogest

Tokantranogest est une application web de gestion de foyer. Les parents suivent les revenus, les dépenses et les enveloppes budgétaires (santé, vacances, courses, etc.), tandis que les enfants et les ados disposent d'un espace adapté à leur âge : argent de poche, demandes d'argent et goûts alimentaires.

Le projet met l'accent sur la gestion multi-rôle : chaque membre du foyer voit un menu différent, accède à des pages différentes et ne peut effectuer que certaines actions.

---

## Objectifs du projet

- Proposer une application simple et fonctionnelle pour piloter le budget d'un foyer
- Mettre en pratique l'authentification, les sessions et la gestion des autorisations
- Gérer les rôles, les menus et les accès de façon dynamique, à partir de la base de données
- Manipuler des listes avec filtres, import et export de données

---

## Stack technique

| Élément                     | Technologie                        |
| --------------------------- | ---------------------------------- |
| Langage                     | PHP 8.3+                           |
| Framework                   | FlightPHP                          |
| Base de données             | SQLite3 (via Illuminate Database)  |
| Gestionnaire de dépendances | Composer                           |
| Front                       | HTML / CSS / JavaScript (vues PHP) |
| Versionnement               | Git / GitHub                       |

---

## Rôles

| Rôle             | Description                                                                                |
| ---------------- | ------------------------------------------------------------------------------------------ |
| Admin plateforme | Gère les foyers et les comptes à l'échelle de la plateforme                                |
| Parent principal | Crée et configure le foyer, gère les membres et tout l'argent                              |
| Co-parent        | Gère les finances et consulte le foyer et ses membres, sans pouvoir modifier leur configuration |
| Ado              | Consulte son argent de poche, saisit ses dépenses personnelles, fait des demandes d'argent |
| Enfant           | Accès simplifié : sa tirelire, ses goûts alimentaires, ses demandes                        |

---

## Fonctionnalités

### Authentification et sessions

- Connexion et déconnexion
- Mots de passe hachés (`password_hash` / `password_verify`)
- Gestion de session sécurisée : expiration et régénération de l'identifiant à la connexion
- Redirection automatique vers la page de connexion si l'utilisateur n'est pas authentifié

### Création du foyer

- Configuration de la taille du foyer (nombre d'adultes et d'enfants) à l'inscription du parent principal
- Création guidée des comptes des membres selon cette configuration
- Choix de la devise et du nom du foyer

### Gestion financière (parents)

- Enregistrement des revenus, par semaine ou par mois
- Enregistrement des dépenses, avec catégories
- Enveloppes budgétaires (ex. maladie, vacances, courses) avec budget prévu et solde restant
- Mouvements d'argent (entrées et sorties) rattachés à une enveloppe
- Liste des dépenses par semaine
- Liste de courses alimentaires et leur coût

### Espace enfants et ados

- Consultation du solde d'argent de poche et de l'historique
- Demande d'argent avec motif, validée ou refusée par un parent (statuts : en attente, accepté, refusé)
- Saisie des goûts alimentaires (aimé, pas aimé, allergies), consultables par les parents lors de la préparation des courses
- Dépenses personnelles pour les ados, débitées de leur solde

### Listes, filtres, import et export

- Listes paginées pour les transactions, enveloppes, demandes et membres
- Filtres : période, type (entrée ou sortie), enveloppe, catégorie, membre, statut
- Tri par colonne côté serveur (date, montant, type, description, catégorie, enveloppe), avec indicateur de sens et conservation du tri dans la pagination et l'export
- Recherche textuelle avec un court délai de déclenchement (debounce) pour éviter les requêtes à chaque frappe
- Export des listes au format CSV
- Import de transactions depuis un fichier CSV, avec validation des lignes

### Tableau de bord

- Indicateurs du foyer sur une période choisie : mois courant, mois précédent, 30 derniers jours ou plage personnalisée
- Période conservée dans l'URL et validée côté serveur
- Graphique en barres des entrées et sorties, avec tableau de valeurs accessible et état vide
- Alertes de solde bas et de demandes en retard, avec un texte, une icône et un lien vers la liste filtrée

### Corbeille et restauration

- Suppression logique des transactions, restauration et suppression définitive depuis `/admin/corbeille`
- Recherche et filtre « supprimé depuis » dans la corbeille
- Actions de restauration et de suppression définitive écrites dans le journal

### Préférences, notifications et connexion

- Écran de préférences par compte : langue de l'interface (français ou anglais) et activation des notifications
- Préférences enregistrées en base et rechargées à chaque connexion
- Notifications simulées vers les parents à la création d'une demande et vers le membre lors de la décision
- Bandeau hors ligne, conservation des saisies, bouton « Réessayer » et jeton anti-doublon sur les créations critiques

### Profil et sécurité

- Page de profil en lecture seule, modification du nom et de l'email, changement de mot de passe avec vérification de l'ancien
- Aucun champ de rôle ou de permission n'est accepté depuis le formulaire de profil
- Protection contre le double envoi des formulaires et retour visuel pendant la soumission

### Gestion des formulaires

- Validation côté serveur de tous les champs
- Affichage des erreurs et conservation des valeurs saisies
- Protection CSRF sur les formulaires
- Messages de confirmation (flash messages)
- Jeton de soumission à usage unique sur les créations critiques, pour éviter les doublons après une réponse perdue
- Fil d'Ariane sur les écrans de détail et de formulaire

### Gestion des rôles, des accès et des menus

- Menu de navigation construit dynamiquement depuis la base de données, selon le rôle
- Contrôle d'accès aux pages (routes protégées par rôle)
- Contrôle d'accès aux actions (créer, modifier, supprimer, valider)
- Page 403 en cas d'accès refusé
- Journal des actions sensibles et historique des statuts de demandes d'argent

---

## Fonctionnement des autorisations

L'accès est contrôlé à trois niveaux, tous pilotés par la base de données.

### 1. Le menu en base de données

Le menu n'est pas écrit en dur dans les vues. Il est stocké dans deux tables :

- `menu` : contient chaque entrée de menu (libellé, URL, icône, ordre d'affichage, menu parent éventuel pour les sous-menus)
- `menu_role` : table d'association qui indique quels rôles ont accès à quelle entrée de menu

Lors de l'affichage d'une page, l'application procède ainsi :

1. lecture du rôle de l'utilisateur connecté depuis la session
2. récupération en base des entrées de menu associées à ce rôle, triées par ordre
3. génération de la barre de navigation à partir de ce résultat

Ajouter une page ou modifier les accès d'un rôle revient donc à modifier des données, sans toucher aux vues.

### 2. Protection des pages (routes)

Chaque route est protégée par un middleware qui vérifie :

- que l'utilisateur est connecté
- que son rôle figure parmi les rôles autorisés pour cette route

Si l'utilisateur n'est pas connecté, il est redirigé vers la page de connexion. Si son rôle est insuffisant, il reçoit une erreur 403. Cela empêche d'accéder à une page en saisissant directement son URL, même si elle n'apparaît pas dans son menu.

### 3. Protection des actions

Au sein d'une même page, toutes les actions ne sont pas ouvertes à tous les rôles. Une table `permissions` associe chaque rôle aux actions autorisées sur une ressource (par exemple, le co-parent peut créer et modifier une transaction, mais pas la supprimer).

La vérification est faite à deux endroits :

- dans les vues, où les boutons non autorisés ne sont pas affichés
- dans les contrôleurs, où l'action est refusée côté serveur même si la requête est forgée à la main

### Matrice des droits

| Fonctionnalité                           | Admin | Parent principal | Co-parent | Ado | Enfant |
| ---------------------------------------- | :---: | :--------------: | :-------: | :-: | :----: |
| Gérer les foyers et comptes              |  Oui  |       Non        |    Non    | Non |  Non   |
| Consulter le journal des actions         |  Oui  |       Non        |    Non    | Non |  Non   |
| Consulter le foyer et les membres        |  Non  |       Oui        |    Oui    | Non |  Non   |
| Configurer le foyer et gérer les membres |  Non  |       Oui        |    Non    | Non |  Non   |
| Revenus, dépenses, enveloppes            |  Non  |       Oui        |    Oui    | Non |  Non   |
| Dépenses personnelles                    |  Non  |       Non        |    Non    | Oui |  Non   |
| Valider ou refuser une demande d'argent  |  Non  |       Oui        |    Oui    | Non |  Non   |
| Import / export CSV                      |  Non  |       Oui        |    Oui    | Non |  Non   |
| Consulter son solde et ses opérations    |  Non  |       Non        |    Non    | Oui |  Oui   |
| Faire une demande d'argent               |  Non  |       Non        |    Non    | Oui |  Oui   |
| Liste de courses                         |  Non  |       Oui        |    Oui    | Non |  Non   |
| Gérer ses goûts alimentaires             |  Non  |       Oui        |    Oui    | Oui |  Oui   |
| Gérer ses préférences personnelles       |  Oui  |       Oui        |    Oui    | Oui |  Oui   |

Cette matrice pourra être ajustée au cours du développement.

---

## Base de données (aperçu)

Tables principales prévues :

`users`, `roles`, `foyers`, `membres`, `menu`, `menu_role`, `permissions`, `enveloppes`, `transactions`, `categories`, `demandes_argent`, `demande_statut_historique`, `gouts`, `liste_courses`, `audit_logs`, `password_reset_tokens`, `email_verification_tokens`, `user_preferences`

La base SQLite est un simple fichier, ce qui facilite l'installation et le déploiement.

Les transactions utilisent une suppression logique : une transaction supprimée reste en base avec une date `deleted_at`, n'apparaît plus dans les listes, les exports et les soldes, et peut être restaurée ou supprimée définitivement depuis la corbeille réservée aux administrateurs. Les autres entités conservent leur règle de suppression actuelle (blocage, cascade ou désactivation des comptes avec historique).

### Règle de la corbeille

La corbeille ne concerne que les transactions, seules entités du projet à posséder `deleted_at`. Restaurer une transaction efface uniquement sa date et ses métadonnées de suppression : aucune donnée liée n'est recréée. Si une catégorie a été supprimée entre-temps, la clé étrangère `ON DELETE SET NULL` laisse simplement la transaction sans catégorie. Une enveloppe reste non supprimable tant qu'elle possède des transactions, y compris supprimées logiquement.

Aucune purge automatique n'est prévue. La corbeille reste disponible jusqu'à une décision explicite de l'administrateur, car une suppression automatique détruirait une donnée encore utile à une restauration ou à une vérification. Le journal garde la trace des suppressions.

---

## Installation

Prérequis : PHP 8.3 avec PDO SQLite et Mbstring, et Composer.

Depuis la racine du dépôt :

```bash
composer install
php database/migrate.php --fresh
php database/demo.php
php -S localhost:8000 -t public
```

`--fresh` recrée la base et supprime toutes les données locales. La commande de démonstration est facultative; elle crée un foyer complet avec un parent principal, un co-parent, un ado et un enfant, ainsi que des données financières et alimentaires. Le mot de passe commun des quatre comptes de démonstration est `demo1234`; leurs adresses email sont affichées par le script. Le compte admin plateforme est créé par la migration : `admin@tokantranogest.local` / `admin123` (à modifier avant tout déploiement). Le mot de passe admin peut être choisi à la création avec la variable d'environnement `ADMIN_PASSWORD` : `ADMIN_PASSWORD='mot-de-passe-solide' php database/migrate.php --fresh`.

La base se trouve dans `database/database.sqlite` et est régénérable; elle n'est pas versionnée.

### Réinitialisation du mot de passe

La demande est accessible depuis le lien « Mot de passe oublié ? » sur la page de connexion. En développement, l'envoi d'e-mail est simulé : le lien complet de réinitialisation est ajouté à `storage/mail/outbox.log`, hors du répertoire public et ignoré par Git. Ouvrir ce lien dans le navigateur pendant que le serveur local tourne. L'adresse locale par défaut est `http://localhost:8000`; si le serveur écoute ailleurs, définir `APP_URL` avant de le lancer. Le jeton expire après une heure, est stocké haché et ne peut servir qu'une fois; au plus trois liens sont émis par compte sur une heure. Le jeton est placé dans le fragment du lien afin qu'il ne soit pas envoyé au serveur dans l'URL. Cette boîte locale est réservée aux tests et ne doit pas servir en production.

Pour une base existante, appliquer l'ajout de table sans perdre ses données avec `php database/migrate-password-reset.php`. Une nouvelle base créée avec `php database/migrate.php --fresh` inclut déjà cette table; attention, `--fresh` efface toutes les données locales.

### Vérification de l'adresse e-mail

Un compte créé par l'inscription ou par un parent reçoit un lien de vérification (même boîte simulée `storage/mail/outbox.log`, valable 24 heures, empreinte SHA-256 stockée, renvoi limité à trois fois par heure). Tant que l'adresse n'est pas confirmée, seuls la page `/verifier-email`, le profil et la déconnexion restent accessibles; le reste du foyer est bloqué. Le lien ouvre `/verification-email`, qui poste le jeton placé dans le fragment.

Le changement d'adresse (profil personnel ou fiche membre) ne remplace pas l'adresse actuelle : la nouvelle est conservée dans `pending_email` et reçoit un lien de vérification. Elle devient l'adresse du compte après confirmation. Les comptes créés par `migrate.php`, `demo.php` et les jeux de données importés sont considérés comme déjà vérifiés.

Pour une base existante, exécuter `php database/migrate-email-verification.php --verify-existing` : la mise à niveau conserve les données et marque les comptes actuels comme vérifiés. Sans l'option, seules les colonnes et la table sont ajoutées.

### Traçabilité

Deux mécanismes complètent le suivi des actions :

- `audit_logs` journalise les actions sensibles : échecs de connexion (adresse inconnue, mot de passe erroné, compte désactivé), suppression, restauration ou suppression définitive d'une transaction, suppression d'un membre ou d'un foyer, désactivation et réactivation d'un compte. Le nom et l'adresse de l'auteur sont recopiés au moment de l'action, ce qui garde les entrées lisibles même après la suppression du compte. Aucun mot de passe, hash ou jeton n'y est jamais écrit.
- `demande_statut_historique` enregistre la création d'une demande d'argent puis chaque changement de statut, avec l'auteur, le commentaire et la date. Une demande déjà traitée ne peut plus changer de statut.

Le journal est consultable par l'admin plateforme depuis `/admin/journal`, avec des filtres par action, auteur et période.

Pour une base existante, appliquer ces ajouts sans perdre les données avec `php database/migrate-tracabilite.php` : la commande crée les tables et index manquants, ajoute l'entrée de menu et la permission du journal, puis complète l'historique des demandes déjà en base. Elle est sans effet si tout est déjà présent. Une nouvelle base créée avec `php database/migrate.php --fresh` inclut déjà ces tables; attention, `--fresh` efface toutes les données locales.

### Préférences et notifications

Chaque compte dispose d'un écran `/profil/preferences` pour choisir la langue de l'interface (`fr` ou `en`) et activer ou désactiver les notifications. Les préférences sont stockées dans la table `user_preferences`, rechargées à la connexion et conservées après déconnexion, y compris depuis un autre navigateur.

Les traductions portent sur les libellés principaux : navigation, tableau de bord, alertes, écran des préférences et messages courants. Les données saisies par les utilisateurs (noms, descriptions, motifs) ne sont jamais traduites. Les fichiers se trouvent dans `app/Lang/fr.php` et `app/Lang/en.php`; le helper `t()` renvoie le libellé courant. Les libellés du menu venant de la base, une correspondance par URL évite de modifier le schéma du menu.

Les notifications sont simulées : un message est ajouté à `storage/mail/outbox.log` lors de la création d'une demande d'argent (destinataires : parents du foyer) et lors de sa décision (destinataire : membre concerné). La préférence de chaque destinataire est respectée. Le lien du message pointe vers le détail de la demande.

Pour une base existante, exécuter `php database/migrate-preferences.php` : la commande crée uniquement la table manquante, sans toucher aux données.

### Alertes du tableau de bord

Deux alertes sont calculées pour les parents :

- **Solde bas** : enveloppe dont le solde est négatif, ou inférieur ou égal à 20 % du budget prévu lorsque ce budget est supérieur à zéro. Le lien ouvre `/enveloppes?alerte=solde_bas`.
- **Demande en retard** : demande encore `en_attente` depuis plus de 7 jours. La date limite est calculée en PHP dans le fuseau de l'application puis passée en paramètre à la requête. Le lien ouvre `/demandes?statut=en_attente&retard=1`.

Les alertes affichent un texte, une icône et un lien, sans dépendre uniquement de la couleur.

### Perte de connexion

Un bandeau `role="status"` signale l'état hors ligne. Les formulaires de création d'une transaction et d'une demande d'argent portent l'attribut `data-offline-form` : leur envoi passe par `fetch`, les valeurs saisies restent dans le formulaire et un bouton « Réessayer » renvoie exactement les mêmes données. Les formulaires d'import de fichiers sont exclus de ce mécanisme.

Un jeton `_soumission` à usage unique, stocké en session et consommé après le premier succès, évite qu'un nouvel essai après une réponse perdue ne crée un doublon. La portée est la session du navigateur : elle ne couvre pas un changement de navigateur en cours d'envoi.

---

## Fonctions non terminées et limites connues

- L'envoi d'e-mail est simulé dans `storage/mail/outbox.log`; aucun serveur SMTP réel n'est configuré.
- SQLite convient à un projet pédagogique, mais reste un fichier unique sans gestion de forte concurrence.
- La protection anti-doublon hors ligne repose sur la session et ne couvre pas un changement de navigateur en cours d'envoi.
- Les traductions portent sur les libellés principaux, pas sur les données saisies par les utilisateurs ni sur tous les écrans secondaires.
- La corbeille ne concerne que les transactions; les autres entités utilisent le blocage, la cascade ou la désactivation.
- Aucune purge automatique de la corbeille n'est prévue.
- La base locale `database/database.sqlite` n'est plus versionnée; elle se régénère avec les scripts de migration.

---

## Documentation complémentaire

- `docs/note-recherche.md` : sources et justifications des choix techniques
- `docs/maquettes.md` : croquis des écrans principaux
- `Flightphp-Avancement-20261208.md` : suivi d'avancement du projet

---

## Périmètre

Le projet reste volontairement léger. Il se concentre sur les fonctionnalités nécessaires : authentification, multi-rôle, autorisations, listes, filtres, import et export, formulaires. Il ne comprend ni prédictions budgétaires, ni statistiques avancées, ni application mobile.

---

## Licence

Projet réalisé dans un cadre pédagogique.
