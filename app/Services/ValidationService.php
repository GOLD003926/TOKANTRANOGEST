<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Database\Capsule\Manager as Capsule;

/**
 * Validation côté serveur.
 * Règles : required, email, date, monday, min:n, max:n, min_value:n, numeric, positive, same:champ, integer,
 * between:a,b, in:a,b,c, unique:table,colonne[,id], unique_scope:table,colonne,scope[,id]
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
            "monday" => self::monday($value),
            "min" => mb_strlen($value) < (int) $arg ? "Minimum $arg caractères." : null,
            "max" => mb_strlen($value) > (int) $arg ? "Maximum $arg caractères." : null,
            "numeric" => !is_numeric($value) || !is_finite((float) $value) ? "Un nombre valide est attendu." : null,
            "min_value" => self::minValue($value, (string) $arg),
            "positive" => self::positive($value),
            "same" => $value !== (string) ($data[$arg] ?? "") ? "Les deux valeurs ne correspondent pas." : null,
            "integer" => filter_var($value, FILTER_VALIDATE_INT) === false ? "Un nombre entier est attendu." : null,
            "between" => self::between($value, (string) $arg),
            "in" => !in_array($value, explode(",", (string) $arg), true) ? "Valeur non autorisée." : null,
            "unique" => self::unique($value, (string) $arg),
            "unique_scope" => self::uniqueScope($value, (string) $arg, $data),
            default => throw new \InvalidArgumentException("Règle de validation inconnue : $rule"),
        };
    }

    private static function minValue(string $value, string $minimum): ?string
    {
        if (!is_numeric($value)) {
            return "Un nombre valide est attendu.";
        }

        return (float) $value < (float) $minimum
            ? "La valeur doit être supérieure ou égale à $minimum."
            : null;
    }

    private static function positive(string $value): ?string
    {
        return is_numeric($value) && is_finite((float) $value) && (float) $value > 0
            ? null
            : "La valeur doit être strictement positive.";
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

    private static function uniqueScope(string $value, string $arg, array $data): ?string
    {
        [$table, $column, $scopeColumn, $ignoreField] = array_pad(explode(",", $arg, 4), 4, null);
        $query = Capsule::table($table)
            ->where($column, $value)
            ->where($scopeColumn, $data[$scopeColumn] ?? null);

        $ignoreId = $ignoreField === null ? null : ($data[$ignoreField] ?? null);
        if (is_numeric($ignoreId)) {
            $query->where("id", "<>", (int) $ignoreId);
        }

        return $query->exists() ? "Cette valeur est déjà utilisée dans le foyer." : null;
    }

    private static function date(string $value): ?string
    {
        $date = \DateTimeImmutable::createFromFormat("!Y-m-d", $value);

        return $date === false || $date->format("Y-m-d") !== $value ? "Date invalide." : null;
    }

    private static function monday(string $value): ?string
    {
        if (self::date($value) !== null) {
            return "Date invalide.";
        }

        $date = new \DateTimeImmutable($value);
        return $date->format("N") === "1" ? null : "La date doit être un lundi.";
    }
}
