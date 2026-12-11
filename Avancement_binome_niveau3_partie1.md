# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ                                       | Valeur                                            |
| ------------------------------------------- | ------------------------------------------------- |
| Membre 1 (user git)                         | GOLD003926                                        |
| ETU 1 (numéro étudiant du membre 1)         | 3926                                              |
| Membre 2 (user git)                         | timain546                                         |
| ETU 2 (numéro étudiant du membre 2)         | 3890                                              |
| Contexte choisi (gargote, papeterie, autre) | autre                                             |
| Nom du projet                               | TOKANTRANOGEST                                    |
| Adresse du dépôt Git                        | […](https://github.com/GOLD003926/TOKANTRANOGEST) |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** aucun point bloquant identifié; la suppression logique, les filtres et les retours utilisateur ont été vérifiés pendant les tests locaux.

---

## Vue d'ensemble

| #   | Étape                                              | Statut  | Date de fin |
| --- | -------------------------------------------------- | ------- | ----------- |
| 1   | Mot de passe oublié                                | Terminé | 11 Dec 2026 |
| 2   | Vérification de l'adresse e-mail                   | Terminé | 11 Dec 2026 |
| 3   | Journal des actions sensibles                      | Terminé | 11 Dec 2026 |
| 4   | Historique des changements de statut des commandes | Terminé | 11 Dec 2026 |
| 5   | Tests de sécurité de la partie 1                   | Terminé | 11 Dec 2026 |
| 6   | Jalon de la partie 1                               | Terminé | 11 Dec 2026 |

---

## Étape 1 : Mot de passe oublié

| Fonction                                                | Fait | Date        | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------- | ---- | ----------- | -------------------------------------- |
| Page de demande de réinitialisation                     | [x]  | 11 Dec 2026 | ETU 1                                  |
| Jeton aléatoire stocké avec une date d'expiration       | [x]  | 11 Dec 2026 | ETU 1                                  |
| Lien de réinitialisation envoyé (envoi réel ou simulé)  | [x]  | 11 Dec 2026 | ETU 1                                  |
| Page de saisie du nouveau mot de passe                  | [x]  | 11 Dec 2026 | ETU 1                                  |
| Jeton à usage unique, invalidé après emploi             | [x]  | 11 Dec 2026 | ETU 1                                  |
| Message identique que le compte existe ou non           | [x]  | 11 Dec 2026 | ETU 1                                  |
| Limite du nombre de demandes par adresse ou par période | [x]  | 11 Dec 2026 | ETU 1                                  |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 1 heure, pour limiter la fenêtre d'utilisation en cas de fuite.
- Jeton stocké en clair ou haché, avec la raison : empreinte SHA-256 stockée en base; le jeton brut ne sert qu'au lien de réinitialisation.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : envoi simulé dans `storage/mail/outbox.log`, hors du répertoire public et ignoré par Git. Le lien utilise un fragment pour éviter que le jeton apparaisse dans l'URL envoyée au serveur.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Le jeton expire après une heure pour réduire le temps d'exploitation en cas de fuite.
Il est stocké haché en base, et toute nouvelle demande invalide le lien précédent.
Après changement du mot de passe, il est consommé et ne peut pas être réutilisé.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction                                                            | Fait | Date        | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------------------- | ---- | ----------- | -------------------------------------- |
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x]  | 11 Dec 2026 | ETU 1                                  |
| Lien de vérification envoyé à l'inscription                         | [x]  | 11 Dec 2026 | ETU 1                                  |
| Renvoi possible du lien                                             | [x]  | 11 Dec 2026 | ETU 1                                  |
| Accès limité tant que l'adresse n'est pas vérifiée                  | [x]  | 11 Dec 2026 | ETU 1                                  |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x]  | 11 Dec 2026 | ETU 1                                  |
| Ancienne adresse conservée jusqu'à la confirmation                  | [x]  | 11 Dec 2026 | ETU 1                                  |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Tant que l'adresse n'est pas confirmée, seuls la page `/verifier-email` (renvoi du lien), le profil et le changement de mot de passe restent accessibles; le reste du foyer est redirigé vers la page de vérification. Le profil reste ouvert pour permettre de corriger une adresse mal saisie, sans donner accès aux données financières du foyer. Le lien de vérification fonctionne aussi depuis un navigateur non connecté, car il prouve la possession de l'adresse.

---

## Étape 3 : Journal des actions sensibles

