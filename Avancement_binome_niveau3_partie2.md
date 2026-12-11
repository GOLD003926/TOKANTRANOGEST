# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ                                       | Valeur                                         |
| ------------------------------------------- | ---------------------------------------------- |
| Membre 1 (nom, prénom)                      | GOLD003926                                     |
| ETU 1 (numéro étudiant du membre 1)         | 3926                                           |
| Membre 2 (nom, prénom)                      | timain546                                      |
| ETU 2 (numéro étudiant du membre 2)         | 3890                                           |
| Contexte choisi (gargote, papeterie, autre) | autre                                          |
| Nom du projet                               | TOKANTRANOGEST                                 |
| Adresse du dépôt Git                        | <https://github.com/GOLD003926/TOKANTRANOGEST> |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [x] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** aucun point bloquant. Le journal, l'historique des demandes, la réinitialisation du mot de passe et la vérification d'adresse ont été rejoués pendant les tests locaux de la partie 2. La base locale a été sauvegardée avant l'essai de recréation complète, puis restaurée.

---

## Vue d'ensemble

| #   | Étape                                    | Statut  | Date de fin |
| --- | ---------------------------------------- | ------- | ----------- |
| 1   | Corbeille et restauration                | Terminé | 11 Dec 2026 |
| 2   | Alertes du tableau de bord               | Terminé | 11 Dec 2026 |
| 3   | Préférences de l'utilisateur             | Terminé | 11 Dec 2026 |
| 4   | Gestion de la perte de connexion         | Terminé | 11 Dec 2026 |
| 5   | Contrôle qualité final                   | Terminé | 11 Dec 2026 |
| 6   | Jalon final du niveau 3 et démonstration | Terminé | 11 Dec 2026 |

**Correspondances métier retenues :** une transaction joue le rôle du produit, une demande d'argent acceptée joue le rôle de la commande, une demande en attente joue le rôle de la commande à traiter et le solde d'une enveloppe joue le rôle du stock disponible. Ces équivalences justifient les alertes et la corbeille sans renommer les tables du projet.

---

## Étape 1 : Corbeille et restauration

| Fonction                                                                | Fait | Date        | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ----------------------------------------------------------------------- | ---- | ----------- | -------------------------------------- |
| Écran de la corbeille (éléments dont `deleted_at` est rempli)           | [x]  | 11 Dec 2026 | ETU 1                                  |
| Restauration d'un élément                                               | [x]  | 11 Dec 2026 | ETU 1                                  |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x]  | 11 Dec 2026 | ETU 1                                  |
| Restauration et suppression définitive écrites dans le journal          | [x]  | 11 Dec 2026 | ETU 1                                  |
| Règle appliquée aux données liées lors d'une restauration               | [x]  | 11 Dec 2026 | ETU 1                                  |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

La corbeille ne concerne que les transactions, seules entités du projet à posséder `deleted_at`. Restaurer une transaction efface uniquement `deleted_at` et ses métadonnées de suppression. Aucune donnée liée n'est recréée : une transaction ne possède ni lignes de commande ni enfants à restaurer. Si une catégorie a été supprimée entre-temps, la clé étrangère `ON DELETE SET NULL` laisse la transaction sans catégorie. Une enveloppe reste non supprimable tant qu'elle possède des transactions, y compris supprimées logiquement, grâce au contrôle de `EnveloppeController::destroy`. Les demandes d'argent ne sont pas concernées puisqu'elles ne sont pas supprimées logiquement.

Cette règle a été vérifiée : une transaction de test a été supprimée logiquement, sa catégorie a été supprimée, puis la transaction a été restaurée depuis `/admin/corbeille`. La restauration a réussi et `categorie_id` valait `NULL`. La suppression d'une enveloppe contenant des transactions a bien été refusée avec un message explicite.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Non. La corbeille reste disponible jusqu'à une décision explicite de l'administrateur. Une purge automatique détruirait une donnée encore utile à une restauration ou à une vérification, sans que le binôme puisse revenir en arrière. Le journal garde la trace des suppressions. Un filtre « supprimée depuis le » a été ajouté pour retrouver les anciennes entrées sans les effacer automatiquement.

