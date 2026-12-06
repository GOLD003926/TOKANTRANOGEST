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
    public function index(): void
    {
        $type = $_GET["type"] ?? "";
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

        $categories = Categorie::query()
            ->where(static function ($query): void {
                $query->whereNull("foyer_id")
                    ->orWhere("foyer_id", self::foyerId());
            })
            ->when($erreurFiltre === null && $type !== "", static function ($query) use ($type): void {
                $query->where("type", $type);
            })
            ->orderBy("type")
            ->orderBy("nom")
            ->get();

        view("categories/index", [
            "title" => "Catégories",
            "categories" => $categories,
            "type" => $erreurFiltre === null ? $type : "",
            "erreurFiltre" => $erreurFiltre,
            "types" => ["entree" => "Entrée", "sortie" => "Sortie"],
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
