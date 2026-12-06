<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Foyer;
use App\Services\AuthService;
use App\Services\FlashService;
use App\Services\MembreService;
use App\Services\ValidationService;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final class FoyerController
{
    public function index(): void
    {
        $foyer = $this->foyerCourant();

        view("foyer/index", [
            "title" => "Mon foyer",
            "foyer" => $foyer,
            "composition" => MembreService::composition($foyer),
            "complet" => MembreService::estComplet($foyer),
        ]);
    }


    public function edit(): void
    {
        view("foyer/form", [
            "title" => "Modifier le foyer",
            "foyer" => $this->foyerCourant(),
        ]);
    }

    public function update(): void
    {
        $foyer = $this->foyerCourant();
        $data = $this->input(["nom", "devise", "nb_adultes", "nb_enfants"]);

        $errors = ValidationService::validate($data, [
            "nom" => "required|max:100",
            "devise" => "required|in:Ar,EUR,USD",
            "nb_adultes" => "required|integer|between:1,10",
            "nb_enfants" => "required|integer|between:0,15",
        ]);

        if ($errors !== []) {
            FlashService::withInput($data, $errors);
            redirect_to("/foyer/edit");
        }

        $composition = MembreService::composition($foyer);
        $nbAdultes = (int) $data["nb_adultes"];
        $nbEnfants = (int) $data["nb_enfants"];

        if ($nbAdultes < $composition["adultes"]) {
            $errors["nb_adultes"] = "Le nombre d'adultes ne peut pas être inférieur aux membres adultes actuels.";
        }
        if ($nbEnfants < $composition["enfants"]) {
            $errors["nb_enfants"] = "Le nombre d'enfants ne peut pas être inférieur aux membres enfants actuels.";
        }
        if ($nbAdultes + $nbEnfants < $composition["total"]) {
            $errors["nb_adultes"] = "La capacité totale ne peut pas être inférieure au nombre de membres actuels.";
        }

        if ($errors !== []) {
            FlashService::withInput($data, $errors);
            redirect_to("/foyer/edit");
        }

        $foyer->update([
            "nom" => trim($data["nom"]),
            "devise" => $data["devise"],
            "nb_adultes" => $nbAdultes,
            "nb_enfants" => $nbEnfants,
        ]);

        FlashService::add("success", "Les informations du foyer ont été mises à jour.");
        redirect_to("/foyer");
    }

    public function setup(): void
    {
        $foyer = $this->foyerCourant();
        $composition = MembreService::composition($foyer);

        if (MembreService::estComplet($foyer)) {
            redirect_to("/dashboard");
        }

        $roles = MembreService::rolesDisponibles($foyer);
        if ($composition["adultes_restants"] > 0) {
            $roles = ["coparent"];
        } else {
            $roles = array_values(array_intersect($roles, ["ado", "enfant"]));
        }

        view("foyer/setup", [
            "title" => "Configurer les membres du foyer",
            "foyer" => $foyer,
            "composition" => $composition,
            "roles" => $roles,
            "roleLabels" => MembreService::libellesRoles(),
        ]);
    }

    private function foyerCourant(): Foyer
    {
        $foyerId = AuthService::user()["foyer_id"] ?? null;

        if (!is_numeric($foyerId) || (int) $foyerId < 1) {
            throw new ModelNotFoundException();
        }

        return Foyer::query()->findOrFail((int) $foyerId);
    }

    /** @param array<int, string> $fields
     *  @return array<string, string>
     */
    private function input(array $fields): array
    {
        $data = [];
        foreach ($fields as $field) {
            $value = $_POST[$field] ?? "";
            $data[$field] = is_string($value) ? trim($value) : "";
        }

        return $data;
    }
}
