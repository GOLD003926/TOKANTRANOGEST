<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Services\AuthService;
use App\Services\FlashService;
use Flight;

class AuthMiddleware
{
    public function before(array $params): void
    {
        if (!AuthService::check()) {
            // Mémorise la page demandée pour y revenir après la connexion
            $request = Flight::request();
            if ($request->method === "GET") {
                $_SESSION["intended"] = $request->url;
            }

            redirect_to("/login");
        }

        if (!AuthService::refresh()) {
            AuthService::logout();
            FlashService::add("error", "Votre session n'est plus valide.");
            redirect_to("/login");
        }
    }
}
