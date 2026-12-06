<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Permission;
use Illuminate\Database\Eloquent\Builder;

final class PermissionService
{
    /** @var array<string, bool> */
    private static array $cache = [];

    public static function can(string $ressource, string $action): bool
    {
        $roleCode = AuthService::user()["role"] ?? null;
        if (!is_string($roleCode) || $roleCode === "") {
            return false;
        }

        $key = json_encode([$roleCode, $ressource, $action], JSON_THROW_ON_ERROR);
        if (!array_key_exists($key, self::$cache)) {
            self::$cache[$key] = Permission::query()
                ->where("ressource", $ressource)
                ->where("action", $action)
                ->whereHas("role", static function (Builder $query) use ($roleCode): void {
                    $query->where("roles.code", $roleCode);
                })
                ->exists();
        }

        return self::$cache[$key];
    }
}