| Fonction                                                              | Fait | Date        | Réalisé par (ETU 1, ETU 2 ou les deux) |
| --------------------------------------------------------------------- | ---- | ----------- | -------------------------------------- |
| Table `AuditLog` ajoutée au schéma                                    | [x]  | 11 Dec 2026 | ETU 1                                  |
| Connexions échouées enregistrées                                      | [x]  | 11 Dec 2026 | ETU 1                                  |
| Suppressions (logiques et définitives) enregistrées                   | [x]  | 11 Dec 2026 | ETU 1                                  |
| Changements de rôle enregistrés                                       | [x]  | 11 Dec 2026 | ETU 1                                  |
| Écran `/admin/journal` réservé à l'administrateur                     | [x]  | 11 Dec 2026 | ETU 1                                  |
| Liste paginée avec filtre par action, utilisateur et date             | [x]  | 11 Dec 2026 | ETU 1                                  |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x]  | 11 Dec 2026 | ETU 1                                  |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
| ------ | ------------------------ |
| Échec de connexion (adresse inconnue, mot de passe erroné, compte désactivé) | Détecter les tentatives d'accès et les comptes bloqués. Seuls l'adresse essayée et le motif sont conservés, jamais le mot de passe. |
| Suppression logique d'une transaction | Garder la trace de l'auteur et du montant avant la corbeille. |
| Restauration d'une transaction | Savoir qui remet une transaction supprimée dans les listes. |
| Suppression définitive d'une transaction | Conserver une trace irréversible d'une opération destructrice. |
| Suppression d'un membre | Identifier l'auteur d'une suppression de compte et de ses données. |
| Désactivation d'un membre | Suivre la perte d'accès d'un membre sans suppression de compte. |
| Suppression d'un foyer | Tracer la suppression d'un foyer et de ses comptes. |
| Activation et désactivation d'un compte | Suivre les changements d'accès décidés par l'administrateur. |
| Changement de rôle | Prévu par la constante `CHANGEMENT_ROLE`; aucune page ne permet encore de changer un rôle, l'action sera journalisée si cette fonction est ajoutée. |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction                                                                        | Fait | Date        | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------------------------------- | ---- | ----------- | -------------------------------------- |
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x]  | 11 Dec 2026 | ETU 1                                  |
| Enregistrement automatique à chaque changement de statut                        | [x]  | 11 Dec 2026 | ETU 1                                  |
| Affichage chronologique dans le détail d'une commande                           | [x]  | 11 Dec 2026 | ETU 1                                  |
| Transitions de statut autorisées définies et contrôlées côté serveur            | [x]  | 11 Dec 2026 | ETU 1                                  |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
| ---------------- | ------------------------- | ------------- |
| `en_attente`     | `accepte` ou `refuse`     | Parent principal et co-parent |
| `accepte`        | Aucun                     | —             |
| `refuse`         | Aucun                     | —             |

La création d'une demande écrit une première ligne avec `ancien_statut` à `NULL` et `nouveau_statut` à `en_attente`. Une acceptation ou un refus met à jour la demande, écrit la ligne d'historique et, en cas d'acceptation, crée la transaction d'entrée dans la même transaction de base de données. Une demande déjà traitée ne peut plus changer de statut.

---

## Étape 5 : Tests de sécurité de la partie 1

| Test                                                  | Résultat attendu                             | Résultat constaté                                     |
| ----------------------------------------------------- | -------------------------------------------- | ----------------------------------------------------- |
| Jeton de réinitialisation expiré                      | Refusé avec un message clair                 | OK — test HTTP local                                  |
| Jeton de réinitialisation déjà utilisé                | Refusé                                       | OK — test HTTP local                                  |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue     | OK — test HTTP local                                  |
| Plusieurs demandes rapprochées                        | Limite appliquée                             | OK — 3 liens/heure, test HTTP local                   |
| Jeton de vérification d'adresse expiré                | Refusé avec un message clair                 | OK — test HTTP local                                  |
| Jeton de vérification déjà utilisé                    | Refusé                                       | OK — test HTTP local                                  |
| Accès au foyer avec une adresse non vérifiée          | Redirection vers `/verifier-email`           | OK — tableau de bord, membres et autres pages bloqués |
| Adresse en attente reprise par un autre compte        | Refusée à l'inscription et à la modification | OK — test HTTP local                                  |
| Accès au journal avec un compte non administrateur    | Refus (403)                                  | OK — 403 constaté avec un compte parent               |
| Changement de statut non autorisé par un utilisateur  | Refus                                        | OK — 403 pour un ado qui forge l'acceptation          |

