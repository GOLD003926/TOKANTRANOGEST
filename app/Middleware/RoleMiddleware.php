<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Exceptions\ForbiddenException;
use App\Services\AuthService;
use InvalidArgumentException;

final class RoleMiddleware
{
    /** @param array<int, string> $roles */
    public function __construct(private readonly array $roles)
    {
        foreach ($roles as $role) {
            if (!is_string($role) || $role === "") {
                throw new InvalidArgumentException("Chaque rôle autorisé doit être un code non vide.");
            }
        }
    }

    public function before(array $params): void
    {
        $role = AuthService::user()["role"] ?? null;

        if (!is_string($role) || !in_array($role, $this->roles, true)) {
            throw new ForbiddenException();
        }
    }
}