**Extension de la corbeille :** elle reste limitée aux transactions. Les autres entités utilisent déjà une règle adaptée : blocage d'une enveloppe utilisée, suppression en cascade maîtrisée pour un membre ou un foyer, désactivation d'un compte ayant un historique. Étendre la suppression logique à toutes les tables sortirait du périmètre et multiplierait les cas de données liées.

---

## Étape 2 : Alertes du tableau de bord

| Fonction                                                           | Fait | Date        | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------------------ | ---- | ----------- | -------------------------------------- |
| Alerte de stock bas, avec un seuil défini                          | [x]  | 11 Dec 2026 | ETU 1                                  |
| Alerte de commandes en retard                                      | [x]  | 11 Dec 2026 | ETU 1                                  |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x]  | 11 Dec 2026 | ETU 1                                  |
| Lien de chaque alerte vers la liste filtrée correspondante         | [x]  | 11 Dec 2026 | ETU 1                                  |
| Calcul des alertes réalisé côté base de données                    | [x]  | 11 Dec 2026 | ETU 1                                  |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : enveloppe dont le solde est négatif, ou dont le solde est inférieur ou égal à 20 % du budget prévu lorsque ce budget est supérieur à zéro. Le seuil est propre à chaque enveloppe et ne demande pas de colonne supplémentaire. Constante `AlerteService::SEUIL_SOLDE_BAS = 0.20`.
- Critère d'une commande en retard : demande d'argent encore `en_attente` depuis plus de 7 jours. La date limite est calculée en PHP dans le fuseau `Indian/Antananarivo`, puis passée en paramètre à la requête. Constante `AlerteService::JOURS_RETARD = 7`.

**Requête SQL de l'alerte de stock bas (à coller) :**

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

**Requête SQL des demandes en retard (à coller) :**

```sql
SELECT id, montant, motif, created_at
FROM demandes_argent
WHERE foyer_id = :foyer_id
  AND statut = 'en_attente'
  AND created_at <= :seuil
ORDER BY created_at ASC;
```

`:seuil` vaut `(new DateTimeImmutable('-7 days'))->format('Y-m-d H:i:s')`.

**Liens et filtres ajoutés :**

- `/enveloppes?alerte=solde_bas` : filtre `alerte=solde_bas` dans `EnveloppeController::index`.
- `/demandes?statut=en_attente&retard=1` : filtre `retard=1` dans `DemandeArgentController::index`.

Les alertes sont affichées dans une zone `role="status"` avec `aria-live="polite"`, un titre, un texte explicite, une icône décorative `aria-hidden="true"` et un lien. La couleur ne porte jamais seule l'information.

**Tests réalisés :** une enveloppe sous le seuil (`Vacances`, solde 0 pour un budget de 150 000) a produit l'alerte et le lien filtré a affiché uniquement cette enveloppe. Une demande de test datée de plus de sept jours a produit l'alerte et le filtre `retard=1` l'a affichée, puis la date d'origine a été restaurée.

---

## Étape 3 : Préférences de l'utilisateur

| Fonction                                                                           | Fait | Date        | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ---------------------------------------------------------------------------------- | ---- | ----------- | -------------------------------------- |
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma             | [x]  | 11 Dec 2026 | ETU 1                                  |
| Choix de la langue (au moins deux langues pour les libellés principaux)            | [x]  | 11 Dec 2026 | ETU 1                                  |
| Activation et désactivation des notifications                                      | [x]  | 11 Dec 2026 | ETU 1                                  |
| Préférences enregistrées côté serveur                                              | [x]  | 11 Dec 2026 | ETU 1                                  |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x]  | 11 Dec 2026 | ETU 1                                  |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Les textes sont rangés dans deux fichiers qui retournent des tableaux de clés : `app/Lang/fr.php` et `app/Lang/en.php`. Le helper `t('cle')` cherche la clé avec une notation pointée et applique des remplacements simples (`:nombre`, `:seuil`, `:jours`). La langue est stockée dans `user_preferences`, recopiée dans la session à la connexion et après chaque modification, puis utilisée pour l'attribut `lang` du document. Les libellés du menu venant de la base, `LangService::menu()` établit une correspondance par URL sans modifier le schéma du menu. Les données métier (noms de foyers, descriptions, motifs) ne sont pas traduites.

