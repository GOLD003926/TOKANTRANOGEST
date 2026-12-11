<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Foyer;
use App\Models\Membre;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Capsule\Manager as Capsule;

final class AuthService
{
    public const OK = "ok";
    public const INVALID = "invalid";
    public const INACTIVE = "inactive";

    /** Vérifie les identifiants et ouvre la session. */
    public static function attempt(string $email, string $password): string
    {
        $user = User::with(["role", "membre", "preference"])
            ->where("email", mb_strtolower(trim($email)))
            ->first();

        if ($user === null || !password_verify($password, $user->password)) {
            return self::INVALID;
        }

        if (!$user->actif) {
            return self::INACTIVE;
        }

        if (password_needs_rehash($user->password, PASSWORD_DEFAULT)) {
            $user->password = password_hash($password, PASSWORD_DEFAULT);
            $user->save();
        }

        self::login($user);

        return self::OK;
    }

    /** Ouvre la session : nouvel identifiant (anti fixation) et nouveau jeton CSRF. */
    public static function login(User $user): void
    {
        $user->loadMissing(["role", "membre", "preference"]);

        session_regenerate_id(true);
        unset($_SESSION["csrf_token"]);

        $_SESSION["user"] = self::payload($user);
    }

    public static function logout(): void
    {
        session_unset();
        session_regenerate_id(true);
    }

    /**
     * Recharge l'utilisateur depuis la base à chaque requête protégée :
     * un compte désactivé ou un changement de rôle est pris en compte immédiatement.
     */
    public static function refresh(): bool
    {
        $user = User::with(["role", "membre", "preference"])->find(self::id());

        if ($user === null || !$user->actif) {
            return false;
        }

        $_SESSION["user"] = self::payload($user);

        return true;
    }

    /** Crée le foyer, le parent principal et son rattachement au foyer. */
    public static function register(array $data): User
    {
        return Capsule::connection()->transaction(function () use ($data) {
            $role = Role::where("code", "parent_principal")->firstOrFail();

            $foyer = Foyer::create([
                "nom" => $data["foyer_nom"],
                "devise" => $data["devise"],
                "nb_adultes" => $data["nb_adultes"],
                "nb_enfants" => $data["nb_enfants"],
            ]);

            $user = User::create([
                "nom" => $data["nom"],
                "email" => $data["email"],
                "password" => password_hash($data["password"], PASSWORD_DEFAULT),
                "role_id" => $role->id,
                "actif" => true,
            ]);

            Membre::create([
                "user_id" => $user->id,
                "foyer_id" => $foyer->id,
            ]);

            return $user;
        });
    }

    public static function check(): bool
    {
        return !empty($_SESSION["user"]);
    }

    public static function user(): ?array
    {
        return $_SESSION["user"] ?? null;
    }

    public static function id(): ?int
    {
        return $_SESSION["user"]["id"] ?? null;
    }

    private static function payload(User $user): array
    {
        return [
            "id" => $user->id,
            "nom" => $user->nom,
            "email" => $user->email,
            "email_verified_at" => $user->email_verified_at,
            "pending_email" => $user->pending_email,
            "role" => $user->role->code,
            "role_libelle" => $user->role->libelle,
            "foyer_id" => $user->membre?->foyer_id,
            "membre_id" => $user->membre?->id,
            "langue" => $user->preference?->langue ?? "fr",
            "notifications" => (bool) ($user->preference?->notifications ?? true),
        ];
    }
}
