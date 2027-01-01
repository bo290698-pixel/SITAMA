<?php

return [
    'db' => [
        'host' => env('KEU_DB_HOST', env('DB_HOST', '127.0.0.1')),
        'name' => env('KEU_DB_NAME', env('DB_DATABASE', 'sitama')),
        'user' => env('KEU_DB_USER', env('DB_USERNAME', 'root')),
        'pass' => env('KEU_DB_PASS', env('DB_PASSWORD', '')),
    ],
];
