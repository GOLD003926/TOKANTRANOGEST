<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Foyer;
use App\Services\AuthService;
use App\Services\FlashService;
use App\Services\MembreService;
use App\Services\ValidationService;

class AuthController
{
    public function showLogin(): void
    {
        view("auth/login", ["title" => "Connexion"], "auth");
    }

    public function login(): void
    {
        $data = $_POST;
        $data["email"] = mb_strtolower(trim((string) ($data["email"] ?? "")));

        $errors = ValidationService::validate($data, [
            "email" => "required|email",
            "password" => "required",
        ]);

        if ($errors) {
            FlashService::withInput($data, $errors);
            redirect_to("/login");
        }

        $result = AuthService::attempt($data["email"], $data["password"]);

        if ($result !== AuthService::OK) {
            FlashService::withInput($data, []);
            FlashService::add("error", $result === AuthService::INACTIVE ? "Ce compte est désactivé." : "Email ou mot de passe incorrect.");
            redirect_to("/login");
        }

        redirect_to($this->intendedUrl());
    }

    public function showRegister(): void
    {
        view("auth/register", ["title" => "Créer un foyer"], "auth");
    }

    public function register(): void
    {
        $data = $_POST;
        $data["email"] = mb_strtolower(trim((string) ($data["email"] ?? "")));

        $errors = ValidationService::validate($data, [
            "nom" => "required|max:100",
            "email" => "required|email|max:150|unique:users,email",
            "password" => "required|min:8",
            "password_confirmation" => "required|same:password",
            "foyer_nom" => "required|max:100",
            "devise" => "required|in:Ar,EUR,USD",
            "nb_adultes" => "required|integer|between:1,10",
            "nb_enfants" => "required|integer|between:0,15",
        ]);

        if ($errors) {
            FlashService::withInput($data, $errors);
            redirect_to("/register");
        }

        $user = AuthService::register([
            "nom" => trim($data["nom"]),
            "email" => $data["email"],
            "password" => $data["password"],
            "foyer_nom" => trim($data["foyer_nom"]),
            "devise" => $data["devise"],
            "nb_adultes" => (int) $data["nb_adultes"],
            "nb_enfants" => (int) $data["nb_enfants"],
        ]);

        AuthService::login($user);
        FlashService::add("success", "Compte créé. Bienvenue sur Tokantranogest.");

        $foyerId = (int) (AuthService::user()["foyer_id"] ?? 0);
        $foyer = Foyer::findOrFail($foyerId);
        if (!MembreService::estComplet($foyer)) {
            redirect_to("/foyer/setup");
        }

        redirect_to("/dashboard");
    }

    public function logout(): void
    {
        AuthService::logout();
        FlashService::add("success", "Vous avez été déconnecté.");
        redirect_to("/login");
    }

    /** Page demandée avant la connexion, limitée aux chemins internes du site. */
    private function intendedUrl(): string
    {
        $url = $_SESSION["intended"] ?? "/dashboard";
        unset($_SESSION["intended"]);

        if (!is_string($url) || !str_starts_with($url, "/") || str_starts_with($url, "//")) {
            return "/dashboard";
        }

        return $url;
    }
}
