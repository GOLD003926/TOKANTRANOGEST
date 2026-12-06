<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Foyer;
use App\Models\Membre;
use App\Models\Role;
use App\Models\User;
use DomainException;
use Illuminate\Database\Capsule\Manager as Capsule;

final class MembreService
{
    public static function composition(Foyer $foyer): array
    {
        $adultes = 0;
        $enfants = 0;
        $membres = $foyer->membres()->with("user.role")->get();

        foreach ($membres as $membre) {
            $role = $membre->user?->role?->code;
            if (in_array($role, ["parent_principal", "coparent"], true)) {
                $adultes++;
            } elseif (in_array($role, ["ado", "enfant"], true)) {
                $enfants++;
            }

        }

        return [
            "adultes" => $adultes,
            "enfants" => $enfants,
            "total" => $membres->count(),
            "adultes_restants" => max(0, (int) $foyer->nb_adultes - $adultes),
            "enfants_restants" => max(0, (int) $foyer->nb_enfants - $enfants),
        ];
    }

    public static function estComplet(Foyer $foyer): bool
    {
        $composition = self::composition($foyer);

        return $composition["adultes_restants"] === 0
            && $composition["enfants_restants"] === 0;
    }

    /** @return array<int, string> */
    public static function rolesDisponibles(Foyer $foyer): array
    {
        $composition = self::composition($foyer);
        if ($composition["total"] >= (int) $foyer->nb_adultes + (int) $foyer->nb_enfants) {
            return [];
        }

        $roles = [];
        if ($composition["adultes_restants"] > 0) {
            $roles[] = "coparent";
        }
        if ($composition["enfants_restants"] > 0) {
            $roles[] = "ado";
            $roles[] = "enfant";
        }

        return $roles;
    }

    /** @return array<string, string> */
    public static function libellesRoles(): array
    {
        return [
            "parent_principal" => "Parent principal",
            "coparent" => "Co-parent",
            "ado" => "Ado",
            "enfant" => "Enfant",
        ];
    }

    public static function creer(Foyer $foyer, array $data, string $roleCode): Membre
    {
        return Capsule::connection()->transaction(function () use ($foyer, $data, $roleCode): Membre {
            $foyer = Foyer::query()->lockForUpdate()->findOrFail($foyer->id);
            if (!in_array($roleCode, self::rolesDisponibles($foyer), true)) {
                throw new DomainException("La capacité prévue pour ce type de membre est atteinte.");
            }

            $role = Role::query()->where("code", $roleCode)->firstOrFail();
            $user = User::query()->create([
                "nom" => trim($data["nom"]),
                "email" => mb_strtolower(trim($data["email"])),
                "password" => password_hash($data["password"], PASSWORD_DEFAULT),
                "role_id" => $role->id,
                "actif" => true,
            ]);

            return Membre::query()->create([
                "user_id" => $user->id,
                "foyer_id" => $foyer->id,
                "date_naissance" => $data["date_naissance"] === "" ? null : $data["date_naissance"],
            ]);
        });
    }

    /** Désactive le compte si son historique doit être conservé, sinon le supprime. */
    public static function supprimerOuDesactiver(Membre $membre): bool
    {
        return Capsule::connection()->transaction(function () use ($membre): bool {
            $membre = Membre::query()->with("user")->lockForUpdate()->findOrFail($membre->id);
            $userId = (int) $membre->user_id;

            $aDesTransactions = Capsule::table("transactions")
                ->where(static function ($query) use ($userId, $membre): void {
                    $query->where("auteur_id", $userId)->orWhere("membre_id", $membre->id);
                })
                ->exists();
            $aDesDemandes = Capsule::table("demandes_argent")
                ->where(static function ($query) use ($userId, $membre): void {
                    $query->where("traite_par", $userId)->orWhere("membre_id", $membre->id);
                })
                ->exists();
            $aAjouteDesCourses = Capsule::table("liste_courses")
                ->where("ajoute_par", $userId)
                ->exists();

            if ($aDesTransactions || $aDesDemandes || $aAjouteDesCourses) {
                $membre->user->actif = false;
                $membre->user->save();
                return true;
            }

            $membre->user->delete();
            return false;
        });
    }
}
