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

    // Compte créé par migrate.php (mot de passe surchargeable par ADMIN_PASSWORD)
    'admin' => [
        'nom'      => 'Administrateur',
        'email'    => 'admin@tokantranogest.local',
        'password' => getenv('ADMIN_PASSWORD') ?: 'admin123',
    ],
];
