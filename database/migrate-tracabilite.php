<?php

declare(strict_types=1);

/**
 * Migration additive : traçabilité (journal des actions sensibles et
 * historique des statuts de demandes d'argent).
 *
 * Ne supprime aucune donnée. Peut être relancée sans effet de bord :
 * les tables, index, entrées de menu et permissions sont créés seulement
 * s'ils sont absents, et l'historique n'est complété que pour les demandes
 * qui n'ont encore aucune ligne.
 *
 * Usage :
 *   php database/migrate-tracabilite.php
 */

if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Ce script s'exécute uniquement en ligne de commande.\n");
}

require __DIR__ . "/../app/bootstrap.php";

use Illuminate\Database\Capsule\Manager as Capsule;

$db = Capsule::connection();

$out = static function (string $message): void {
    echo $message . PHP_EOL;
};

// ------------------------------------------------------------
// Tables
// ------------------------------------------------------------
$db->statement(<<<'SQL'
CREATE TABLE IF NOT EXISTS audit_logs (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id       INTEGER REFERENCES users(id) ON DELETE SET NULL,
    acteur_nom    TEXT,
    acteur_email  TEXT,
    action        TEXT NOT NULL,
    cible_type    TEXT,
    cible_id      INTEGER,
    details       TEXT,
    ip            TEXT,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
)
SQL);

$db->statement(<<<'SQL'
CREATE TABLE IF NOT EXISTS demande_statut_historique (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    demande_id     INTEGER NOT NULL REFERENCES demandes_argent(id) ON DELETE CASCADE,
    ancien_statut  TEXT,
    nouveau_statut TEXT NOT NULL CHECK (nouveau_statut IN ('en_attente', 'accepte', 'refuse')),
    user_id        INTEGER REFERENCES users(id) ON DELETE SET NULL,
    commentaire    TEXT,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
)
SQL);

// ------------------------------------------------------------
// Index
// ------------------------------------------------------------
$db->statement("CREATE INDEX IF NOT EXISTS idx_hist_demande  ON demande_statut_historique(demande_id, created_at)");
$db->statement("CREATE INDEX IF NOT EXISTS idx_audit_created ON audit_logs(created_at)");
$db->statement("CREATE INDEX IF NOT EXISTS idx_audit_action  ON audit_logs(action, created_at)");
$db->statement("CREATE INDEX IF NOT EXISTS idx_audit_user    ON audit_logs(user_id, created_at)");

$out("Tables et index de traçabilité vérifiés.");

// ------------------------------------------------------------
// Menu « Journal » réservé à l'admin
// ------------------------------------------------------------
if (!$db->table("menu")->where("url", "/admin/journal")->exists()) {
    $db->table("menu")->insert([
        "parent_id" => null,
        "libelle" => "Journal",
        "url" => "/admin/journal",
        "icone" => "journal",
        "ordre" => 11,
    ]);
    $out("Entrée de menu « Journal » ajoutée.");
}

$menuId = $db->table("menu")->where("url", "/admin/journal")->value("id");
$roleAdminId = $db->table("roles")->where("code", "admin")->value("id");

if ($menuId !== null && $roleAdminId !== null) {
    $existe = $db->table("menu_role")
        ->where("menu_id", $menuId)
        ->where("role_id", $roleAdminId)
        ->exists();
    if (!$existe) {
        $db->table("menu_role")->insert(["menu_id" => $menuId, "role_id" => $roleAdminId]);
        $out("Accès menu « Journal » accordé à l'admin.");
    }

    $permissionExiste = $db->table("permissions")
        ->where("role_id", $roleAdminId)
        ->where("ressource", "journal")
        ->where("action", "voir")
        ->exists();
    if (!$permissionExiste) {
        $db->table("permissions")->insert([
            "role_id" => $roleAdminId,
            "ressource" => "journal",
            "action" => "voir",
        ]);
        $out("Permission journal/voir accordée à l'admin.");
    }
}

// ------------------------------------------------------------
// Reprise de l'historique des demandes déjà en base
// ------------------------------------------------------------
$demandes = $db->table("demandes_argent")->orderBy("id")->get();
$backfill = 0;

$db->transaction(static function () use ($db, $demandes, &$backfill): void {
    foreach ($demandes as $demande) {
        $creeLe = $demande->created_at ?? date("Y-m-d H:i:s");
        $lignes = [];

        $creationExiste = $db->table("demande_statut_historique")
            ->where("demande_id", $demande->id)
            ->whereNull("ancien_statut")
            ->exists();
        if (!$creationExiste) {
            $lignes[] = [
                "demande_id" => $demande->id,
                "ancien_statut" => null,
                "nouveau_statut" => "en_attente",
                "user_id" => null,
                "commentaire" => null,
                "created_at" => $creeLe,
            ];
        }

        if (in_array($demande->statut, ["accepte", "refuse"], true)) {
            $decisionExiste = $db->table("demande_statut_historique")
                ->where("demande_id", $demande->id)
                ->where("nouveau_statut", $demande->statut)
                ->exists();
            if (!$decisionExiste) {
                $traiteLe = $demande->date_traitement ?? $demande->updated_at ?? $creeLe;
                $lignes[] = [
                    "demande_id" => $demande->id,
                    "ancien_statut" => "en_attente",
                    "nouveau_statut" => $demande->statut,
                    "user_id" => $demande->traite_par,
                    "commentaire" => $demande->commentaire,
                    "created_at" => $traiteLe,
                ];
            }
        }

        if ($lignes !== []) {
            $db->table("demande_statut_historique")->insert($lignes);
            $backfill++;
        }
    }
});

$out("Demandes reprises dans l'historique : " . $backfill);

// ------------------------------------------------------------
// Récapitulatif
// ------------------------------------------------------------
$out("");
$out("Traçabilité prête.");
$out(sprintf("  %-26s %d ligne(s)", "audit_logs", $db->table("audit_logs")->count()));
$out(sprintf("  %-26s %d ligne(s)", "demande_statut_historique", $db->table("demande_statut_historique")->count()));
