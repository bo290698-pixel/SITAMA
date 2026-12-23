<?php

/**
 * Konfigurasi modul SDM (termasuk koneksi database legacy).
 * Dibaca melalui config('sdm.*') agar aman saat php artisan config:cache (PRD §7.4).
 */
return [
    'db' => [
        'host' => env('SDM_DB_HOST', '127.0.0.1'),
        'name' => env('SDM_DB_NAME', 'sdm_stitmadani'),
        'user' => env('SDM_DB_USER', 'sdmapp'),
        'pass' => env('SDM_DB_PASS', ''),
    ],
];
