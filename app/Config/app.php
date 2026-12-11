<?php

return [
    'name'     => 'Tokantranogest',
    'base_url' => rtrim((string) (getenv('APP_URL') ?: 'http://localhost:8000'), '/'),
    'debug'    => false,
    'timezone' => 'Indian/Antananarivo',

    'session' => [
        'name'     => 'tokantranogest_session',
        'lifetime' => 1800, // expiration après 30 minutes d'inactivité
    ],

    // Compte créé par migrate.php (à changer après la première connexion)
    'admin' => [
        'nom'      => 'Administrateur',
        'email'    => 'admin@tokantranogest.local',
        'password' => 'admin123',
    ],
];
