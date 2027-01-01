<?php

namespace Models;

use Core\Database;

class PengajuanModel
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getAll($status = null)
    {
        $sql = "SELECT p.*, u.name as pengaju_nama, uk.nama as unit_nama, uk.kode as unit_kode,
                       appr.name as approver_nama 
                FROM keu_pengajuan p 
                LEFT JOIN users u ON p.user_id = u.id 
                LEFT JOIN keu_unit_kerja uk ON p.unit_kerja_id = uk.id 
                LEFT JOIN users appr ON p.approved_by = appr.id ";
        
        if ($status !== null && $status !== '') {
            $sql .= "WHERE p.status = :status ";
        }
        $sql .= "ORDER BY p.tanggal_pengajuan DESC, p.created_at DESC";

        $this->db->query($sql);
        if ($status !== null && $status !== '') {
            $this->db->bind(':status', $status);
        }
        return $this->db->resultSet();
    }

    public function getByUserId($user_id)
    {
        $this->db->query("SELECT p.*, u.name as pengaju_nama, uk.nama as unit_nama, uk.kode as unit_kode,
                                 appr.name as approver_nama 
                          FROM keu_pengajuan p 
                          LEFT JOIN users u ON p.user_id = u.id 
                          LEFT JOIN keu_unit_kerja uk ON p.unit_kerja_id = uk.id 
                          LEFT JOIN users appr ON p.approved_by = appr.id 
                          WHERE p.user_id = :user_id 
                          ORDER BY p.tanggal_pengajuan DESC, p.created_at DESC");
        $this->db->bind(':user_id', $user_id);
        return $this->db->resultSet();
    }

    public function getById($id)
    {
        $this->db->query("SELECT p.*, u.name as pengaju_nama, uk.nama as unit_nama, uk.kode as unit_kode,
                                 appr.name as approver_nama
                          FROM keu_pengajuan p 
                          LEFT JOIN users u ON p.user_id = u.id 
                          LEFT JOIN keu_unit_kerja uk ON p.unit_kerja_id = uk.id 
                          LEFT JOIN users appr ON p.approved_by = appr.id 
                          WHERE p.id = :id");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    public function getByNo($no_pengajuan)
    {
        $this->db->query("SELECT p.*, u.name as pengaju_nama, uk.nama as unit_nama, uk.kode as unit_kode 
                          FROM keu_pengajuan p 
                          LEFT JOIN users u ON p.user_id = u.id 
                          LEFT JOIN keu_unit_kerja uk ON p.unit_kerja_id = uk.id 
                          WHERE p.no_pengajuan = :no");
        $this->db->bind(':no', $no_pengajuan);
        return $this->db->single();
    }

    public function getRincian($pengajuan_id)
    {
        $this->db->query("SELECT pr.*, kp.nama as kategori_nama, kp.kode as kategori_kode 
                          FROM keu_pengajuan_rincian pr 
                          LEFT JOIN keu_kategori_pengeluaran kp ON pr.kategori_id = kp.id 
                          WHERE pr.pengajuan_id = :id 
                          ORDER BY pr.id ASC");
        $this->db->bind(':id', $pengajuan_id);
        return $this->db->resultSet();
    }

    public function getTotalApproved()
    {
        $this->db->query("SELECT SUM(nominal) as total FROM keu_pengajuan WHERE status = 'completed'");
        $row = $this->db->single();
        return (float) ($row['total'] ?? 0);
    }

    public function countByStatus($status)
    {
        $this->db->query("SELECT COUNT(*) as cnt FROM keu_pengajuan WHERE status = :status");
        $this->db->bind(':status', $status);
        $row = $this->db->single();
        return (int) ($row['cnt'] ?? 0);
    }

    public function create($data)
    {
        $this->db->query("INSERT INTO keu_pengajuan (no_pengajuan, user_id, unit_kerja_id, judul, nominal, status, file_pendukung, tanggal_pengajuan, tanggal_approval, approved_by, catatan_reviewer) 
                          VALUES (:no, :uid, :ukid, :judul, :nominal, :status, :file, :tanggal, :tgl_appr, :appr_by, :catatan)");
        $this->db->bind(':no', $data['no_pengajuan']);
        $this->db->bind(':uid', $data['user_id']);
        $this->db->bind(':ukid', $data['unit_kerja_id']);
        $this->db->bind(':judul', $data['judul']);
        $this->db->bind(':nominal', $data['nominal']);
        $this->db->bind(':status', $data['status'] ?? 'submitted');
        $this->db->bind(':file', $data['file_pendukung'] ?? null);
        $this->db->bind(':tanggal', $data['tanggal_pengajuan'] ?? date('Y-m-d'));
        $this->db->bind(':tgl_appr', $data['tanggal_approval'] ?? null);
        $this->db->bind(':appr_by', $data['approved_by'] ?? null);
        $this->db->bind(':catatan', $data['catatan_reviewer'] ?? null);
        
        if ($this->db->execute()) {
            return $this->db->lastInsertId();
        }
        return false;
    }

    public function addRincianItem($pengajuan_id, $item)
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

        $this->db->query("INSERT INTO keu_pengajuan_rincian (pengajuan_id, uraian, qty, satuan, harga_satuan, jumlah, kategori_id) 
                          VALUES (:pid, :uraian, :qty, :satuan, :harga, :jumlah, :kid)");
        $this->db->bind(':pid', $pengajuan_id);
        $this->db->bind(':uraian', $item['uraian']);
        $this->db->bind(':qty', $item['qty'] ?? $item['volume'] ?? 1);
        $this->db->bind(':satuan', $item['satuan'] ?? 'Unit');
        $this->db->bind(':harga', $item['harga_satuan'] ?? $item['harga'] ?? 0);
        $this->db->bind(':jumlah', $item['jumlah'] ?? $item['subtotal'] ?? 0);
        $this->db->bind(':kid', $kategoriId);
        return $this->db->execute();
    }

    public function update($id, $data)
    {
        $fields = [];
        $params = [':id' => $id];

        if (isset($data['no_pengajuan'])) {
            $fields[] = 'no_pengajuan = :no_pengajuan';
            $params[':no_pengajuan'] = $data['no_pengajuan'];
        }
        if (isset($data['judul'])) {
            $fields[] = 'judul = :judul';
            $params[':judul'] = $data['judul'];
        }
        if (isset($data['nominal'])) {
            $fields[] = 'nominal = :nominal';
            $params[':nominal'] = $data['nominal'];
        }
        if (isset($data['status'])) {
            $fields[] = 'status = :status';
            $params[':status'] = $data['status'];
        }
        if (isset($data['tanggal_pengajuan'])) {
            $fields[] = 'tanggal_pengajuan = :tanggal_pengajuan';
            $params[':tanggal_pengajuan'] = $data['tanggal_pengajuan'];
        }
        if (isset($data['file_pendukung'])) {
            $fields[] = 'file_pendukung = :file_pendukung';
            $params[':file_pendukung'] = $data['file_pendukung'];
        }
        if (isset($data['user_id'])) {
            $fields[] = 'user_id = :user_id';
            $params[':user_id'] = $data['user_id'];
        }
        if (isset($data['unit_kerja_id'])) {
            $fields[] = 'unit_kerja_id = :unit_kerja_id';
            $params[':unit_kerja_id'] = $data['unit_kerja_id'];
        }
        if (isset($data['tanggal_approval'])) {
            $fields[] = 'tanggal_approval = :tanggal_approval';
            $params[':tanggal_approval'] = $data['tanggal_approval'];
        }
        if (isset($data['approved_by'])) {
            $fields[] = 'approved_by = :approved_by';
            $params[':approved_by'] = $data['approved_by'];
        }
        if (isset($data['catatan_reviewer'])) {
            $fields[] = 'catatan_reviewer = :catatan_reviewer';
            $params[':catatan_reviewer'] = $data['catatan_reviewer'];
        }

        if (empty($fields)) {
            return false;
        }

        $sql = "UPDATE keu_pengajuan SET " . implode(', ', $fields) . " WHERE id = :id";
        $this->db->query($sql);
        foreach ($params as $key => $val) {
            $this->db->bind($key, $val);
        }
        return $this->db->execute();
    }

    public function deleteRincianByPengajuanId($pengajuan_id)
    {
        $this->db->query("DELETE FROM keu_pengajuan_rincian WHERE pengajuan_id = :pid");
        $this->db->bind(':pid', $pengajuan_id);
        return $this->db->execute();
    }

    public function generateNoPengajuan($unitKode = 'UMUM')
    {
        $year = date('Y');
        $month = date('m');
        $prefix = "PKU/{$unitKode}/{$year}/{$month}/";

        $this->db->query("SELECT no_pengajuan FROM keu_pengajuan WHERE no_pengajuan LIKE :prefix ORDER BY id DESC LIMIT 1");
        $this->db->bind(':prefix', $prefix . '%');
        $row = $this->db->single();

        if ($row && !empty($row['no_pengajuan'])) {
            $parts = explode('/', $row['no_pengajuan']);
            $lastSeq = (int)end($parts);
            $nextSeq = $lastSeq + 1;
        } else {
            $nextSeq = 1;
        }

        return $prefix . sprintf('%03d', $nextSeq);
    }

    public function updateStatus($id, $status, $catatan = null, $approved_by = null)
    {
        $sql = "UPDATE keu_pengajuan SET status = :status, catatan_reviewer = :catatan ";
        if ($status === 'approved' || $status === 'completed') {
            $sql .= ", tanggal_approval = NOW(), approved_by = :approved_by ";
        }
        $sql .= "WHERE id = :id OR no_pengajuan = :id_or_no";

        $this->db->query($sql);
        $this->db->bind(':status', $status);
        $this->db->bind(':catatan', $catatan);
        if ($status === 'approved' || $status === 'completed') {
            $this->db->bind(':approved_by', $approved_by);
        }
        $this->db->bind(':id', is_numeric($id) ? $id : 0);
        $this->db->bind(':id_or_no', $id);
        return $this->db->execute();
    }

    public function delete($id)
    {
        $target = is_numeric($id) ? $this->getById($id) : $this->getByNo($id);
        if ($target) {
            $pId = (int)$target['id'];
            $this->db->query("DELETE FROM keu_pengajuan_rincian WHERE pengajuan_id = :pid");
            $this->db->bind(':pid', $pId);
            $this->db->execute();

            $this->db->query("DELETE FROM keu_pengajuan WHERE id = :id");
            $this->db->bind(':id', $pId);
            return $this->db->execute();
        }

        $this->db->query("DELETE FROM keu_pengajuan WHERE id = :id OR no_pengajuan = :id_or_no");
        $this->db->bind(':id', is_numeric($id) ? $id : 0);
        $this->db->bind(':id_or_no', $id);
        return $this->db->execute();
    }
}
