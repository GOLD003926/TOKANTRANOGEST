<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Foyer;
use App\Services\AuthService;

class DashboardController
{
    public function index(): void
    {
        $user = AuthService::user();

        $template = match ($user["role"]) {
            "admin" => "dashboard/admin",
            "parent_principal", "coparent" => "dashboard/parent",
            default => "dashboard/enfant",
        };

        $foyer = $user["foyer_id"] ? Foyer::find($user["foyer_id"]) : null;

        view($template, ["title" => "Tableau de bord", "foyer" => $foyer]);
    }
}
