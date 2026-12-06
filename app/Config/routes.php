<?php

use Illuminate\Database\Capsule\Manager as Capsule;

// Route de vérification, à remplacer par les vraies routes
Flight::route("GET /", function () {
    Flight::json([
        "app" => Flight::get("config")["name"],
        "roles" => Capsule::table("roles")->pluck("code")->all(),
    ]);
});
