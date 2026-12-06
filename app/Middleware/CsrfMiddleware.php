<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Services\AuthService;
use App\Services\CsrfService;
use App\Services\FlashService;
use Flight;

class CsrfMiddleware
{
    public function before(array $params): void
    {
        $method = Flight::request()->method;

        if (!in_array($method, ["POST", "PUT", "PATCH", "DELETE"], true)) {
            return;
        }

        $token = $_POST["_csrf"] ?? ($_SERVER["HTTP_X_CSRF_TOKEN"] ?? null);

        if (!CsrfService::verify($token)) {
            FlashService::add("error", "Le formulaire a expiré, veuillez réessayer.");
            redirect_to(AuthService::check() ? "/dashboard" : "/login");
        }
    }
}
