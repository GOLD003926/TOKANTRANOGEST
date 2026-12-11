# TODO — Fonctionnalités manquantes

Comparaison du suivi `Avancement_binome_niveau3_partie1.md` avec le projet Tokantranogest. Les cases `[ ]` restent à faire; les cases `[x]` correspondent aux tâches réalisées et testées localement.

## Correspondances métier déjà adoptées

Le suivi `Flightphp-Avancement-20261208.md` documente les équivalences retenues pour Tokantranogest : une **transaction** joue le rôle du produit; une **demande d’argent acceptée**, qui génère une transaction liée, joue le rôle de la commande et de sa ligne. Ces fonctions existent déjà; elles ne sont donc pas listées comme tâches manquantes.

## 1. Mot de passe oublié — implémenté, tests locaux passés

- [x] Ajouter une page et une route de demande de réinitialisation.
- [x] Répondre par le même message que l’adresse existe ou non, afin de ne pas révéler les comptes enregistrés.
- [x] Générer un jeton aléatoire, ne stocker qu’une empreinte du jeton et enregistrer son expiration.
- [x] Envoyer un lien de réinitialisation par une méthode simulée documentée.
- [x] Ajouter la page de saisie du nouveau mot de passe et vérifier le jeton côté serveur.
- [x] Rendre le jeton expiré ou déjà utilisé inutilisable; invalider le jeton dans la même opération que la mise à jour du mot de passe.
- [x] Limiter le nombre de demandes à trois par compte sur une heure.
- [x] Documenter la durée de validité, le stockage haché du jeton et le mécanisme d’envoi retenus.
- [x] Tester les jetons expirés et réutilisés, les adresses inconnues et les demandes répétées.

La boîte simulée est `storage/mail/outbox.log` (hors du répertoire public et ignorée par Git). Le lien place le jeton dans le fragment pour qu’il n’apparaisse pas dans les journaux d’accès HTTP. Le test local vérifie le flux complet et le navigateur Chromium confirme le transfert du jeton du fragment vers le champ caché.

## 2. Vérification de l’adresse e-mail — implémenté, tests locaux passés

- [x] Ajouter au schéma le suivi de vérification de l’adresse et les données de jeton nécessaires.
- [x] Envoyer un lien de vérification à l’inscription et permettre son renvoi.
- [x] Définir puis appliquer les accès autorisés avant vérification.
- [x] Pour un changement d’adresse, conserver l’adresse actuelle jusqu’à la vérification de la nouvelle.
- [x] Ajouter des contrôles côté serveur contre les jetons expirés, réutilisés ou associés à une autre adresse.
- [x] Tester l’inscription, le renvoi du lien, les accès avant vérification et le changement d’adresse.

Colonnes `users.email_verified_at` et `users.pending_email`, table `email_verification_tokens` (adresse visée, empreinte SHA-256, expiration, usage unique). Même boîte simulée que la réinitialisation (`storage/mail/outbox.log`), lien à 24 heures et trois envois par heure et par compte. Avant vérification, seuls `/verifier-email`, le profil et la déconnexion restent accessibles; le reste est redirigé. La mise à niveau d’une base existante se fait par `php database/migrate-email-verification.php --verify-existing`, sans perte de données.

## 3. Journal des actions sensibles — implémenté, tests locaux passés

- [x] Ajouter au schéma une table de journal adaptée au projet (acteur, action, cible et date; métadonnées limitées aux besoins).
- [x] Enregistrer les échecs de connexion sans écrire de mot de passe ni de jeton.
- [x] Enregistrer les suppressions logiques et définitives.
- [x] Enregistrer les changements de rôle lorsqu’ils sont possibles.
- [x] Ajouter une page `/admin/journal`, protégée côté serveur au rôle administrateur.
- [x] Ajouter pagination et filtres par action, utilisateur et date.
- [x] Vérifier qu’aucun mot de passe, hash de mot de passe, jeton ou autre secret n’est journalisé.
- [x] Tester l’accès au journal avec un compte non administrateur (403 attendu) et vérifier les événements enregistrés.

