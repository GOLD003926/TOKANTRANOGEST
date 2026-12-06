<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DemandeArgent;
use App\Models\Membre;
use App\Models\Transaction;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InvalidArgumentException;

final class DemandeArgentService
{
    public static function traiter(
        int $demandeId,
        int $foyerId,
        int $auteurId,
        string $statut,
        ?string $commentaire,
    ): bool {
        if (!in_array($statut, ["accepte", "refuse"], true)) {
            throw new InvalidArgumentException("Le statut de traitement est invalide.");
        }

        return Capsule::connection()->transaction(function () use (
            $demandeId,
            $foyerId,
            $auteurId,
            $statut,
            $commentaire,
        ): bool {
            $demande = DemandeArgent::query()
                ->where("foyer_id", $foyerId)
                ->whereKey($demandeId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($demande->statut !== "en_attente") {
                return false;
            }

            Membre::query()
                ->where("foyer_id", $foyerId)
                ->whereKey($demande->membre_id)
                ->firstOrFail();

            $dateTraitement = date("Y-m-d H:i:s");
            $misAJour = DemandeArgent::query()
                ->where("foyer_id", $foyerId)
                ->whereKey($demandeId)
                ->where("statut", "en_attente")
                ->update([
                    "statut" => $statut,
                    "traite_par" => $auteurId,
                    "date_traitement" => $dateTraitement,
                    "commentaire" => $commentaire,
                    "updated_at" => $dateTraitement,
                ]);

            if ($misAJour !== 1) {
                return false;
            }

            if ($statut === "accepte") {
                Transaction::query()->create([
                    "foyer_id" => $foyerId,
                    "type" => "entree",
                    "montant" => (float) $demande->montant,
                    "frequence" => "ponctuelle",
                    "description" => "Demande d'argent acceptée",
                    "date_transaction" => date("Y-m-d"),
                    "enveloppe_id" => null,
                    "categorie_id" => null,
                    "membre_id" => (int) $demande->membre_id,
                    "auteur_id" => $auteurId,
                    "demande_id" => (int) $demande->id,
                ]);
            }

            return true;
        });
    }
}
