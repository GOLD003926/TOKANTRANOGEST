<?php

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GuestMiddleware;
use App\Services\AuthService;

Flight::route("GET /", function () {
    redirect_to(AuthService::check() ? "/dashboard" : "/login");
});

// Pages réservées aux visiteurs non connectés
Flight::group(
    "",
    function () {
        Flight::route("GET /login", [AuthController::class, "showLogin"]);
        Flight::route("POST /login", [AuthController::class, "login"]);
        Flight::route("GET /register", [AuthController::class, "showRegister"]);
        Flight::route("POST /register", [AuthController::class, "register"]);
    },
    [new GuestMiddleware(), new CsrfMiddleware()],
);

// Pages réservées aux utilisateurs connectés
Flight::group(
    "",
    function () {
        Flight::route("POST /logout", [AuthController::class, "logout"]);
        Flight::route("GET /dashboard", [DashboardController::class, "index"]);
    },
    [new AuthMiddleware(), new CsrfMiddleware()],
);
