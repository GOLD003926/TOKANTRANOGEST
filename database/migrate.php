<?php

declare(strict_types=1);

/**
 * Initialise la base SQLite : schema.sql, seed.sql, puis création de l'admin par défaut.
 *
 * Usage :
 *   php database/migrate.php            première initialisation
 *   php database/migrate.php --fresh    supprime tout et recrée la base
 */

if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Ce script s'exécute uniquement en ligne de commande.\n");
}

require __DIR__ . "/../app/bootstrap.php";

use Illuminate\Database\Capsule\Manager as Capsule;

$config = Flight::get("config");
$db = Capsule::connection();
$fresh = in_array("--fresh", $argv, true);

$out = static function (string $message): void {
    echo $message . PHP_EOL;
};

// ------------------------------------------------------------
// Base déjà initialisée ?
// ------------------------------------------------------------
if ($db->getSchemaBuilder()->hasTable("users") && !$fresh) {
    $out("La base est déjà initialisée.");
    $out('Utiliser "php database/migrate.php --fresh" pour la recréer (toutes les données seront perdues).');
    exit(1);
}

// ------------------------------------------------------------
// Option --fresh : suppression des vues puis des tables
// ------------------------------------------------------------
if ($fresh) {
    $out("Suppression des objets existants...");

    $db->statement("PRAGMA foreign_keys = OFF");

    $views = $db->select("SELECT name FROM sqlite_master WHERE type = 'view'");
    foreach ($views as $view) {
        $db->statement('DROP VIEW IF EXISTS "' . $view->name . '"');
    }

    $tables = $db->select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'");
    foreach ($tables as $table) {
        $db->statement('DROP TABLE IF EXISTS "' . $table->name . '"');
    }

    $db->statement("PRAGMA foreign_keys = ON");
}

// ------------------------------------------------------------
// Exécution de schema.sql puis seed.sql
// ------------------------------------------------------------
try {
    $db->transaction(function () use ($db, $out, $config) {
        foreach (["schema.sql", "seed.sql"] as $file) {
            $path = __DIR__ . "/" . $file;

            if (!is_file($path)) {
                throw new RuntimeException("Fichier introuvable : $file");
            }

            $out("Exécution de $file...");
            $db->unprepared(file_get_contents($path));
        }

        // --------------------------------------------------------
        // Admin par défaut (le mot de passe doit être haché en PHP)
        // --------------------------------------------------------
        $admin = $config["admin"];
        $roleId = $db->table("roles")->where("code", "admin")->value("id");

        if ($roleId === null) {
            throw new RuntimeException("Le rôle 'admin' est absent : vérifier seed.sql.");
        }

        $db->table("users")->insert([
            "nom" => $admin["nom"],
            "email" => $admin["email"],
            "password" => password_hash($admin["password"], PASSWORD_DEFAULT),
            "role_id" => $roleId,
            "actif" => 1,
            "email_verified_at" => date("Y-m-d H:i:s"),
        ]);
    });
} catch (Throwable $e) {
    $out("Échec de la migration : " . $e->getMessage());
    exit(1);
}

// ------------------------------------------------------------
// Récapitulatif
// ------------------------------------------------------------
$out("");
$out("Base initialisée.");
foreach (["roles", "users", "menu", "menu_role", "permissions", "categories"] as $table) {
    $out(sprintf("  %-12s %d ligne(s)", $table, $db->table($table)->count()));
}

$out("");
$out("Compte administrateur :");
$out("  email        : " . $config["admin"]["email"]);
$out("  mot de passe : " . $config["admin"]["password"]);
$out("Penser à changer ce mot de passe après la première connexion.");
