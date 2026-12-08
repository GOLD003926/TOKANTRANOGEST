# Maquettes des écrans principaux

Ces croquis en texte décrivent la structure des écrans au moment du rendu final. Ils servent de référence pour vérifier la mise en page et les parcours, sans dépendre d'un outil graphique externe.

## 1. Connexion

```
┌──────────────────────────────────────────────┐
│                  Tokantranogest              │
│                                              │
│   Adresse email                              │
│   [ vous@exemple.com                     ]   │
│                                              │
│   Mot de passe                               │
│   [ •••••••••••••                        ]   │
│                                              │
│   [ Se connecter ]                           │
│                                              │
│   Pas encore de compte ? Créer un foyer      │
└──────────────────────────────────────────────┘
```

## 2. Tableau de bord (parent)

```
┌──────────────────────────────────────────────────────────────┐
│ Foyer Démonstration                     [ utilisateur ]      │
│ Tableau de bord                                              │
│                                                              │
│ Période [ Mois courant v ]  Du [ 01/12/2026 ]                │
│ Au [ 31/12/2026 ]                      [ Appliquer ]         │
│                                                              │
│ ┌────────────┐ ┌────────────┐ ┌────────────┐ ┌────────────┐  │
│ │ Solde      │ │ Entrées    │ │ Sorties    │ │ Demandes   │  │
│ │ enveloppes │ │ période    │ │ période    │ │ en attente │  │
│ └────────────┘ └────────────┘ └────────────┘ └────────────┘  │
│                                                              │
│ Évolution sur la période                                     │
│ ┌──────────────────────────────────────────────────────────┐ │
│ │  ■ Entrées   ■ Sorties                                   │ │
│ │      ▇                    ▇                              │ │
│ │  ▇   ▇   ▇   ▇        ▇   ▇        ▇   ▇               │ │
│ │ 01/12 03/12 05/12 ...                                    │ │
│ └──────────────────────────────────────────────────────────┘ │
│                                                              │
│ Dernières transactions                                       │
│ Date       Type     Description        Montant    Actions    │
│ 08/12/2026 Sortie   Courses            42,50      Voir       │
└──────────────────────────────────────────────────────────────┘
```

## 3. Liste des transactions

```
┌──────────────────────────────────────────────────────────────┐
│ Accueil › Transactions                                       │
│ Transactions                              [ Exporter CSV ]  │
│                                                              │
│ Filtres : [Type v] [Du] [Au] [Catégorie v] [Enveloppe v]     │
│           [Membre v] [Rechercher...]        [Filtrer]        │
│                                                              │
│ Date ▲   Type   Description  Catégorie  Destination  Montant │
│ 08/12    Sortie Courses      Alimentation Courses   42,50    │
│ 07/12    Entrée Salaire      Revenus      —        2500,00   │
│ ...                                                          │
│                                       [Préc.] 1 2 3 [Suiv.] │
└──────────────────────────────────────────────────────────────┘
```

Les en-têtes cliquables trient la colonne ; une flèche indique le sens et l'attribut `aria-sort` est renseigné.

## 4. Formulaire de transaction (parent)

```
┌──────────────────────────────────────────────┐
│ Accueil › Transactions › Ajouter             │
│ Ajouter une transaction                      │
│                                              │
│ Type          [ Sortie v ]                   │
│ Montant       [ 42,50    ]                   │
│ Date          [ 08/12/2026 ]                 │
│ Fréquence     [ Ponctuelle v ]               │
│ Catégorie     [ Alimentation v ]             │
│ Enveloppe     [ Courses v ]                  │
│ Description   [ Faire les courses        ]   │
│                                              │
│ [ Enregistrer ]   [ Annuler ]                │
└──────────────────────────────────────────────┘
```

Pendant l'envoi, le bouton passe à l'état « Enregistrer… » et les autres boutons sont désactivés.

## 5. Mon profil

```
┌──────────────────────────────────────────────┐
│ Accueil › Mon profil                         │
│ Mon profil                                   │
│                                              │
│ Nom           Camille Démonstration          │
│ Email         demo.parent@tokantranogest.local│
│ Rôle          Parent principal               │
│                                              │
│ [ Modifier mes informations ]                │
│ [ Changer mon mot de passe ]                 │
└──────────────────────────────────────────────┘
```

## 6. Corbeille (admin)

```
┌──────────────────────────────────────────────────────────────┐
│ Administration › Corbeille                                   │
│ Corbeille des transactions                                   │
│                                                              │
│ Supprimée le   Foyer     Date       Type   Montant   Actions │
│ 08/12 12:30    Foyer 1   01/12      Sortie 42,50     [Restaurer]│
│                                                      [Supprimer]│
│                                                              │
│ [Préc.] 1 2 [Suiv.]                                          │
└──────────────────────────────────────────────────────────────┘
```

La suppression définitive demande une confirmation explicite et n'est accessible qu'aux administrateurs disposant de la permission de suppression des transactions.
