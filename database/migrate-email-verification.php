<?php

declare(strict_types=1);

/**
 * Mise à niveau non destructive : suivi de vérification de l'adresse e-mail.
 *
 * Usage :
 *   php database/migrate-email-verification.php                    ajoute les colonnes et la table
 *   php database/migrate-email-verification.php --verify-existing  marque aussi les comptes actuels comme vérifiés
 *
 * L'option --verify-existing sert après l'import d'un jeu de données existant
 * (par exemple database/data.sql) pour ne pas bloquer ses comptes.
 */

if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Ce script s'exécute uniquement en ligne de commande.\n");
}

require __DIR__ . "/../app/bootstrap.php";

use Illuminate\Database\Capsule\Manager as Capsule;

$db = Capsule::connection();
if (!$db->getSchemaBuilder()->hasTable("users")) {
    fwrite(STDERR, "Base non initialisée. Exécuter d'abord php database/migrate.php.\n");
    exit(1);
}

$verifierExistants = in_array("--verify-existing", $argv, true);
$colonnes = array_column($db->select("PRAGMA table_info(users)"), "name");

$db->transaction(function () use ($db, $colonnes, $verifierExistants): void {
    if (!in_array("email_verified_at", $colonnes, true)) {
        $db->statement("ALTER TABLE users ADD COLUMN email_verified_at DATETIME");
    }
    if (!in_array("pending_email", $colonnes, true)) {
        $db->statement("ALTER TABLE users ADD COLUMN pending_email TEXT");
    }

    $db->statement(<<<'SQL'
        CREATE TABLE IF NOT EXISTS email_verification_tokens (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            email       TEXT NOT NULL,
            token_hash  TEXT NOT NULL UNIQUE,
            created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            expires_at  DATETIME NOT NULL,
            used_at     DATETIME
        )
        SQL);
    $db->statement(
        "CREATE INDEX IF NOT EXISTS idx_email_verif_user_created " .
        "ON email_verification_tokens(user_id, created_at)",
    );

    if ($verifierExistants) {
        $nombre = $db->table("users")
            ->whereNull("email_verified_at")
            ->update(["email_verified_at" => date("Y-m-d H:i:s")]);
        echo $nombre . " compte(s) existant(s) marqué(s) comme vérifiés." . PHP_EOL;
    }
});

echo "Colonnes email_verified_at et pending_email et table email_verification_tokens présentes; "
    . "aucune autre donnée n'a été supprimée." . PHP_EOL;
