# TODO — Partie 2 (confort et robustesse)

Comparaison de `Avancement_binome_niveau3_partie2.md` avec le projet Tokantranogest. La partie 1 est terminée et commitée (`3cdd749`). Les cases `[x]` correspondent à ce qui existe déjà et fonctionne; les cases `[ ]` restent à faire ou à documenter.

## Correspondances métier retenues

La partie 2 reprend le vocabulaire d'un projet de vente. Pour Tokantranogest, les équivalences déjà adoptées en partie 1 restent valables :

- une **transaction** joue le rôle du produit;
- une **demande d'argent acceptée** joue le rôle de la commande;
- une **demande d'argent en attente** joue le rôle de la commande à traiter;
- le **solde d'une enveloppe** joue le rôle du stock disponible.

Ces équivalences doivent être rappelées dans le suivi pour justifier les alertes et la corbeille.

## Vue d'ensemble

| # | Étape | État actuel | Reste principal |
|---|---|---|---|
| 1 | Corbeille et restauration | Partiel : seulement les transactions | Documenter la règle des données liées, trancher la purge |
| 2 | Alertes du tableau de bord | Absent | Tout : seuil, requêtes, affichage, filtres et liens |
| 3 | Préférences de l'utilisateur | Absent | Table, langue, notifications, persistance |
| 4 | Gestion de la perte de connexion | Absent | Bandeau hors ligne, reprise, anti-doublon |
| 5 | Contrôle qualité final | Partiel | Secrets, droits, base neuve, mobile, README |
| 6 | Jalon final et démonstration | À faire | Commits, README, note de recherche, scénario |

## Prérequis : partie 1

- [x] Mot de passe oublié fonctionnel, jeton expirant et à usage unique.
- [x] Vérification de l'adresse e-mail fonctionnelle.
- [x] Journal des actions sensibles consultable par l'administrateur.
- [x] Historique des changements de statut visible dans le détail d'une demande.
- [x] Tests de sécurité de la partie 1 réussis.

Le fichier `Avancement_binome_niveau3_partie2.md` est encore vierge : identité du binôme, prérequis, bilans et journal de séance restent à remplir.

---

## 1. Corbeille et restauration — partiel

Ce qui existe déjà :

- [x] Écran `/admin/corbeille` réservé à l'admin, listant les transactions dont `deleted_at` est rempli, avec pagination.
- [x] Restauration d'une transaction depuis la corbeille.
- [x] Suppression définitive depuis la corbeille, réservée à l'administrateur.
- [x] Restauration et suppression définitive écrites dans le journal (`RESTAURATION_TRANSACTION`, `SUPPRESSION_DEFINITIVE_TRANSACTION`).
- [x] Suppression logique écrite dans le journal avec l'auteur, le montant et le type.

À faire ou à documenter :

- [x] Rédiger dans le `README` et dans le suivi la règle appliquée aux données liées.
- [x] Trancher la question de la purge automatique et écrire la réponse.
- [x] Décider si d'autres entités doivent aller en corbeille; recommander de garder uniquement les transactions pour rester dans le périmètre.
- [x] Tester la restauration après suppression d'une catégorie liée et vérifier que `categorie_id` devient `NULL` sans erreur.
- [x] Vérifier qu'une enveloppe liée à une transaction supprimée reste non supprimable.
- [x] (Optionnel) Ajouter une recherche ou un filtre « supprimé depuis » dans la corbeille.

**Règle proposée pour les données liées :**

Une restauration ne restaure que la transaction elle-même : seuls `deleted_at` et les métadonnées de suppression sont effacés. Aucune donnée liée n'est recréée. Si une catégorie a été supprimée entre-temps, la clé étrangère `ON DELETE SET NULL` laisse la transaction sans catégorie. Une enveloppe ne peut pas être supprimée tant qu'elle possède des transactions, y compris supprimées logiquement, grâce au contrôle déjà présent dans `EnveloppeController::destroy`. Les demandes d'argent ne sont pas concernées puisqu'elles ne sont pas supprimées logiquement.

