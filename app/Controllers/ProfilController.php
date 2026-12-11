<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\User;
use App\Services\AuthService;
use App\Services\EmailVerificationService;
use App\Services\FlashService;
use App\Services\LangService;
use App\Services\PreferenceService;
use App\Services\ValidationService;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final class ProfilController
{
    public function show(): void
    {
        $user = $this->user();

        view("profil/index", [
            "title" => "Mon profil",
            "profil" => $user,
        ]);
    }

    public function edit(): void
    {
        $user = $this->user();

        view("profil/form", [
            "title" => "Modifier mon profil",
            "profil" => $user,
        ]);
    }

    public function update(): void
    {
        $user = $this->user();
        $data = $this->input(["nom", "email"]);
        $data["email"] = mb_strtolower(trim($data["email"]));

        $errors = ValidationService::validate($data, [
            "nom" => "required|max:100",
            "email" => "required|email|max:150|unique:users,email," . $user->id,
        ]);

        if ($errors === [] && !EmailVerificationService::adresseDisponible($data["email"], (int) $user->id)) {
            $errors["email"] = "Cette adresse e-mail est déjà utilisée ou en attente de vérification.";
        }

        if ($errors !== []) {
            FlashService::withInput($data, $errors);
            redirect_to("/profil/edit");
        }

        $user->nom = trim($data["nom"]);
        $emailChange = mb_strtolower((string) $user->email) !== $data["email"];

        if (!$emailChange) {
            $user->save();
            AuthService::refresh();
            FlashService::add("success", "Votre profil a été mis à jour.");
            redirect_to("/profil");
        }

        // L'adresse actuelle reste active jusqu'à la confirmation de la nouvelle.
        $user->pending_email = $data["email"];
        $user->save();

        EmailVerificationService::envoyerLien($user, $data["email"]);
        AuthService::refresh();
        FlashService::add(
            "info",
            "Un lien de vérification a été envoyé à " . $data["email"]
            . ". L'adresse actuelle reste utilisée jusqu'à la confirmation.",
        );
        redirect_to("/profil");
    }

    public function editPassword(): void
    {
        view("profil/password", [
            "title" => "Changer mon mot de passe",
        ]);
    }

    public function updatePassword(): void
    {
        $user = $this->user();
        $data = $this->input(["current_password", "password", "password_confirmation"]);

        $errors = ValidationService::validate($data, [
            "current_password" => "required",
            "password" => "required|min:8",
            "password_confirmation" => "required|same:password",
        ]);

        if ($errors === [] && !password_verify($data["current_password"], $user->password)) {
            $errors["current_password"] = "L'ancien mot de passe est incorrect.";
        }

        if ($errors !== []) {
            FlashService::withInput([], $errors);
            redirect_to("/profil/mot-de-passe");
        }

        $user->password = password_hash($data["password"], PASSWORD_DEFAULT);
        $user->save();

        AuthService::refresh();
        FlashService::add("success", "Votre mot de passe a été modifié.");
        redirect_to("/profil");
    }

    public function preferences(): void
    {
        $user = $this->user();
        $preference = PreferenceService::pourUtilisateur((int) $user->id);

        view("profil/preferences", [
            "title" => "Mes préférences",
            "preference" => $preference,
        ]);
    }

    public function updatePreferences(): void
    {
        $user = $this->user();
        $langue = $_POST["langue"] ?? "";
        $notifications = isset($_POST["notifications"]) && $_POST["notifications"] === "1";

        if (!is_string($langue) || !in_array($langue, ["fr", "en"], true)) {
            FlashService::withInput(["langue" => is_string($langue) ? $langue : ""], [
                "langue" => "Choisissez une langue valide.",
            ]);
            redirect_to("/profil/preferences");
        }

        PreferenceService::enregistrer((int) $user->id, $langue, $notifications);
        LangService::reset();
        AuthService::refresh();

        FlashService::add("success", t("preferences.saved"));
        redirect_to("/profil/preferences");
    }

    private function user(): User
    {
        $id = AuthService::id();
        if (!is_int($id) || $id < 1) {
            throw new ModelNotFoundException();
        }

        return User::query()->findOrFail($id);
    }

    /**
     * @param array<int, string> $fields
     * @return array<string, string>
     */
    private function input(array $fields): array
    {
        $data = [];
        foreach ($fields as $field) {
            $value = $_POST[$field] ?? "";
            $data[$field] = is_string($value) ? $value : "";
            if (!str_starts_with($field, "password") && !str_starts_with($field, "current_")) {
                $data[$field] = trim($data[$field]);
            }
        }

        return $data;
    }
}
