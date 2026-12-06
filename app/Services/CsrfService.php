<?php

declare(strict_types=1);

namespace App\Services;

final class CsrfService
{
    public static function token(): string
    {
        if (empty($_SESSION["csrf_token"])) {
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
        }

        return $_SESSION["csrf_token"];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . h(self::token()) . '">';
    }

    public static function verify(mixed $token): bool
    {
        return is_string($token) && $token !== "" && hash_equals(self::token(), $token);
    }
}