**Réponse proposée à la purge automatique :**

Non. La corbeille reste tant que l'administrateur ne décide pas. Une purge automatique risquerait de détruire une donnée encore utile à une restauration ou à une vérification. Le journal garde la trace des suppressions. On peut ajouter plus tard un filtre « supprimé depuis plus de X jours », sans purge automatique.

---

## 2. Alertes du tableau de bord — à faire

Aujourd'hui, le tableau de bord parent affiche seulement un compteur « Demandes en attente ». Il n'existe ni alerte de solde bas, ni alerte de demande en retard, ni lien vers une liste filtrée.

- [x] Définir le seuil de « stock bas » et l'écrire dans le suivi.
- [x] Définir le critère d'une « commande en retard » et l'écrire dans le suivi.
- [x] Ajouter les requêtes de calcul des alertes côté base de données.
- [x] Ajouter un filtre `alerte=solde_bas` à la liste des enveloppes.
- [x] Ajouter un filtre `retard=1` à la liste des demandes d'argent.
- [x] Afficher les alertes avec un texte, une icône et un rôle accessible, sans se fier uniquement à la couleur.
- [x] Relier chaque alerte à sa liste filtrée.
- [x] Respecter la préférence de notifications si elle est retenue à l'étape 3.
- [x] Tester avec une enveloppe sous le seuil et une demande ancienne en attente.

**Définitions proposées :**

- **Stock bas** : enveloppe dont le solde est négatif, ou dont le solde est inférieur ou égal à 20 % du budget prévu. Si le budget prévu vaut 0, seule la condition « solde négatif » s'applique. Le seuil est ainsi propre à chaque enveloppe sans ajouter de colonne.
- **Commande en retard** : demande d'argent encore `en_attente` dont la création date de plus de 7 jours. Le seuil de 7 jours est calculé en PHP dans le fuseau du projet, puis passé en paramètre à la requête.

**Requête SQL proposée pour le stock bas :**

```sql
SELECT e.id, e.nom, e.budget_prevu, v.solde
FROM enveloppes e
JOIN v_solde_enveloppes v ON v.id = e.id
WHERE e.foyer_id = :foyer_id
  AND (
      v.solde < 0
      OR (e.budget_prevu > 0 AND v.solde <= e.budget_prevu * 0.20)
  )
ORDER BY v.solde ASC, e.nom ASC;
```

**Requête SQL proposée pour les demandes en retard :**

```sql
SELECT id, montant, motif, created_at
FROM demandes_argent
WHERE foyer_id = :foyer_id
  AND statut = 'en_attente'
  AND created_at <= :seuil
ORDER BY created_at ASC;
```

Le paramètre `:seuil` vaut `(new DateTimeImmutable('-7 days'))->format('Y-m-d H:i:s')`. Le calcul reste fait par la base, mais la date limite respecte le fuseau de l'application.

**Liens prévus :**

- `/enveloppes?alerte=solde_bas` pour les enveloppes à surveiller.
- `/demandes?statut=en_attente&retard=1` pour les demandes à traiter.

---

## 3. Préférences de l'utilisateur — à faire

Aucune table, aucun écran et aucune traduction ne sont présents. Tous les libellés sont écrits en dur en français.

- [x] Ajouter la table `user_preferences` au schéma et une migration additive.
- [x] Créer le modèle `UserPreference` et un service de lecture/écriture des préférences.
- [x] Ajouter les routes et le contrôleur des préférences, protégés par l'authentification et limités au compte connecté.
- [x] Ajouter un écran de préférences avec un lien depuis le profil.
- [x] Proposer au moins deux langues pour les libellés principaux.
- [x] Ajouter l'activation et la désactivation des notifications.
- [x] Enregistrer les préférences côté serveur, pas seulement en session ou dans un cookie.
- [x] Recharger la langue et les notifications à la connexion et après une modification.
- [x] Tester la persistance après déconnexion puis connexion depuis un autre navigateur.
- [x] Valider la langue et le booléen de notifications côté serveur.

