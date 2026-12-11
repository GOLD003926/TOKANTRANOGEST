<?php

declare(strict_types=1);

if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Ce script s'exécute uniquement en ligne de commande.\n");
}

require __DIR__ . "/../app/bootstrap.php";

use App\Models\Categorie;
use App\Models\DemandeArgent;
use App\Models\Enveloppe;
use App\Models\Foyer;
use App\Models\Gout;
use App\Models\ListeCourse;
use App\Models\Membre;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Capsule\Manager as Capsule;

$db = Capsule::connection();
$tablesRequises = [
    "roles",
    "users",
    "foyers",
    "membres",
    "categories",
    "enveloppes",
    "transactions",
    "demandes_argent",
    "gouts",
    "liste_courses",
];

foreach ($tablesRequises as $table) {
    if (!$db->getSchemaBuilder()->hasTable($table)) {
        fwrite(STDERR, "Base non initialisée. Exécuter d'abord : php database/migrate.php\n");
        exit(1);
    }
}

$comptes = [
    "parent_principal" => ["nom" => "Camille Démonstration", "email" => "demo.parent@tokantranogest.local"],
    "coparent" => ["nom" => "Alex Démonstration", "email" => "demo.coparent@tokantranogest.local"],
    "ado" => ["nom" => "Sam Démonstration", "email" => "demo.ado@tokantranogest.local"],
    "enfant" => ["nom" => "Lou Démonstration", "email" => "demo.enfant@tokantranogest.local"],
];
$motDePasse = "demo1234";
$emails = array_column($comptes, "email");

if (User::query()->whereIn("email", $emails)->exists()) {
    fwrite(
        STDERR,
        "Les comptes de démonstration existent déjà. Pour éviter tout doublon, le script n'a rien modifié.\n",
    );
    exit(1);
}

$codesRoles = array_keys($comptes);
$roles = Role::query()->whereIn("code", $codesRoles)->pluck("id", "code")->all();
if (count($roles) !== count($codesRoles)) {
    fwrite(STDERR, "Un ou plusieurs rôles manquent. Vérifier seed.sql puis réinitialiser la base.\n");
    exit(1);
}

