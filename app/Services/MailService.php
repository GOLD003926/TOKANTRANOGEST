<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Boîte e-mail locale de développement : aucun message n'est réellement expédié.
 * Le fichier reste hors du répertoire public et n'est pas versionné.
 */
final class MailService
{
    /** Lien absolu avec le jeton dans le fragment, hors des journaux d'accès HTTP. */
    public static function lien(string $chemin, string $jeton): string
    {
        $base = rtrim((string) (\Flight::get("config")["base_url"] ?? "http://localhost:8000"), "/");

        return $base . $chemin . "#token=" . rawurlencode($jeton);
    }

    public static function envoyer(string $destinataire, string $sujet, string $lien): void
    {
        $repertoire = BASE_PATH . "/storage/mail";
        if (!is_dir($repertoire) && !mkdir($repertoire, 0700, true) && !is_dir($repertoire)) {
            throw new RuntimeException("Impossible de créer la boîte e-mail locale.");
        }

        $message = [
            "date" => (new \DateTimeImmutable())->format(DATE_ATOM),
            "destinataire" => $destinataire,
            "sujet" => $sujet,
            "lien" => $lien,
        ];
        $ligne = json_encode($message, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL;
        $fichier = $repertoire . "/outbox.log";

        if (file_put_contents($fichier, $ligne, FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException("Impossible d'écrire dans la boîte e-mail locale.");
        }

        chmod($fichier, 0600);
    }
}
