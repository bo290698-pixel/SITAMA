<?php

namespace Config;
use Core\Env;

class Database
{
    public static $host;
    public static $db_name;
    public static $username;
    public static $password;

    public static function init()
    {
        self::$host = Env::get('DB_HOST', 'localhost');
        self::$db_name = Env::get('DB_NAME', 'sistem_simaku_stitma');
        self::$username = Env::get('DB_USER', 'root');
        self::$password = Env::get('DB_PASS', '');
    }
}

// Auto-initialize
Database::init();
