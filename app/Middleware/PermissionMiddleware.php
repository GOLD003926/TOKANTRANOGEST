<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Exceptions\ForbiddenException;
use App\Services\PermissionService;
use InvalidArgumentException;

final class PermissionMiddleware
{
    public function __construct(
        private readonly string $ressource,
        private readonly string $action,
    ) {
        if ($ressource === "" || $action === "") {
            throw new InvalidArgumentException("La ressource et l'action doivent être renseignées.");
        }
    }

    public function before(array $params): void
    {
        if (!PermissionService::can($this->ressource, $this->action)) {
            throw new ForbiddenException();
        }
    }
}
