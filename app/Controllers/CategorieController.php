<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Categorie;
use App\Services\AuthService;
use App\Services\FlashService;
use App\Services\ValidationService;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final class CategorieController
{
    private const PAGE_SIZE = 10;

    public function index(): void
    {
        $type = $_GET["type"] ?? "";
        $recherche = trim((string) ($_GET["recherche"] ?? ""));
        $erreurFiltre = null;
        if (!is_string($type)) {
            $type = "";
            $erreurFiltre = "Le filtre de type est invalide.";
        } else {
            $erreurFiltre = ValidationService::validate(
                ["type" => $type],
                ["type" => "in:entree,sortie"],
            )["type"] ?? null;
        }

        $page = max(1, (int) ($_GET["page"] ?? 1));
        $query = Categorie::query()
            ->where(static function ($query): void {
                $query->whereNull("foyer_id")
                    ->orWhere("foyer_id", self::foyerId());
            })
            ->when($erreurFiltre === null && $type !== "", static function ($query) use ($type): void {
                $query->where("type", $type);
            })
            ->when($recherche !== "", static function ($query) use ($recherche): void {
                $query->where("nom", "like", "%" . $recherche . "%");
            });

        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min($page, $lastPage);
        $categories = $query->orderBy("type")->orderBy("nom")
            ->offset(($page - 1) * self::PAGE_SIZE)->limit(self::PAGE_SIZE)->get();

        $filtres = ["type" => $erreurFiltre === null ? $type : "", "recherche" => $recherche];
        view("categories/index", [
            "title" => "Catégories",
            "categories" => $categories,
            "type" => $erreurFiltre === null ? $type : "",
            "recherche" => $recherche,
            "erreurFiltre" => $erreurFiltre,
            "types" => ["entree" => "Entrée", "sortie" => "Sortie"],
            "pagination" => $this->pagination($page, $lastPage, "/categories", array_filter($filtres, static fn(string $v): bool => $v !== "")),
        ]);
    }

    public function create(): void
    {
        view("categories/form", [
            "title" => "Ajouter une catégorie",
            "categorie" => null,
            "action" => "/categories",
            "edition" => false,
            "types" => ["entree" => "Entrée", "sortie" => "Sortie"],
        ]);
    }

    public function store(): void
    {
        $data = $this->input();
        $errors = $this->validate($data);
        if ($errors !== []) {
            FlashService::withInput($data, $errors);
            redirect_to("/categories/create");
        }

        Categorie::query()->create([
            "foyer_id" => self::foyerId(),
            "nom" => $data["nom"],
            "type" => $data["type"],
        ]);

        FlashService::add("success", "La catégorie a été créée.");
        redirect_to("/categories");
    }

    public function edit(string $id): void
    {
        $categorie = $this->categorieDuFoyer($id);
        view("categories/form", [
            "title" => "Modifier une catégorie",
            "categorie" => $categorie,
            "action" => "/categories/{$categorie->id}",
            "edition" => true,
            "types" => ["entree" => "Entrée", "sortie" => "Sortie"],
        ]);
    }

    public function update(string $id): void
    {
        $categorie = $this->categorieDuFoyer($id);
        $data = $this->input();
        $errors = $this->validate($data);
        if ($errors !== []) {
            FlashService::withInput($data, $errors);
            redirect_to("/categories/{$categorie->id}/edit");
        }

        $categorie->update([
            "nom" => $data["nom"],
            "type" => $data["type"],
        ]);

        FlashService::add("success", "La catégorie a été mise à jour.");
        redirect_to("/categories");
    }

    public function destroy(string $id): void
    {
        $categorie = $this->categorieDuFoyer($id);
        $categorie->delete();

        FlashService::add("success", "La catégorie a été supprimée.");
        redirect_to("/categories");
    }

    private function categorieDuFoyer(string $id): Categorie
    {
        if (filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1) {
            throw new ModelNotFoundException();
        }

        return Categorie::query()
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
        return ["currentPage"=>$page,"lastPage"=>$lastPage,"pages"=>$pages,"previousUrl"=>$page>1?$base($page-1):null,"nextUrl"=>$page<$lastPage?$base($page+1):null,"pageUrls"=>$urls];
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
        $type = $_POST["type"] ?? "";

        return [
            "nom" => is_string($nom) ? trim($nom) : "",
            "type" => is_string($type) ? trim($type) : "",
        ];
    }

    /** @param array<string, string> $data
     *  @return array<string, string>
     */
    private function validate(array $data): array
    {
        return ValidationService::validate($data, [
            "nom" => "required|max:100",
            "type" => "required|in:entree,sortie",
        ]);
    }
}
