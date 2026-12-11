<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\ForbiddenException;
use App\Models\AuditLog;
use App\Models\Foyer;
use App\Models\Membre;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\User;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Services\FlashService;
use App\Services\ValidationService;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;

final class AdminController
{
    private const PAGE_SIZE = 15;

    public function foyers(): void
    {
        $this->verifierAdmin();
        $erreurs = [];
        $page = $this->page($erreurs);
        $recherche = trim((string) ($_GET["recherche"] ?? ""));
        $query = Foyer::query();
        if ($recherche !== "") {
            $query->where("nom", "like", "%" . $recherche . "%");
        }
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min($page, $lastPage);
        $foyers = (clone $query)
            ->withCount("membres")
            ->orderBy("nom")
            ->orderBy("id")
            ->offset(($page - 1) * self::PAGE_SIZE)
            ->limit(self::PAGE_SIZE)
            ->get();

        $filtres = ["recherche" => $recherche];
        view("admin/foyers", [
            "title" => "Administration des foyers",
            "foyers" => $foyers,
            "erreurs" => $erreurs,
            "filtres" => $filtres,
            "pagination" => $this->pagination($page, $lastPage, "/admin/foyers", array_filter($filtres, static fn(string $v): bool => $v !== "")),
        ]);
    }

    public function users(): void
    {
        $this->verifierAdmin();
        $roles = Role::query()->orderBy("libelle")->get();
        [$filtres, $erreurs] = $this->filtresUtilisateurs($roles->pluck("code")->all());
        $page = $this->page($erreurs);
        $query = User::query()->with(["role", "membre.foyer"]);

        if ($filtres["role"] !== "") {
            $role = $filtres["role"];
            $query->whereHas("role", static function (Builder $query) use ($role): void {
                $query->where("roles.code", $role);
            });
        }
        if ($filtres["statut"] !== "") {
            $query->where("actif", $filtres["statut"] === "actif");
        }
        if ($filtres["recherche"] !== "") {
            $motif = "%" . $filtres["recherche"] . "%";
            $query->where(static function (Builder $query) use ($motif): void {
                $query->where("nom", "like", $motif)
                    ->orWhere("email", "like", $motif);
            });
        }

        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min($page, $lastPage);
        $utilisateurs = (clone $query)
            ->orderBy("nom")
            ->orderBy("id")
            ->offset(($page - 1) * self::PAGE_SIZE)
            ->limit(self::PAGE_SIZE)
            ->get();

        view("admin/users", [
            "title" => "Administration des utilisateurs",
            "utilisateurs" => $utilisateurs,
            "roles" => $roles,
            "filtres" => $filtres,
            "erreurs" => $erreurs,
            "idAdminConnecte" => AuthService::id(),
            "pagination" => $this->pagination(
                $page,
                $lastPage,
                "/admin/users",
                array_filter($filtres, static fn(string $value): bool => $value !== ""),
            ),
        ]);
    }

    public function corbeille(): void
    {
        $this->verifierAdmin();
        $erreurs = [];
        $page = $this->page($erreurs);
        $depuis = trim((string) ($_GET["depuis"] ?? ""));
        if ($depuis !== "" && ValidationService::validate(["depuis" => $depuis], ["depuis" => "date"]) !== []) {
            $erreurs[] = "La date de suppression est invalide.";
            $depuis = "";
        }

        $query = Transaction::onlyTrashed()
            ->with(["foyer", "enveloppe", "categorie", "membre.user", "auteur"]);
        if ($depuis !== "") {
            $query->where("deleted_at", ">=", $depuis . " 00:00:00");
        }
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min($page, $lastPage);
        $transactions = $query
            ->orderByDesc("deleted_at")
            ->orderByDesc("id")
            ->offset(($page - 1) * self::PAGE_SIZE)
            ->limit(self::PAGE_SIZE)
            ->get();

        view("admin/corbeille", [
            "title" => "Corbeille des transactions",
            "transactions" => $transactions,
            "erreurs" => $erreurs,
            "filtres" => ["depuis" => $depuis],
            "pagination" => $this->pagination(
                $page,
                $lastPage,
                "/admin/corbeille",
                $depuis === "" ? [] : ["depuis" => $depuis],
            ),
        ]);
    }

