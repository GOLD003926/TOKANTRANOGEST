# TODO — Fonctionnalités manquantes

Comparaison du suivi `Avancement_binome_niveau3_partie1.md` avec le projet Tokantranogest. Les cases ci-dessous concernent les fonctions absentes ou à valider; elles ne signifient pas que les tâches ont déjà été réalisées.

## Correspondances métier déjà adoptées

Le suivi `Flightphp-Avancement-20261208.md` documente les équivalences retenues pour Tokantranogest : une **transaction** joue le rôle du produit; une **demande d’argent acceptée**, qui génère une transaction liée, joue le rôle de la commande et de sa ligne. Ces fonctions existent déjà; elles ne sont donc pas listées comme tâches manquantes.

## 1. Mot de passe oublié — absent

- [ ] Ajouter une page et une route de demande de réinitialisation.
- [ ] Répondre par le même message que l’adresse existe ou non, afin de ne pas révéler les comptes enregistrés.
- [ ] Générer un jeton aléatoire, ne stocker qu’une empreinte du jeton et enregistrer son expiration.
- [ ] Envoyer un lien de réinitialisation par une méthode réelle ou simulée, à choisir et documenter.
- [ ] Ajouter la page de saisie du nouveau mot de passe et vérifier le jeton côté serveur.
- [ ] Rendre le jeton expiré ou déjà utilisé inutilisable; invalider le jeton dans la même opération que la mise à jour du mot de passe.
- [ ] Limiter le nombre de demandes par adresse ou par période.
- [ ] Documenter la durée de validité, le stockage haché du jeton et le mécanisme d’envoi retenus.
- [ ] Tester les jetons expirés et réutilisés, les adresses inconnues et les demandes répétées.

## 2. Vérification de l’adresse e-mail — absente

- [ ] Ajouter au schéma le suivi de vérification de l’adresse et les données de jeton nécessaires.
- [ ] Envoyer un lien de vérification à l’inscription et permettre son renvoi.
- [ ] Définir puis appliquer les accès autorisés avant vérification.
- [ ] Pour un changement d’adresse, conserver l’adresse actuelle jusqu’à la vérification de la nouvelle.
- [ ] Ajouter des contrôles côté serveur contre les jetons expirés, réutilisés ou associés à une autre adresse.
- [ ] Tester l’inscription, le renvoi du lien, les accès avant vérification et le changement d’adresse.

## 3. Journal des actions sensibles — absent

- [ ] Ajouter au schéma une table de journal adaptée au projet (acteur, action, cible et date; métadonnées limitées aux besoins).
- [ ] Enregistrer les échecs de connexion sans écrire de mot de passe ni de jeton.
- [ ] Enregistrer les suppressions logiques et définitives.
- [ ] Enregistrer les changements de rôle lorsqu’ils sont possibles.
- [ ] Ajouter une page `/admin/journal`, protégée côté serveur au rôle administrateur.
- [ ] Ajouter pagination et filtres par action, utilisateur et date.
- [ ] Vérifier qu’aucun mot de passe, hash de mot de passe, jeton ou autre secret n’est journalisé.
- [ ] Tester l’accès au journal avec un compte non administrateur (403 attendu) et vérifier les événements enregistrés.

## 4. Historique des statuts des demandes — absent

Les demandes d’argent sont l’équivalent retenu des commandes. Leur statut courant (`en_attente`, `accepte`, `refuse`), l’auteur et la date du traitement sont déjà enregistrés. Le service empêche aussi de traiter une demande déjà traitée. En revanche, aucun journal ne conserve les événements de changement de statut.

- [ ] Ajouter une table d’historique contenant la demande, l’ancien statut, le nouveau statut, l’utilisateur et la date.
- [ ] Enregistrer automatiquement chaque décision d’acceptation ou de refus dans la même transaction que la mise à jour de la demande (et la transaction financière en cas d’acceptation).
- [ ] Afficher l’historique chronologique sur la page de détail d’une demande.
- [ ] Tester qu’une décision autorisée apparaît dans l’historique, qu’une deuxième décision ne crée pas de nouvel événement et qu’un utilisateur non autorisé ne peut pas traiter la demande.

## 5. Tests de sécurité à réaliser pour ces fonctions

- [ ] Un jeton de réinitialisation expiré est refusé avec un message clair.
- [ ] Un jeton déjà utilisé est refusé.
- [ ] Une demande avec une adresse inconnue affiche le même message qu’une adresse connue.
- [ ] Des demandes rapprochées déclenchent la limite prévue.
- [ ] Un compte non administrateur ne peut pas consulter le journal (403).
- [ ] Un changement de statut non autorisé est refusé côté serveur.
- [ ] Ajouter les résultats constatés et les autres tests effectués au suivi d’avancement après exécution.

## 6. Jalon de la partie 1 — en attente

- [ ] Réaliser et tester les fonctions retenues avant de les présenter en démonstration.
- [ ] Mettre à jour `README.md` avec l’installation, les comptes de démonstration et la méthode d’envoi des e-mails retenue.
- [ ] Mettre à jour `database/schema.sql` et `database/seed.sql` si de nouvelles tables ou données sont nécessaires.
- [ ] Vérifier et enregistrer les résultats des tests de sécurité.
- [ ] Préparer un commit lisible contenant les changements livrés et les documents de suivi.

## Éléments déjà présents (non listés comme tâches manquantes)

- Le projet possède un tableau de bord, un profil, des retours utilisateur et la suppression logique des transactions (`deleted_at`).
- Correspondance documentée : une transaction remplit le rôle de produit; une demande acceptée et sa transaction liée remplissent le rôle de commande et de ligne.
- Le statut courant d’une demande, son traitement par un parent, sa date de traitement et le refus d’un second traitement sont déjà gérés; seul l’historique des événements reste à ajouter.
