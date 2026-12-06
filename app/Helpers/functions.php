<?php

use App\Services\AuthService;
use App\Services\CsrfService;
use App\Services\FlashService;
use App\Services\PermissionService;

/** Échappe une valeur pour l'affichage HTML. */
function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}

/** Redirige puis arrête le script. */
function redirect_to(string $url): never
{
    Flight::redirect($url);
    exit();
}

/** Rend une vue à l'intérieur d'un layout (layouts/main ou layouts/auth). */
function view(string $template, array $data = [], string $layout = "main"): void
{
    $base = BASE_PATH . "/app/Views/";
    $render = static function (string $file, array $vars): string {
        extract($vars, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    };

    $content = $render($base . $template . ".php", $data);
    echo $render($base . "layouts/" . $layout . ".php", $data + ["content" => $content]);
}

/** Utilisateur connecté (tableau stocké en session) ou null. */
function current_user(): ?array
{
    return AuthService::user();
}

/** Vérifie une permission pour l'utilisateur connecté. */
function can(string $ressource, string $action): bool
{
    return PermissionService::can($ressource, $action);
}

/** Ancienne valeur d'un champ après une erreur de validation. */
function old(string $key, string $default = ""): string
{
    return FlashService::old($key, $default);
}

/** Message d'erreur d'un champ, déjà mis en forme. */
function error_tag(string $field): string
{
    $message = FlashService::error($field);
    return $message === null ? "" : '<small class="error">' . h($message) . "</small>";
}

/** Champ caché CSRF à placer dans chaque formulaire POST. */
function csrf_field(): string
{
    return CsrfService::field();
}

/** Messages flash à afficher (succès, erreur, info). */
function flash_messages(): array
{
    return FlashService::messages();
}
