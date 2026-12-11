<?php

use App\Controllers\AuthController;
use App\Controllers\AdminController;
use App\Controllers\CategorieController;
use App\Controllers\CourseController;
use App\Controllers\DashboardController;
use App\Controllers\DemandeArgentController;
use App\Controllers\EmailVerificationController;
use App\Controllers\EnveloppeController;
use App\Controllers\FoyerController;
use App\Controllers\GoutController;
use App\Controllers\ImportExportController;
use App\Controllers\MembreController;
use App\Controllers\ProfilController;
use App\Controllers\TransactionController;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GuestMiddleware;
use App\Middleware\PermissionMiddleware;
use App\Middleware\RoleMiddleware;
use App\Middleware\VerifiedEmailMiddleware;
use App\Services\AuthService;

Flight::route("GET /", function () {
    redirect_to(AuthService::check() ? "/dashboard" : "/login");
});

// Pages réservées aux visiteurs non connectés
Flight::group(
    "",
    function () {
        Flight::route("GET /login", [AuthController::class, "showLogin"]);
        Flight::route("POST /login", [AuthController::class, "login"]);
        Flight::route("GET /mot-de-passe-oublie", [AuthController::class, "showForgotPassword"]);
        Flight::route("POST /mot-de-passe-oublie", [AuthController::class, "requestPasswordReset"]);
        Flight::route("GET /reinitialiser-mot-de-passe", [AuthController::class, "showResetPassword"]);
        Flight::route("POST /reinitialiser-mot-de-passe", [AuthController::class, "resetPassword"]);
        Flight::route("GET /register", [AuthController::class, "showRegister"]);
        Flight::route("POST /register", [AuthController::class, "register"]);
    },
    [new GuestMiddleware(), new CsrfMiddleware()],
);

// Lien de vérification d'adresse : utilisable connecté ou depuis un autre navigateur
Flight::group(
    "",
    function () {
        Flight::route("GET /verification-email", [EmailVerificationController::class, "show"]);
        Flight::route("POST /verification-email", [EmailVerificationController::class, "confirmer"]);
    },
    [new CsrfMiddleware()],
);

// Compte non vérifié : page d'attente et renvoi du lien
Flight::group(
    "",
    function () {
        Flight::route("GET /verifier-email", [EmailVerificationController::class, "attente"]);
        Flight::route("POST /verifier-email/renvoyer", [EmailVerificationController::class, "renvoyer"]);
    },
    [new AuthMiddleware(), new CsrfMiddleware()],
);

