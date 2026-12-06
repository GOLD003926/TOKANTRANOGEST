<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\ForbiddenException;
use Flight;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use RuntimeException;
use Throwable;

final class ErrorController
{
    public static function notFound(): void
    {
        self::render(404, "errors/404", ["title" => "Page introuvable"]);
    }

    public static function handle(Throwable $exception): void
    {
        if ($exception instanceof ModelNotFoundException) {
            self::notFound();
            return;
        }

        if ($exception instanceof ForbiddenException) {
            self::render(403, "errors/403", ["title" => "Accès refusé"]);
            return;
        }

        $config = Flight::get("config");
        $debug = (bool) ($config["debug"] ?? false);

        self::render(500, "errors/500", [
            "title" => "Erreur serveur",
            "debug" => $debug,
            "exception" => $debug ? $exception : null,
        ]);
    }

    private static function render(int $status, string $template, array $data): void
    {
        ob_start();
        view($template, $data, "auth");
        $content = ob_get_clean();

        if ($content === false) {
            throw new RuntimeException("Impossible de générer la page d'erreur.");
        }

        Flight::response()
            ->cache(0)
            ->clearBody()
            ->status($status)
            ->write($content)
            ->send();
    }
}
