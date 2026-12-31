<?php

namespace Models;

use Core\Database;

class KategoriModel
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getAll()
    {
        $this->db->query("SELECT * FROM kategori_pengeluaran ORDER BY kode ASC");
        return $this->db->resultSet();
    }

    public function getById($id)
    {
        $this->db->query("SELECT * FROM kategori_pengeluaran WHERE id = :id");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    public function getRealisasiByKategori()
    {
        $sql = "SELECT 
                    kp.id, 
                    kp.kode, 
                    kp.nama, 
                    COALESCE(SUM(li.jumlah), 0) AS total_realisasi
                FROM kategori_pengeluaran kp
                LEFT JOIN laporan_item li ON li.kategori_id = kp.id
                LEFT JOIN laporan l ON li.laporan_id = l.id AND l.status IN ('approved', 'completed')
                GROUP BY kp.id, kp.kode, kp.nama
                ORDER BY total_realisasi DESC, kp.kode ASC";

        $this->db->query($sql);
        return $this->db->resultSet();
    }

    public function create($data)
    {
        $this->db->query("INSERT INTO kategori_pengeluaran (kode, nama) VALUES (:kode, :nama)");
        $this->db->bind(':kode', $data['kode']);
        $this->db->bind(':nama', $data['nama']);
        return $this->db->execute();
    }

    public function update($id, $data)
    {
        $this->db->query("UPDATE kategori_pengeluaran SET kode = :kode, nama = :nama WHERE id = :id");
        $this->db->bind(':kode', $data['kode']);
        $this->db->bind(':nama', $data['nama']);
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    public function delete($id)
    {
        $this->db->query("DELETE FROM kategori_pengeluaran WHERE id = :id");
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }
}