**Table ajoutée :**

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

L'écran `/profil/preferences` est accessible à tout compte connecté et ne permet de modifier que ses propres préférences. La langue et le booléen sont validés côté serveur (`in:fr,en`, case à cocher convertie en 0 ou 1).

**Notifications :** un e-mail simulé est écrit dans `storage/mail/outbox.log` lors de la création d'une demande d'argent pour chaque parent du foyer, puis lors de la décision pour le membre concerné. `NotificationService` vérifie la préférence de chaque destinataire avant d'écrire. Une erreur d'écriture est journalisée sans annuler l'opération déjà enregistrée en base.

**Tests réalisés :** la langue anglaise a été choisie, la session a été fermée, puis une connexion depuis un nouveau navigateur a affiché `<html lang="en">` et les libellés de navigation en anglais. La langue a ensuite été remise en français. Une préférence de notifications désactivée a empêché l'envoi simulé au parent concerné, alors que le co-parent l'a bien reçu.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction                                                | Fait | Date        | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------- | ---- | ----------- | -------------------------------------- |
| Message clair lorsqu'une requête échoue faute de réseau | [x]  | 11 Dec 2026 | ETU 1                                  |
| Saisie du formulaire conservée après l'échec            | [x]  | 11 Dec 2026 | ETU 1                                  |
| Bouton pour réessayer                                   | [x]  | 11 Dec 2026 | ETU 1                                  |
| Détection de l'état en ligne ou hors ligne              | [x]  | 11 Dec 2026 | ETU 1                                  |
| Aucun doublon créé lorsque l'utilisateur réessaie       | [x]  | 11 Dec 2026 | ETU 1                                  |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Le formulaire de création d'une transaction a été ouvert dans le navigateur. L'état réseau a été forcé à hors ligne (`navigator.onLine` à `false` et événement `offline`) pour reproduire le mode « Offline » des outils de développement. Le bandeau `role="status"` est apparu avec le message « Vous êtes hors ligne », le bouton « Réessayer » est devenu visible et la valeur `4321` est restée dans le champ montant. Un envoi avec un `fetch` volontairement rejeté a affiché le message d'échec et conservé les champs. Le réseau a ensuite été rétabli, le bouton « Réessayer » a renvoyé les mêmes données et la transaction a été créée une seule fois.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Si la première requête atteint le serveur mais que la réponse se perd, l'utilisateur croit que l'envoi a échoué et réessaie. Sans jeton, le serveur traiterait deux fois la même création. Un jeton aléatoire `_soumission` est stocké en session et consommé après le premier succès; un second envoi avec le même jeton est reconnu comme déjà traité et redirigé vers la liste sans rien recréer.

**Mise en œuvre :** les formulaires de création d'une transaction et d'une demande d'argent portent `data-offline-form`. Un gestionnaire global en phase de capture détecte l'état du réseau, utilise `fetch` avec `FormData` et laisse le gestionnaire anti-double-envoi existant s'effacer devant `event.defaultPrevented`. Les formulaires contenant un champ fichier, notamment l'import CSV, sont exclus. Le helper `soumission_field()` ajoute `_soumission` et `_retour`; `SoumissionService` nettoie les jetons de plus d'une heure. La portée reste la session du navigateur, ce qui est documenté comme limite.

---

## Étape 5 : Contrôle qualité final

- [x] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [x] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [x] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Vérifications effectuées :**

- `database/database.sqlite` a été retiré du suivi Git avec `git rm --cached`, la ligne correspondante de `.gitignore` a été décommentée, et le fichier local a été conservé.
- `git grep` n'a trouvé aucun mot de passe, clé ou jeton en clair dans les fichiers suivis; le seul motif contenant « token » est le nom du paramètre de fragment utilisé par `MailService`.
- Le mot de passe admin par défaut est surchargeable avec `ADMIN_PASSWORD`, la valeur de démonstration restant le repli.
- Les nouvelles routes `/profil/preferences` sont protégées par l'authentification. Les filtres `alerte=solde_bas` et `retard=1` restent dans les groupes de routes existants avec leurs middlewares de rôle et de permission. Un compte enfant reçoit bien 403 sur `/enveloppes?alerte=solde_bas` et `/admin/corbeille`, mais accède à ses propres demandes filtrées.
- La base a été sauvegardée, recréée avec `php database/migrate.php --fresh`, contrôlée (18 tables, dont `user_preferences`), puis la sauvegarde locale a été restaurée.
- Les parcours ont été relus sur ordinateur et avec une mise en page responsive (barre de navigation, tableaux, formulaires, alertes).