Table `audit_logs` : `user_id` nullable, copie de `acteur_nom` et `acteur_email` pour rester lisible après suppression du compte, action, cible, détails courts, adresse IP et date. Actions journalisées : échec de connexion (adresse inconnue, mot de passe erroné, compte désactivé), suppression logique, restauration et suppression définitive d’une transaction, suppression d’un membre, désactivation d’un membre, suppression d’un foyer, activation et désactivation d’un compte. La constante `CHANGEMENT_ROLE` est prévue, mais aucune page ne permet actuellement de changer le rôle d’un utilisateur; l’événement sera journalisé si cette fonction est ajoutée. Aucun mot de passe, hash ou jeton n’y est écrit. Page `/admin/journal` avec filtres action, auteur, date de début et date de fin, pagination de 15 lignes.

## 4. Historique des statuts des demandes — implémenté, tests locaux passés

Les demandes d’argent sont l’équivalent retenu des commandes. Leur statut courant (`en_attente`, `accepte`, `refuse`), l’auteur et la date du traitement sont déjà enregistrés. Le service empêche aussi de traiter une demande déjà traitée. En revanche, aucun journal ne conserve les événements de changement de statut.

- [x] Ajouter une table d’historique contenant la demande, l’ancien statut, le nouveau statut, l’utilisateur et la date.
- [x] Enregistrer automatiquement chaque décision d’acceptation ou de refus dans la même transaction que la mise à jour de la demande (et la transaction financière en cas d’acceptation).
- [x] Afficher l’historique chronologique sur la page de détail d’une demande.
- [x] Tester qu’une décision autorisée apparaît dans l’historique, qu’une deuxième décision ne crée pas de nouvel événement et qu’un utilisateur non autorisé ne peut pas traiter la demande.

Table `demande_statut_historique` : demande, ancien statut (`NULL` à la création), nouveau statut, utilisateur, commentaire et date. Les transitions autorisées sont limitées à `en_attente → accepte` et `en_attente → refuse` dans `DemandeArgentService::TRANSITIONS`. La migration additive `php database/migrate-tracabilite.php` complète l’historique des demandes déjà en base sans perte de données.

## 5. Tests de sécurité à réaliser pour ces fonctions

- [x] Un jeton de réinitialisation expiré est refusé avec un message clair (test local).
- [x] Un jeton déjà utilisé est refusé (test local).
- [x] Une demande avec une adresse inconnue affiche le même message qu’une adresse connue (test local).
- [x] Des demandes rapprochées déclenchent la limite prévue (test local).
- [x] Un jeton de vérification d’adresse expiré est refusé (test local).
- [x] Un jeton de vérification déjà utilisé est refusé (test local).
- [x] Le renvoi d’un lien de vérification est limité à trois envois par heure (test local).
- [x] Une adresse en attente de vérification ne peut pas être reprise par un autre compte (test local).
- [x] Un compte non vérifié est redirigé vers `/verifier-email` sur les pages du foyer (test local).
- [x] Un compte non administrateur ne peut pas consulter le journal (403).
- [x] Un changement de statut non autorisé est refusé côté serveur.
- [x] Ajouter les résultats constatés et les autres tests effectués au suivi d’avancement après exécution.

Résultats locaux : `/admin/journal` répond 200 pour l’admin et 403 pour un parent; un échec de connexion avec une adresse inconnue crée une entrée `connexion_echec` sans mot de passe; une acceptation de demande crée l’événement d’historique et la transaction d’entrée dans la même opération; une seconde décision ne change ni le statut ni l’historique; un ado qui forge `POST /demandes/{id}/accepter` reçoit 403; la suppression puis la restauration d’une transaction apparaissent dans le journal.

## 6. Jalon de la partie 1 — prêt pour la démonstration

- [x] Réaliser et tester les fonctions retenues avant de les présenter en démonstration.
- [x] Mettre à jour `README.md` avec la méthode d’envoi simulé et la migration d’une base existante.
- [x] Mettre à jour `database/schema.sql`; aucune donnée de démonstration supplémentaire n’est requise dans `seed.sql`.
- [x] Vérifier et enregistrer les résultats locaux des tests de sécurité de la réinitialisation.
- [x] Préparer un commit lisible contenant les changements livrés et les documents de suivi.

## Éléments déjà présents (non listés comme tâches manquantes)

- Le projet possède un tableau de bord, un profil, des retours utilisateur et la suppression logique des transactions (`deleted_at`).
- Correspondance documentée : une transaction remplit le rôle de produit; une demande acceptée et sa transaction liée remplissent le rôle de commande et de ligne.
- Le statut courant d’une demande, son traitement par un parent, sa date de traitement et le refus d’un second traitement sont gérés; l’historique des événements est désormais ajouté par la table `demande_statut_historique`.
