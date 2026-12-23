<?php

namespace App\Modules\Sdm\Compat;

/**
 * Koneksi PDO ke database legacy SDM (sdm_stitmadani).
 * Dibaca dari config('sdm.db.*') agar tetap bekerja saat config:cache aktif.
 */
class LegacyDb
{
    private static ?\PDO $pdo = null;

    public static function pdo(): \PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=utf8mb4',
                config('sdm.db.host', '127.0.0.1'),
                config('sdm.db.name', 'sdm_stitmadani'),
            );

            self::$pdo = new \PDO(
                $dsn,
                (string) config('sdm.db.user', 'sdmapp'),
                (string) config('sdm.db.pass', ''),
                [
                    \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                    \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                    \PDO::ATTR_EMULATE_PREPARES => false,
                ],
            );
        }

        return self::$pdo;
    }
}
