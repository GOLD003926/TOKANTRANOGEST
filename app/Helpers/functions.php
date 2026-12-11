<?php

use App\Services\AuthService;
use App\Services\CsrfService;
use App\Services\FlashService;
use App\Services\LangService;
use App\Services\PermissionService;
use App\Services\SoumissionService;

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

/** Traduit une clé dans la langue courante. */
function t(string $cle, array $replace = []): string
{
    return LangService::get($cle, $replace);
}

/** Libellé de menu traduit à partir de l'URL, avec repli sur la base. */
function t_menu(string $url, string $repli): string
{
    return LangService::menu($url, $repli);
}

/** Langue active de l'utilisateur (fr ou en). */
function current_langue(): string
{
    return LangService::current();
}

/**
 * Champs cachés d'idempotence pour un formulaire de création.
 * Le jeton est consommé côté serveur après le premier succès.
 */
function soumission_field(string $retour): string
{
    return SoumissionService::champ($retour);
}

/**
 * Construit un fil d'Ariane simple à partir de l'URL courante.
 *
 * @return array<int, array{label: string, url: ?string}>
 */
function breadcrumb_items(): array
{
    $chemin = parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH);
    $chemin = is_string($chemin) ? trim($chemin, "/") : "";
    if ($chemin === "" || $chemin === "dashboard") {
        return [];
    }

    $libelles = [
        "transactions" => "Transactions",
        "demandes" => "Demandes d'argent",
        "categories" => "Catégories",
        "enveloppes" => "Enveloppes",
        "membres" => "Membres",
        "courses" => "Liste de courses",
        "gouts" => "Goûts",
        "foyer" => "Foyer",
        "profil" => "Mon profil",
        "admin" => "Administration",
        "foyers" => "Foyers",
        "users" => "Utilisateurs",
        "corbeille" => "Corbeille",
        "create" => "Ajouter",
        "edit" => "Modifier",
        "import" => "Import / export",
        "mot-de-passe" => "Changer le mot de passe",
        "verifier-email" => "Vérifier mon adresse",
        "verification-email" => "Vérification de l'adresse",
        "setup" => "Configuration",
    ];

    $elements = [["label" => "Accueil", "url" => "/dashboard"]];
    $url = "";

    foreach (explode("/", $chemin) as $segment) {
        if ($segment === "") {
            continue;
        }

        $url .= "/" . $segment;
        if (ctype_digit($segment)) {
            $libelle = "Détail";
        } else {
            $libelle = $libelles[$segment] ?? ucfirst(str_replace("-", " ", $segment));
        }

        $elements[] = [
            "label" => $libelle,
            "url" => str_starts_with($url, "/admin/") || $url === "/admin" ? null : $url,
        ];
    }

    return $elements;
}
