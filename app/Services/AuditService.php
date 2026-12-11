<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;

/**
 * Journal des actions sensibles : échecs de connexion, suppressions et
 * changements d'état des comptes. Aucun mot de passe, hash ou jeton n'est écrit.
 */
final class AuditService
{
    public const CONNEXION_ECHEC = "connexion_echec";
    public const SUPPRESSION_TRANSACTION = "suppression_transaction";
    public const RESTAURATION_TRANSACTION = "restauration_transaction";
    public const SUPPRESSION_DEFINITIVE_TRANSACTION = "suppression_definitive_transaction";
    public const SUPPRESSION_MEMBRE = "suppression_membre";
    public const DESACTIVATION_MEMBRE = "desactivation_membre";
    public const SUPPRESSION_FOYER = "suppression_foyer";
    public const ACTIVATION_COMPTE = "activation_compte";
    public const DESACTIVATION_COMPTE = "desactivation_compte";
    public const CHANGEMENT_ROLE = "changement_role";

    /** @return array<string, string> */
    public static function libellesActions(): array
    {
        return [
            self::CONNEXION_ECHEC => "Échec de connexion",
            self::SUPPRESSION_TRANSACTION => "Suppression d'une transaction",
            self::RESTAURATION_TRANSACTION => "Restauration d'une transaction",
            self::SUPPRESSION_DEFINITIVE_TRANSACTION => "Suppression définitive d'une transaction",
            self::SUPPRESSION_MEMBRE => "Suppression d'un membre",
            self::DESACTIVATION_MEMBRE => "Désactivation d'un membre",
            self::SUPPRESSION_FOYER => "Suppression d'un foyer",
            self::ACTIVATION_COMPTE => "Activation d'un compte",
            self::DESACTIVATION_COMPTE => "Désactivation d'un compte",
            self::CHANGEMENT_ROLE => "Changement de rôle",
        ];
    }

    /**
     * Enregistre une action. L'acteur par défaut est l'utilisateur connecté;
     * ses nom et adresse sont recopiés pour rester lisibles après suppression du compte.
     */
    public static function enregistrer(
        string $action,
        ?string $cibleType = null,
        ?int $cibleId = null,
        ?string $details = null,
        ?User $acteur = null,
    ): void {
        $session = AuthService::user();

        self::inserer([
            "user_id" => $acteur?->id ?? (is_array($session) ? ($session["id"] ?? null) : null),
            "acteur_nom" => $acteur?->nom ?? (is_array($session) ? ($session["nom"] ?? null) : null),
            "acteur_email" => $acteur?->email ?? (is_array($session) ? ($session["email"] ?? null) : null),
            "action" => $action,
            "cible_type" => $cibleType,
            "cible_id" => $cibleId,
            "details" => $details,
            "ip" => self::ip(),
        ]);
    }

    /** Échec de connexion : le mot de passe essayé n'est jamais conservé. */
    public static function echecConnexion(string $email, ?User $utilisateur = null, ?string $details = null): void
    {
        self::inserer([
            "user_id" => $utilisateur?->id,
            "acteur_nom" => $utilisateur?->nom,
            "acteur_email" => mb_strtolower(trim($email)),
            "action" => self::CONNEXION_ECHEC,
            "cible_type" => "users",
            "cible_id" => $utilisateur?->id,
            "details" => $details ?? ($utilisateur === null ? "Adresse inconnue" : "Identifiants refusés"),
            "ip" => self::ip(),
        ]);
    }

    /** @param array<string, mixed> $donnees */
    private static function inserer(array $donnees): void
    {
        $donnees["details"] = $donnees["details"] === null
            ? null
            : mb_substr(trim((string) $donnees["details"]), 0, 255);
        $donnees["created_at"] = date("Y-m-d H:i:s");

        AuditLog::query()->create($donnees);
    }

    private static function ip(): ?string
    {
        $ip = $_SERVER["REMOTE_ADDR"] ?? null;

        return is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP) !== false
            ? $ip
            : null;
    }
}