$foyer = $db->transaction(function () use ($comptes, $motDePasse, $roles): Foyer {
    $foyer = Foyer::query()->create([
        "nom" => "Foyer de démonstration",
        "devise" => "Ar",
        "nb_adultes" => 2,
        "nb_enfants" => 2,
    ]);

    $membres = [];
    foreach ($comptes as $roleCode => $compte) {
        $utilisateur = User::query()->create([
            "nom" => $compte["nom"],
            "email" => $compte["email"],
            "password" => password_hash($motDePasse, PASSWORD_DEFAULT),
            "role_id" => $roles[$roleCode],
            "actif" => true,
            "email_verified_at" => date("Y-m-d H:i:s"),
        ]);
        $membres[$roleCode] = Membre::query()->create([
            "user_id" => $utilisateur->id,
            "foyer_id" => $foyer->id,
            "date_naissance" => match ($roleCode) {
                "ado" => "2010-05-12",
                "enfant" => "2016-09-03",
                default => null,
            },
        ]);
        $membres[$roleCode] = [
            "user" => $utilisateur,
            "membre" => $membres[$roleCode],
        ];
    }

    $courses = Enveloppe::query()->create([
        "foyer_id" => $foyer->id,
        "nom" => "Courses",
        "budget_prevu" => 200000,
    ]);
    Enveloppe::query()->create([
        "foyer_id" => $foyer->id,
        "nom" => "Vacances",
        "budget_prevu" => 150000,
    ]);

    $categorieSalaire = Categorie::query()
        ->whereNull("foyer_id")
        ->where("nom", "Salaire")
        ->where("type", "entree")
        ->firstOrFail();
    $categorieAlimentation = Categorie::query()
        ->whereNull("foyer_id")
        ->where("nom", "Alimentation")
        ->where("type", "sortie")
        ->firstOrFail();
    $categorieArgentPoche = Categorie::query()
        ->whereNull("foyer_id")
        ->where("nom", "Argent de poche")
        ->where("type", "entree")
        ->firstOrFail();
    $aujourdhui = new DateTimeImmutable("today");
    $dateTransaction = $aujourdhui->format("Y-m-d");
    $parentId = (int) $membres["parent_principal"]["user"]->id;

    Transaction::query()->create([
        "foyer_id" => $foyer->id,
        "type" => "entree",
        "montant" => 800000,
        "frequence" => "mensuelle",
        "description" => "Salaire mensuel",
        "date_transaction" => $dateTransaction,
        "enveloppe_id" => $courses->id,
        "categorie_id" => $categorieSalaire->id,
        "auteur_id" => $parentId,
    ]);
    Transaction::query()->create([
        "foyer_id" => $foyer->id,
        "type" => "sortie",
        "montant" => 45000,
        "frequence" => "ponctuelle",
        "description" => "Courses de la semaine",
        "date_transaction" => $dateTransaction,
        "enveloppe_id" => $courses->id,
        "categorie_id" => $categorieAlimentation->id,
        "auteur_id" => $parentId,
    ]);

    foreach (["ado" => 15000, "enfant" => 5000] as $roleCode => $montant) {
        Transaction::query()->create([
            "foyer_id" => $foyer->id,
            "type" => "entree",
            "montant" => $montant,
            "frequence" => "ponctuelle",
            "description" => "Argent de poche",
            "date_transaction" => $dateTransaction,
            "categorie_id" => $categorieArgentPoche->id,
            "membre_id" => $membres[$roleCode]["membre"]->id,
            "auteur_id" => $parentId,
        ]);
    }

    Transaction::query()->create([
        "foyer_id" => $foyer->id,
        "type" => "sortie",
        "montant" => 2500,
        "frequence" => "ponctuelle",
        "description" => "Goûter",
        "date_transaction" => $dateTransaction,
        "membre_id" => $membres["ado"]["membre"]->id,
        "auteur_id" => (int) $membres["ado"]["user"]->id,
    ]);

    foreach ([
        ["role" => "ado", "montant" => 10000, "motif" => "Sortie scolaire"],
        ["role" => "enfant", "montant" => 3000, "motif" => "Petit jeu"],
    ] as $demande) {
        DemandeArgent::query()->create([
            "foyer_id" => $foyer->id,
            "membre_id" => $membres[$demande["role"]]["membre"]->id,
            "montant" => $demande["montant"],
            "motif" => $demande["motif"],
        ]);
    }

    Gout::query()->create([
        "membre_id" => $membres["ado"]["membre"]->id,
        "aliment" => "Arachides",
        "avis" => "allergie",
    ]);
    Gout::query()->create([
        "membre_id" => $membres["enfant"]["membre"]->id,
        "aliment" => "Bananes",
        "avis" => "aime",
    ]);

    $semaineDebut = $aujourdhui->modify("monday this week")->format("Y-m-d");
    ListeCourse::query()->create([
        "foyer_id" => $foyer->id,
        "semaine_debut" => $semaineDebut,
        "article" => "Riz",
        "quantite" => 5,
        "prix_estime" => 4000,
        "achete" => false,
        "ajoute_par" => $parentId,
    ]);
    ListeCourse::query()->create([
        "foyer_id" => $foyer->id,
        "semaine_debut" => $semaineDebut,
        "article" => "Fruits",
        "quantite" => 3,
        "prix_estime" => 2500,
        "achete" => true,
        "ajoute_par" => (int) $membres["coparent"]["user"]->id,
    ]);

    return $foyer;
});

echo "Foyer de démonstration créé (ID {$foyer->id}).\n";
echo "Comptes du foyer (mot de passe commun : {$motDePasse}) :\n";
foreach ($comptes as $compte) {
    echo "  {$compte["email"]}\n";
}
echo "Le compte admin plateforme est créé séparément par database/migrate.php.\n";
