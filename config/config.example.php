<?php

return [
    'database' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'adr_cards',
        'user' => 'db_user',
        'password' => 'db_password',
        'charset' => 'utf8mb4',
    ],

    // Optionaler API-Key-Schutz für den Header "X-Api-Key".
    // Für den MVP deaktiviert lassen: null oder leerer String.
    'api_key' => null,
];
