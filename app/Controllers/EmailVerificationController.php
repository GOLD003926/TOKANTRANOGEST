<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Foyer;
use App\Models\User;
use App\Services\AuthService;
use App\Services\EmailVerificationService;
use App\Services\FlashService;
use App\Services\MembreService;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final class EmailVerificationController
{
    /** Page ouverte par le lien reçu : le jeton est lu dans le fragment puis posté. */
    public function show(): void
    {
        view("auth/verify-email", [
            "title" => "Vérification de l'adresse",
            "token" => "",
            "connecte" => AuthService::check(),
        ], "auth");
    }

    public function confirmer(): void
    {
        $token = $_POST["token"] ?? "";
        $user = is_string($token) ? EmailVerificationService::verifier($token) : null;

        if ($user === null) {
            FlashService::add(
                "error",
                "Ce lien de vérification est invalide ou a expiré. Demandez-en un nouveau.",
            );
            redirect_to(AuthService::check() ? "/verifier-email" : "/login");
        }

        if (AuthService::check() && AuthService::id() === (int) $user->id) {
            AuthService::refresh();
            FlashService::add("success", "Votre adresse e-mail est maintenant vérifiée.");

            $session = AuthService::user();
            if (($session["role"] ?? "") === "parent_principal") {
                $foyer = Foyer::query()->find((int) ($session["foyer_id"] ?? 0));
                if ($foyer !== null && !MembreService::estComplet($foyer)) {
                    redirect_to("/foyer/setup");
                }
            }

            redirect_to("/dashboard");
        }

        // Lien ouvert depuis un autre navigateur : la session courante n'est pas
        // celle du compte confirmé, elle est donc fermée sans révéler laquelle.
        if (AuthService::check()) {
            AuthService::logout();
        }

        FlashService::add("success", "Votre adresse e-mail est vérifiée. Vous pouvez vous connecter.");
        redirect_to("/login");
    }

    /** Page d'attente : rappelle l'adresse à confirmer et permet de renvoyer le lien. */
    public function attente(): void
    {
        $user = $this->utilisateur();

        if ($user->email_verified_at !== null && (string) $user->pending_email === "") {
            redirect_to("/dashboard");
        }

        view("auth/verify-email-pending", [
            "title" => "Vérifier mon adresse",
            "profil" => $user,
        ]);
    }

    public function renvoyer(): void
    {
        $user = $this->utilisateur();
        $adresse = (string) ($user->pending_email ?: $user->email);

        if (EmailVerificationService::envoyerLien($user, $adresse)) {
            FlashService::add(
                "success",
                "Un nouveau lien de vérification a été envoyé à " . $adresse . ".",
            );
        } else {
            FlashService::add(
                "warning",
                "Trop de demandes en peu de temps. Patientez une heure avant de renvoyer un lien.",
            );
        }

        redirect_to("/verifier-email");
    }

    private function utilisateur(): User
    {
        $id = AuthService::id();
        if (!is_int($id) || $id < 1) {
            throw new ModelNotFoundException();
        }

        return User::query()->findOrFail($id);
    }
}
