<?php

namespace Models;

use Core\Database;

class UnitKerjaModel
{
    private $db;
    private static $sdmKodesCache = null;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Sinkronisasi unit kerja dari data SDM (sdm_master_unit) ke tabel lokal simaku.unit_kerja
     * agar integritas foreign key transaksi Keuangan tetap terjaga.
     *
     * @return string[] Daftar kode unit aktif dari SDM.
     */
    public function syncFromSdm(): array
    {
        if (self::$sdmKodesCache !== null) {
            return self::$sdmKodesCache;
        }

        $sdmKodes = [];
        try {
            $sdmPdo = \App\Modules\Sdm\Compat\LegacyDb::pdo();
            $sdmUnits = $sdmPdo->query("
                SELECT id_unit, kode_unit, nama_unit, level_unit
                FROM sdm_master_unit
                ORDER BY id_unit ASC
            ")->fetchAll(\PDO::FETCH_ASSOC);

            if (empty($sdmUnits)) {
                self::$sdmKodesCache = [];
                return [];
            }

            // Ambil pimpinan/kepala aktif per unit dari SDM
            $kepalaRows = $sdmPdo->query("
                SELECT rj.id_unit, p.nama_lengkap, mj.nama_jabatan, rj.is_utama
                FROM sdm_riwayat_jabatan rj
                JOIN sdm_pegawai p ON p.id_pegawai = rj.id_pegawai
                LEFT JOIN sdm_master_jabatan mj ON mj.id_jabatan = rj.id_jabatan
                WHERE rj.status_aktif = 1
                ORDER BY rj.is_utama DESC, rj.id_riwayat ASC
            ")->fetchAll(\PDO::FETCH_ASSOC);

            $kepalaByUnit = [];
            foreach ($kepalaRows as $kr) {
                $uid = (int)$kr['id_unit'];
                $jab = strtolower((string)($kr['nama_jabatan'] ?? ''));
                $isLeader = (strpos($jab, 'ketua') !== false || strpos($jab, 'kepala') !== false || strpos($jab, 'kaprodi') !== false || strpos($jab, 'koordinator') !== false);
                if (!isset($kepalaByUnit[$uid])) {
                    $kepalaByUnit[$uid] = ['nama' => $kr['nama_lengkap'], 'leader' => $isLeader];
                } elseif (!$kepalaByUnit[$uid]['leader'] && $isLeader) {
                    $kepalaByUnit[$uid] = ['nama' => $kr['nama_lengkap'], 'leader' => true];
                }
            }

            $keuPdo = \App\Modules\Keuangan\Compat\LegacyDb::pdo();
            $existingRows = $keuPdo->query("SELECT id, kode, nama FROM keu_unit_kerja ORDER BY id ASC")->fetchAll(\PDO::FETCH_ASSOC);
            $byKode = [];
            $byNama = [];
            foreach ($existingRows as $er) {
                $byKode[strtoupper(trim((string)$er['kode']))] = (int)$er['id'];
                $byNama[strtolower(trim((string)$er['nama']))] = (int)$er['id'];
            }

            // Pemetaan kode lama SIMAKU ke kode resmi SDM agar riwayat transaksi ikut ter-update
            $legacyAliases = [
                'PRODI-PAI' => 'PAI',
                'PRODI-PBA' => 'PBA',
                'PUS'       => 'PERP',
            ];

            $updStmt = $keuPdo->prepare("UPDATE keu_unit_kerja SET kode = ?, nama = ?, kepala = COALESCE(?, kepala) WHERE id = ?");
            $insStmt = $keuPdo->prepare("INSERT INTO keu_unit_kerja (kode, nama, kepala, pagu_anggaran) VALUES (?, ?, ?, 0)");

            foreach ($sdmUnits as $su) {
                $idUnit = (int)$su['id_unit'];
                $kode   = trim((string)$su['kode_unit']);
                $nama   = trim((string)$su['nama_unit']);
                if ($kode === '' || $nama === '') {
                    continue;
                }

                $sdmKodes[] = $kode;
                $kepala = $kepalaByUnit[$idUnit]['nama'] ?? null;

                $kodeKey = strtoupper($kode);
                $namaKey = strtolower($nama);
                $aliasKey = isset($legacyAliases[$kodeKey]) ? $legacyAliases[$kodeKey] : null;

                $existingId = $byKode[$kodeKey]
                    ?? ($aliasKey !== null && isset($byKode[$aliasKey]) ? $byKode[$aliasKey] : null)
                    ?? ($byNama[$namaKey] ?? null);

                if ($existingId) {
                    $updStmt->execute([$kode, $nama, $kepala, $existingId]);
                } else {
                    $insStmt->execute([$kode, $nama, $kepala]);
                    $newId = (int)$keuPdo->lastInsertId();
                    $byKode[$kodeKey] = $newId;
                }
            }
        } catch (\Throwable $e) {
            // Fallback aman jika tabel SDM belum tersedia saat bootstrap awal
        }

        self::$sdmKodesCache = $sdmKodes;
        return $sdmKodes;
    }

    public function getAll()
    {
        $sdmKodes = $this->syncFromSdm();
        if (!empty($sdmKodes)) {
            $keuPdo = \App\Modules\Keuangan\Compat\LegacyDb::pdo();
            $placeholders = implode(',', array_fill(0, count($sdmKodes), '?'));
            $stmt = $keuPdo->prepare("SELECT * FROM keu_unit_kerja WHERE kode IN ({$placeholders}) ORDER BY nama ASC");
            $stmt->execute($sdmKodes);
            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        }

        $this->db->query("SELECT * FROM keu_unit_kerja ORDER BY nama ASC");
        return $this->db->resultSet();
    }

    public function getById($id)
    {
        $this->db->query("SELECT * FROM keu_unit_kerja WHERE id = :id");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    public function getAnggaranRealisasi()
    {
        $sdmKodes = $this->syncFromSdm();
        $whereSql = '';
        $params = [];
        if (!empty($sdmKodes)) {
            $placeholders = implode(',', array_fill(0, count($sdmKodes), '?'));
            $whereSql = "WHERE uk.kode IN ({$placeholders})";
            $params = $sdmKodes;
        }

        $sql = "SELECT 
                    uk.id, 
                    uk.kode, 
                    uk.nama, 
                    uk.kepala, 
                    uk.pagu_anggaran,
                    COALESCE((
                        SELECT SUM(p.nominal) 
                        FROM keu_pengajuan p 
                        WHERE p.unit_kerja_id = uk.id AND p.status = 'completed'
                    ), 0) AS total_anggaran,
                    COALESCE((
                        SELECT SUM(l.total_realisasi) 
                        FROM keu_laporan l 
                        WHERE l.unit_kerja_id = uk.id AND l.status IN ('approved', 'completed')
                    ), 0) AS total_realisasi
                FROM keu_unit_kerja uk
                {$whereSql}
                ORDER BY uk.nama ASC";

        $keuPdo = \App\Modules\Keuangan\Compat\LegacyDb::pdo();
        $stmt = $keuPdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function create($data)
    {
        $this->db->query("INSERT INTO keu_unit_kerja (kode, nama, kepala, pagu_anggaran) 
                          VALUES (:kode, :nama, :kepala, :pagu)");
        $this->db->bind(':kode', $data['kode']);
        $this->db->bind(':nama', $data['nama']);
        $this->db->bind(':kepala', $data['kepala'] ?? null);
        $this->db->bind(':pagu', $data['pagu_anggaran'] ?? 0);
        return $this->db->execute();
    }

    public function update($id, $data)
    {
        $this->db->query("UPDATE keu_unit_kerja 
                          SET kode = :kode, nama = :nama, kepala = :kepala, pagu_anggaran = :pagu 
                          WHERE id = :id");
        $this->db->bind(':kode', $data['kode']);
        $this->db->bind(':nama', $data['nama']);
        $this->db->bind(':kepala', $data['kepala'] ?? null);
        $this->db->bind(':pagu', $data['pagu_anggaran'] ?? 0);
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    public function delete($id)
    {
        $this->db->query("DELETE FROM keu_unit_kerja WHERE id = :id");
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }
}
