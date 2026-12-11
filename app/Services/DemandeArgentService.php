<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DemandeArgent;
use App\Models\DemandeStatutHistorique;
use App\Models\Membre;
use App\Models\Transaction;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InvalidArgumentException;

final class DemandeArgentService
{
    /** Seules ces transitions sont autorisées; une demande traitée ne bouge plus. */
    private const TRANSITIONS = [
        "en_attente" => ["accepte", "refuse"],
    ];

    /** Crée la demande et son premier événement d'historique. */
    public static function creer(
        int $foyerId,
        int $membreId,
        float $montant,
        string $motif,
        int $auteurId,
    ): DemandeArgent {
        return Capsule::connection()->transaction(function () use (
            $foyerId,
            $membreId,
            $montant,
            $motif,
            $auteurId,
        ): DemandeArgent {
            $demande = DemandeArgent::query()->create([
                "foyer_id" => $foyerId,
                "membre_id" => $membreId,
                "montant" => $montant,
                "motif" => $motif,
                "statut" => "en_attente",
            ]);

            DemandeStatutHistorique::query()->create([
                "demande_id" => $demande->id,
                "ancien_statut" => null,
                "nouveau_statut" => "en_attente",
                "user_id" => $auteurId,
                "created_at" => date("Y-m-d H:i:s"),
            ]);

            return $demande;
        });
    }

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

            $transitionsAutorisees = self::TRANSITIONS[$demande->statut] ?? [];
            if (!in_array($statut, $transitionsAutorisees, true)) {
                return false;
            }

            Membre::query()
                ->where("foyer_id", $foyerId)
                ->whereKey($demande->membre_id)
                ->firstOrFail();

            $ancienStatut = (string) $demande->statut;
            $dateTraitement = date("Y-m-d H:i:s");
            $misAJour = DemandeArgent::query()
                ->where("foyer_id", $foyerId)
                ->whereKey($demandeId)
                ->where("statut", $ancienStatut)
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

            DemandeStatutHistorique::query()->create([
                "demande_id" => $demandeId,
                "ancien_statut" => $ancienStatut,
                "nouveau_statut" => $statut,
                "user_id" => $auteurId,
                "commentaire" => $commentaire,
                "created_at" => $dateTraitement,
            ]);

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
