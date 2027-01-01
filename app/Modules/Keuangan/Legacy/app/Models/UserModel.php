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
        $this->db->query("SELECT u.id, u.name AS nama_lengkap, u.email, u.password, u.is_active,
                                 p.id_pegawai, mu.nama_unit AS unit_nama, ku.id AS unit_kerja_id, ku.kode AS unit_kode,
                                 mj.nama_jabatan AS jabatan
                          FROM users u
                          LEFT JOIN sdm_users su ON LOWER(su.email) COLLATE utf8mb4_unicode_ci = LOWER(u.email)
                          LEFT JOIN sdm_pegawai p ON p.id_pegawai = COALESCE(u.id_pegawai, su.id_pegawai)
                          LEFT JOIN sdm_riwayat_jabatan rj ON rj.id_pegawai = p.id_pegawai AND rj.status_aktif = 1 AND rj.is_utama = 1
                          LEFT JOIN sdm_master_unit mu ON mu.id_unit = COALESCE(rj.id_unit, p.id_unit)
                          LEFT JOIN sdm_master_jabatan mj ON mj.id_jabatan = rj.id_jabatan
                          LEFT JOIN keu_unit_kerja ku ON ku.kode = mu.kode_unit COLLATE utf8mb4_unicode_ci
                          WHERE LOWER(u.email) = LOWER(:email) AND u.is_active = 1
                          LIMIT 1");
        $this->db->bind(':email', $email);
        return $this->db->single();
    }

    public function findById($id)
    {
        $this->db->query("SELECT u.id, u.name AS nama_lengkap, u.email, u.password, u.is_active,
                                 p.id_pegawai, mu.nama_unit AS unit_nama, ku.id AS unit_kerja_id, ku.kode AS unit_kode,
                                 mj.nama_jabatan AS jabatan
                          FROM users u
                          LEFT JOIN sdm_users su ON LOWER(su.email) COLLATE utf8mb4_unicode_ci = LOWER(u.email)
                          LEFT JOIN sdm_pegawai p ON p.id_pegawai = COALESCE(u.id_pegawai, su.id_pegawai)
                          LEFT JOIN sdm_riwayat_jabatan rj ON rj.id_pegawai = p.id_pegawai AND rj.status_aktif = 1 AND rj.is_utama = 1
                          LEFT JOIN sdm_master_unit mu ON mu.id_unit = COALESCE(rj.id_unit, p.id_unit)
                          LEFT JOIN sdm_master_jabatan mj ON mj.id_jabatan = rj.id_jabatan
                          LEFT JOIN keu_unit_kerja ku ON ku.kode = mu.kode_unit COLLATE utf8mb4_unicode_ci
                          WHERE u.id = :id
                          LIMIT 1");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    public function getById($id)
    {
        return $this->findById($id);
    }

    public function getAll()
    {
        $this->db->query("SELECT u.id, u.name AS nama_lengkap, u.email, u.is_active,
                                 MAX(mu.nama_unit) AS unit_nama, MAX(ku.id) AS unit_kerja_id, MAX(ku.kode) AS unit_kode,
                                 MAX(mj.nama_jabatan) AS jabatan
                          FROM users u
                          JOIN role_user ru ON ru.user_id = u.id
                          JOIN roles r ON r.id = ru.role_id AND r.module_slug = 'keuangan'
                          LEFT JOIN sdm_users su ON LOWER(su.email) COLLATE utf8mb4_unicode_ci = LOWER(u.email)
                          LEFT JOIN sdm_pegawai p ON p.id_pegawai = COALESCE(u.id_pegawai, su.id_pegawai)
                          LEFT JOIN sdm_riwayat_jabatan rj ON rj.id_pegawai = p.id_pegawai AND rj.status_aktif = 1
                          LEFT JOIN sdm_master_unit mu ON mu.id_unit = COALESCE(rj.id_unit, p.id_unit)
                          LEFT JOIN sdm_master_jabatan mj ON mj.id_jabatan = rj.id_jabatan
                          LEFT JOIN keu_unit_kerja ku ON ku.kode = mu.kode_unit COLLATE utf8mb4_unicode_ci
                          GROUP BY u.id, u.name, u.email, u.is_active
                          ORDER BY u.name ASC");
        return $this->db->resultSet();
    }

    public function create($data)
    {
        // Manajemen user terpusat dikelola melalui sitama.users & role_user Laravel.
        return false;
    }

    public function update($id, $data)
    {
        if (!empty($data['password'])) {
            $this->db->query("UPDATE users SET password = :password, updated_at = NOW() WHERE id = :id");
            $this->db->bind(':password', password_hash($data['password'], PASSWORD_BCRYPT));
            $this->db->bind(':id', $id);
            return $this->db->execute();
        }
        return true;
    }

    public function delete($id)
    {
        // Tidak menghapus user terpusat; pencabutan akses melalui role_user.
        return false;
    }
}
