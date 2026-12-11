<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Services\AuthService;
use App\Services\FlashService;

/**
 * Tant que l'adresse e-mail n'est pas confirmée, seules la page de vérification
 * et la gestion du compte restent accessibles; le reste du foyer est bloqué.
 */
class VerifiedEmailMiddleware
{
    private const CHEMINS_AUTORISES = [
        "/verifier-email",
        "/verifier-email/renvoyer",
        "/profil",
        "/profil/edit",
        "/profil/mot-de-passe",
    ];

    public function before(array $params): void
    {
        $user = AuthService::user();
        if ($user === null || !empty($user["email_verified_at"])) {
            return;
        }

        $chemin = parse_url((string) ($_SERVER["REQUEST_URI"] ?? "/"), PHP_URL_PATH);
        if (is_string($chemin) && in_array(rtrim($chemin, "/"), self::CHEMINS_AUTORISES, true)) {
            return;
        }

        FlashService::add(
            "warning",
            "Vérifiez votre adresse e-mail pour accéder au reste de votre foyer.",
        );
        redirect_to("/verifier-email");
    }
}