**Table proposée :**

```sql
CREATE TABLE user_preferences (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id       INTEGER NOT NULL UNIQUE REFERENCES users(id) ON DELETE CASCADE,
    langue        TEXT NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'en')),
    notifications INTEGER NOT NULL DEFAULT 1 CHECK (notifications IN (0, 1)),
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME DEFAULT CURRENT_TIMESTAMP
);
```

**Organisation proposée pour les textes traduits :**

Des fichiers `app/Lang/fr.php` et `app/Lang/en.php` retournant des tableaux de clés, avec un helper `t('cle')`. La langue est stockée en base et recopiée dans la session pour éviter une requête à chaque libellé. Le layout utilise la langue pour l'attribut `lang` et pour les libellés principaux : navigation, titres du tableau de bord, boutons communs, écran des préférences et messages d'alerte. Les libellés du menu venant de la base, une table de correspondance par URL dans les fichiers de langue évite de modifier le schéma du menu. Les données métier (noms de foyers, descriptions, motifs) ne sont pas traduites.

**Notifications proposées :**

Envoyer un e-mail simulé dans `storage/mail/outbox.log` lors d'une nouvelle demande d'argent aux parents du foyer, et lors d'une décision au membre concerné, uniquement si le destinataire a activé ses notifications. Le lien de l'e-mail pointe vers le détail de la demande. Si le temps manque, l'alternative est de faire piloter par cette préférence l'affichage des alertes du tableau de bord, mais il faudra alors le documenter clairement.

---

## 4. Gestion de la perte de connexion — à faire

Le JavaScript actuel protège seulement contre un double clic en désactivant les boutons. Il ne détecte pas le mode hors ligne et ne gère pas une requête réseau qui échoue.

- [x] Ajouter un bandeau « hors ligne » dans le layout, avec un texte explicite et `role="status"`.
- [x] Détecter l'état du réseau avec `navigator.onLine` et les événements `online` et `offline`.
- [x] Intercepter l'envoi des formulaires POST critiques avec `fetch` lorsque le réseau est disponible.
- [x] Conserver les valeurs saisies lorsque la requête échoue.
- [x] Afficher un bouton « Réessayer » qui renvoie exactement les mêmes données.
- [x] Ajouter un jeton de soumission à usage unique côté serveur pour éviter les doublons.
- [x] Exclure les formulaires d'import de fichiers de l'interception `fetch`.
- [x] Coordonner le module avec la protection anti-double-envoi existante.
- [x] Tester dans les outils du navigateur en mode « Offline », puis revenir en ligne et réessayer.

**Méthode de test proposée :** ouvrir le formulaire d'une transaction, passer le navigateur en mode hors ligne, envoyer, vérifier le message et la conservation des champs, revenir en ligne, cliquer sur « Réessayer », puis vérifier en base qu'une seule transaction a été créée.

**Pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Si la première requête atteint le serveur mais que la réponse se perd, l'utilisateur croit que l'envoi a échoué et réessaie. Sans jeton, une deuxième ligne est créée. Avec un jeton aléatoire caché dans le formulaire et consommé une seule fois côté serveur, le deuxième envoi est reconnu comme déjà traité et redirigé vers la liste sans rien recréer.

**Approche proposée :** un helper `soumission_field()` ajoute un champ `_soumission` et un champ `_retour` au formulaire. Un service vérifie le jeton en session, le supprime après succès et, s'il est déjà absent, affiche un message d'information puis redirige vers `_retour`. Les jetons trop anciens sont nettoyés. Cette solution protège le parcours dans la même session; elle sera documentée comme telle.

---

## 5. Contrôle qualité final — à faire

Points déjà favorables : CSRF sur les POST, validation serveur, routes protégées par rôle et permission, viewport présent, quelques media queries, note de recherche existante.

