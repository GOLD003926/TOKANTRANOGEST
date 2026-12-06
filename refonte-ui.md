# Refonte UI - Tokantranogest

Objectif : rendre l'application moderne, professionnelle, lisible et responsive (theme clair), sans changer les fonctionnalités ni le périmètre métier.

Principes :
- Conserver PHP/HTML/CSS/JS simples (pas de framework CSS/JS).
- Garder les conventions existantes (helpers, `can()`, `csrf_field()`, PRG, routes inchangées).
- Ne modifier que la présentation (vues/layouts/CSS/JS) sauf micro-ajustements de balisage nécessaires.
- Priorité à la cohérence : mêmes composants sur toutes les pages.

## Tâches

### Tâche 1 - Fondations visuelles + shell applicatif + auth (terminée)
- [x] Définir le design system dans `public/css/style.css` : palette (clair, contexte foyer/budget), variables CSS, typographie, espacements, ombres, rayons, états focus/hover.
- [x] Refaire les composants de base : boutons (primaire/secondaire/danger/ghost), champs, labels, aides/erreurs, alertes flash, cartes, tableaux, badges/statuts, pagination, liens d'action.
- [x] Refaire le layout auth (`layouts/auth.php`) : page centrée, panneau de marque, carte formulaire, responsive.
- [x] Refaire les pages `auth/login` et `auth/register` avec une mise en page claire (titres, hiérarchie, champs, actions).
- [x] Refaire le shell applicatif (`layouts/main.php`) avec en-tête/topbar propre, zone contenu, conteneur large lisible.
- [x] Refaire la navbar (`partials/navbar.php`) : marque, navigation par rôle, état actif, menu utilisateur, comportement mobile (menu repliable).
- [x] Mettre à jour `public/js/app.js` pour le menu mobile (et conserver le filtrage catégories transaction).
- [x] Refaire les pages d'erreur 403/404/500 pour un rendu cohérent.
- [x] Rafraîchissement léger des dashboards (parent/enfant/admin) et de la page foyer pour un premier rendu cohérent après connexion.

### Tâche 2 - Tableaux de bord (terminée)
- [x] Dashboard parent/co-parent : cartes KPI, format montants/devise, section dernières transactions, états vides.
- [x] Dashboard ado/enfant : solde mis en avant, historique et demandes lisibles.
- [x] Dashboard admin : indicateurs plateforme.
- [x] Harmoniser les styles de métriques (`dashboard-*`) et tables de synthèse.
- [x] Actions rapides contextuelles (nouvelle transaction/demande, liens voir tout) selon permissions.

### Tâche 3 - Pages listes et données (terminée)
- [x] Créer un pattern d'en-tête de page (titre + actions principales).
- [x] Transactions : barre de filtres compacte, actions export/import groupées, vue liste/semaine, tableau lisible, actions de ligne.
- [x] Enveloppes/catégories/membres : tableaux, montants, statuts actif/désactivé, actions.
- [x] Demandes/gouts/courses/admin : badges de statut/avis, navigation semaine courses, actions cohérentes.
- [x] Pagination : style compact, état courant clair.

### Tâche 4 - Formulaires (terminée)
- [x] Harmoniser tous les formulaires (foyer, membre, transaction, enveloppe, catégorie, demande, gout, course, import).
- [x] Formulaires présentés en modal centré (overlay/panneau) avec en-tête + fermeture.
- [x] Formulaires longs en étapes (stepper) : inscription, transaction, membre, setup foyer.
- [x] Grilles responsive (2 colonnes desktop, 1 colonne mobile), actions groupées (pas de boutons isolés).
- [x] Messages d'aide/erreur et blocs d'information (solde ado, import CSV).

### Tâche 5 - Finitions et contrôle qualité (terminée)
- [x] Layout sans scroll de page (viewport fixe, contenu adapté) ; scroll interne limité aux zones de données (table/modal) si nécessaire.
- [x] Boutons groupés dans des barres d'actions (pas de boutons isolés sur leur propre ligne).
- [x] Correction cards dashboard/foyer (tailles de texte, hiérarchie, métriques 3/4 colonnes, styles cohérents).
- [x] Page Import/Export améliorée (hub clair : export + import + exemple CSV, actions groupées).
- [x] Pass responsive (dock compact mobile, grilles métriques/filtres/import adaptatives) + focus visible.
- [x] Nettoyage partiel CSS (bloc métriques consolidé, overrides réduits).
- [x] Smoke test HTTP local (login, dashboard, transactions, import/export, foyer) ; test manuel complet par rôle reste recommandé.

## Direction navigation/layout (retenue)
- Remplacement du shell "sidebar gauche / topbar" par une navigation **dock flottant en bas** (icônes + libellés), sans sidebar et sans menu d'en-tête.
- Marque en haut à gauche : logo "maison numérique" (SVG) ramenant au tableau de bord.
- Utilisateur en haut à droite : puce avatar + panneau discret (nom, rôle, déconnexion).
- Les groupes de menu (ex. Finances) s'ouvrent en popover au-dessus du dock.
- Mobile : dock en bas pleine largeur, popovers adaptés, marque/utilisateur compacts.

## Avancement
- 2026-12-06 : création du plan de refonte, démarrage tâche 1.
- 2026-12-06 : tâche 1 réalisée (design system CSS, layout auth, login/register, shell sidebar+topbar responsive, navbar, flash, pagination, erreurs, JS menu mobile). Dashboards et page foyer légèrement harmonisés pour l'atterrissage après connexion.
- 2026-12-06 : tâche 2 réalisée (dashboards parent/ado-enfant/admin). Icône app remplacée par une maison numérique SVG (`public/images/logo-maison-numerique.svg`, `public/favicon.svg`). Refonte layout/navigation : suppression sidebar/topbar, nouveau dock flottant bas + marque flottante + puce utilisateur.
- 2026-12-06 : tâches 3-4 réalisées (pass global). Pages listes en layout `page-screen` (sans scroll de page) avec en-têtes/actions groupées, filtres compacts, tableaux en zone scroll interne, badges/statuts. Formulaires convertis en modals centrés avec stepper pour formulaires longs (inscription, transaction, membre, setup foyer). Boutons regroupés (barres d'actions / footer modal).
- 2026-12-06 : tâche 5 réalisée (pass final). Cards dashboards/foyer corrigées (typographie métriques, hiérarchie, grille 3/4 colonnes). Page Import/Export refaite en hub `page-screen` (export + import + exemple CSV). Ajustements responsive/focus + nettoyage CSS. Smoke test HTTP local OK.
