<?php

namespace Models;

use Core\Database;

class UserModel
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function findByEmail($email)
    {
        $this->db->query("SELECT u.*, uk.nama as unit_nama, uk.kode as unit_kode 
                          FROM users u 
                          LEFT JOIN unit_kerja uk ON u.unit_kerja_id = uk.id 
                          WHERE u.email = :email AND u.is_active = 1");
        $this->db->bind(':email', $email);
        return $this->db->single();
    }

    public function findById($id)
    {
        $this->db->query("SELECT u.*, uk.nama as unit_nama, uk.kode as unit_kode 
                          FROM users u 
                          LEFT JOIN unit_kerja uk ON u.unit_kerja_id = uk.id 
                          WHERE u.id = :id");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    public function getById($id)
    {
        return $this->findById($id);
    }

    public function getAll()
    {
        $this->db->query("SELECT u.*, uk.nama as unit_nama, uk.kode as unit_kode 
                          FROM users u 
                          LEFT JOIN unit_kerja uk ON u.unit_kerja_id = uk.id 
                          ORDER BY u.id ASC");
        return $this->db->resultSet();
    }

    public function create($data)
    {
        $this->db->query("INSERT INTO users (nama_lengkap, email, password, role, unit_kerja_id, jabatan, is_active) 
                          VALUES (:nama, :email, :password, :role, :unit_id, :jabatan, 1)");
        $this->db->bind(':nama', $data['nama_lengkap']);
        $this->db->bind(':email', $data['email']);
        $this->db->bind(':password', password_hash($data['password'], PASSWORD_BCRYPT));
        $this->db->bind(':role', $data['role']);
        $this->db->bind(':unit_id', !empty($data['unit_kerja_id']) ? $data['unit_kerja_id'] : null);
        $this->db->bind(':jabatan', $data['jabatan'] ?? null);
        return $this->db->execute();
    }

    public function update($id, $data)
    {
        if (!empty($data['password'])) {
            $this->db->query("UPDATE users 
                              SET nama_lengkap = :nama, email = :email, password = :password, role = :role, 
                                  unit_kerja_id = :unit_id, jabatan = :jabatan 
                              WHERE id = :id");
            $this->db->bind(':password', password_hash($data['password'], PASSWORD_BCRYPT));
        } else {
            $this->db->query("UPDATE users 
                              SET nama_lengkap = :nama, email = :email, role = :role, 
                                  unit_kerja_id = :unit_id, jabatan = :jabatan 
                              WHERE id = :id");
        }

        $this->db->bind(':nama', $data['nama_lengkap']);
        $this->db->bind(':email', $data['email']);
        $this->db->bind(':role', $data['role']);
        $this->db->bind(':unit_id', !empty($data['unit_kerja_id']) ? $data['unit_kerja_id'] : null);
        $this->db->bind(':jabatan', $data['jabatan'] ?? null);
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    public function delete($id)
    {
        $this->db->query("DELETE FROM users WHERE id = :id");
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }
}