- [x] Retirer `database/database.sqlite` du suivi Git : il est actuellement versionné et contient les comptes, les empreintes de mots de passe et le journal locales. Décommenter la ligne correspondante dans `.gitignore` puis exécuter `git rm --cached database/database.sqlite`.
- [x] Vérifier qu'aucun secret ne reste dans les fichiers suivis : `git grep` sur les clés, jetons, mots de passe et fichiers `.env`.
- [x] Rendre le mot de passe admin par défaut surchargeable par variable d'environnement, avec la valeur de démonstration conservée en repli.
- [x] Vérifier les droits de chaque route, y compris les nouvelles routes de préférences et les filtres d'alertes; consigner la matrice dans le `README`.
- [x] Recréer la base de zéro avec `php database/migrate.php --fresh` après sauvegarde de la base locale, puis restaurer la sauvegarde.
- [x] Relire les parcours principaux sur ordinateur et sur téléphone : navigation, tableaux, formulaires, corbeille, journal, préférences, alertes.
- [x] Ajouter au `README` une section « Fonctions non terminées et limites connues ».
- [ ] (Optionnel) Ajouter quelques tests automatisés sur les parcours critiques ou un script HTTP de vérification. Non retenu : les parcours ont été vérifiés manuellement et par des requêtes HTTP ponctuelles, sans fichier de test versionné.

**Faiblesses connues à expliquer honnêtement :**

- L'envoi d'e-mail est simulé dans un fichier local; aucun serveur SMTP réel n'est configuré.
- SQLite convient à un projet pédagogique mais reste un fichier unique, sans concurrence élevée.
- La protection anti-doublon hors ligne repose sur la session; elle ne couvre pas un changement de navigateur en cours d'envoi.
- Les traductions porteront sur les libellés principaux, pas sur les données saisies par les utilisateurs.
- La base locale ne doit plus être versionnée.

---

## 6. Jalon final du niveau 3 et démonstration — à faire

- [x] Dépôt Git propre, avec des commits lisibles et la base locale exclue du suivi.
- [x] `README` à jour : corbeille, alertes, préférences, perte de connexion, limites connues.
- [x] `database/schema.sql` et `database/seed.sql` à jour, notamment pour `user_preferences`.
- [x] Note de recherche complétée avec des sources sur les préférences linguistiques, les événements réseau, `fetch`, l'accessibilité des alertes et l'idempotence.
- [x] `Avancement_binome_niveau3_partie2.md` rempli : identité, prérequis, tableaux des étapes, usage de l'IA, journal de séance, répartition et bilan.
- [x] Commit final contenant le code et les deux fichiers de suivi.

**Scénario de démonstration à vérifier :**

- [x] Demander la réinitialisation d'un mot de passe et suivre le lien reçu.
- [x] Vérifier une adresse e-mail à l'inscription.
- [x] Accepter ou refuser une demande d'argent et consulter son historique.
- [x] Supprimer une transaction, la retrouver dans la corbeille, puis la restaurer.
- [x] Montrer une alerte de solde bas et suivre son lien vers la liste filtrée.
- [x] Changer la langue et vérifier qu'elle est conservée après reconnexion.
- [x] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes.
- [x] Simuler une perte de connexion pendant un envoi de formulaire, puis réessayer sans créer de doublon.

---

## Décisions à prendre avant de coder

| Sujet | Recommandation |
|---|---|
| Seuil de stock bas | 20 % du budget prévu, et solde négatif toujours signalé |
| Critère de retard | Demande `en_attente` depuis plus de 7 jours |
| Purge de la corbeille | Aucune purge automatique; conservation jusqu'à décision de l'admin |
| Extension de la corbeille | Garder uniquement les transactions, seules entités avec `deleted_at` |
| Langues | Français et anglais pour les libellés principaux, données métier non traduites |
| Notifications | E-mail simulé sur création et décision d'une demande, avec préférence par utilisateur |
| Anti-doublon hors ligne | Jeton `_soumission` en session, consommé une seule fois |
| Base locale | La retirer du dépôt Git et la régénérer avec les scripts |
