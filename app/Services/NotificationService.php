<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DemandeArgent;
use App\Models\Membre;
use App\Models\User;
use Throwable;

/**
 * Notifications simulées autour des demandes d'argent.
 *
 * Aucun message n'est réellement expédié : MailService écrit dans
 * storage/mail/outbox.log. La préférence "notifications" de chaque
 * destinataire est respectée. Une erreur d'écriture ne doit pas annuler
 * l'opération métier déjà enregistrée en base.
 */
final class NotificationService
{
    public static function demandeCreee(DemandeArgent $demande): void
    {
        $destinataires = User::query()
            ->where("actif", true)
            ->whereHas("role", static function ($query): void {
                $query->whereIn("code", ["parent_principal", "coparent"]);
            })
            ->whereHas("membre", static function ($query) use ($demande): void {
                $query->where("foyer_id", $demande->foyer_id);
            })
            ->get();

        foreach ($destinataires as $destinataire) {
            if (!PreferenceService::notifications((int) $destinataire->id)) {
                continue;
            }

            self::envoyer(
                (string) $destinataire->email,
                "Nouvelle demande d'argent à traiter",
                (int) $demande->id,
            );
        }
    }

    public static function decision(DemandeArgent $demande, string $statut): void
    {
        $membre = Membre::query()->with("user")->find($demande->membre_id);
        $destinataire = $membre?->user;

        if ($destinataire === null || !$destinataire->actif) {
            return;
        }

        if (!PreferenceService::notifications((int) $destinataire->id)) {
            return;
        }

        $sujet = $statut === "accepte"
            ? "Votre demande d'argent a été acceptée"
            : "Votre demande d'argent a été refusée";

        self::envoyer((string) $destinataire->email, $sujet, (int) $demande->id);
    }

    private static function envoyer(string $destinataire, string $sujet, int $demandeId): void
    {
        $base = rtrim((string) (\Flight::get("config")["base_url"] ?? "http://localhost:8000"), "/");
        $lien = $base . "/demandes/" . $demandeId;

        try {
            MailService::envoyer($destinataire, $sujet, $lien);
        } catch (Throwable $exception) {
            error_log("Notification non envoyée : " . $exception->getMessage());
        }
    }
}
