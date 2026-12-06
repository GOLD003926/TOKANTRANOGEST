<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Services\AuthService;

class GuestMiddleware
{
    public function before(array $params): void
    {
        if (AuthService::check()) {
            redirect_to("/dashboard");
        }
    }
}
