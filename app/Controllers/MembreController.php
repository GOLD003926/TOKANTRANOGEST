<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\ForbiddenException;
use App\Models\Foyer;
use App\Models\Membre;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Services\EmailVerificationService;
use App\Services\FlashService;
use App\Services\MembreService;
use App\Services\ValidationService;
use DomainException;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final class MembreController
{
    private const PAGE_SIZE = 10;

    public function index(): void
    {
        $foyer = $this->foyerCourant();
        $recherche = trim((string) ($_GET["recherche"] ?? ""));
        $role = trim((string) ($_GET["role"] ?? ""));
        $page = max(1, (int) ($_GET["page"] ?? 1));

        $query = Membre::query()
            ->with(["user.role"])
            ->where("foyer_id", $foyer->id)
            ->when($recherche !== "", static function ($query) use ($recherche): void {
                $query->whereHas("user", static function ($q) use ($recherche): void {
                    $q->where("nom", "like", "%" . $recherche . "%");
                });
            })
            ->when($role !== "", static function ($query) use ($role): void {
                $query->whereHas("user.role", static function ($q) use ($role): void {
                    $q->where("code", $role);
                });
            });

        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min($page, $lastPage);
        $membres = $query->orderBy("id")->offset(($page - 1) * self::PAGE_SIZE)->limit(self::PAGE_SIZE)->get();

        $filtres = ["recherche" => $recherche, "role" => $role];
        view("membres/index", [
            "title" => "Membres du foyer",
            "membres" => $membres,
            "roleLabels" => MembreService::libellesRoles(),
            "userId" => AuthService::id(),
            "peutAjouter" => MembreService::rolesDisponibles($foyer) !== [],
            "filtres" => $filtres,
            "pagination" => $this->pagination($page, $lastPage, "/membres", array_filter($filtres, static fn(string $v): bool => $v !== "")),
        ]);
    }


    public function create(): void
    {
        $foyer = $this->foyerCourant();
        $roles = MembreService::rolesDisponibles($foyer);
        if ($roles === []) {
            FlashService::add("info", "La capacité du foyer est déjà atteinte.");
            redirect_to("/membres");
        }

        view("membres/form", [
            "title" => "Ajouter un membre",
            "membre" => null,
            "roles" => $roles,
            "roleLabels" => MembreService::libellesRoles(),
            "action" => "/membres",
            "edition" => false,
        ]);
    }

    public function store(): void
    {
        $this->creerMembre("/membres/create", false);
    }

    public function storeSetup(): void
    {
        $this->creerMembre("/foyer/setup", true);
    }

    public function edit(string $id): void
    {
        $membre = $this->membreDuFoyer($id);
        $this->verifierMembreModifiable($membre);

        view("membres/form", [
            "title" => "Modifier un membre",
            "membre" => $membre,
            "roles" => [],
            "roleLabels" => MembreService::libellesRoles(),
            "action" => "/membres/{$membre->id}",
            "edition" => true,
        ]);
    }

    public function update(string $id): void
    {
        $membre = $this->membreDuFoyer($id);
        $this->verifierMembreModifiable($membre);
        $data = $this->input(["nom", "email", "date_naissance", "password", "password_confirmation"]);
        $data["email"] = mb_strtolower(trim($data["email"]));

        $rules = [
            "nom" => "required|max:100",
            "email" => "required|email|max:150|unique:users,email," . $membre->user_id,
            "date_naissance" => "date",
        ];
        if ($data["password"] !== "") {
            $rules["password"] = "min:8";
            $rules["password_confirmation"] = "required|same:password";
        }

        $errors = ValidationService::validate($data, $rules);
        if ($errors !== []) {
            FlashService::withInput($data, $errors);
            redirect_to("/membres/{$membre->id}/edit");
        }

        if (!EmailVerificationService::adresseDisponible($data["email"], (int) $membre->user_id)) {
            FlashService::withInput(
                $data,
                ["email" => "Cette adresse e-mail est déjà utilisée ou en attente de vérification."],
            );
            redirect_to("/membres/{$membre->id}/edit");
        }

        $emailChange = mb_strtolower((string) $membre->user->email) !== $data["email"];

        Capsule::connection()->transaction(function () use ($membre, $data, $emailChange): void {
            $membre->user->nom = trim($data["nom"]);
            if ($emailChange) {
                // L'ancienne adresse reste active jusqu'à la confirmation de la nouvelle.
                $membre->user->pending_email = $data["email"];
            }
            if ($data["password"] !== "") {
                $membre->user->password = password_hash($data["password"], PASSWORD_DEFAULT);
            }
            $membre->user->save();

            $membre->date_naissance = $data["date_naissance"] === "" ? null : $data["date_naissance"];
            $membre->save();
        });

        if ($emailChange) {
            EmailVerificationService::envoyerLien($membre->user, $data["email"]);
            FlashService::add(
                "success",
                "Les informations du membre ont été mises à jour. Un lien de vérification a été envoyé à la nouvelle adresse.",
            );
        } else {
            FlashService::add("success", "Les informations du membre ont été mises à jour.");
        }
        redirect_to("/membres");
    }

    public function deactivate(string $id): void
    {
        $membre = $this->membreDuFoyer($id);
        $this->verifierMembreModifiable($membre);

        if (!$membre->user->actif) {
            FlashService::add("info", "Ce compte est déjà désactivé.");
            redirect_to("/membres");
        }

        $membre->user->actif = false;
        $membre->user->save();

        AuditService::enregistrer(
            AuditService::DESACTIVATION_MEMBRE,
            "membres",
            (int) $membre->id,
            "Compte de " . $membre->user->nom . " désactivé",
        );

        FlashService::add("success", "Le compte du membre a été désactivé.");
        redirect_to("/membres");
    }

    public function destroy(string $id): void
    {
        $membre = $this->membreDuFoyer($id);
        $this->verifierMembreModifiable($membre);
        $nom = (string) ($membre->user?->nom ?? "Membre");
        $desactive = MembreService::supprimerOuDesactiver($membre);

        AuditService::enregistrer(
            $desactive
                ? AuditService::DESACTIVATION_MEMBRE
                : AuditService::SUPPRESSION_MEMBRE,
            "membres",
            (int) $membre->id,
            $desactive
                ? "Compte de " . $nom . " désactivé (historique conservé)"
                : "Membre " . $nom . " supprimé",
        );

        FlashService::add(
            "success",
            $desactive
                ? "Le membre a un historique : son compte a été désactivé pour préserver ces données."
                : "Le membre a été supprimé.",
        );
        redirect_to("/membres");
    }

    private function creerMembre(string $urlErreur, bool $configuration): void
    {
        $foyer = $this->foyerCourant();
        $data = $this->input(["nom", "email", "password", "password_confirmation", "role", "date_naissance"]);
        $data["email"] = mb_strtolower(trim($data["email"]));

        $errors = ValidationService::validate($data, [
            "nom" => "required|max:100",
            "email" => "required|email|max:150|unique:users,email",
            "password" => "required|min:8",
            "password_confirmation" => "required|same:password",
            "role" => "required|in:coparent,ado,enfant",
            "date_naissance" => "date",
        ]);

        if ($configuration && $errors === []) {
            $composition = MembreService::composition($foyer);
            $rolesSetup = $composition["adultes_restants"] > 0 ? ["coparent"] : ["ado", "enfant"];
            if (!in_array($data["role"], $rolesSetup, true)) {
                $errors["role"] = "Choisissez le type de membre correspondant aux places restantes.";
            }
        }

        if ($errors !== []) {
            FlashService::withInput($data, $errors);
            redirect_to($urlErreur);
        }

        if (!EmailVerificationService::adresseDisponible($data["email"])) {
            FlashService::withInput(
                $data,
                ["email" => "Cette adresse e-mail est déjà utilisée ou en attente de vérification."],
            );
            redirect_to($urlErreur);
        }

        try {
            $membre = MembreService::creer($foyer, $data, $data["role"]);
        } catch (DomainException $exception) {
            FlashService::withInput($data, ["role" => $exception->getMessage()]);
            redirect_to($urlErreur);
        }

        EmailVerificationService::envoyerLien($membre->user, $data["email"]);
        FlashService::add(
            "success",
            "Le compte du membre a été créé. Un lien de vérification a été envoyé à son adresse.",
        );
        if ($configuration) {
            $foyer = Foyer::query()->findOrFail($foyer->id);
            redirect_to(MembreService::estComplet($foyer) ? "/dashboard" : "/foyer/setup");
        }

        redirect_to("/membres");
    }

    private function foyerCourant(): Foyer
    {
        return Foyer::query()->findOrFail($this->foyerId());
    }

    private function foyerId(): int
    {
        $foyerId = AuthService::user()["foyer_id"] ?? null;
        if (!is_numeric($foyerId) || (int) $foyerId < 1) {
            throw new ModelNotFoundException();
        }

        return (int) $foyerId;
    }

    private function membreDuFoyer(string $id): Membre
    {
        if (filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1) {
            throw new ModelNotFoundException();
        }

        return Membre::query()
            ->with(["user.role"])
            ->where("foyer_id", $this->foyerId())
            ->findOrFail((int) $id);
    }

    private function verifierMembreModifiable(Membre $membre): void
    {
        if ((int) $membre->user_id === AuthService::id()) {
            throw new ForbiddenException();
        }
    }

    /** @param array<int, string> $fields
     *  @return array<string, string>
     */
    private function input(array $fields): array
    {
        $data = [];
        foreach ($fields as $field) {
            $value = $_POST[$field] ?? "";
            $data[$field] = !is_string($value)
                ? ""
                : (str_starts_with($field, "password") ? $value : trim($value));
        }

        return $data;
    }

    /** @param array<string,string> $filtres */
    private function pagination(int $page, int $lastPage, string $route, array $filtres): array
    {
        $debut = max(1, $page - 2);
        $fin = min($lastPage, $page + 2);
        $pages = range($debut, $fin);
        $urls = [];
        foreach ($pages as $n) { $query = $filtres; $query["page"] = (string)$n; $urls[$n] = $route . "?" . http_build_query($query); }
        $base = function (int $p) use ($route, $filtres): string { $query=$filtres; $query["page"]=(string)$p; return $route."?".http_build_query($query); };
        return ["currentPage"=>$page,"lastPage"=>$lastPage,"pages"=>$pages,"previousUrl"=>$page>1?$base($page-1):null,"nextUrl"=>$page<$lastPage?$base($page+1):null,"pageUrls"=>$urls];
    }
}
