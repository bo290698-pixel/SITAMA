<?php

namespace Models;

use Core\Database;

class SettingModel
{
    private $db;

    private $defaults = [
        'kabag_show_btn_pengajuan' => '1',
        'kabag_show_btn_lpj'       => '1'
    ];

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->ensureTable();
    }

    private function ensureTable()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS keu_settings (
            setting_key VARCHAR(100) NOT NULL PRIMARY KEY,
            setting_value VARCHAR(255) NOT NULL DEFAULT '1',
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->db->execute();
    }

    public function getAll()
    {
        $result = $this->defaults;
        $this->db->query("SELECT setting_key, setting_value FROM keu_settings");
        $rows = $this->db->resultSet();
        if (!empty($rows)) {
            foreach ($rows as $r) {
                $result[$r['setting_key']] = $r['setting_value'];
            }
        }
        return $result;
    }

    public function set($key, $value)
    {
        $this->db->query("INSERT INTO keu_settings (setting_key, setting_value)
                          VALUES (:k, :v)
                          ON DUPLICATE KEY UPDATE setting_value = :v2");
        $this->db->bind(':k', $key);
        $this->db->bind(':v', (string)$value);
        $this->db->bind(':v2', (string)$value);
        return $this->db->execute();
    }

    public function setMany($data)
    {
        foreach ($data as $k => $v) {
            $this->set($k, $v);
        }
        return true;
    }
}
