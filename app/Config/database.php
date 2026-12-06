<?php

return [
    "driver" => "sqlite",
    "database" => dirname(__DIR__, 2) . "/database/database.sqlite",
    "prefix" => "",
    "foreign_key_constraints" => true, // active PRAGMA foreign_keys à chaque connexion
];
