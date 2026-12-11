<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Traductions des libellés principaux.
 *
 * La langue est stockée dans la session (recopiée depuis user_preferences).
 * Les données métier saisies par les utilisateurs ne sont jamais traduites.
 */
final class LangService
{
    private const LANGUES = ["fr", "en"];

    /** @var array<string, mixed>|null */
    private static ?array $traductions = null;

    public static function current(): string
    {
        $langue = $_SESSION["user"]["langue"] ?? "fr";

        return is_string($langue) && in_array($langue, self::LANGUES, true) ? $langue : "fr";
    }

    /** @param array<string, string> $replace */
    public static function get(string $cle, array $replace = []): string
    {
        $valeur = self::chercher(self::load(), $cle);
        if (!is_string($valeur)) {
            return $cle;
        }

        foreach ($replace as $nom => $texte) {
            $valeur = str_replace(":" . $nom, $texte, $valeur);
        }

        return $valeur;
    }

    /** Libellé de menu traduit à partir de son URL, avec repli sur la valeur en base. */
    public static function menu(string $url, string $repli): string
    {
        $chemin = parse_url($url, PHP_URL_PATH);
        if (!is_string($chemin) || $chemin === "") {
            return $repli;
        }

        $cle = "menu." . rtrim($chemin, "/");
        $valeur = self::chercher(self::load(), $cle);

        return is_string($valeur) ? $valeur : $repli;
    }

    /** À appeler après un changement de langue pour vider le cache de la requête. */
    public static function reset(): void
    {
        self::$traductions = null;
    }

    /** @return array<string, mixed> */
    private static function load(): array
    {
        if (self::$traductions !== null) {
            return self::$traductions;
        }

        $langue = self::current();
        $base = BASE_PATH . "/app/Lang/";
        $traductions = self::fichier($base . $langue . ".php");
        $repli = self::fichier($base . "fr.php");

        self::$traductions = self::fusionner($repli, $traductions);

        return self::$traductions;
    }

    /** @return array<string, mixed> */
    private static function fichier(string $chemin): array
    {
        if (!is_file($chemin)) {
            return [];
        }

        $contenu = require $chemin;

        return is_array($contenu) ? $contenu : [];
    }

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $prioritaire
     * @return array<string, mixed>
     */
    private static function fusionner(array $base, array $prioritaire): array
    {
        foreach ($prioritaire as $cle => $valeur) {
            if (is_array($valeur) && isset($base[$cle]) && is_array($base[$cle])) {
                $base[$cle] = self::fusionner($base[$cle], $valeur);
            } else {
                $base[$cle] = $valeur;
            }
        }

        return $base;
    }

    /** @param array<string, mixed> $tableau */
    private static function chercher(array $tableau, string $cle): mixed
    {
        $curseur = $tableau;
        foreach (explode(".", $cle) as $segment) {
            if (!is_array($curseur) || !array_key_exists($segment, $curseur)) {
                return null;
            }
            $curseur = $curseur[$segment];
        }

        return $curseur;
    }
}
