<?php

namespace App\Modules\Keuangan\Compat;

class LegacyDb
{
    private static ?\PDO $pdo = null;

    public static function pdo(): \PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=utf8mb4',
                config('keuangan.db.host', '127.0.0.1'),
                config('keuangan.db.name', 'simaku'),
            );

            self::$pdo = new \PDO(
                $dsn,
                (string) config('keuangan.db.user', 'root'),
                (string) config('keuangan.db.pass', ''),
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