    public function journal(): void
    {
        $this->verifierAdmin();
        $actions = AuditService::libellesActions();
        [$filtres, $erreursFiltres] = $this->filtresJournal(array_keys($actions));
        $erreurs = $erreursFiltres;
        $page = $this->page($erreurs);

        $query = AuditLog::query();
        if ($filtres["action"] !== "") {
            $query->where("action", $filtres["action"]);
        }
        if ($filtres["utilisateur_id"] !== "") {
            $query->where("user_id", (int) $filtres["utilisateur_id"]);
        }
        if ($filtres["du"] !== "") {
            $query->where("created_at", ">=", $filtres["du"] . " 00:00:00");
        }
        if ($filtres["au"] !== "") {
            $query->where("created_at", "<=", $filtres["au"] . " 23:59:59");
        }

        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min($page, $lastPage);
        $evenements = $query
            ->orderByDesc("created_at")
            ->orderByDesc("id")
            ->offset(($page - 1) * self::PAGE_SIZE)
            ->limit(self::PAGE_SIZE)
            ->get();

        view("admin/journal", [
            "title" => "Journal des actions sensibles",
            "evenements" => $evenements,
            "actions" => $actions,
            "utilisateurs" => User::query()->orderBy("nom")->orderBy("id")->get(),
            "filtres" => $filtres,
            "erreurs" => $erreurs,
            "pagination" => $this->pagination(
                $page,
                $lastPage,
                "/admin/journal",
                array_filter($filtres, static fn(string $value): bool => $value !== ""),
            ),
        ]);
    }

    public function restaurerTransaction(string $id): void
    {
        $this->verifierAdmin();
        $transaction = $this->transactionSupprimee($id);

        Capsule::connection()->transaction(static function () use ($transaction): void {
            $transaction->restore();

            AuditService::enregistrer(
                AuditService::RESTAURATION_TRANSACTION,
                "transactions",
                (int) $transaction->id,
                "Restauration depuis la corbeille",
            );
        });

        FlashService::add("success", "La transaction a été restaurée.");
        redirect_to("/admin/corbeille");
    }

    public function supprimerDefinitivementTransaction(string $id): void
    {
        $this->verifierAdmin();
        $transaction = $this->transactionSupprimee($id);
        $identifiant = (int) $transaction->id;
        $details = "Suppression définitive : " . $transaction->type . " "
            . number_format((float) $transaction->montant, 2, ",", " ");

        Capsule::connection()->transaction(static function () use ($transaction, $identifiant, $details): void {
            $transaction->forceDelete();

            AuditService::enregistrer(
                AuditService::SUPPRESSION_DEFINITIVE_TRANSACTION,
                "transactions",
                $identifiant,
                $details,
            );
        });

        FlashService::add("success", "La transaction a été supprimée définitivement.");
        redirect_to("/admin/corbeille");
    }

    public function destroyFoyer(string $id): void
    {
        $this->verifierAdmin();
        $foyer = $this->foyer($id);

        try {
            Capsule::connection()->transaction(static function () use ($foyer): void {
                $userIds = Membre::query()
                    ->where("foyer_id", $foyer->id)
                    ->pluck("user_id")
                    ->all();

                $foyer->delete();
                if ($userIds !== []) {
                    User::query()->whereIn("id", $userIds)->delete();
                }

                AuditService::enregistrer(
                    AuditService::SUPPRESSION_FOYER,
                    "foyers",
                    (int) $foyer->id,
                    "Foyer « " . $foyer->nom . " » et " . count($userIds) . " compte(s)",
                );
            });
        } catch (QueryException) {
            FlashService::add(
                "error",
                "La suppression du foyer a échoué à cause de données encore associées.",
            );
            redirect_to("/admin/foyers");
        }

        FlashService::add("success", "Le foyer et les comptes de ses membres ont été supprimés.");
        redirect_to("/admin/foyers");
    }

    public function changerStatutUtilisateur(string $id): void
    {
        $this->verifierAdmin();
        $utilisateur = $this->utilisateur($id);

        if ((int) $utilisateur->id === AuthService::id()) {
            FlashService::add("error", "Vous ne pouvez pas désactiver votre propre compte.");
            redirect_to("/admin/users");
        }

        $utilisateur->update(["actif" => !$utilisateur->actif]);

        AuditService::enregistrer(
            $utilisateur->actif
                ? AuditService::ACTIVATION_COMPTE
                : AuditService::DESACTIVATION_COMPTE,
            "users",
            (int) $utilisateur->id,
            "Compte de " . $utilisateur->nom,
        );

        FlashService::add(
            "success",
            $utilisateur->actif
                ? "Le compte utilisateur a été activé."
                : "Le compte utilisateur a été désactivé.",
        );
        redirect_to("/admin/users");
    }

    private function verifierAdmin(): void
    {
        if ((AuthService::user()["role"] ?? null) !== "admin") {
            throw new ForbiddenException();
        }
    }

    private function foyer(string $id): Foyer
    {
        if (filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1) {
            throw new ModelNotFoundException();
        }

        return Foyer::query()->findOrFail((int) $id);
    }

    private function utilisateur(string $id): User
    {
        if (filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1) {
            throw new ModelNotFoundException();
        }

        return User::query()->findOrFail((int) $id);
    }

