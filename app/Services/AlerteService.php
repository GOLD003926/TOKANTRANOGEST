<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Support\Collection;

final class AlerteService
{
    /** Seuil de solde bas, en proportion du budget prévu. */
    public const SEUIL_SOLDE_BAS = 0.20;

    /** Nombre de jours avant qu'une demande en attente soit considérée en retard. */
    public const JOURS_RETARD = 7;

    /** @return Collection<int, object> */
    public static function soldesBas(int $foyerId): Collection
    {
        return Capsule::table("enveloppes as e")
            ->join("v_solde_enveloppes as v", "v.id", "=", "e.id")
            ->where("e.foyer_id", $foyerId)
            ->where(static function ($query): void {
                $query->where("v.solde", "<", 0)
                    ->orWhere(static function ($sousRequete): void {
                        $sousRequete->where("e.budget_prevu", ">", 0)
                            ->whereRaw("v.solde <= e.budget_prevu * ?", [self::SEUIL_SOLDE_BAS]);
                    });
            })
            ->select("e.id", "e.nom", "e.budget_prevu", "v.solde")
            ->orderBy("v.solde")
            ->orderBy("e.nom")
            ->get();
    }

    /** Date limite calculée en PHP dans le fuseau de l'application. */
    public static function seuilRetard(): string
    {
        return (new DateTimeImmutable("-" . self::JOURS_RETARD . " days"))->format("Y-m-d H:i:s");
    }

    /** @return Collection<int, object> */
    public static function demandesEnRetard(int $foyerId): Collection
    {
        return Capsule::table("demandes_argent")
            ->where("foyer_id", $foyerId)
            ->where("statut", "en_attente")
            ->where("created_at", "<=", self::seuilRetard())
            ->orderBy("created_at")
            ->get();
    }
}
