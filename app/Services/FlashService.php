<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Données valables pour la prochaine requête uniquement :
 * messages, anciennes valeurs de formulaire, erreurs de validation.
 * La lecture n'a lieu qu'à l'affichage, donc plusieurs redirections successives les conservent.
 */
final class FlashService
{
    private static ?array $bag = null;

    public static function add(string $type, string $message): void
    {
        $_SESSION["_flash"]["messages"][] = ["type" => $type, "message" => $message];
    }

    public static function withInput(array $old, array $errors): void
    {
        // Les mots de passe ne sont jamais renvoyés au formulaire
        $_SESSION["_flash"]["old"] = array_filter(
            $old,
            static fn($key) => !str_starts_with((string) $key, "password") && $key !== "_csrf",
            ARRAY_FILTER_USE_KEY,
        );
        $_SESSION["_flash"]["errors"] = $errors;
    }

    public static function messages(): array
    {
        return self::load()["messages"];
    }

    public static function old(string $key, string $default = ""): string
    {
        $value = self::load()["old"][$key] ?? $default;
        return is_string($value) ? $value : $default;
    }

    public static function error(string $field): ?string
    {
        return self::load()["errors"][$field] ?? null;
    }

    private static function load(): array
    {
        if (self::$bag === null) {
            $flash = $_SESSION["_flash"] ?? [];
            self::$bag = [
                "messages" => $flash["messages"] ?? [],
                "old" => $flash["old"] ?? [],
                "errors" => $flash["errors"] ?? [],
            ];
            unset($_SESSION["_flash"]);
        }

        return self::$bag;
    }
}
