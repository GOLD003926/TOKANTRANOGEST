<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\EmailVerificationToken;
use App\Models\User;
use Illuminate\Database\Capsule\Manager as Capsule;

/**
 * Vérification de l'adresse e-mail : jeton haché, à usage unique et limité dans le temps.
 * Une nouvelle adresse reste dans `pending_email` tant qu'elle n'est pas confirmée.
 */
final class EmailVerificationService
{
    /** Un lien de vérification reste valable une journée. */
    private const DUREE_HEURES = 24;
    private const MAX_ENVOIS_PAR_HEURE = 3;

    /** Envoie un nouveau lien pour l'adresse donnée. Retourne false si le quota est atteint. */
    public static function envoyerLien(User $user, string $email): bool
    {
        $email = mb_strtolower(trim($email));
        $maintenant = new \DateTimeImmutable();
        $dateCreation = $maintenant->format("Y-m-d H:i:s");
        $dateLimite = $maintenant->modify("-1 hour")->format("Y-m-d H:i:s");
        $jeton = bin2hex(random_bytes(32));

        $envoye = Capsule::connection()->transaction(function () use (
            $user,
            $email,
            $maintenant,
            $dateCreation,
            $dateLimite,
            $jeton,
        ): bool {
            // Le quota se calcule avant le nettoyage : une ligne expirée reste une demande.
            $nombreEnvois = EmailVerificationToken::query()
                ->where("user_id", $user->id)
                ->where("created_at", ">=", $dateLimite)
                ->count();

            // Purge des jetons plus anciens que la durée de validité : ils sont expirés
            // et n'influencent jamais le quota d'une heure.
            EmailVerificationToken::query()
                ->where(
                    "created_at",
                    "<=",
                    $maintenant->modify("-" . self::DUREE_HEURES . " hours")->format("Y-m-d H:i:s"),
                )
                ->delete();

            if ($nombreEnvois >= self::MAX_ENVOIS_PAR_HEURE) {
                return false;
            }

            // Un seul lien actif par compte : toute nouvelle demande invalide l'ancien.
            EmailVerificationToken::query()
                ->where("user_id", $user->id)
                ->whereNull("used_at")
                ->update(["used_at" => $dateCreation]);

            EmailVerificationToken::query()->create([
                "user_id" => $user->id,
                "email" => $email,
                "token_hash" => hash("sha256", $jeton),
                "created_at" => $dateCreation,
                "expires_at" => $maintenant->modify("+" . self::DUREE_HEURES . " hours")->format("Y-m-d H:i:s"),
            ]);

            return true;
        });

        if ($envoye) {
            MailService::envoyer(
                $email,
                "Vérification de votre adresse e-mail",
                MailService::lien("/verification-email", $jeton),
            );
        }

        return $envoye;
    }

    /** Consomme le jeton et confirme l'adresse. Retourne l'utilisateur concerné, ou null. */
    public static function verifier(string $jeton): ?User
    {
        if (!preg_match("/^[a-f0-9]{64}$/D", $jeton)) {
            return null;
        }

        return Capsule::connection()->transaction(function () use ($jeton): ?User {
            $maintenant = (new \DateTimeImmutable())->format("Y-m-d H:i:s");
            $ligne = EmailVerificationToken::query()
                ->where("token_hash", hash("sha256", $jeton))
                ->whereNull("used_at")
                ->where("expires_at", ">", $maintenant)
                ->first();

            if ($ligne === null) {
                return null;
            }

            $consomme = EmailVerificationToken::query()
                ->whereKey($ligne->id)
                ->whereNull("used_at")
                ->where("expires_at", ">", $maintenant)
                ->update(["used_at" => $maintenant]);

            if ($consomme !== 1) {
                return null;
            }

            $user = User::query()->find($ligne->user_id);
            if ($user === null || !$user->actif) {
                return null;
            }

            // L'adresse a pu être prise entre l'envoi du lien et sa validation.
            $prise = User::query()
                ->where("email", $ligne->email)
                ->where("id", "!=", $user->id)
                ->exists();
            if ($prise) {
                return null;
            }

            if (mb_strtolower((string) $user->email) !== $ligne->email) {
                $user->email = $ligne->email;
                $user->pending_email = null;
            }
            $user->email_verified_at = $maintenant;
            $user->save();

            EmailVerificationToken::query()
                ->where("user_id", $user->id)
                ->whereNull("used_at")
                ->update(["used_at" => $maintenant]);

            return $user;
        });
    }

    /** Une adresse est disponible si elle n'est ni utilisée ni en attente chez un autre compte. */
    public static function adresseDisponible(string $email, ?int $ignorerUtilisateurId = null): bool
    {
        $email = mb_strtolower(trim($email));

        return !User::query()
            ->where(static function ($query) use ($email): void {
                $query->where("email", $email)->orWhere("pending_email", $email);
            })
            ->when(
                $ignorerUtilisateurId !== null,
                static fn ($query) => $query->where("id", "!=", $ignorerUtilisateurId),
            )
            ->exists();
    }
}
