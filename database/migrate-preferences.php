<?php

declare(strict_types=1);

/** Mise à niveau non destructive : table des préférences utilisateur. */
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
        CREATE TABLE IF NOT EXISTS user_preferences (
            id            INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id       INTEGER NOT NULL UNIQUE REFERENCES users(id) ON DELETE CASCADE,
            langue        TEXT NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'en')),
            notifications INTEGER NOT NULL DEFAULT 1 CHECK (notifications IN (0, 1)),
            created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at    DATETIME DEFAULT CURRENT_TIMESTAMP
        )
        SQL);
});

echo "Table user_preferences présente; aucune donnée existante n'a été supprimée.\n";
echo "Les préférences par défaut (français, notifications activées) sont créées à la première visite de l'écran.\n";
