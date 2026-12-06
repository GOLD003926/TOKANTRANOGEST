<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Enveloppe;
use App\Services\AuthService;
use App\Services\FlashService;
use App\Services\ValidationService;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;

final class EnveloppeController
{
    public function index(): void
    {
        $enveloppes = Capsule::table("v_solde_enveloppes")
            ->where("foyer_id", self::foyerId())
            ->orderBy("nom")
            ->get();

        view("enveloppes/index", [
            "title" => "Enveloppes",
            "enveloppes" => $enveloppes,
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
