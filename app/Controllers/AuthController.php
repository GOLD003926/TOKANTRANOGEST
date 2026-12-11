<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\User;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Services\EmailVerificationService;
use App\Services\FlashService;
use App\Services\PasswordResetService;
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
            $utilisateur = User::query()->where("email", $data["email"])->first();
            AuditService::echecConnexion(
                $data["email"],
                $utilisateur,
                $result === AuthService::INACTIVE ? "Compte désactivé" : null,
            );
            FlashService::withInput($data, []);
            FlashService::add("error", $result === AuthService::INACTIVE ? "Ce compte est désactivé." : "Email ou mot de passe incorrect.");
            redirect_to("/login");
        }

        redirect_to($this->intendedUrl());
    }

    public function showForgotPassword(): void
    {
        view("auth/forgot-password", ["title" => "Mot de passe oublié"], "auth");
    }

    public function requestPasswordReset(): void
    {
        $email = mb_strtolower(trim((string) ($_POST["email"] ?? "")));
        $errors = ValidationService::validate(["email" => $email], ["email" => "required|email"]);

        if ($errors) {
            FlashService::withInput(["email" => $email], $errors);
            redirect_to("/mot-de-passe-oublie");
        }

        PasswordResetService::envoyerLien($email);
        FlashService::add(
            "success",
            "Si un compte correspond à cette adresse, un lien de réinitialisation va être envoyé.",
        );
        redirect_to("/mot-de-passe-oublie");
    }

    public function showResetPassword(): void
    {
        $token = $_SESSION["_password_reset_token"] ?? "";
        unset($_SESSION["_password_reset_token"]);

        if (!is_string($token)) {
            $token = "";
        }
        if ($token !== "" && !PasswordResetService::jetonValide($token)) {
            FlashService::add("error", "Ce lien est invalide ou a expiré. Demandez-en un nouveau.");
            redirect_to("/mot-de-passe-oublie");
        }

        view("auth/reset-password", ["title" => "Nouveau mot de passe", "token" => $token], "auth");
    }

    public function resetPassword(): void
    {
        $token = $_POST["token"] ?? "";
        $data = [
            "password" => $_POST["password"] ?? "",
            "password_confirmation" => $_POST["password_confirmation"] ?? "",
        ];
        $errors = ValidationService::validate($data, [
            "password" => "required|min:8",
            "password_confirmation" => "required|same:password",
        ]);

        if ($errors) {
            FlashService::withInput([], $errors);
            if (is_string($token)) {
                $_SESSION["_password_reset_token"] = $token;
            }
            redirect_to("/reinitialiser-mot-de-passe");
        }

        if (!is_string($token) || !PasswordResetService::reinitialiser($token, $data["password"])) {
            FlashService::add("error", "Ce lien est invalide ou a expiré. Demandez-en un nouveau.");
            redirect_to("/mot-de-passe-oublie");
        }

        FlashService::add("success", "Votre mot de passe a été modifié. Vous pouvez vous connecter.");
        redirect_to("/login");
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

        if (!EmailVerificationService::adresseDisponible($data["email"])) {
            FlashService::withInput($data, ["email" => "Cette adresse e-mail est déjà utilisée."]);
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
        EmailVerificationService::envoyerLien($user, $user->email);
        FlashService::add(
            "success",
            "Compte créé. Vérifiez votre adresse e-mail pour activer votre foyer.",
        );

        redirect_to("/verifier-email");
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