    private function transactionSupprimee(string $id): Transaction
    {
        if (filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1) {
            throw new ModelNotFoundException();
        }

        return Transaction::onlyTrashed()->findOrFail((int) $id);
    }

    /** @param array<int, string> $actions
     *  @return array{0: array<string, string>, 1: array<int, string>}
     */
    private function filtresJournal(array $actions): array
    {
        $filtres = ["action" => "", "utilisateur_id" => "", "du" => "", "au" => ""];
        $erreurs = [];

        $action = $_GET["action"] ?? "";
        if (!is_string($action)) {
            $erreurs[] = "Le filtre d'action est invalide.";
        } else {
            $action = trim($action);
            if ($action !== "" && !in_array($action, $actions, true)) {
                $erreurs[] = "Le filtre d'action est invalide.";
            } else {
                $filtres["action"] = $action;
            }
        }

        $utilisateur = $_GET["utilisateur_id"] ?? "";
        if (!is_string($utilisateur)) {
            $erreurs[] = "Le filtre d'utilisateur est invalide.";
        } else {
            $utilisateur = trim($utilisateur);
            if ($utilisateur !== ""
                && (ValidationService::validate(["id" => $utilisateur], ["id" => "integer|between:1,1000000000"]) !== []
                    || !User::query()->whereKey((int) $utilisateur)->exists())
            ) {
                $erreurs[] = "Le filtre d'utilisateur est invalide.";
            } else {
                $filtres["utilisateur_id"] = $utilisateur;
            }
        }

        foreach (["du" => "date de début", "au" => "date de fin"] as $champ => $libelle) {
            $valeur = $_GET[$champ] ?? "";
            if (!is_string($valeur)) {
                $erreurs[] = "Le filtre de {$libelle} est invalide.";
                continue;
            }

            $valeur = trim($valeur);
            if ($valeur === "") {
                continue;
            }
            if (ValidationService::validate([$champ => $valeur], [$champ => "date"]) !== []) {
                $erreurs[] = "Le filtre de {$libelle} est invalide.";
                continue;
            }

            $filtres[$champ] = $valeur;
        }

        if ($filtres["du"] !== "" && $filtres["au"] !== "" && $filtres["du"] > $filtres["au"]) {
            $erreurs[] = "La date de début doit précéder la date de fin.";
        }

        return [$filtres, $erreurs];
    }

    /** @param array<int, string> $codesRole
     *  @return array{0: array<string, string>, 1: array<int, string>}
     */
    private function filtresUtilisateurs(array $codesRole): array
    {
        $filtres = ["role" => "", "statut" => "", "recherche" => ""];
        $erreurs = [];
        $regles = [
            "role" => "in:" . implode(",", $codesRole),
            "statut" => "in:actif,inactif",
            "recherche" => "max:100",
        ];

        foreach ($regles as $champ => $regle) {
            $valeur = $_GET[$champ] ?? "";
            if (!is_string($valeur)) {
                $erreurs[] = "Le filtre « {$champ} » est invalide.";
                continue;
            }

            $valeur = trim($valeur);
            if ($valeur === "") {
                continue;
            }
            if (ValidationService::validate([$champ => $valeur], [$champ => $regle]) !== []) {
                $erreurs[] = "Le filtre « {$champ} » est invalide.";
                continue;
            }

            $filtres[$champ] = $valeur;
        }

        return [$filtres, $erreurs];
    }

    /** @param array<int, string> $erreurs */
    private function page(array &$erreurs): int
    {
        $valeur = $_GET["page"] ?? "1";
        if (!is_string($valeur)
            || ValidationService::validate(
                ["page" => $valeur],
                ["page" => "required|integer|between:1,100000"],
            ) !== []
        ) {
            $erreurs[] = "Le numéro de page est invalide.";
            return 1;
        }

        return (int) $valeur;
    }

    /** @param array<string, string> $filtres */
    private function pagination(int $page, int $lastPage, string $route, array $filtres): array
    {
        $debut = max(1, $page - 2);
        $fin = min($lastPage, $page + 2);
        $pages = range($debut, $fin);
        $pageUrls = [];

        foreach ($pages as $numero) {
            $pageUrls[$numero] = $this->urlPage($route, $numero, $filtres);
        }

        return [
            "currentPage" => $page,
            "lastPage" => $lastPage,
            "pages" => $pages,
            "previousUrl" => $page > 1 ? $this->urlPage($route, $page - 1, $filtres) : null,
            "nextUrl" => $page < $lastPage ? $this->urlPage($route, $page + 1, $filtres) : null,
            "pageUrls" => $pageUrls,
        ];
    }

    /** @param array<string, string> $filtres */
    private function urlPage(string $route, int $page, array $filtres): string
    {
        $filtres["page"] = (string) $page;

        return $route . "?" . http_build_query($filtres);
    }
}