<?php

declare(strict_types=1);

use Illuminate\Database\Capsule\Manager as Capsule;

define("BASE_PATH", dirname(__DIR__));

require BASE_PATH . "/vendor/autoload.php";

// ------------------------------------------------------------
// Configuration
// ------------------------------------------------------------
$config = require BASE_PATH . "/app/Config/app.php";
$dbConfig = require BASE_PATH . "/app/Config/database.php";

Flight::set("config", $config);
Flight::set("flight.debug", (bool) $config["debug"]);
Flight::set("flight.handle_errors", true);

date_default_timezone_set($config["timezone"]);
error_reporting(E_ALL);
ini_set("display_errors", $config["debug"] ? "1" : "0");

// ------------------------------------------------------------
// Base de données (Illuminate Database / Eloquent)
// ------------------------------------------------------------
$capsule = new Capsule();
$capsule->addConnection($dbConfig);
$capsule->setAsGlobal();
$capsule->bootEloquent();

// ------------------------------------------------------------
// Session (uniquement en contexte web)
// ------------------------------------------------------------
if (PHP_SAPI !== "cli") {
    $lifetime = (int) $config["session"]["lifetime"];

    ini_set("session.use_strict_mode", "1");
    ini_set("session.use_only_cookies", "1");
    ini_set("session.gc_maxlifetime", (string) $lifetime);

    session_name($config["session"]["name"]);
    session_set_cookie_params([
        "lifetime" => 0,
        "path" => "/",
        "secure" => !empty($_SERVER["HTTPS"]),
        "httponly" => true,
        "samesite" => "Lax",
    ]);
    session_start();

    // Expiration par inactivité
    if (isset($_SESSION["last_activity"]) && time() - $_SESSION["last_activity"] > $lifetime) {
        session_unset();
        session_destroy();
        session_start();
    }
    $_SESSION["last_activity"] = time();
}

// ------------------------------------------------------------
// Flight
// ------------------------------------------------------------
Flight::set("flight.views.path", BASE_PATH . "/app/Views");
Flight::map("notFound", [\App\Controllers\ErrorController::class, "notFound"]);
Flight::map("error", [\App\Controllers\ErrorController::class, "handle"]);

// ------------------------------------------------------------
// Routes
// ------------------------------------------------------------
require BASE_PATH . "/app/Config/routes.php";