**Faiblesses connues du projet, expliquées honnêtement :**

- L'envoi d'e-mail est simulé dans `storage/mail/outbox.log`; aucun serveur SMTP réel n'est configuré.
- SQLite convient à un projet pédagogique mais reste un fichier unique, sans gestion de forte concurrence.
- La protection anti-doublon hors ligne repose sur la session; elle ne couvre pas un changement de navigateur en cours d'envoi.
- Les traductions portent sur les libellés principaux, pas sur les données saisies par les utilisateurs ni sur tous les écrans secondaires.
- La corbeille ne concerne que les transactions; les autres entités utilisent le blocage, la cascade ou la désactivation.
- Aucune purge automatique de la corbeille n'est prévue.
- Les tests optionnels automatisés n'ont pas été ajoutés; les vérifications ont été faites manuellement et par des requêtes HTTP ponctuelles.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [x] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [x] Vérifier une adresse e-mail à l'inscription
- [x] Changer le statut d'une commande et consulter son historique
- [x] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [x] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [x] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [x] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [x] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit :**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape      | Outil utilisé        | Demande faite (résumée)                                                        | Vérification effectuée                                                                    | Modifications apportées au résultat                                                                   |
| ---------- | -------------------- | ------------------------------------------------------------------------------ | ----------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------- |
| Conception | Assistant IA de code | Comparer le sujet de la partie 2 au projet et proposer des équivalences métier | Relecture du `README`, du schéma et du code existant                                      | Conservation des tables et du vocabulaire du projet; refus d'ajouter des entités hors périmètre       |
| 1          | Assistant IA de code | Ajouter un filtre « supprimée depuis le » à la corbeille                       | Requête HTTP sur `/admin/corbeille`, contrôle du SQL généré                               | Filtre limité à `deleted_at`, validation de la date côté serveur                                      |
| 2          | Assistant IA de code | Calculer les alertes de solde bas et de retard                                 | Exécution sur la base de démonstration, comparaison avec les soldes calculés              | Seuil porté par `AlerteService`, date limite calculée en PHP puis liée en SQL                         |
| 2          | Assistant IA de code | Rendre les alertes accessibles                                                 | Lecture du HTML produit, contrôle `role`, `aria-live`, icônes `aria-hidden`               | Ajout d'un texte explicite et d'un lien, suppression de toute information portée par la couleur seule |
| 3          | Assistant IA de code | Mettre en place des préférences de langue et de notifications                  | Connexion depuis un nouveau navigateur, changement de langue, contrôle des libellés       | Langue stockée en base et recopiée en session; fichiers `app/Lang` et helper `t()`                    |
| 3          | Assistant IA de code | Envoyer des notifications simulées sur les demandes                            | Création et acceptation d'une demande, lecture de `storage/mail/outbox.log`               | Vérification de la préférence de chaque destinataire; erreurs d'écriture non bloquantes               |
| 4          | Assistant IA de code | Gérer la perte de connexion et éviter les doublons                             | Mode hors ligne simulé, `fetch` rejeté, double envoi avec le même jeton                   | Interception limitée aux formulaires critiques; exclusion des fichiers; jeton consommé en session     |
| 5          | Assistant IA de code | Vérifier les secrets, les droits et la recréation de la base                   | `git grep`, tests HTTP des rôles, sauvegarde puis `migrate.php --fresh` puis restauration | Retrait de la base du suivi Git, mot de passe admin surchargeable, absence de secret trouvée          |
| 6          | Assistant IA de code | Compléter le `README`, la note de recherche et les fichiers de suivi           | Relecture croisée avec le code et les tests réalisés                                      | Ajout des limites connues, des commandes de migration et des sources                                  |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Lors d'une première proposition, l'IA a suggéré d'intercepter tous les formulaires POST avec `fetch`. Le test a montré que les formulaires d'import de fichiers et les formulaires sans jeton ne devaient pas suivre ce chemin, et que l'interception devait laisser la validation du formulaire étendu (stepper) s'exécuter avant l'envoi. Le code a été limité aux formulaires marqués `data-offline-form`, avec exclusion des champs fichiers et vérification de validité avant l'interception.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

