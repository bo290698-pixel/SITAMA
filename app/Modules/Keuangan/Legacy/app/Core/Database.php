<?php

namespace Core;

use PDO;
use PDOException;
use Config\Database as DBConfig;

class Database
{
    private static $instance = null;
    private $dbh;
    private $stmt;

    private function __construct() {
        if (class_exists(\App\Modules\Keuangan\Compat\LegacyDb::class)) {
            $this->dbh = \App\Modules\Keuangan\Compat\LegacyDb::pdo();
            return;
        }

        $dsn = 'mysql:host=' . DBConfig::$host . ';dbname=' . DBConfig::$db_name . ';charset=utf8mb4';
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        try {
            $this->dbh = new PDO($dsn, DBConfig::$username, DBConfig::$password, $options);
        } catch(PDOException $e) {
            error_log('Database Connection Failed: ' . $e->getMessage());
            http_response_code(500);
            die('Terjadi gangguan koneksi pada server. Silakan coba beberapa saat lagi.');
        }
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function query($query)
    {
        $this->stmt = $this->dbh->prepare($query);
    }

    public function bind($param, $value, $type = null)
    {
        if (is_null($type)) {
            switch (true) {
                case is_int($value): $type = PDO::PARAM_INT; break;
                case is_bool($value): $type = PDO::PARAM_BOOL; break;
                case is_null($value): $type = PDO::PARAM_NULL; break;
                default: $type = PDO::PARAM_STR;
            }
        }
        $this->stmt->bindValue($param, $value, $type);
    }

    public function execute() { return $this->stmt->execute(); }
    public function resultSet() { $this->execute(); return $this->stmt->fetchAll(PDO::FETCH_ASSOC); }
    public function single() { $this->execute(); return $this->stmt->fetch(PDO::FETCH_ASSOC); }
    public function rowCount() { return $this->stmt->rowCount(); }
    public function lastInsertId() { return $this->dbh->lastInsertId(); }
}
