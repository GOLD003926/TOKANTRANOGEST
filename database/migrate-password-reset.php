<?php

declare(strict_types=1);

/** Mise à niveau non destructive pour les bases déjà initialisées. */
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

$db->transaction(function () use ($db): void {
    $db->statement(<<<'SQL'
        CREATE TABLE IF NOT EXISTS password_reset_tokens (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            token_hash  TEXT NOT NULL UNIQUE,
            created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            expires_at  DATETIME NOT NULL,
            used_at     DATETIME
        )
        SQL);
    $db->statement(
        "CREATE INDEX IF NOT EXISTS idx_password_reset_user_created " .
        "ON password_reset_tokens(user_id, created_at)",
    );
});

echo "Table password_reset_tokens présente; aucune donnée existante n'a été supprimée.\n";
