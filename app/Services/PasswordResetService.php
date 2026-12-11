<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PasswordResetToken;
use App\Models\User;
use Illuminate\Database\Capsule\Manager as Capsule;
use RuntimeException;

final class PasswordResetService
{
    private const DUREE_MINUTES = 60;
    private const MAX_DEMANDES_PAR_HEURE = 3;

    /** Envoie un lien simulé sans révéler si l'adresse existe. */
    public static function envoyerLien(string $email): void
    {
        $user = User::query()->where("email", mb_strtolower(trim($email)))->first();
        if ($user === null) {
            return;
        }

        $maintenant = new \DateTimeImmutable();
        $dateCreation = $maintenant->format("Y-m-d H:i:s");
        $dateLimite = $maintenant->modify("-1 hour")->format("Y-m-d H:i:s");
        $jeton = bin2hex(random_bytes(32));

        $envoye = Capsule::connection()->transaction(function () use (
            $user,
            $maintenant,
            $dateCreation,
            $dateLimite,
            $jeton,
        ): bool {
            PasswordResetToken::query()
                ->where("expires_at", "<=", $dateCreation)
                ->delete();

            $nombreDemandes = PasswordResetToken::query()
                ->where("user_id", $user->id)
                ->where("created_at", ">=", $dateLimite)
                ->count();

            if ($nombreDemandes >= self::MAX_DEMANDES_PAR_HEURE) {
                return false;
            }

            // Un seul lien actif par compte : toute nouvelle demande invalide l'ancien.
            PasswordResetToken::query()
                ->where("user_id", $user->id)
                ->whereNull("used_at")
                ->update(["used_at" => $dateCreation]);

            PasswordResetToken::query()->create([
                "user_id" => $user->id,
                "token_hash" => hash("sha256", $jeton),
                "created_at" => $dateCreation,
                "expires_at" => $maintenant->modify("+" . self::DUREE_MINUTES . " minutes")->format("Y-m-d H:i:s"),
            ]);

            return true;
        });

        if ($envoye) {
            self::simulerEnvoi($user->email, $jeton);
        }
    }

    public static function jetonValide(string $jeton): bool
    {
        if (!preg_match("/^[a-f0-9]{64}$/D", $jeton)) {
            return false;
        }

        return PasswordResetToken::query()
            ->where("token_hash", hash("sha256", $jeton))
            ->whereNull("used_at")
            ->where("expires_at", ">", (new \DateTimeImmutable())->format("Y-m-d H:i:s"))
            ->exists();
    }

    /** Consomme le jeton et change le mot de passe dans une transaction atomique. */
    public static function reinitialiser(string $jeton, string $nouveauMotDePasse): bool
    {
        if (!preg_match("/^[a-f0-9]{64}$/D", $jeton)) {
            return false;
        }

        return Capsule::connection()->transaction(function () use ($jeton, $nouveauMotDePasse): bool {
            $maintenant = (new \DateTimeImmutable())->format("Y-m-d H:i:s");
            $reset = PasswordResetToken::query()
                ->where("token_hash", hash("sha256", $jeton))
                ->whereNull("used_at")
                ->where("expires_at", ">", $maintenant)
                ->first();

            if ($reset === null) {
                return false;
            }

            $consomme = PasswordResetToken::query()
                ->whereKey($reset->id)
                ->whereNull("used_at")
                ->where("expires_at", ">", $maintenant)
                ->update(["used_at" => $maintenant]);

            if ($consomme !== 1) {
                return false;
            }

            $misAJour = User::query()->whereKey($reset->user_id)->update([
                "password" => password_hash($nouveauMotDePasse, PASSWORD_DEFAULT),
                "updated_at" => $maintenant,
            ]);

            if ($misAJour !== 1) {
                return false;
            }

            PasswordResetToken::query()
                ->where("user_id", $reset->user_id)
                ->whereNull("used_at")
                ->update(["used_at" => $maintenant]);

            return true;
        });
    }

    /** Envoi local de démonstration; le fichier reste hors du répertoire public. */
    private static function simulerEnvoi(string $email, string $jeton): void
    {
        $repertoire = BASE_PATH . "/storage/mail";
        if (!is_dir($repertoire) && !mkdir($repertoire, 0700, true) && !is_dir($repertoire)) {
            throw new RuntimeException("Impossible de créer la boîte e-mail locale.");
        }

        $message = [
            "date" => (new \DateTimeImmutable())->format(DATE_ATOM),
            "destinataire" => $email,
            "sujet" => "Réinitialisation du mot de passe",
            // Le fragment n'est pas envoyé au serveur ni ajouté à ses journaux d'accès.
            "lien" => rtrim((string) (\Flight::get("config")["base_url"] ?? "http://localhost:8000"), "/")
                . "/reinitialiser-mot-de-passe#token=" . rawurlencode($jeton),
        ];
        $ligne = json_encode($message, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL;
        $fichier = $repertoire . "/outbox.log";

        if (file_put_contents($fichier, $ligne, FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException("Impossible d'écrire dans la boîte e-mail locale.");
        }

        chmod($fichier, 0600);
    }
}
