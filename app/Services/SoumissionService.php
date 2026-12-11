<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Jeton de soumission à usage unique, stocké en session.
 *
 * Il évite qu'un nouvel essai après une réponse perdue ne crée un doublon.
 * La portée est la session du navigateur : elle ne couvre pas un changement
 * de navigateur en cours d'envoi.
 */
final class SoumissionService
{
    private const SESSION_KEY = "_soumissions";

    private const DUREE_VIE = 3600;

    /** Génère un jeton et renvoie les champs cachés du formulaire. */
    public static function champ(string $retour): string
    {
        self::nettoyer();

        $token = bin2hex(random_bytes(16));
        $_SESSION[self::SESSION_KEY][$token] = time();

        return '<input type="hidden" name="_soumission" value="' . h($token) . '">'
            . '<input type="hidden" name="_retour" value="' . h(self::retourValide($retour)) . '">';
    }

    /** Vrai si le jeton a déjà été consommé (ou n'existe plus). */
    public static function dejaTraitee(): bool
    {
        $token = $_POST["_soumission"] ?? "";
        if (!is_string($token) || $token === "") {
            return false;
        }

        return !isset($_SESSION[self::SESSION_KEY][$token]);
    }

    /** Consomme le jeton d'une soumission réussie. */
    public static function consommer(): void
    {
        $token = $_POST["_soumission"] ?? "";
        if (is_string($token) && $token !== "") {
            unset($_SESSION[self::SESSION_KEY][$token]);
        }
    }

    /** Page de retour sûre après une soumission déjà traitée. */
    public static function retour(): string
    {
        $retour = $_POST["_retour"] ?? "";

        return is_string($retour) ? self::retourValide($retour) : "/dashboard";
    }

    private static function retourValide(string $retour): string
    {
        $retour = trim($retour);

        if ($retour === "" || $retour[0] !== "/" || str_starts_with($retour, "//")) {
            return "/dashboard";
        }

        return $retour;
    }

    private static function nettoyer(): void
    {
        $jetons = $_SESSION[self::SESSION_KEY] ?? [];
        if (!is_array($jetons)) {
            $_SESSION[self::SESSION_KEY] = [];
            return;
        }

        $limite = time() - self::DUREE_VIE;
        foreach ($jetons as $token => $creeLe) {
            if (!is_int($creeLe) || $creeLe < $limite) {
                unset($_SESSION[self::SESSION_KEY][$token]);
            }
        }
    }
}
