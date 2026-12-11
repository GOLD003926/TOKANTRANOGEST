<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Enveloppe;
use App\Services\AlerteService;
use App\Services\AuthService;
use App\Services\FlashService;
use App\Services\ValidationService;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;

final class EnveloppeController
{
    private const PAGE_SIZE = 10;

    public function index(): void
    {
        $foyerId = self::foyerId();
        $recherche = trim((string) ($_GET["recherche"] ?? ""));
        $alerte = trim((string) ($_GET["alerte"] ?? ""));
        if (!in_array($alerte, ["", "solde_bas"], true)) {
            $alerte = "";
        }
        $page = max(1, (int) ($_GET["page"] ?? 1));

        $query = Capsule::table("v_solde_enveloppes")->where("foyer_id", $foyerId);
        if ($recherche !== "") {
            $query->where("nom", "like", "%" . $recherche . "%");
        }
        if ($alerte === "solde_bas") {
            $query->where(static function ($sousRequete): void {
                $sousRequete->where("solde", "<", 0)
                    ->orWhere(static function ($seuil): void {
                        $seuil->where("budget_prevu", ">", 0)
                            ->whereRaw("solde <= budget_prevu * ?", [AlerteService::SEUIL_SOLDE_BAS]);
                    });
            });
        }

        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min($page, $lastPage);
        $enveloppes = $query->orderBy("nom")
            ->offset(($page - 1) * self::PAGE_SIZE)
            ->limit(self::PAGE_SIZE)
            ->get();

        $filtres = ["recherche" => $recherche, "alerte" => $alerte];
        view("enveloppes/index", [
            "title" => "Enveloppes",
            "enveloppes" => $enveloppes,
            "filtres" => $filtres,
            "pagination" => $this->pagination($page, $lastPage, "/enveloppes", array_filter($filtres, static fn(string $v): bool => $v !== "")),
        ]);
    }

    public function create(): void
    {
        view("enveloppes/form", [
            "title" => "Ajouter une enveloppe",
            "enveloppe" => null,
            "action" => "/enveloppes",
        ]);
    }

    public function store(): void
    {
        $foyerId = self::foyerId();
        $data = $this->input();
        $errors = $this->validate($data, $foyerId);
        if ($errors !== []) {
            FlashService::withInput($data, $errors);
            redirect_to("/enveloppes/create");
        }

        try {
            Enveloppe::query()->create([
                "foyer_id" => $foyerId,
                "nom" => $data["nom"],
                "budget_prevu" => (float) $data["budget_prevu"],
            ]);
        } catch (QueryException $exception) {
            if (!$this->estDoublonNom($exception)) {
                throw $exception;
            }

            FlashService::withInput($data, ["nom" => "Une enveloppe portant ce nom existe déjà dans votre foyer."]);
            redirect_to("/enveloppes/create");
        }

        FlashService::add("success", "L'enveloppe a été créée.");
        redirect_to("/enveloppes");
    }

    public function edit(string $id): void
    {
        $enveloppe = $this->enveloppeDuFoyer($id);
        view("enveloppes/form", [
            "title" => "Modifier une enveloppe",
            "enveloppe" => $enveloppe,
            "action" => "/enveloppes/{$enveloppe->id}",
        ]);
    }

    public function update(string $id): void
    {
        $enveloppe = $this->enveloppeDuFoyer($id);
        $foyerId = self::foyerId();
        $data = $this->input();
        $errors = $this->validate($data, $foyerId, (int) $enveloppe->id);
        if ($errors !== []) {
            FlashService::withInput($data, $errors);
            redirect_to("/enveloppes/{$enveloppe->id}/edit");
        }

        try {
            $enveloppe->update([
                "nom" => $data["nom"],
                "budget_prevu" => (float) $data["budget_prevu"],
            ]);
        } catch (QueryException $exception) {
            if (!$this->estDoublonNom($exception)) {
                throw $exception;
            }

            FlashService::withInput($data, ["nom" => "Une enveloppe portant ce nom existe déjà dans votre foyer."]);
            redirect_to("/enveloppes/{$enveloppe->id}/edit");
        }

        FlashService::add("success", "L'enveloppe a été mise à jour.");
        redirect_to("/enveloppes");
    }

    public function destroy(string $id): void
    {
        $enveloppe = $this->enveloppeDuFoyer($id);
        if (Capsule::table("transactions")->where("enveloppe_id", $enveloppe->id)->exists()) {
            FlashService::add("error", "Cette enveloppe ne peut pas être supprimée car elle contient des transactions.");
            redirect_to("/enveloppes");
        }

        $enveloppe->delete();
        FlashService::add("success", "L'enveloppe a été supprimée.");
        redirect_to("/enveloppes");
    }

    private function enveloppeDuFoyer(string $id): Enveloppe
    {
        if (filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1) {
            throw new ModelNotFoundException();
        }

        return Enveloppe::query()
            ->where("foyer_id", self::foyerId())
            ->findOrFail((int) $id);
    }

    /** @param array<string,string> $filtres */
    private function pagination(int $page, int $lastPage, string $route, array $filtres): array
    {
        $debut = max(1, $page - 2);
        $fin = min($lastPage, $page + 2);
        $pages = range($debut, $fin);
        $urls = [];
        foreach ($pages as $n) {
            $query = $filtres;
            $query["page"] = (string) $n;
            $urls[$n] = $route . "?" . http_build_query($query);
        }
        $base = function (int $p) use ($route, $filtres): string {
            $query = $filtres;
            $query["page"] = (string) $p;
            return $route . "?" . http_build_query($query);
        };
        return [
            "currentPage" => $page,
            "lastPage" => $lastPage,
            "pages" => $pages,
            "previousUrl" => $page > 1 ? $base($page - 1) : null,
            "nextUrl" => $page < $lastPage ? $base($page + 1) : null,
            "pageUrls" => $urls,
        ];
    }

    private static function foyerId(): int
    {
        $foyerId = AuthService::user()["foyer_id"] ?? null;
        if (!is_numeric($foyerId) || (int) $foyerId < 1) {
            throw new ModelNotFoundException();
        }

        return (int) $foyerId;
    }

    /** @return array<string, string> */
    private function input(): array
    {
        $nom = $_POST["nom"] ?? "";
        $budget = $_POST["budget_prevu"] ?? "";

        return [
            "nom" => is_string($nom) ? trim($nom) : "",
            "budget_prevu" => is_string($budget) ? trim($budget) : "",
        ];
    }

    /** @param array<string, string> $data
     *  @return array<string, string>
     */
    private function validate(array $data, int $foyerId, ?int $enveloppeId = null): array
    {
        $validationData = $data + [
            "foyer_id" => $foyerId,
            "enveloppe_id" => $enveloppeId,
        ];

        return ValidationService::validate($validationData, [
            "nom" => "required|max:100|unique_scope:enveloppes,nom,foyer_id,enveloppe_id",
            "budget_prevu" => "required|numeric|min_value:0",
        ]);
    }

    private function estDoublonNom(QueryException $exception): bool
    {
        return str_contains(
            $exception->getMessage(),
            "UNIQUE constraint failed: enveloppes.foyer_id, enveloppes.nom",
        );
    }
}