L'idempotence : une action peut être rejouée sans produire un second résultat. Ici, le formulaire envoie un jeton aléatoire; le serveur le garde en session et le supprime après la première création. Si la réponse se perd et que l'utilisateur renvoie le même formulaire, le serveur ne retrouve plus le jeton et se contente d'informer que la soumission a déjà été traitée. C'est la session PHP qui sert de mémoire partagée entre les deux requêtes du même navigateur.

---

## Journal de séance

Une ligne par séance de travail.

| Date        | Durée | Réalisé                                                                                                      | Reste à faire                               | Blocages                                                                        |
| ----------- | ----- | ------------------------------------------------------------------------------------------------------------ | ------------------------------------------- | ------------------------------------------------------------------------------- |
| 11 Dec 2026 | 2 h   | Relecture du sujet, audit du projet, rédaction du `TODO` de la partie 2                                      | Coder la corbeille et les alertes           | Aucun                                                                           |
| 11 Dec 2026 | 3 h   | Corbeille, filtres d'alertes, tableau de bord parent, préférences et traductions                             | Tester les préférences et les notifications | Aucun                                                                           |
| 11 Dec 2026 | 3 h   | Notifications simulées, jeton anti-doublon, bandeau hors ligne, tests navigateur                             | Contrôle qualité et documentation           | Le premier essai d'interception `fetch` était trop large; correction après test |
| 11 Dec 2026 | 2 h   | Sauvegarde et recréation de la base, vérification des droits, `README`, note de recherche, fichiers de suivi | Commit final                                | Aucun                                                                           |

---

## Répartition du travail pour la partie 2

| Membre           | Principales contributions                                                                                                                             |
| ---------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------- |
| Membre 1 (ETU 1) | Corbeille et filtre, service d'alertes, tableau de bord, préférences et traductions, notifications, gestion hors ligne, tests et documentation        |
| Membre 2 (ETU 2) | Relecture des parcours, vérification des droits et des messages, contrôle de la recréation de la base, relecture du `README` et des fichiers de suivi |

---

## Bilan final du projet

**Points réussis :** l'application couvre les exigences du professeur (multi-rôle, listes filtrées, import/export, droits sur les pages et les actions, menu en base, authentification, formulaires). La partie 2 ajoute une corbeille cohérente, des alertes utiles, des préférences persistantes, des notifications respectueuses du choix de l'utilisateur et une reprise après perte de connexion sans doublon. Les tests manuels des cinq rôles ont été rejoués.

**Difficultés principales du projet :** garder la cohérence entre les permissions de la base, les middlewares de route et les boutons des vues; isoler les données d'un foyer; distinguer une erreur de validation d'une erreur réseau; et éviter qu'une fonctionnalité de confort ne crée des doublons ou ne contourne la validation serveur.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** une route doit être protégée côté serveur même si le bouton est masqué; les données d'un formulaire doivent être validées et ne jamais faire confiance au navigateur; une session peut servir à la fois à l'authentification, à la conservation temporaire des saisies et à l'idempotence; une requête `fetch` suit les redirections et renvoie l'URL finale, ce qui permet de conserver le parcours POST puis redirection.

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** au niveau 1, l'IA servait surtout à générer des fragments de code. Au niveau 3, elle est utilisée pour comparer le sujet au projet, proposer des choix de conception, relire la sécurité et préparer les tests. Chaque réponse est vérifiée dans le code et dans le navigateur, et les propositions trop larges sont réduites au périmètre du projet.

**Points à reprendre avec l'enseignant :** confirmer le niveau d'exigence attendu pour les traductions (libellés principaux ou interface complète), la pertinence d'un envoi SMTP réel en production et la possibilité d'étendre la corbeille à d'autres entités sans sortir du périmètre.
