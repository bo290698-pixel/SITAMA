<?php

namespace Models;

use Core\Database;

class LaporanModel
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getAll($status = null)
    {
        $sql = "SELECT l.*, u.name as pengaju_nama, uk.nama as unit_nama, uk.kode as unit_kode, 
                       p.no_pengajuan, p.judul as pengajuan_judul, v.name as verifier_nama 
                FROM keu_laporan l 
                LEFT JOIN users u ON l.user_id = u.id 
                LEFT JOIN keu_unit_kerja uk ON l.unit_kerja_id = uk.id 
                LEFT JOIN keu_pengajuan p ON l.pengajuan_id = p.id 
                LEFT JOIN users v ON l.verified_by = v.id ";

        if ($status !== null && $status !== '') {
            $sql .= "WHERE l.status = :status ";
        }
        $sql .= "ORDER BY l.tanggal_lapor DESC, l.created_at DESC";

        $this->db->query($sql);
        if ($status !== null && $status !== '') {
            $this->db->bind(':status', $status);
        }
        return $this->db->resultSet();
    }

    public function getByUserId($user_id)
    {
        $this->db->query("SELECT l.*, u.name as pengaju_nama, uk.nama as unit_nama, uk.kode as unit_kode, 
                                 p.no_pengajuan, p.judul as pengajuan_judul, v.name as verifier_nama 
                          FROM keu_laporan l 
                          LEFT JOIN users u ON l.user_id = u.id 
                          LEFT JOIN keu_unit_kerja uk ON l.unit_kerja_id = uk.id 
                          LEFT JOIN keu_pengajuan p ON l.pengajuan_id = p.id 
                          LEFT JOIN users v ON l.verified_by = v.id 
                          WHERE l.user_id = :user_id 
                          ORDER BY l.tanggal_lapor DESC, l.created_at DESC");
        $this->db->bind(':user_id', $user_id);
        return $this->db->resultSet();
    }

    public function getById($id)
    {
        $this->db->query("SELECT l.*, u.name as pengaju_nama, uk.nama as unit_nama, uk.kode as unit_kode, 
                                 p.no_pengajuan, p.judul as pengajuan_judul, v.name as verifier_nama 
                          FROM keu_laporan l 
                          LEFT JOIN users u ON l.user_id = u.id 
                          LEFT JOIN keu_unit_kerja uk ON l.unit_kerja_id = uk.id 
                          LEFT JOIN keu_pengajuan p ON l.pengajuan_id = p.id 
                          LEFT JOIN users v ON l.verified_by = v.id 
                          WHERE l.id = :id");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    public function getByNo($no_lpj)
    {
        $this->db->query("SELECT l.*, u.name as pengaju_nama, uk.nama as unit_nama, uk.kode as unit_kode, 
                                 p.no_pengajuan, p.judul as pengajuan_judul 
                          FROM keu_laporan l 
                          LEFT JOIN users u ON l.user_id = u.id 
                          LEFT JOIN keu_unit_kerja uk ON l.unit_kerja_id = uk.id 
                          LEFT JOIN keu_pengajuan p ON l.pengajuan_id = p.id 
                          WHERE l.no_lpj = :no");
        $this->db->bind(':no', $no_lpj);
        return $this->db->single();
    }

    public function getItems($laporan_id)
    {
        $this->db->query("SELECT li.*, kp.nama as kategori_nama, kp.kode as kategori_kode 
                          FROM keu_laporan_item li 
                          LEFT JOIN keu_kategori_pengeluaran kp ON li.kategori_id = kp.id 
                          WHERE li.laporan_id = :id 
                          ORDER BY li.id ASC");
        $this->db->bind(':id', $laporan_id);
        return $this->db->resultSet();
    }

    public function getTotalRealisasi()
    {
        $this->db->query("SELECT SUM(total_realisasi) as total FROM keu_laporan WHERE status IN ('approved', 'completed')");
        $row = $this->db->single();
        return (float) ($row['total'] ?? 0);
    }

    public function countByStatus($status)
    {
        $this->db->query("SELECT COUNT(*) as cnt FROM keu_laporan WHERE status = :status");
        $this->db->bind(':status', $status);
        $row = $this->db->single();
        return (int) ($row['cnt'] ?? 0);
    }

    public function create($data)
    {
        $this->db->query("INSERT INTO keu_laporan (no_lpj, pengajuan_id, user_id, unit_kerja_id, total_realisasi, status, catatan, tanggal_lapor, file_bukti) 
                          VALUES (:no, :pid, :uid, :ukid, :nominal, :status, :catatan, :tanggal, :file)");
        $this->db->bind(':no', $data['no_lpj']);
        $this->db->bind(':pid', !empty($data['pengajuan_id']) ? $data['pengajuan_id'] : null);
        $this->db->bind(':uid', $data['user_id']);
        $this->db->bind(':ukid', $data['unit_kerja_id']);
        $this->db->bind(':nominal', $data['total_realisasi'] ?? 0);
        $this->db->bind(':status', $data['status'] ?? 'submitted');
        $this->db->bind(':catatan', $data['catatan'] ?? null);
        $this->db->bind(':tanggal', $data['tanggal_lapor'] ?? date('Y-m-d'));
        $this->db->bind(':file', $data['file_bukti'] ?? null);

        if ($this->db->execute()) {
            return $this->db->lastInsertId();
        }
        return false;
    }

    public function addItem($laporan_id, $item)
    {
        $kategoriId = !empty($item['kategori_id']) ? $item['kategori_id'] : null;
        if (!$kategoriId && !empty($item['kategori'])) {
            $this->db->query("SELECT id FROM keu_kategori_pengeluaran WHERE nama = :nama OR kode = :nama LIMIT 1");
            $this->db->bind(':nama', $item['kategori']);
            $kRow = $this->db->single();
            if ($kRow) {
                $kategoriId = $kRow['id'];
            }
        }

        $this->db->query("INSERT INTO keu_laporan_item (laporan_id, uraian, jumlah, kategori_id) 
                          VALUES (:lid, :uraian, :jumlah, :kid)");
        $this->db->bind(':lid', $laporan_id);
        $this->db->bind(':uraian', $item['uraian']);
        $this->db->bind(':jumlah', $item['jumlah'] ?? $item['subtotal'] ?? 0);
        $this->db->bind(':kid', $kategoriId);
        return $this->db->execute();
    }

    public function update($id, $data)
    {
        $fields = [];
        $params = [':id' => $id];

        if (array_key_exists('pengajuan_id', $data)) {
            $fields[] = 'pengajuan_id = :pengajuan_id';
            $params[':pengajuan_id'] = !empty($data['pengajuan_id']) ? $data['pengajuan_id'] : null;
        }
        if (isset($data['total_realisasi'])) {
            $fields[] = 'total_realisasi = :total_realisasi';
            $params[':total_realisasi'] = $data['total_realisasi'];
        }
        if (isset($data['status'])) {
            $fields[] = 'status = :status';
            $params[':status'] = $data['status'];
        }
        if (isset($data['tanggal_lapor'])) {
            $fields[] = 'tanggal_lapor = :tanggal_lapor';
            $params[':tanggal_lapor'] = $data['tanggal_lapor'];
        }
        if (isset($data['catatan'])) {
            $fields[] = 'catatan = :catatan';
            $params[':catatan'] = $data['catatan'];
        }
        if (isset($data['file_bukti'])) {
            $fields[] = 'file_bukti = :file_bukti';
            $params[':file_bukti'] = $data['file_bukti'];
        }

        if (empty($fields)) {
            return false;
        }

        $sql = "UPDATE keu_laporan SET " . implode(', ', $fields) . " WHERE id = :id";
        $this->db->query($sql);
        foreach ($params as $key => $val) {
            $this->db->bind($key, $val);
        }
        return $this->db->execute();
    }

    public function deleteItemsByLaporanId($laporan_id)
    {
        $this->db->query("DELETE FROM keu_laporan_item WHERE laporan_id = :lid");
        $this->db->bind(':lid', $laporan_id);
        return $this->db->execute();
    }

    public function generateNoLpj()
    {
        $year = date('Y');
        $month = date('m');
        $prefix = "LPJ/{$year}/{$month}/";

        $this->db->query("SELECT no_lpj FROM keu_laporan WHERE no_lpj LIKE :prefix ORDER BY id DESC LIMIT 1");
        $this->db->bind(':prefix', $prefix . '%');
        $row = $this->db->single();

        if ($row && !empty($row['no_lpj'])) {
            $parts = explode('/', $row['no_lpj']);
            $lastSeq = (int)end($parts);
            $nextSeq = $lastSeq + 1;
        } else {
            $nextSeq = 1;
        }

        return $prefix . sprintf('%03d', $nextSeq);
    }

    public function updateStatus($id, $status, $catatan_reviewer = null, $verified_by = null)
    {
        $sql = "UPDATE keu_laporan SET status = :status, catatan_reviewer = :catatan ";
        if ($status === 'approved' || $status === 'completed') {
            $sql .= ", verified_by = :verified_by ";
        }
        $sql .= "WHERE id = :id OR no_lpj = :id_or_no";

        $this->db->query($sql);
        $this->db->bind(':status', $status);
        $this->db->bind(':catatan', $catatan_reviewer);
        if ($status === 'approved' || $status === 'completed') {
            $this->db->bind(':verified_by', $verified_by);
        }
        $this->db->bind(':id', is_numeric($id) ? $id : 0);
        $this->db->bind(':id_or_no', $id);
        return $this->db->execute();
    }

    public function delete($id)
    {
        $this->db->query("DELETE FROM keu_laporan WHERE id = :id OR no_lpj = :id_or_no");
        $this->db->bind(':id', is_numeric($id) ? $id : 0);
        $this->db->bind(':id_or_no', $id);
        return $this->db->execute();
    }
}
