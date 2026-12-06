<?php

declare(strict_types=1);

namespace App\Services;

use Generator;
use InvalidArgumentException;
use RuntimeException;

final class CsvService
{
    /**
     * @return Generator<int, array{type: "header"|"row", line: int, values: array<int, string|null>}>
     */
    public static function read(string $path): Generator
    {
        $stream = fopen($path, "rb");
        if ($stream === false) {
            throw new RuntimeException("Le fichier CSV ne peut pas être lu.");
        }

        try {
            $firstLine = fgets($stream);
            if ($firstLine === false) {
                yield ["type" => "header", "line" => 1, "values" => []];
                return;
            }

            $delimiter = self::detectDelimiter($firstLine);
            rewind($stream);
            $headers = fgetcsv($stream, null, $delimiter, '"', "");
            if ($headers === false) {
                $headers = [];
            }
            if (isset($headers[0]) && is_string($headers[0])) {
                $headers[0] = preg_replace('/^\xEF\xBB\xBF/', "", $headers[0]) ?? $headers[0];
            }

            yield ["type" => "header", "line" => 1, "values" => $headers];

            $line = 1;
            while (($values = fgetcsv($stream, null, $delimiter, '"', "")) !== false) {
                $line++;
                if (self::isEmptyRow($values)) {
                    continue;
                }

                yield ["type" => "row", "line" => $line, "values" => $values];
            }
        } finally {
            fclose($stream);
        }
    }

    /**
     * @param iterable<array<int, scalar|null>> $rows
     * @param resource $stream
     */
    public static function write(iterable $rows, $stream): void
    {
        if (!is_resource($stream)) {
            throw new InvalidArgumentException("Un flux CSV valide est requis.");
        }
        if (fwrite($stream, "\xEF\xBB\xBF") !== 3) {
            throw new RuntimeException("Le fichier CSV ne peut pas être écrit.");
        }

        foreach ($rows as $row) {
            if (!is_array($row)) {
                throw new InvalidArgumentException("Chaque ligne CSV doit être un tableau.");
            }

            $values = [];
            foreach ($row as $value) {
                if (!is_scalar($value) && $value !== null) {
                    throw new InvalidArgumentException("Une cellule CSV doit être une valeur simple.");
                }
                $values[] = $value === null ? "" : (string) $value;
            }
            if (fputcsv($stream, $values, ";", '"', "", "\r\n") === false) {
                throw new RuntimeException("Le fichier CSV ne peut pas être écrit.");
            }
        }
    }

    public static function protectFormula(string $value): string
    {
        return $value !== "" && str_contains("=+-@", $value[0]) ? "'" . $value : $value;
    }

    private static function detectDelimiter(string $line): string
    {
        $semicolonFields = str_getcsv($line, ";", '"', "");
        $commaFields = str_getcsv($line, ",", '"', "");

        return count($semicolonFields) >= count($commaFields) ? ";" : ",";
    }

    /** @param array<int, string|null> $values */
    private static function isEmptyRow(array $values): bool
    {
        foreach ($values as $value) {
            if ($value !== null && trim($value) !== "") {
                return false;
            }
        }

        return true;
    }
}