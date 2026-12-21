<?php

namespace App\Modules\Sdm\Compat;

/**
 * Koneksi PDO ke database legacy SDM (sdm_stitmadani).
 * Dibaca dari .env aplikasi (kredensial tidak di-hardcode).
 */
class LegacyDb
{
    private static ?\PDO $pdo = null;

    public static function pdo(): \PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=utf8mb4',
                env('SDM_DB_HOST', '127.0.0.1'),
                env('SDM_DB_NAME', 'sdm_stitmadani'),
            );

            self::$pdo = new \PDO($dsn, env('SDM_DB_USER', 'sdmapp'), env('SDM_DB_PASS', ''), [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                \PDO::ATTR_EMULATE_PREPARES => true,
            ]);
        }

        return self::$pdo;
    }
}
