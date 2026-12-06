<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Database\Capsule\Manager as Capsule;

/**
 * Validation côté serveur.
 * Règles : required, email, date, min:n, max:n, same:champ, integer, between:a,b, in:a,b,c, unique:table,colonne[,id]
 * Retourne un tableau [champ => message], vide si tout est valide.
 */
final class ValidationService
{
    public static function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $ruleString) {
            $raw = $data[$field] ?? "";
            $value = is_string($raw) ? $raw : "";

            // Un mot de passe n'est jamais modifié, les autres champs sont nettoyés
            if (!str_starts_with($field, "password")) {
                $value = trim($value);
            }

            $list = explode("|", $ruleString);

            if ($value === "" && !in_array("required", $list, true)) {
                continue;
            }

            foreach ($list as $rule) {
                [$name, $arg] = array_pad(explode(":", $rule, 2), 2, null);
                $message = self::check($name, $arg, $value, $data);

                if ($message !== null) {
                    $errors[$field] = $message;
                    break;
                }
            }
        }

        return $errors;
    }

    private static function check(string $rule, ?string $arg, string $value, array $data): ?string
    {
        return match ($rule) {
            "required" => $value === "" ? "Ce champ est obligatoire." : null,
            "email" => filter_var($value, FILTER_VALIDATE_EMAIL) === false ? "Adresse email invalide." : null,
            "date" => self::date($value),
            "min" => mb_strlen($value) < (int) $arg ? "Minimum $arg caractères." : null,
            "max" => mb_strlen($value) > (int) $arg ? "Maximum $arg caractères." : null,
            "same" => $value !== (string) ($data[$arg] ?? "") ? "Les deux valeurs ne correspondent pas." : null,
            "integer" => filter_var($value, FILTER_VALIDATE_INT) === false ? "Un nombre entier est attendu." : null,
            "between" => self::between($value, (string) $arg),
            "in" => !in_array($value, explode(",", (string) $arg), true) ? "Valeur non autorisée." : null,
            "unique" => self::unique($value, (string) $arg),
            default => throw new \InvalidArgumentException("Règle de validation inconnue : $rule"),
        };
    }

    private static function between(string $value, string $arg): ?string
    {
        [$min, $max] = array_map("intval", explode(",", $arg));
        $n = (int) $value;

        return $n < $min || $n > $max ? "La valeur doit être comprise entre $min et $max." : null;
    }

    private static function unique(string $value, string $arg): ?string
    {
        [$table, $column, $ignoreId] = array_pad(explode(",", $arg, 3), 3, null);
        $query = Capsule::table($table)->where($column, $value);

        if ($ignoreId !== null) {
            $query->where("id", "<>", (int) $ignoreId);
        }

        return $query->exists() ? "Cette valeur est déjà utilisée." : null;
    }

    private static function date(string $value): ?string
    {
        $date = \DateTimeImmutable::createFromFormat("!Y-m-d", $value);

        return $date === false || $date->format("Y-m-d") !== $value ? "Date invalide." : null;
    }
}