// Pages réservées aux utilisateurs connectés
Flight::group(
    "",
    function () {
        Flight::route("POST /logout", [AuthController::class, "logout"]);
        Flight::route("GET /dashboard", [DashboardController::class, "index"]);
        Flight::route("GET /profil", [ProfilController::class, "show"]);
        Flight::route("GET /profil/edit", [ProfilController::class, "edit"]);
        Flight::route("POST /profil", [ProfilController::class, "update"]);
        Flight::route("GET /profil/mot-de-passe", [ProfilController::class, "editPassword"]);
        Flight::route("POST /profil/mot-de-passe", [ProfilController::class, "updatePassword"]);
        Flight::route("GET /profil/preferences", [ProfilController::class, "preferences"]);
        Flight::route("POST /profil/preferences", [ProfilController::class, "updatePreferences"]);

        Flight::group(
            "",
            function () {
                Flight::route("GET /admin/foyers", [AdminController::class, "foyers"]);
            },
            [
                new RoleMiddleware(["admin"]),
                new PermissionMiddleware("foyers", "voir"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("POST /admin/foyers/@id/supprimer", [AdminController::class, "destroyFoyer"]);
            },
            [
                new RoleMiddleware(["admin"]),
                new PermissionMiddleware("foyers", "supprimer"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /admin/users", [AdminController::class, "users"]);
            },
            [
                new RoleMiddleware(["admin"]),
                new PermissionMiddleware("users", "voir"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("POST /admin/users/@id/statut", [AdminController::class, "changerStatutUtilisateur"]);
            },
            [
                new RoleMiddleware(["admin"]),
                new PermissionMiddleware("users", "modifier"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /admin/corbeille", [AdminController::class, "corbeille"]);
            },
            [
                new RoleMiddleware(["admin"]),
                new PermissionMiddleware("transactions", "supprimer"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("POST /admin/corbeille/@id/restaurer", [AdminController::class, "restaurerTransaction"]);
                Flight::route("POST /admin/corbeille/@id/supprimer", [AdminController::class, "supprimerDefinitivementTransaction"]);
            },
            [
                new RoleMiddleware(["admin"]),
                new PermissionMiddleware("transactions", "supprimer"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /admin/journal", [AdminController::class, "journal"]);
            },
            [
                new RoleMiddleware(["admin"]),
                new PermissionMiddleware("journal", "voir"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /foyer", [FoyerController::class, "index"]);
            },
            [
                new RoleMiddleware(["parent_principal", "coparent"]),
                new PermissionMiddleware("foyers", "voir"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /foyer/edit", [FoyerController::class, "edit"]);
                Flight::route("POST /foyer", [FoyerController::class, "update"]);
            },
            [
                new RoleMiddleware(["parent_principal"]),
                new PermissionMiddleware("foyers", "modifier"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /foyer/setup", [FoyerController::class, "setup"]);
                Flight::route("POST /foyer/setup", [MembreController::class, "storeSetup"]);
            },
            [
                new RoleMiddleware(["parent_principal"]),
                new PermissionMiddleware("membres", "creer"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /membres", [MembreController::class, "index"]);
            },
            [
                new RoleMiddleware(["parent_principal", "coparent"]),
                new PermissionMiddleware("membres", "voir"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /membres/create", [MembreController::class, "create"]);
                Flight::route("POST /membres", [MembreController::class, "store"]);
            },
            [
                new RoleMiddleware(["parent_principal"]),
                new PermissionMiddleware("membres", "creer"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /membres/@id/edit", [MembreController::class, "edit"]);
                Flight::route("POST /membres/@id", [MembreController::class, "update"]);
                Flight::route("POST /membres/@id/desactiver", [MembreController::class, "deactivate"]);
            },
            [
                new RoleMiddleware(["parent_principal"]),
                new PermissionMiddleware("membres", "modifier"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("POST /membres/@id/supprimer", [MembreController::class, "destroy"]);
            },
            [
                new RoleMiddleware(["parent_principal"]),
                new PermissionMiddleware("membres", "supprimer"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /categories", [CategorieController::class, "index"]);
            },
            [
                new RoleMiddleware(["parent_principal", "coparent"]),
                new PermissionMiddleware("categories", "voir"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /categories/create", [CategorieController::class, "create"]);
                Flight::route("POST /categories", [CategorieController::class, "store"]);
            },
            [
                new RoleMiddleware(["parent_principal", "coparent"]),
                new PermissionMiddleware("categories", "creer"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /categories/@id/edit", [CategorieController::class, "edit"]);
                Flight::route("POST /categories/@id", [CategorieController::class, "update"]);
            },
            [
                new RoleMiddleware(["parent_principal", "coparent"]),
                new PermissionMiddleware("categories", "modifier"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("POST /categories/@id/supprimer", [CategorieController::class, "destroy"]);
            },
            [
                new RoleMiddleware(["parent_principal"]),
                new PermissionMiddleware("categories", "supprimer"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /courses", [CourseController::class, "index"]);
            },
            [
                new RoleMiddleware(["parent_principal", "coparent"]),
                new PermissionMiddleware("courses", "voir"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /courses/create", [CourseController::class, "create"]);
                Flight::route("POST /courses", [CourseController::class, "store"]);
            },
            [
                new RoleMiddleware(["parent_principal", "coparent"]),
                new PermissionMiddleware("courses", "creer"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /courses/@id/edit", [CourseController::class, "edit"]);
                Flight::route("POST /courses/@id", [CourseController::class, "update"]);
                Flight::route("POST /courses/@id/achete", [CourseController::class, "toggleAchete"]);
            },
            [
                new RoleMiddleware(["parent_principal", "coparent"]),
                new PermissionMiddleware("courses", "modifier"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("POST /courses/@id/supprimer", [CourseController::class, "destroy"]);
            },
            [
                new RoleMiddleware(["parent_principal", "coparent"]),
                new PermissionMiddleware("courses", "supprimer"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /enveloppes", [EnveloppeController::class, "index"]);
            },
            [
                new RoleMiddleware(["parent_principal", "coparent"]),
                new PermissionMiddleware("enveloppes", "voir"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /enveloppes/create", [EnveloppeController::class, "create"]);
                Flight::route("POST /enveloppes", [EnveloppeController::class, "store"]);
            },
            [
                new RoleMiddleware(["parent_principal", "coparent"]),
                new PermissionMiddleware("enveloppes", "creer"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /enveloppes/@id/edit", [EnveloppeController::class, "edit"]);
                Flight::route("POST /enveloppes/@id", [EnveloppeController::class, "update"]);
            },
            [
                new RoleMiddleware(["parent_principal", "coparent"]),
                new PermissionMiddleware("enveloppes", "modifier"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("POST /enveloppes/@id/supprimer", [EnveloppeController::class, "destroy"]);
            },
            [
                new RoleMiddleware(["parent_principal"]),
                new PermissionMiddleware("enveloppes", "supprimer"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /transactions", [TransactionController::class, "index"]);
                Flight::route("GET /transactions/@id:[0-9]+", [TransactionController::class, "show"]);
            },
            [
                new RoleMiddleware(["parent_principal", "coparent", "ado"]),
                new PermissionMiddleware("transactions", "voir"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /gouts", [GoutController::class, "index"]);
            },
            [
                new RoleMiddleware(["parent_principal", "coparent", "ado", "enfant"]),
                new PermissionMiddleware("gouts", "voir"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /gouts/create", [GoutController::class, "create"]);
                Flight::route("POST /gouts", [GoutController::class, "store"]);
            },
            [
                new RoleMiddleware(["parent_principal", "coparent", "ado", "enfant"]),
                new PermissionMiddleware("gouts", "creer"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /gouts/@id/edit", [GoutController::class, "edit"]);
                Flight::route("POST /gouts/@id", [GoutController::class, "update"]);
            },
            [
                new RoleMiddleware(["parent_principal", "coparent", "ado", "enfant"]),
                new PermissionMiddleware("gouts", "modifier"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("POST /gouts/@id/supprimer", [GoutController::class, "destroy"]);
            },
            [
                new RoleMiddleware(["parent_principal", "coparent", "ado", "enfant"]),
                new PermissionMiddleware("gouts", "supprimer"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /demandes", [DemandeArgentController::class, "index"]);
                Flight::route("GET /demandes/@id:[0-9]+", [DemandeArgentController::class, "show"]);
            },
            [
                new RoleMiddleware(["parent_principal", "coparent", "ado", "enfant"]),
                new PermissionMiddleware("demandes", "voir"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /demandes/create", [DemandeArgentController::class, "create"]);
                Flight::route("POST /demandes", [DemandeArgentController::class, "store"]);
            },
            [
                new RoleMiddleware(["ado", "enfant"]),
                new PermissionMiddleware("demandes", "creer"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("POST /demandes/@id/accepter", [DemandeArgentController::class, "accepter"]);
                Flight::route("POST /demandes/@id/refuser", [DemandeArgentController::class, "refuser"]);
            },
            [
                new RoleMiddleware(["parent_principal", "coparent"]),
                new PermissionMiddleware("demandes", "valider"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /transactions/create", [TransactionController::class, "create"]);
                Flight::route("POST /transactions", [TransactionController::class, "store"]);
            },
            [
                new RoleMiddleware(["parent_principal", "coparent", "ado"]),
                new PermissionMiddleware("transactions", "creer"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /transactions/@id/edit", [TransactionController::class, "edit"]);
                Flight::route("POST /transactions/@id:[0-9]+", [TransactionController::class, "update"]);
            },
            [
                new RoleMiddleware(["parent_principal", "coparent"]),
                new PermissionMiddleware("transactions", "modifier"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("POST /transactions/@id/supprimer", [TransactionController::class, "destroy"]);
            },
            [
                new RoleMiddleware(["parent_principal"]),
                new PermissionMiddleware("transactions", "supprimer"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /transactions/export", [ImportExportController::class, "export"]);
            },
            [
                new RoleMiddleware(["parent_principal", "coparent"]),
                new PermissionMiddleware("import_export", "exporter"),
            ],
        );

        Flight::group(
            "",
            function () {
                Flight::route("GET /transactions/import", [ImportExportController::class, "index"]);
                Flight::route("GET /transactions/import/exemple", [ImportExportController::class, "exemple"]);
                Flight::route("POST /transactions/import", [ImportExportController::class, "importer"]);
            },
            [
                new RoleMiddleware(["parent_principal", "coparent"]),
                new PermissionMiddleware("import_export", "importer"),
            ],
        );
    },
    [new AuthMiddleware(), new CsrfMiddleware(), new VerifiedEmailMiddleware()],
);