**Autres tests réalisés :** ETU 1 a vérifié le flux HTTP complet demande → nouveau mot de passe → connexion; le transfert du jeton depuis le fragment a aussi été vérifié dans Chromium. Pour la vérification d'adresse, ETU 1 a testé l'inscription et la redirection vers la page d'attente, la confirmation depuis un navigateur non connecté, l'accès au tableau de bord après confirmation, le renvoi limité à trois liens par heure, le changement d'adresse par le profil et par la fiche membre, ainsi que la conservation de l'ancienne adresse jusqu'à confirmation; la confirmation croisée depuis la session d'un autre compte ne débloque que le compte concerné. Pour la traçabilité, ETU 1 a constaté l'entrée créée par un échec de connexion, l'accès au journal en 200 pour l'admin et 403 pour un parent, les filtres par action, auteur et période, l'écriture de l'historique lors d'une acceptation, l'absence de second événement après une nouvelle décision, et la présence des suppressions et restaurations de transaction dans le journal. La migration additive a complété l'historique des demandes existantes sans perte de données.

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour (la nouvelle table est dans le schéma; aucun seed de jeton n'est nécessaire)
- [x] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : b56f3bb (commit précédent); le commit de la partie 1 reste à créer par le binôme.**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape   | Outil utilisé        | Demande faite (résumée)                                                                                                                                                                           | Vérification effectuée                                                                                                                                                                                 | Modifications apportées au résultat                                                                                                           |
| ------- | -------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | --------------------------------------------------------------------------------------------------------------------------------------------- |
| Étape 1 | Assistant IA de code | Aide ciblée à la conception et à l’ajout d’un parcours sécurisé de réinitialisation du mot de passe, en respectant l’architecture existante                                                       | Vérifications PHP, migration additive, tests HTTP (expiration, usage unique, adresse inconnue, quota), test Chromium du fragment                                                                       | Aide intégrée et vérifiée localement sous la responsabilité d’ETU 1; résultats consignés dans ce suivi                                        |
| Étape 2 | Assistant IA de code | Aide ciblée à l’ajout de la vérification d’adresse : jeton haché à usage unique, blocage des accès avant confirmation, changement d’adresse en attente et migration additive de la base existante | Vérifications PHP, migration sans perte de données, tests HTTP (inscription, confirmation, renvoi, quota, jeton expiré ou réutilisé, adresse en attente), connexions de contrôle des comptes existants | Aide intégrée et vérifiée localement sous la responsabilité d’ETU 1; règle d’accès et durée de validité choisies et documentées dans ce suivi |
| Étapes 3 et 4 | Assistant IA de code | Aide ciblée à la traçabilité : journal des actions sensibles réservé à l’admin, historique des statuts de demandes d’argent, migration additive et écrans de consultation avec filtres | Vérifications PHP, migration additive sur la base locale, tests HTTP (journal admin 200, parent 403, échec de connexion journalisé, acceptation avec historique et transaction, seconde décision sans effet, requête forgée d’un ado refusée, suppression et restauration journalisées) | Aide intégrée et vérifiée localement sous la responsabilité d’ETU 1; actions journalisées et transitions de statut choisies et documentées dans ce suivi |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Lors d'un premier échange, l'IA a présenté `demo1234` comme propre uniquement aux comptes de `database/demo.php`. La vérification du hash avec `password_verify()` et la comparaison de la base courante avec `database/data.sql` ont montré qu'il fallait distinguer le script de démo de l'import de données.

---

## Journal de séance

Une ligne par séance de travail.

| Date        | Durée       | Réalisé                                                                                                                                                                                                     | Reste à faire                                         | Blocages                                                                             |
| ----------- | ----------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------- | ------------------------------------------------------------------------------------ |
| 11 Dec 2026 | Non mesurée | Implémentation et tests locaux du mot de passe oublié par ETU 1; mise à jour du suivi et du README.                                                                                                         | Étapes 2 à 6.                                         | Aucun blocage technique.                                                             |
| 11 Dec 2026 | Non mesurée | Vérification de l'adresse e-mail par ETU 1 : schéma, envoi et renvoi du lien, blocage des accès, changement d'adresse en attente, migration additive de la base locale, tests HTTP et mise à jour du suivi. | Étape 3 (journal des actions sensibles) et suivantes. | Aucun blocage; les comptes existants ont été marqués vérifiés sans perte de données. |
| 11 Dec 2026 | Non mesurée | Journal des actions sensibles et historique des statuts par ETU 1 : tables, service d'audit, événements de connexion et de suppression, écran `/admin/journal` avec filtres, historique dans le détail d'une demande, migration additive et tests HTTP. | Commit final et démonstration. | Aucun blocage; la migration a complété l'historique des demandes existantes sans perte de données. |

---

## Répartition du travail pour la partie 1

| Membre           | Principales contributions |
| ---------------- | ------------------------- |
| Membre 1 (ETU 1) | Étapes 1 à 5 : mot de passe oublié, vérification d'adresse, journal des actions sensibles, historique des statuts et tests locaux. |
| Membre 2 (ETU 2) | …                         |

---

## Bilan de la partie 1

**Points réussis :** les trois fonctions de la partie 1 sont opérationnelles : réinitialisation du mot de passe, vérification obligatoire de l'adresse e-mail, journal des actions sensibles et historique des statuts. Les migrations additives conservent les données existantes, et les contrôles d'accès sont appliqués côté serveur.

**Difficultés principales :** conserver une trace lisible après la suppression d'un compte sans écrire de secret, et rendre les migrations rejouables sans perte de données. La reprise de l'historique des demandes existantes a demandé un traitement idempotent.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** un jeton ne doit être stocké que sous forme d'empreinte, à usage unique et avec une expiration; un journal doit conserver l'auteur et le moment de l'action sans jamais recopier de mot de passe; et une action interdite doit être refusée par le serveur, même si le bouton n'est pas affiché.

**Points à reprendre avec l'enseignant :** aucun point bloquant; vérifier que le niveau de détail du journal et de l'historique correspond à la traçabilité attendue.
