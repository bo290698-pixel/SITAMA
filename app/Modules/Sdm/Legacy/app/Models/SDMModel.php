<?php

namespace Models;

use Config\Database;
use Config\Security;
use PDO;

class SDMModel
{
    protected $db;
    private $sensitiveFields;

    public function __construct()
    {
        date_default_timezone_set('Asia/Jakarta');
        $this->sensitiveFields = Security::$sensitive_fields;
        $dsn = "mysql:host=" . Database::$host . ";dbname=" . Database::$db_name . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => true,
        ];
        try {
            $this->db = new PDO($dsn, Database::$username, Database::$password, $options);
            $this->db->exec("SET time_zone = '+07:00'");
        } catch (\PDOException $e) {
            error_log("Database Connection Failed: " . $e->getMessage());
            http_response_code(500);
            die("Koneksi database gagal. Silakan hubungi administrator.");
        }
    }

    // ============================================================
    // SECURITY HELPERS (AES-256-CBC)
    // ============================================================

    private function encrypt($data)
    {
        if (empty($data) || strlen($data) > 100) return $data; // Already encrypted or too empty
        $key = Security::$encryption_key;
        $iv_size = openssl_cipher_iv_length('aes-256-cbc');
        $iv = openssl_random_pseudo_bytes($iv_size);
        $encrypted = openssl_encrypt($data, 'aes-256-cbc', $key, 0, $iv);
        return base64_encode($iv . $encrypted);
    }

    private function decrypt($data)
    {
        if (empty($data) || strlen($data) < 20) return $data; // Looks like plain text
        $key = Security::$encryption_key;
        $decoded = base64_decode($data, true);
        if ($decoded === false) return $data;

        $iv_size = openssl_cipher_iv_length('aes-256-cbc');
        if (strlen($decoded) < $iv_size) return $data;

        $iv = substr($decoded, 0, $iv_size);
        $encrypted = substr($decoded, $iv_size);
        $decrypted = openssl_decrypt($encrypted, 'aes-256-cbc', $key, 0, $iv);
        
        return ($decrypted === false) ? $data : $decrypted;
    }

    private function handleSensitiveData(&$data, $isDecrypt = true)
    {
        if (empty($data)) return;
        
        // Handle array of employees
        if (isset($data[0]) && is_array($data[0])) {
            foreach ($data as &$row) {
                $this->handleSensitiveData($row, $isDecrypt);
            }
            return;
        }

        // Handle single employee
        foreach ($this->sensitiveFields as $field) {
            if (isset($data[$field])) {
                $data[$field] = $isDecrypt ? $this->decrypt($data[$field]) : $this->encrypt($data[$field]);
            }
        }
    }

    // ============================================================
    // LOGIN & AUTHENTICATION (Standalone)
    // ============================================================

    public function getUserByEmailForLogin($email)
    {
        try {
            $stmt = $this->db->prepare("SELECT p.*, u.password as pass_hash, u.id as user_id, u.role 
                                        FROM sdm_pegawai p 
                                        JOIN sdm_users u ON p.email_institusi = u.email 
                                        WHERE p.email_institusi = :email");
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();
            if ($user) {
                $this->handleSensitiveData($user, true); // Decrypt
                // Attach the password hash back to the user object array for password_verify
                $user['password'] = $user['pass_hash']; 
            }
            return $user;
        } catch (\PDOException $e) {
            error_log("Database Error in getUserByEmailForLogin: " . $e->getMessage());
            return false;
        }
    }

    public function updateGoogleId($id_pegawai, $google_id)
    {
        try {
            $stmt = $this->db->prepare("UPDATE sdm_pegawai SET google_id = :gid WHERE id_pegawai = :id");
            return $stmt->execute(['gid' => $google_id, 'id' => $id_pegawai]);
        } catch (\PDOException $e) {
            error_log("Database Error in updateGoogleId: " . $e->getMessage());
            return false;
        }
    }

    public function getPegawaiByGoogleId($google_id)
    {
        try {
            $stmt = $this->db->prepare("SELECT p.*, u.role 
                                        FROM sdm_pegawai p 
                                        LEFT JOIN sdm_users u ON p.id_pegawai = u.id_pegawai
                                        WHERE p.google_id = :gid");
            $stmt->execute(['gid' => $google_id]);
            $user = $stmt->fetch();
            if ($user) {
                $this->handleSensitiveData($user, true); // Decrypt
            }
            return $user;
        } catch (\PDOException $e) {
            error_log("Database Error in getPegawaiByGoogleId: " . $e->getMessage());
            return false;
        }
    }

    // ============================================================
    // PEGAWAI - CRUD
    // ============================================================

    public function getAllPegawai()
    {
        $sql = "SELECT p.*, kj.nama_kategori as nama_jam_kerja,
                    kj.jam_masuk as jam_masuk_std, kj.jam_pulang as jam_pulang_std,
                    GROUP_CONCAT(DISTINCT mj.nama_jabatan SEPARATOR ', ') as jabatan_list,
                    GROUP_CONCAT(DISTINCT mu.nama_unit SEPARATOR ', ') as unit_list,
                    (SELECT COUNT(*) FROM sdm_riwayat_jabatan rj_active 
                     WHERE rj_active.id_pegawai = p.id_pegawai 
                     AND rj_active.status_aktif = 1) as active_job_count,
                    (SELECT mu2.nama_unit FROM sdm_riwayat_jabatan rj2 
                     JOIN sdm_master_unit mu2 ON rj2.id_unit = mu2.id_unit 
                     WHERE rj2.id_pegawai = p.id_pegawai AND rj2.status_aktif = 1 AND rj2.is_utama = 1 LIMIT 1) as unit_utama,
                     (SELECT COUNT(*) FROM sdm_pendidikan WHERE id_pegawai = p.id_pegawai) as count_edu,
                     (SELECT COUNT(*) FROM sdm_keluarga WHERE id_pegawai = p.id_pegawai) as count_family,
                     (SELECT COUNT(*) FROM sdm_riwayat_jabatan WHERE id_pegawai = p.id_pegawai) as count_job_all
                FROM sdm_pegawai p
                LEFT JOIN sdm_riwayat_jabatan rj ON p.id_pegawai = rj.id_pegawai AND rj.status_aktif = 1
                LEFT JOIN sdm_master_jabatan mj ON rj.id_jabatan = mj.id_jabatan
                LEFT JOIN sdm_master_unit mu ON rj.id_unit = mu.id_unit
                LEFT JOIN sdm_jam_kerja kj ON p.id_jam_kerja = kj.id
                WHERE p.nip != '" . Security::$admin_root_nip . "' 
                GROUP BY p.id_pegawai
                ORDER BY p.nama_lengkap ASC";
        $stmt = $this->db->query($sql);
        $data = $stmt->fetchAll();
        $this->handleSensitiveData($data, true); // Decrypt
        return $data;
    }

    public function getPegawaiByNip($nip)
    {
        $sql = "SELECT * FROM sdm_pegawai WHERE nip = :nip LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['nip' => $nip]);
        $pegawai = $stmt->fetch();

        if ($pegawai) {
            $this->handleSensitiveData($pegawai, true); // Decrypt
            $pegawai['pendidikan'] = $this->getPendidikanByPegawai($pegawai['id_pegawai']);
            $pegawai['riwayat_jabatan'] = $this->getJabatanByPegawai($pegawai['id_pegawai']);
            $pegawai['keluarga'] = $this->getKeluargaByPegawai($pegawai['id_pegawai']);
            
            // Get role from local sdm_users table
            $stmtUser = $this->db->prepare("SELECT role FROM sdm_users WHERE id_pegawai = :id LIMIT 1");
            $stmtUser->execute(['id' => $pegawai['id_pegawai']]);
            $user = $stmtUser->fetch();
            $pegawai['role'] = $user ? $user['role'] : 'user';
        }

        return $pegawai;
    }

    public function getPegawaiByEmail($email)
    {
        $sql = "SELECT p.*, jk.nama_kategori, jk.jam_masuk as sch_masuk, jk.jam_pulang as sch_pulang, jk.hari_libur
                FROM sdm_pegawai p
                LEFT JOIN sdm_jam_kerja jk ON p.id_jam_kerja = jk.id
                WHERE p.email_institusi = :email LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['email' => $email]);
        $res = $stmt->fetch();
        $this->handleSensitiveData($res, true); // Decrypt
        return $res;
    }

    public function getPegawaiById($id)
    {
        $sql = "SELECT * FROM sdm_pegawai WHERE id_pegawai = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $res = $stmt->fetch();
        $this->handleSensitiveData($res, true); // Decrypt
        return $res;
    }

    public function savePegawai($data)
    {
        $nip = $data['nip'] ?? '';
        $existing = null;

        // PRIORITAS: Cari berdasarkan ID Pegawai (Primary Key riil)
        $idPegawai = $data['id_pegawai'] ?? null;
        if ($idPegawai) {
            $existing = $this->getPegawaiById($idPegawai);
        } else {
            // Jika ID tidak ada, baru cari berdasarkan NIP (Context: Add Mode atau Import)
            $hiddenNip = $data['nip_hidden'] ?? $nip;
            if ($hiddenNip) {
                $existing = $this->getPegawaiByNip($hiddenNip);
            }
        }

        $fields = [
            'nip', 'nik', 'gelar_depan', 'nama_lengkap', 'gelar_belakang',
            'email_institusi', 'gender', 'tempat_lahir', 'tgl_lahir',
            'status_nikah', 'gol_darah', 'wa', 'kategori_pegawai', 'id_jam_kerja',
            'status_pegawai', 'link_ktp', 'alamat_ktp', 'alamat_domisili',
            'npwp', 'bank_name', 'no_rekening', 'bpjs_tk', 'bpjs_kes', 'foto_profil',
            'pin_fingerspot', 'is_active'
        ];

        if ($existing) {
            // UPDATE
            $setParts = [];
            $params = [];
            foreach ($fields as $field) {
                if (isset($data[$field])) {
                    $setParts[] = "`$field` = :$field";
                    $value = $data[$field];
                    if ($field === 'id_jam_kerja' && empty($value)) $value = null;
                    $params[$field] = $value;
                }
            }
            if (empty($setParts)) return false;

            $this->handleSensitiveData($params, false); // Encrypt before save
            $params['id'] = $existing['id_pegawai'];
            $sql = "UPDATE sdm_pegawai SET " . implode(', ', $setParts) . " WHERE id_pegawai = :id";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute($params);
        } else {
            // INSERT
            // Check Duplicate NIP
            $sqlCheck = "SELECT COUNT(*) FROM sdm_pegawai WHERE nip = ?";
            $stmtCheck = $this->db->prepare($sqlCheck);
            $stmtCheck->execute([$nip]);
            if ($stmtCheck->fetchColumn() > 0) {
                throw new \Exception("NIP '$nip' sudah terdaftar di sistem.");
            }

            // Check Duplicate Email
            if (!empty($data['email_institusi'])) {
                $sqlCheckEmail = "SELECT COUNT(*) FROM sdm_pegawai WHERE email_institusi = ?";
                $stmtCheckEmail = $this->db->prepare($sqlCheckEmail);
                $stmtCheckEmail->execute([$data['email_institusi']]);
                if ($stmtCheckEmail->fetchColumn() > 0) {
                    throw new \Exception("Email '{$data['email_institusi']}' sudah terdaftar.");
                }
            }

            $insertFields = [];
            $insertPlaceholders = [];
            $params = [];
            foreach ($fields as $field) {
                if (isset($data[$field]) && ($data[$field] !== '' || $field === 'id_jam_kerja')) {
                    $insertFields[] = "`$field`";
                    $insertPlaceholders[] = ":$field";
                    $value = $data[$field];
                    if ($field === 'id_jam_kerja' && empty($value)) $value = null;
                    $params[$field] = $value;
                }
            }
            if (empty($insertFields)) return false;

            $this->handleSensitiveData($params, false); // Encrypt before save

            $sql = "INSERT INTO sdm_pegawai (" . implode(', ', $insertFields) . ") VALUES (" . implode(', ', $insertPlaceholders) . ")";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $newId = $this->db->lastInsertId();
            if ($newId) $this->syncEmployeeStatus($newId);
            return $newId;
        }
    }

    public function deletePegawai($nip)
    {
        $pegawai = $this->getPegawaiByNip($nip);
        if (!$pegawai) return false;
        
        $email = $pegawai['email_institusi'];
        
        // Hapus dari sistem SDM (Tabel sdm_users akan terhapus otomatis via CASCADE)
        $sql = "DELETE FROM sdm_pegawai WHERE nip = :nip";
        $stmt = $this->db->prepare($sql);
        $res = $stmt->execute(['nip' => $nip]);
        
        return $res;
        
        return $res;
    }

    public function archivePegawai($nip)
    {
        $sql = "UPDATE sdm_pegawai SET is_active = 0 WHERE nip = :nip";
        $stmt = $this->db->prepare($sql);
        $res = $stmt->execute(['nip' => $nip]);
        
        // Nonaktifkan juga akses login
        try {
            $pegawai = $this->getPegawaiByNip($nip);
            if ($pegawai) {
                $sqlUser = "DELETE FROM sdm_users WHERE id_pegawai = :id";
                $stmtUser = $this->db->prepare($sqlUser);
                $stmtUser->execute(['id' => $pegawai['id_pegawai']]);
            }
        } catch (\Exception $e) {}

        return $res;
    }

    // ============================================================
    // PENDIDIKAN - CRUD
    // ============================================================

    public function getPendidikanByPegawai($idPegawai)
    {
        $sql = "SELECT * FROM sdm_pendidikan WHERE id_pegawai = :id ORDER BY tahun_lulus DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $idPegawai]);
        return $stmt->fetchAll();
    }

    public function savePendidikan($data)
    {
        $id = $data['id_pendidikan'] ?? '';

        if ($id) {
            // UPDATE
            $sql = "UPDATE sdm_pendidikan SET 
                        jenjang = :jenjang, institusi = :institusi, jurusan = :jurusan, 
                        tahun_lulus = :tahun_lulus, file_ijazah = :file_ijazah
                    WHERE id_pendidikan = :id";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                'jenjang'      => $data['jenjang'] ?? '',
                'institusi'    => $data['institusi'] ?? '',
                'jurusan'      => $data['jurusan'] ?? '',
                'tahun_lulus'  => $data['tahun_lulus'] ?? '',
                'file_ijazah'  => $data['file_ijazah'] ?? null,
                'id'           => $id
            ]);
        } else {
            // INSERT
            $sql = "INSERT INTO sdm_pendidikan (id_pegawai, jenjang, institusi, jurusan, tahun_lulus, file_ijazah)
                    VALUES (:id_pegawai, :jenjang, :institusi, :jurusan, :tahun_lulus, :file_ijazah)";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                'id_pegawai'   => $data['id_pegawai'] ?? 0,
                'jenjang'      => $data['jenjang'] ?? '',
                'institusi'    => $data['institusi'] ?? '',
                'jurusan'      => $data['jurusan'] ?? '',
                'tahun_lulus'  => $data['tahun_lulus'] ?? '',
                'file_ijazah'  => $data['file_ijazah'] ?? null,
            ]);
        }
    }

    public function getPendidikanById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM sdm_pendidikan WHERE id_pendidikan = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    public function deletePendidikan($id)
    {
        $sql = "DELETE FROM sdm_pendidikan WHERE id_pendidikan = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    // ============================================================
    // RIWAYAT JABATAN - CRUD
    // ============================================================

    public function getJabatanByPegawai($idPegawai)
    {
        $sql = "SELECT rj.*, mj.nama_jabatan, mu.nama_unit 
                FROM sdm_riwayat_jabatan rj
                JOIN sdm_master_jabatan mj ON rj.id_jabatan = mj.id_jabatan
                JOIN sdm_master_unit mu ON rj.id_unit = mu.id_unit
                WHERE rj.id_pegawai = :id
                ORDER BY rj.status_aktif DESC, rj.tgl_mulai DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $idPegawai]);
        return $stmt->fetchAll();
    }

    public function getJabatanAktif($idPegawai)
    {
        $sql = "SELECT rj.*, mj.nama_jabatan, mu.nama_unit 
                FROM sdm_riwayat_jabatan rj
                JOIN sdm_master_jabatan mj ON rj.id_jabatan = mj.id_jabatan
                JOIN sdm_master_unit mu ON rj.id_unit = mu.id_unit
                WHERE rj.id_pegawai = :id AND rj.status_aktif = 1
                ORDER BY rj.is_utama DESC, rj.tgl_mulai DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $idPegawai]);
        return $stmt->fetchAll();
    }

    public function getRiwayatJabatan($idPegawai)
    {
        $sql = "SELECT rj.*, mj.nama_jabatan, mu.nama_unit 
                FROM sdm_riwayat_jabatan rj
                JOIN sdm_master_jabatan mj ON rj.id_jabatan = mj.id_jabatan
                JOIN sdm_master_unit mu ON rj.id_unit = mu.id_unit
                WHERE rj.id_pegawai = :id AND rj.status_aktif = 0
                ORDER BY rj.tgl_selesai DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $idPegawai]);
        return $stmt->fetchAll();
    }

    public function saveJabatan($data)
    {
        $id = $data['id_riwayat'] ?? '';
        $actionType = $data['action_type'] ?? 'add';

        if ($id && ($actionType === 'edit' || $actionType === 'stop')) {
            // UPDATE
            $sql = "UPDATE sdm_riwayat_jabatan SET 
                        id_unit = :id_unit, id_jabatan = :id_jabatan, is_utama = :is_utama,
                        tgl_mulai = :tgl_mulai, tgl_selesai = :tgl_selesai,
                        alasan_berhenti = :alasan_berhenti,
                        link_sk = :link_sk, link_jobdesk = :link_jobdesk,
                        status_aktif = :status_aktif
                    WHERE id_riwayat = :id";
            $stmt = $this->db->prepare($sql);
            $res = $stmt->execute([
                'id_unit'          => $data['id_unit'] ?? 0,
                'id_jabatan'       => $data['id_jabatan'] ?? 0,
                'is_utama'         => $data['is_utama'] ?? 0,
                'tgl_mulai'        => $data['tgl_mulai'] ?? null,
                'tgl_selesai'      => $data['tgl_selesai'] ?: null,
                'alasan_berhenti'  => $data['alasan_berhenti'] ?? null,
                'link_sk'          => $data['link_sk'] ?? null,
                'link_jobdesk'     => $data['link_jobdesk'] ?? null,
                'status_aktif'     => $data['status_aktif'] ?? 1,
                'id'               => $id
            ]);
            if ($res) $this->syncEmployeeStatus($data['id_pegawai']);
            return $res;
        } else {
            // INSERT
            $id_jabatan = $data['id_jabatan'] ?? null;
            if ($id_jabatan === '') $id_jabatan = null;

            $sql = "INSERT INTO sdm_riwayat_jabatan (id_pegawai, id_unit, id_jabatan, is_utama, tgl_mulai, link_sk, link_jobdesk, status_aktif)
                    VALUES (:id_pegawai, :id_unit, :id_jabatan, :is_utama, :tgl_mulai, :link_sk, :link_jobdesk, 1)";
            $stmt = $this->db->prepare($sql);
            $res = $stmt->execute([
                'id_pegawai'  => $data['id_pegawai'] ?? 0,
                'id_unit'     => $data['id_unit'] ?? 0,
                'id_jabatan'  => $id_jabatan,
                'is_utama'    => $data['is_utama'] ?? 0,
                'tgl_mulai'   => $data['tgl_mulai'] ?? null,
                'link_sk'     => $data['link_sk'] ?? null,
                'link_jobdesk'=> $data['link_jobdesk'] ?? null,
            ]);
            if ($res) $this->syncEmployeeStatus($data['id_pegawai']);
            return $res;
        }
    }

    public function deleteJabatan($id)
    {
        // Ambil ID pegawai dulu sebelum hapus
        $stmt = $this->db->prepare("SELECT id_pegawai FROM sdm_riwayat_jabatan WHERE id_riwayat = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        $idPegawai = $row['id_pegawai'] ?? 0;

        $sql = "DELETE FROM sdm_riwayat_jabatan WHERE id_riwayat = :id";
        $stmt = $this->db->prepare($sql);
        $res = $stmt->execute(['id' => $id]);

        if ($res && $idPegawai) $this->syncEmployeeStatus($idPegawai);
        return $res;
    }

    private function syncEmployeeStatus($idPegawai)
    {
        if (!$idPegawai) return;
        $sql = "UPDATE sdm_pegawai 
                SET is_active = (
                    SELECT IF(COUNT(*) > 0, 1, 0) 
                    FROM sdm_riwayat_jabatan 
                    WHERE id_pegawai = :id1 AND status_aktif = 1
                )
                WHERE id_pegawai = :id2";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id1' => $idPegawai, 'id2' => $idPegawai]);
    }

    // ============================================================
    // KELUARGA - CRUD
    // ============================================================

    public function getKeluargaByPegawai($idPegawai)
    {
        $sql = "SELECT * FROM sdm_keluarga WHERE id_pegawai = :id ORDER BY hubungan, tanggal_lahir";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $idPegawai]);
        return $stmt->fetchAll();
    }

    public function saveKeluarga($data)
    {
        $id = $data['id_keluarga'] ?? '';

        if ($id) {
            // UPDATE
            $sql = "UPDATE sdm_keluarga SET 
                        nama = :nama, hubungan = :hubungan, gender = :gender,
                        tempat_lahir = :tempat_lahir, tanggal_lahir = :tanggal_lahir
                    WHERE id_keluarga = :id";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                'nama'          => $data['nama'] ?? '',
                'hubungan'      => $data['hubungan'] ?? '',
                'gender'        => $data['gender'] ?? 'L',
                'tempat_lahir'  => $data['tempat_lahir'] ?? null,
                'tanggal_lahir' => $data['tanggal_lahir'] ?: null,
                'id'            => $id
            ]);
        } else {
            // INSERT
            $sql = "INSERT INTO sdm_keluarga (id_pegawai, nama, hubungan, gender, tempat_lahir, tanggal_lahir)
                    VALUES (:id_pegawai, :nama, :hubungan, :gender, :tempat_lahir, :tanggal_lahir)";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                'id_pegawai'    => $data['id_pegawai'] ?? 0,
                'nama'          => $data['nama'] ?? '',
                'hubungan'      => $data['hubungan'] ?? '',
                'gender'        => $data['gender'] ?? 'L',
                'tempat_lahir'  => $data['tempat_lahir'] ?? null,
                'tanggal_lahir' => $data['tanggal_lahir'] ?: null,
            ]);
        }
    }

    public function getKeluargaById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM sdm_keluarga WHERE id_keluarga = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    public function deleteKeluarga($id)
    {
        $sql = "DELETE FROM sdm_keluarga WHERE id_keluarga = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    // ============================================================
    // MASTER DATA (untuk dropdown)
    // ============================================================

    public function getAllUnit()
    {
        // Get units in hierarchical tree order
        $sql = "WITH RECURSIVE unit_tree AS (
                    SELECT *, CAST(LPAD(id_unit, 5, '0') AS CHAR(255)) AS path
                    FROM sdm_master_unit
                    WHERE parent_id IS NULL OR parent_id = 0
                    UNION ALL
                    SELECT u.*, CONCAT(ut.path, '.', LPAD(u.id_unit, 5, '0'))
                    FROM sdm_master_unit u
                    JOIN unit_tree ut ON u.parent_id = ut.id_unit
                )
                SELECT * FROM unit_tree ORDER BY path";
        return $this->db->query($sql)->fetchAll();
    }

    public function getAllJabatan()
    {
        $sql = "SELECT * FROM sdm_master_jabatan ORDER BY level_hirarki, nama_jabatan";
        return $this->db->query($sql)->fetchAll();
    }

    public function saveMasterJabatan($data)
    {
        $id = $data['id_jabatan'] ?? null;
        if ($id && is_numeric($id)) {
            // UPDATE
            $sql = "UPDATE sdm_master_jabatan SET 
                    nama_jabatan = :nama, 
                    level_hirarki = :lv, 
                    tupoksi_template = :tupoksi 
                    WHERE id_jabatan = :id";
            $stmt = $this->db->prepare($sql);
            $params = [
                'nama' => $data['nama_jabatan'],
                'lv' => (int)$data['level_hirarki'],
                'tupoksi' => $data['tupoksi_template'] ?? '',
                'id' => $id
            ];
            
            // Debug Log
            error_log("MASTER JABATAN UPDATE - ID: $id, Params: " . json_encode($params));

            // Jika kategori disertakan (misal via modal di masa depan), masukkan dalam update
            if (isset($data['kategori'])) {
                // Re-build SQL precisely
                $sql = "UPDATE sdm_master_jabatan SET 
                        nama_jabatan = :nama, 
                        kategori = :kat,
                        level_hirarki = :lv, 
                        tupoksi_template = :tupoksi 
                        WHERE id_jabatan = :id";
                $params['kat'] = $data['kategori'];
                $stmt = $this->db->prepare($sql);
            }

            return $stmt->execute($params);
        } else {
            // INSERT
            $sql = "INSERT INTO sdm_master_jabatan (nama_jabatan, kategori, level_hirarki, tupoksi_template) 
                    VALUES (:nama, :kat, :lv, :tupoksi)";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                'nama' => $data['nama_jabatan'],
                'kat' => $data['kategori'] ?? 'Pelaksana',
                'lv' => (int)($data['level_hirarki'] ?? 4),
                'tupoksi' => $data['tupoksi_template'] ?? ''
            ]);
        }
    }

    public function saveMasterUnit($data)
    {
        $id = $data['id_unit'] ?? null;
        if ($id && is_numeric($id)) {
            // UPDATE
            $sql = "UPDATE sdm_master_unit SET 
                    nama_unit = :nama, 
                    kode_unit = :kode, 
                    level_unit = :lv, 
                    parent_id = :parent 
                    WHERE id_unit = :id";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                'nama'   => $data['nama_unit'],
                'kode'   => $data['kode_unit'],
                'lv'     => $data['level_unit'],
                'parent' => !empty($data['parent_id']) ? $data['parent_id'] : null,
                'id'     => $id
            ]);
        } else {
            // INSERT
            $sql = "INSERT INTO sdm_master_unit (nama_unit, kode_unit, level_unit, parent_id) 
                    VALUES (:nama, :kode, :lv, :parent)";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                'nama'   => $data['nama_unit'],
                'kode'   => $data['kode_unit'],
                'lv'     => $data['level_unit'],
                'parent' => !empty($data['parent_id']) ? $data['parent_id'] : null
            ]);
        }
    }

    public function deleteMasterUnit($id)
    {
        $sql = "DELETE FROM sdm_master_unit WHERE id_unit = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    public function deleteMasterJabatan($id)
    {
        $sql = "DELETE FROM sdm_master_jabatan WHERE id_jabatan = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    // ============================================================
    // LAPORAN & REKAPITULASI
    // ============================================================

    public function getPresenceReport($month, $year, $unit_id = null, $search = null)
    {
        $where = "WHERE p.nip != '" . Security::$admin_root_nip . "'";
        $params = [
            'month_str' => "$year-$month-%"
        ];

        if ($unit_id) {
            $where .= " AND rj.id_unit = :unit";
            $params['unit'] = $unit_id;
        }

        if ($search) {
            $where .= " AND (p.nama_lengkap LIKE :search OR p.nip LIKE :search)";
            $params['search'] = "%$search%";
        }

        $sql = "SELECT p.id_pegawai, p.nip, p.nama_lengkap, mu.nama_unit,
                (SELECT COUNT(*) FROM sdm_presensi_log WHERE id_pegawai = p.id_pegawai 
                 AND tgl_presensi LIKE :month_str AND status_kehadiran IN ('Hadir', 'Terlambat', 'Pulang Cepat', 'Dinas Luar')) as count_hadir,
                (SELECT COUNT(*) FROM sdm_presensi_log WHERE id_pegawai = p.id_pegawai 
                 AND tgl_presensi LIKE :month_str AND status_kehadiran = 'Izin') as count_izin,
                (SELECT COUNT(*) FROM sdm_presensi_log WHERE id_pegawai = p.id_pegawai 
                 AND tgl_presensi LIKE :month_str AND status_kehadiran = 'Cuti') as count_cuti,
                (SELECT COUNT(*) FROM sdm_presensi_log WHERE id_pegawai = p.id_pegawai 
                 AND tgl_presensi LIKE :month_str AND status_kehadiran = 'Alpha') as count_alpha,
                (SELECT SUM(CASE 
                    WHEN jam_masuk > jk.jam_masuk 
                    THEN TIME_TO_SEC(TIMEDIFF(jam_masuk, jk.jam_masuk)) / 3600
                    ELSE 0 END) FROM sdm_presensi_log WHERE id_pegawai = p.id_pegawai AND tgl_presensi LIKE :month_str) as total_late
                FROM sdm_pegawai p
                LEFT JOIN sdm_riwayat_jabatan rj ON p.id_pegawai = rj.id_pegawai AND rj.status_aktif = 1 AND rj.is_utama = 1
                LEFT JOIN sdm_master_unit mu ON rj.id_unit = mu.id_unit
                LEFT JOIN sdm_jam_kerja jk ON jk.id = IFNULL(p.id_jam_kerja, (SELECT id FROM sdm_jam_kerja WHERE is_default = 1 LIMIT 1))
                $where
                GROUP BY p.id_pegawai
                ORDER BY p.nama_lengkap ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getEvaluationReport($month = null, $year = null, $unit_id = null, $search = null)
    {
        // Simple logic for evaluation: Get the latest session or by period (if applicable)
        $activeSesi = "SELECT id_sesi FROM sdm_evaluasi_sesi ORDER BY id_sesi DESC LIMIT 1";
        $sesiId = $this->db->query($activeSesi)->fetch()['id_sesi'] ?? 0;

        if (!$sesiId) return [];

        $where = "WHERE p.nip != '" . Security::$admin_root_nip . "'";
        $params = ['sesi' => $sesiId];

        if ($unit_id) {
            $where .= " AND rj.id_unit = :unit";
            $params['unit'] = $unit_id;
        }

        if ($search) {
            $where .= " AND (p.nama_lengkap LIKE :search OR p.nip LIKE :search)";
            $params['search'] = "%$search%";
        }

        // Aggregate average scores per aspect and total
        $sql = "SELECT p.id_pegawai, p.nip, p.nama_lengkap, mu.nama_unit,
                AVG(CASE WHEN i.aspek_penilaian = 'Kedisiplinan' THEN n.skor_angka END) as avg_kedisiplinan,
                AVG(CASE WHEN i.aspek_penilaian = 'Kompetensi' THEN n.skor_angka END) as avg_kompetensi,
                AVG(CASE WHEN i.aspek_penilaian = 'Loyalitas' THEN n.skor_angka END) as avg_loyalitas,
                AVG(n.skor_angka) as final_score
                FROM sdm_evaluasi_nilai n
                JOIN sdm_pegawai p ON n.id_pegawai_dinilai = p.id_pegawai
                JOIN sdm_evaluasi_instrumen i ON n.id_soal = i.id_soal
                LEFT JOIN sdm_riwayat_jabatan rj ON p.id_pegawai = rj.id_pegawai AND rj.status_aktif = 1 AND rj.is_utama = 1
                LEFT JOIN sdm_master_unit mu ON rj.id_unit = mu.id_unit
                $where AND n.id_sesi = :sesi
                GROUP BY p.id_pegawai, p.nip, p.nama_lengkap, mu.nama_unit
                ORDER BY final_score DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ============================================================
    // STATISTIK DASHBOARD
    // ============================================================

    public function getStats()
    {
        $stats = [];

        // Total Pegawai (Semua Data Terdaftar)
        $stmt = $this->db->query("SELECT COUNT(*) as total FROM sdm_pegawai WHERE nip != '" . Security::$admin_root_nip . "'");
        $stats['total_pegawai'] = $stmt->fetch()['total'];
        $stats['pegawai_aktif_sdm'] = $stats['total_pegawai'];

        // Gender & Kategori Counts (Semua Pegawai)
        $stmt = $this->db->query("SELECT kategori_pegawai, gender, COUNT(*) as total FROM sdm_pegawai WHERE nip != '" . Security::$admin_root_nip . "' GROUP BY kategori_pegawai, gender");
        $genderData = $stmt->fetchAll();
        
        $stats['dosen_l'] = 0; $stats['dosen_p'] = 0;
        $stats['tendik_l'] = 0; $stats['tendik_p'] = 0;

        foreach ($genderData as $row) {
            $cat = $row['kategori_pegawai'] ?? 'Tendik';
            $gen = ($row['gender'] == 'P' || $row['gender'] == 'Perempuan') ? 'P' : 'L';
            if ($cat === 'Dosen') {
                if ($gen === 'L') $stats['dosen_l'] = $row['total'];
                else $stats['dosen_p'] = $row['total'];
            } else {
                if ($gen === 'L') $stats['tendik_l'] = $row['total'];
                else $stats['tendik_p'] = $row['total'];
            }
        }

        $stats['dosen_total'] = $stats['dosen_l'] + $stats['dosen_p'];
        $stats['tendik_total'] = $stats['tendik_l'] + $stats['tendik_p'];

        // Education Counts: Hitung pendidikan tertinggi per pegawai
        $sqlEdu = "SELECT latest_jenjang as jenjang, COUNT(*) as total
                  FROM (
                      SELECT id_pegawai, 
                      SUBSTRING_INDEX(GROUP_CONCAT(jenjang ORDER BY CASE 
                          WHEN jenjang = 'S3' THEN 5 
                          WHEN jenjang = 'S2' THEN 4 
                          WHEN jenjang = 'S1' THEN 3 
                          WHEN jenjang = 'D3' THEN 2 
                          WHEN jenjang = 'SMA' THEN 1 
                          ELSE 0 END DESC), ',', 1) as latest_jenjang
                      FROM sdm_pendidikan
                      GROUP BY id_pegawai
                  ) as sub
                  GROUP BY latest_jenjang";
        $stmt = $this->db->query($sqlEdu);
        $eduData = $stmt->fetchAll();
        $stats['edu'] = ['S3' => 0, 'S2' => 0, 'S1' => 0, 'D3' => 0, 'SMA' => 0];
        foreach ($eduData as $row) {
            $j = trim($row['jenjang']);
            if (isset($stats['edu'][$j])) {
                $stats['edu'][$j] = $row['total'];
            }
        }

        // Hadir Hari Ini
        $stmt = $this->db->query("SELECT COUNT(*) as total FROM sdm_presensi_log WHERE tgl_presensi = CURRENT_DATE() AND id_pegawai NOT IN (SELECT id_pegawai FROM sdm_pegawai WHERE nip = '" . Security::$admin_root_nip . "')");
        $stats['hadir'] = $stmt->fetch()['total'];

        // Izin Aktif (Pending Approval)
        $stmt = $this->db->query("SELECT COUNT(*) as total FROM sdm_izin WHERE status = 'Pending'");
        $stats['izin'] = $stmt->fetch()['total'];

        $stmtIzinOnly = $this->db->query("SELECT COUNT(*) as total FROM sdm_izin WHERE status = 'Pending' AND jenis_izin NOT IN ('Cuti', 'Cuti Tahunan', 'Dinas Luar')");
        $stats['izin_pending_only'] = (int) $stmtIzinOnly->fetch()['total'];

        $stmtCutiOnly = $this->db->query("SELECT COUNT(*) as total FROM sdm_izin WHERE status = 'Pending' AND jenis_izin IN ('Cuti', 'Cuti Tahunan')");
        $stats['cuti_pending_only'] = (int) $stmtCutiOnly->fetch()['total'];

        return $stats;
    }

    public function getUserStats($id_pegawai)
    {
        $stats = [];
        $currentMonth = date('m');
        $currentYear = date('Y');
        $monthStr = "$currentYear-$currentMonth-%";

        // 1. Kehadiran Bulan Ini (Count days with log OR specific status)
        $sqlHadir = "SELECT COUNT(*) as total FROM sdm_presensi_log 
                     WHERE id_pegawai = :id AND tgl_presensi LIKE :month 
                     AND (status_kehadiran IN ('Hadir', 'Terlambat', 'Pulang Cepat', 'Dinas Luar') 
                          OR jam_masuk IS NOT NULL OR jam_pulang IS NOT NULL)";
        $stmt = $this->db->prepare($sqlHadir);
        $stmt->execute(['id' => $id_pegawai, 'month' => $monthStr]);
        $countHadir = (int)$stmt->fetch()['total'];
        $stats['count_hadir'] = $countHadir; // Total hari hadir
        $stats['count_hadir_persen'] = round(($countHadir / 22) * 100); // Asumsi 22 hari kerja

        // 2. Izin Bulan Ini (Approved non-Cuti/Dinas Luar permits - hitung jumlah hari)
        $sqlIzin = "SELECT COALESCE(SUM(DATEDIFF(tgl_selesai, tgl_mulai) + 1), 0) as total FROM sdm_izin 
                    WHERE id_pegawai = :id AND tgl_mulai LIKE :month 
                    AND status = 'Approved' AND jenis_izin NOT IN ('Cuti', 'Cuti Tahunan', 'Dinas Luar')";
        $stmt = $this->db->prepare($sqlIzin);
        $stmt->execute(['id' => $id_pegawai, 'month' => $monthStr]);
        $stats['count_izin'] = (int)$stmt->fetch()['total'];

        // 3. Sisa Cuti Tahunan (Assuming 12 days per year)
        $sqlCuti = "SELECT SUM(DATEDIFF(tgl_selesai, tgl_mulai) + 1) as total 
                    FROM sdm_izin 
                    WHERE id_pegawai = :id AND status = 'Approved' 
                    AND jenis_izin IN ('Cuti', 'Cuti Tahunan') AND tgl_mulai LIKE :year";
        $stmt = $this->db->prepare($sqlCuti);
        $stmt->execute(['id' => $id_pegawai, 'year' => "$currentYear-%"]);
        $cutiTaken = (int)$stmt->fetch()['total'];
        $stats['max_cuti'] = 12;
        $stats['sisa_cuti'] = max(0, 12 - $cutiTaken);

        // 3b. Pending status check
        $stats['has_pending_izin'] = !empty($this->hasPendingIzin($id_pegawai, 'Izin'));
        $stats['has_pending_cuti'] = !empty($this->hasPendingIzin($id_pegawai, 'Cuti'));
        $stats['locked_dates'] = $this->getUserLockedDates($id_pegawai);

        // 4. Today's Presence
        $sqlToday = "SELECT pl.*, 
                            mm1.nama_mesin as mesin_masuk, 
                            mm2.nama_mesin as mesin_pulang,
                            loc1.nama_lokasi as lokasi_masuk, 
                            loc2.nama_lokasi as lokasi_pulang
                     FROM sdm_presensi_log pl
                     LEFT JOIN sdm_fingerspot_mesin mm1 ON pl.id_mesin_masuk = mm1.id
                     LEFT JOIN sdm_fingerspot_mesin mm2 ON pl.id_mesin_pulang = mm2.id
                     LEFT JOIN sdm_presensi_lokasi loc1 ON pl.id_lokasi_masuk = loc1.id_lokasi
                     LEFT JOIN sdm_presensi_lokasi loc2 ON pl.id_lokasi_pulang = loc2.id_lokasi
                     WHERE pl.id_pegawai = :id AND pl.tgl_presensi = CURRENT_DATE() LIMIT 1";
        $stmt = $this->db->prepare($sqlToday);
        $stmt->execute(['id' => $id_pegawai]);
        $stats['today'] = $stmt->fetch();

        // 5. Recent Izin (Limit 3)
        $sqlRecentIzin = "SELECT * FROM sdm_izin WHERE id_pegawai = :id ORDER BY tgl_pengajuan DESC LIMIT 3";
        $stmt = $this->db->prepare($sqlRecentIzin);
        $stmt->execute(['id' => $id_pegawai]);
        $stats['recent_izin'] = $stmt->fetchAll();

        return $stats;
    }

    public function getUserTrendPresence($id_pegawai)
    {
        $dates = [];
        $dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        for ($i = 6; $i >= 0; $i--) {
            $dates[] = date('Y-m-d', strtotime("-$i days"));
        }

        $labels = [];
        $data = [];

        foreach ($dates as $date) {
            $labels[] = $dayNames[date('w', strtotime($date))];
            $stmt = $this->db->prepare("SELECT status_kehadiran FROM sdm_presensi_log WHERE id_pegawai = :id AND tgl_presensi = :date LIMIT 1");
            $stmt->execute(['id' => $id_pegawai, 'date' => $date]);
            $res = $stmt->fetch();
            
            if (!$res) $data[] = 0;
            else if (in_array($res['status_kehadiran'], ['Hadir', 'Tepat Waktu', 'Dinas Luar'])) $data[] = 1;
            else if ($res['status_kehadiran'] == 'Terlambat') $data[] = 0.7;
            else if (in_array($res['status_kehadiran'], ['Izin', 'Sakit', 'Cuti'])) $data[] = 0.5;
            else $data[] = 0;
        }

        return ['labels' => $labels, 'data' => $data];
    }

    public function getPresensiHistory($id_pegawai, $month = null, $year = null)
    {
        $month = $month ?: date('m');
        $year = $year ?: date('Y');
        $monthStr = "$year-$month-%";

        $sql = "SELECT pl.*, 
                       mm1.nama_mesin as mesin_masuk, 
                       mm2.nama_mesin as mesin_pulang,
                       loc1.nama_lokasi as lokasi_masuk,
                       loc2.nama_lokasi as lokasi_pulang
                FROM sdm_presensi_log pl
                LEFT JOIN sdm_fingerspot_mesin mm1 ON pl.id_mesin_masuk = mm1.id
                LEFT JOIN sdm_fingerspot_mesin mm2 ON pl.id_mesin_pulang = mm2.id
                LEFT JOIN sdm_presensi_lokasi loc1 ON pl.id_lokasi_masuk = loc1.id_lokasi
                LEFT JOIN sdm_presensi_lokasi loc2 ON pl.id_lokasi_pulang = loc2.id_lokasi
                WHERE pl.id_pegawai = :id AND pl.tgl_presensi LIKE :month
                ORDER BY pl.tgl_presensi DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id_pegawai, 'month' => $monthStr]);
        return $stmt->fetchAll();
    }

    public function getTrendPresence()
    {
        $dates = [];
        $dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        
        for ($i = 6; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-$i days"));
            $dates[] = $d;
        }

        $labels = [];
        $hadirData = [];
        $izinData = [];

        foreach ($dates as $date) {
            $labels[] = $dayNames[date('w', strtotime($date))];
            
            // Count Hadir (Log based)
            $sqlHadir = "SELECT COUNT(*) as total FROM sdm_presensi_log 
                         WHERE tgl_presensi = :date_h 
                         AND status_kehadiran IN ('Hadir', 'Terlambat', 'Pulang Cepat', 'Dinas Luar')";
            $stmt = $this->db->prepare($sqlHadir);
            $stmt->execute(['date_h' => $date]);
            $hadirData[] = (int)$stmt->fetch()['total'] ?: 0;

            // Count Izin/Sakit
            $sqlIzin = "SELECT COUNT(*) as total FROM sdm_presensi_log 
                        WHERE tgl_presensi = :date_i 
                        AND (status_kehadiran IN ('Izin', 'Sakit') 
                        OR id_pegawai IN (SELECT id_pegawai FROM sdm_izin WHERE :date_sub BETWEEN tgl_mulai AND tgl_selesai AND status = 'Approved'))";
            $stmt = $this->db->prepare($sqlIzin);
            $stmt->execute(['date_i' => $date, 'date_sub' => $date]);
            $izinData[] = (int)$stmt->fetch()['total'] ?: 0;
        }

        return [
            'labels' => $labels,
            'hadir' => $hadirData,
            'izin' => $izinData
        ];
    }

    public function savePresenceCorrection($data)
    {
        $id_pegawai = (int)($data['id_pegawai'] ?? 0);
        $tgl = $data['tgl_presensi'] ?? date('Y-m-d');
        $newStatus = $data['status_kehadiran'] ?? 'Hadir';
        if ($newStatus === 'Sakit') {
            $newStatus = 'Izin';
        }
        
        // 1. Cek apakah sudah ada log untuk tanggal ini
        $sqlCheck = "SELECT * FROM sdm_presensi_log WHERE id_pegawai = :id AND tgl_presensi = :tgl LIMIT 1";
        $stmt = $this->db->prepare($sqlCheck);
        $stmt->execute(['id' => $id_pegawai, 'tgl' => $tgl]);
        $existing = $stmt->fetch();
        
        $oldStatus = $existing ? ($existing['status_kehadiran'] ?? '') : '';
        $catatan = ($data['alasan'] ?? '') . ' | ' . ($data['catatan_admin'] ?? '');

        // 2. SINKRONISASI DUA ARAH DENGAN SDM_IZIN & SALDO CUTI:
        // A. Jika status LAMA adalah Cuti/Izin/Sakit dan diubah ke status lain (misal Hadir / Alpha)
        if (in_array($oldStatus, ['Cuti', 'Izin', 'Sakit']) && $newStatus !== $oldStatus) {
            $this->handleCancelOrAdjustIzinOnCorrection($id_pegawai, $tgl, $oldStatus, $newStatus);
        }

        // B. Jika status BARU adalah Cuti/Izin dan status lama bukan status tersebut
        if (in_array($newStatus, ['Cuti', 'Izin']) && $newStatus !== $oldStatus) {
            $this->handleCreateOrSyncIzinOnCorrection($id_pegawai, $tgl, $newStatus, $data['alasan'] ?? '', $data['catatan_admin'] ?? '');
        }

        // 3. Tentukan jam masuk dan jam pulang
        $jamMasuk = !empty($data['jam_masuk']) ? $data['jam_masuk'] : null;
        $jamPulang = !empty($data['jam_pulang']) ? $data['jam_pulang'] : null;
        if (in_array($newStatus, ['Cuti', 'Izin', 'Alpha']) && empty($data['jam_masuk'])) {
            $jamMasuk = null;
        }
        if (in_array($newStatus, ['Cuti', 'Izin', 'Alpha']) && empty($data['jam_pulang'])) {
            $jamPulang = null;
        }

        // 4. Simpan perubahan ke sdm_presensi_log
        if ($existing) {
            // UPDATE
            $sql = "UPDATE sdm_presensi_log SET 
                        jam_masuk = :jam_masuk,
                        jam_pulang = :jam_pulang,
                        status_kehadiran = :status,
                        is_koreksi = 1,
                        catatan_admin = :catatan
                    WHERE id_presensi = :id_presensi";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                'jam_masuk'   => $jamMasuk,
                'jam_pulang'  => $jamPulang,
                'status'      => $newStatus,
                'catatan'     => $catatan,
                'id_presensi' => $existing['id_presensi']
            ]);
        } else {
            // INSERT (Input Manual)
            $sql = "INSERT INTO sdm_presensi_log (id_pegawai, tgl_presensi, jam_masuk, jam_pulang, status_kehadiran, is_koreksi, catatan_admin)
                    VALUES (:id, :tgl, :jam_masuk, :jam_pulang, :status, 1, :catatan)";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                'id'         => $id_pegawai,
                'tgl'        => $tgl,
                'jam_masuk'  => $jamMasuk,
                'jam_pulang' => $jamPulang,
                'status'     => $newStatus,
                'catatan'    => $catatan
            ]);
        }
    }

    /**
     * Membatalkan atau menyesuaikan entri sdm_izin ketika log presensi diubah dari Cuti/Izin menjadi Hadir/Alpha
     * Menjamin saldo cuti tahunan otomatis dikembalikan ke pegawai.
     */
    public function handleCancelOrAdjustIzinOnCorrection($id_pegawai, $tgl, $oldStatus, $newStatus)
    {
        $stmt = $this->db->prepare("SELECT * FROM sdm_izin 
                                     WHERE id_pegawai = ? AND status = 'Approved' 
                                     AND ? BETWEEN tgl_mulai AND tgl_selesai 
                                     ORDER BY id_izin DESC LIMIT 1");
        $stmt->execute([$id_pegawai, $tgl]);
        $izin = $stmt->fetch();
        if (!$izin) return;

        $idIzin = (int)$izin['id_izin'];
        $tglMulai = $izin['tgl_mulai'];
        $tglSelesai = $izin['tgl_selesai'];

        if ($tglMulai === $tglSelesai && $tglMulai === $tgl) {
            // Jika izin hanya 1 hari pada tanggal ini: Ubah status menjadi Rejected agar saldo cuti kembali utuh
            $stmtUp = $this->db->prepare("UPDATE sdm_izin 
                                          SET status = 'Rejected', 
                                              keterangan = CONCAT(COALESCE(keterangan,''), ' [Dibatalkan via Koreksi Presensi: diubah ke ', ?, ']') 
                                          WHERE id_izin = ?");
            $stmtUp->execute([$newStatus, $idIzin]);
        } elseif ($tgl === $tglMulai) {
            // Jika tanggal awal: geser tgl_mulai 1 hari ke depan (durasi cuti berkurang 1 hari)
            $newMulai = date('Y-m-d', strtotime('+1 day', strtotime($tgl)));
            $stmtUp = $this->db->prepare("UPDATE sdm_izin 
                                          SET tgl_mulai = ?, 
                                              keterangan = CONCAT(COALESCE(keterangan,''), ' [Tgl ', ?, ' diubah ke ', ?, ' via Koreksi Presensi]') 
                                          WHERE id_izin = ?");
            $stmtUp->execute([$newMulai, $tgl, $newStatus, $idIzin]);
        } elseif ($tgl === $tglSelesai) {
            // Jika tanggal akhir: geser tgl_selesai 1 hari ke belakang (durasi cuti berkurang 1 hari)
            $newSelesai = date('Y-m-d', strtotime('-1 day', strtotime($tgl)));
            $stmtUp = $this->db->prepare("UPDATE sdm_izin 
                                          SET tgl_selesai = ?, 
                                              keterangan = CONCAT(COALESCE(keterangan,''), ' [Tgl ', ?, ' diubah ke ', ?, ' via Koreksi Presensi]') 
                                          WHERE id_izin = ?");
            $stmtUp->execute([$newSelesai, $tgl, $newStatus, $idIzin]);
        } else {
            // Jika di tengah rentang izin: potong rentang pertama, dan buat rentang kedua untuk sisa harinya
            $prevDay = date('Y-m-d', strtotime('-1 day', strtotime($tgl)));
            $nextDay = date('Y-m-d', strtotime('+1 day', strtotime($tgl)));
            
            // Rentang 1: tgl_mulai s.d. kemarin
            $stmtUp = $this->db->prepare("UPDATE sdm_izin SET tgl_selesai = ? WHERE id_izin = ?");
            $stmtUp->execute([$prevDay, $idIzin]);

            // Rentang 2: besok s.d. tgl_selesai
            $stmtIn = $this->db->prepare("INSERT INTO sdm_izin (id_pegawai, jenis_izin, tgl_mulai, tgl_selesai, keterangan, status, approved_by, tgl_pengajuan, tgl_approve) 
                                          VALUES (?, ?, ?, ?, ?, 'Approved', ?, NOW(), NOW())");
            $stmtIn->execute([$id_pegawai, $izin['jenis_izin'], $nextDay, $tglSelesai, $izin['keterangan'], $izin['approved_by']]);
        }
    }

    /**
     * Membuat atau memastikan adanya entri sdm_izin ketika Admin memilih status Cuti/Izin/Sakit pada Koreksi Presensi
     * Menjamin saldo cuti otomatis terpotong sah dan ada jejak dokumen di menu Izin/Cuti.
     */
    public function handleCreateOrSyncIzinOnCorrection($id_pegawai, $tgl, $newStatus, $alasan = '', $catatanAdmin = '')
    {
        // Cek apakah sudah ada izin aktif di tanggal ini
        $stmt = $this->db->prepare("SELECT id_izin FROM sdm_izin 
                                     WHERE id_pegawai = ? AND status = 'Approved' 
                                     AND ? BETWEEN tgl_mulai AND tgl_selesai LIMIT 1");
        $stmt->execute([$id_pegawai, $tgl]);
        $existing = $stmt->fetch();
        if ($existing) return; // Sudah tercatat di sdm_izin

        $adminId = $_SESSION['user_id'] ?? null;
        $jenis = ($newStatus === 'Cuti') ? 'Cuti' : (($newStatus === 'Sakit') ? 'Sakit' : 'Izin');
        $keterangan = "Diinput via Koreksi Presensi Admin" . (!empty($alasan) ? " ($alasan)" : "") . (!empty($catatanAdmin) ? " - $catatanAdmin" : "");

        $stmtIn = $this->db->prepare("INSERT INTO sdm_izin (id_pegawai, jenis_izin, tgl_mulai, tgl_selesai, keterangan, status, approved_by, tgl_pengajuan, tgl_approve) 
                                      VALUES (?, ?, ?, ?, ?, 'Approved', ?, NOW(), NOW())");
        $stmtIn->execute([$id_pegawai, $jenis, $tgl, $tgl, $keterangan, $adminId]);
    }

    // ============================================================
    // PRESENSI
    // ============================================================
    
    /**
     * Sinkronisasi status Alpha untuk satu pegawai dalam rentang bulan tertentu.
     * Memasukkan data Alpha ke database jika tidak ada keterangan sama sekali.
     */
    public function syncUserAlphaRange($id_pegawai, $month, $year)
    {
        // 1. Dapatkan detail pegawai dan jam kerja (untuk hari libur)
        $sqlP = "SELECT p.id_pegawai, jk.hari_libur 
                 FROM sdm_pegawai p
                 LEFT JOIN sdm_jam_kerja jk ON p.id_jam_kerja = jk.id
                 WHERE p.id_pegawai = :id LIMIT 1";
        $stmtP = $this->db->prepare($sqlP);
        $stmtP->execute(['id' => $id_pegawai]);
        $pegawai = $stmtP->fetch();
        if (!$pegawai) return false;

        $adminHolidays = !empty($pegawai['hari_libur']) ? explode(',', $pegawai['hari_libur']) : ['Minggu'];
        $indoDays = [
            'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 
            'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
        ];

        // 2. Tentukan batas hari (sampai hari ini atau akhir bulan)
        $today = date('Y-m-d');
        if ($month == date('m') && $year == date('Y')) {
            $maxDay = (int)date('d');
        } else {
            $maxDay = (int)date('t', strtotime("$year-$month-01"));
        }

        // 3. Loop setiap hari
        for ($d = 1; $d <= $maxDay; $d++) {
            $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
            
            // Jangan sinkron hari ini atau masa depan (Alpha disinkronkan H-1)
            if ($dateStr >= $today) continue;

            $dayNameEn = date('l', strtotime($dateStr));
            $dayNameId = $indoDays[$dayNameEn];
            $isHoliday = in_array($dayNameId, $adminHolidays);

            // Jika hari libur, lewati (tidak perlu Alpha)
            if ($isHoliday) continue;

            // 4. Cek apakah sudah ada log (Hadir/Alpha/Izin)
            $stmtLog = $this->db->prepare("SELECT id_presensi FROM sdm_presensi_log WHERE id_pegawai = ? AND tgl_presensi = ?");
            $stmtLog->execute([$id_pegawai, $dateStr]);
            
            if (!$stmtLog->fetch()) {
                // 5. Cek apakah ada Izin/Cuti
                $stmtIzin = $this->db->prepare("SELECT id_izin FROM sdm_izin WHERE id_pegawai = ? AND status = 'Approved' AND ? BETWEEN tgl_mulai AND tgl_selesai");
                $stmtIzin->execute([$id_pegawai, $dateStr]);
                
                if (!$stmtIzin->fetch()) {
                    // 6. INSERT ALPHA KE DATABASE
                    $stmtInsert = $this->db->prepare("INSERT INTO sdm_presensi_log (id_pegawai, tgl_presensi, status_kehadiran, catatan_admin) VALUES (?, ?, 'Alpha', 'Sistem: Otomatis Alpha (Tanpa Keterangan)')");
                    $stmtInsert->execute([$id_pegawai, $dateStr]);
                }
            }
        }
        return true;
    }

    /**
     * Logika Otomatis: Menandai Alpha bagi pegawai yang tidak ada keterangan dalam 24 jam.
     * Biasanya dijalankan untuk mengecek hari sebelum (H-1).
     */
    public function syncAlphaStatus($date = null)
    {
        if ($date) {
            return $this->syncAlphaStatusForDate($date);
        }

        // Jika dipanggil tanpa parameter tanggal (otomatis dari Dashboard),
        // jalankan sinkronisasi untuk 7 hari terakhir agar mencakup akhir pekan/hari libur yang terlewat.
        for ($i = 7; $i >= 1; $i--) {
            $targetDate = date('Y-m-d', strtotime("-$i days"));
            $this->syncAlphaStatusForDate($targetDate);
        }
        return true;
    }

    /**
     * Logika internal untuk menyinkronkan status Alpha/Izin per tanggal tertentu
     */
    private function syncAlphaStatusForDate($date)
    {
        // 1. Cek apakah tanggal tersebut adalah hari libur (berdasarkan pengaturan operasional)
        $dayNames = [
            'Sunday'    => 'Minggu', 
            'Monday'    => 'Senin', 
            'Tuesday'   => 'Selasa', 
            'Wednesday' => 'Rabu', 
            'Thursday'  => 'Kamis', 
            'Friday'    => 'Jumat', 
            'Saturday'  => 'Sabtu'
        ];
        $dayName = $dayNames[date('l', strtotime($date))];
        
        $stmt = $this->db->prepare("SELECT is_libur FROM sdm_presensi_setting WHERE hari = ? LIMIT 1");
        $stmt->execute([$dayName]);
        $setting = $stmt->fetch();
        
        // Jika hari libur, jangan masukkan Alpha secara otomatis
        if ($setting && $setting['is_libur'] == 1) return true;

        // 2. Ambil semua pegawai (kecuali admin)
        $stmt = $this->db->query("SELECT id_pegawai FROM sdm_pegawai WHERE nip != '" . Security::$admin_root_nip . "'");
        $allPegawai = $stmt->fetchAll();

        foreach ($allPegawai as $p) {
            $idPegawai = $p['id_pegawai'];

            // 3. Cek apakah sudah ada log presensi (Hadir/Terlambat/Pulang Cepat/Alpha)
            $stmtLog = $this->db->prepare("SELECT id_presensi, status_kehadiran, jam_masuk, jam_pulang, is_koreksi FROM sdm_presensi_log WHERE id_pegawai = ? AND tgl_presensi = ?");
            $stmtLog->execute([$idPegawai, $date]);
            $existingLog = $stmtLog->fetch();
            
            // Cek apakah ada Izin/Cuti yang APPROVED untuk tanggal tersebut
            $stmtIzin = $this->db->prepare("SELECT id_izin, jenis_izin FROM sdm_izin WHERE id_pegawai = ? AND status = 'Approved' AND ? BETWEEN tgl_mulai AND tgl_selesai");
            $stmtIzin->execute([$idPegawai, $date]);
            $existingIzin = $stmtIzin->fetch();

            if (!$existingLog) {
                if (!$existingIzin) {
                    // Jika tidak ada presensi dan tidak ada izin, masukkan sebagai Alpha
                    $stmtInsert = $this->db->prepare("INSERT INTO sdm_presensi_log (id_pegawai, tgl_presensi, status_kehadiran, catatan_admin) VALUES (?, ?, 'Alpha', 'Sistem: Otomatis Alpha (Tidak ada keterangan)')");
                    $stmtInsert->execute([$idPegawai, $date]);
                } else {
                    // Jika ada izin, masukkan log baru dengan status Izin/Cuti/Dinas Luar
                    $status = 'Izin';
                    if (strpos(strtolower($existingIzin['jenis_izin']), 'cuti') !== false) {
                        $status = 'Cuti';
                    } elseif (strpos(strtolower($existingIzin['jenis_izin']), 'dinas luar') !== false) {
                        $status = 'Dinas Luar';
                    }
                    $stmtInsert = $this->db->prepare("INSERT INTO sdm_presensi_log (id_pegawai, tgl_presensi, status_kehadiran, catatan_admin) VALUES (?, ?, ?, 'Sistem: Otomatis Izin dari Pengajuan')");
                    $stmtInsert->execute([$idPegawai, $date, $status]);
                }
            } else {
                // Jika sudah ada log presensi, tapi jam masuk dan jam pulang kosong (NULL)
                $hasTimes = !empty($existingLog['jam_masuk']) || !empty($existingLog['jam_pulang']);
                if (!$hasTimes) {
                    if (!$existingIzin) {
                        // Jika tidak ada jam dan tidak ada izin, pastikan statusnya Alpha (hanya jika belum dikoreksi manual oleh admin)
                        if ($existingLog['status_kehadiran'] !== 'Alpha' && empty($existingLog['is_koreksi'])) {
                            $stmtUpdate = $this->db->prepare("UPDATE sdm_presensi_log SET status_kehadiran = 'Alpha', catatan_admin = 'Sistem: Otomatis disinkronkan ke Alpha' WHERE id_presensi = ?");
                            $stmtUpdate->execute([$existingLog['id_presensi']]);
                        }
                    } else {
                        // Jika ada izin, pastikan statusnya terupdate sesuai jenis izinnya
                        $status = 'Izin';
                        if (strpos(strtolower($existingIzin['jenis_izin']), 'cuti') !== false) {
                            $status = 'Cuti';
                        } elseif (strpos(strtolower($existingIzin['jenis_izin']), 'dinas luar') !== false) {
                            $status = 'Dinas Luar';
                        }
                        if ($existingLog['status_kehadiran'] !== $status) {
                            $stmtUpdate = $this->db->prepare("UPDATE sdm_presensi_log SET status_kehadiran = ?, catatan_admin = 'Sistem: Otomatis disinkronkan ke status Izin' WHERE id_presensi = ?");
                            $stmtUpdate->execute([$status, $existingLog['id_presensi']]);
                        }
                    }
                } else {
                    // Jika ada data jam masuk/pulang, pastikan statusnya 'Hadir' (jika sebelumnya Alpha)
                    if ($existingLog['status_kehadiran'] === 'Alpha' && $existingLog['is_koreksi'] != 1) {
                        $stmtUpdate = $this->db->prepare("UPDATE sdm_presensi_log SET status_kehadiran = 'Hadir', catatan_admin = 'Sistem: Otomatis dipulihkan ke Hadir karena terdapat data scan' WHERE id_presensi = ?");
                        $stmtUpdate->execute([$existingLog['id_presensi']]);
                    }
                }
            }
        }
        return true;
    }

    public function getPresensiByDate($date = null)
    {
        if (!$date) $date = date('Y-m-d');
        
        // Pastikan izin yang disetujui (Approved) untuk tanggal ini tersinkronisasi ke log presensi
        $this->syncApprovedIzinForDate($date);
        
        $sql = "SELECT pl.*, p.nama_lengkap, p.nip, p.kategori_pegawai, 
                (SELECT nama_unit FROM sdm_master_unit u JOIN sdm_riwayat_jabatan rj ON u.id_unit = rj.id_unit WHERE rj.id_pegawai = p.id_pegawai AND rj.status_aktif = 1 AND rj.is_utama = 1 LIMIT 1) as unit_utama,
                jk.nama_kategori as kategori_jam_kantor,
                jk.jam_masuk as sch_masuk, jk.jam_pulang as sch_pulang,
                m1.nama_mesin as mesin_masuk,
                m2.nama_mesin as mesin_pulang,
                loc1.nama_lokasi as lokasi_masuk,
                loc2.nama_lokasi as lokasi_pulang
                FROM sdm_presensi_log pl
                JOIN sdm_pegawai p ON pl.id_pegawai = p.id_pegawai
                LEFT JOIN sdm_jam_kerja jk ON p.id_jam_kerja = jk.id
                LEFT JOIN sdm_fingerspot_mesin m1 ON pl.id_mesin_masuk = m1.id
                LEFT JOIN sdm_fingerspot_mesin m2 ON pl.id_mesin_pulang = m2.id
                LEFT JOIN sdm_presensi_lokasi loc1 ON pl.id_lokasi_masuk = loc1.id_lokasi
                LEFT JOIN sdm_presensi_lokasi loc2 ON pl.id_lokasi_pulang = loc2.id_lokasi
                WHERE pl.tgl_presensi = :date
                ORDER BY pl.jam_masuk ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['date' => $date]);
        return $stmt->fetchAll();
    }

    /**
     * Menyinkronkan seluruh izin berstatus 'Approved' yang berlaku pada tanggal tertentu ke log presensi
     */
    public function syncApprovedIzinForDate($date)
    {
        try {
            $sql = "SELECT i.* FROM sdm_izin i 
                    WHERE i.status = 'Approved' 
                    AND :date BETWEEN i.tgl_mulai AND i.tgl_selesai";
            $stmt = $this->db->prepare($sql);
            $stmt->execute(['date' => $date]);
            $approvedList = $stmt->fetchAll();

            foreach ($approvedList as $izin) {
                $idPegawai = $izin['id_pegawai'];
                $jenisIzin = $izin['jenis_izin'] ?? 'Izin';
                $keterangan = $izin['keterangan'] ?? '';

                $statusKehadiran = 'Izin';
                $jLower = strtolower($jenisIzin);
                if (strpos($jLower, 'dinas luar') !== false) {
                    $statusKehadiran = 'Dinas Luar';
                } elseif (strpos($jLower, 'cuti') !== false) {
                    $statusKehadiran = 'Cuti';
                }

                $catatan = "Izin disetujui (" . $jenisIzin . ")" . (!empty($keterangan) ? ": " . $keterangan : "");

                $stmtCheck = $this->db->prepare("SELECT id_presensi, jam_masuk, jam_pulang, status_kehadiran FROM sdm_presensi_log WHERE id_pegawai = ? AND tgl_presensi = ?");
                $stmtCheck->execute([$idPegawai, $date]);
                $existing = $stmtCheck->fetch();

                if (!$existing) {
                    try {
                        $stmtInsert = $this->db->prepare("INSERT INTO sdm_presensi_log (id_pegawai, tgl_presensi, status_kehadiran, catatan_admin) VALUES (?, ?, ?, ?)");
                        $stmtInsert->execute([$idPegawai, $date, $statusKehadiran, $catatan]);
                    } catch (\PDOException $e) {
                        $stmtInsert = $this->db->prepare("INSERT INTO sdm_presensi_log (id_pegawai, tgl_presensi, status_kehadiran, catatan_admin) VALUES (?, ?, 'Izin', ?)");
                        $stmtInsert->execute([$idPegawai, $date, $catatan]);
                    }
                } else {
                    // Jika log sudah ada tapi belum ada scan fisik (masuk & pulang kosong)
                    if (empty($existing['jam_masuk']) && empty($existing['jam_pulang'])) {
                        if ($existing['status_kehadiran'] !== $statusKehadiran) {
                            try {
                                $stmtUpdate = $this->db->prepare("UPDATE sdm_presensi_log SET status_kehadiran = ?, catatan_admin = ? WHERE id_presensi = ?");
                                $stmtUpdate->execute([$statusKehadiran, $catatan, $existing['id_presensi']]);
                            } catch (\PDOException $e) {
                                $stmtUpdate = $this->db->prepare("UPDATE sdm_presensi_log SET status_kehadiran = 'Izin', catatan_admin = ? WHERE id_presensi = ?");
                                $stmtUpdate->execute([$catatan, $existing['id_presensi']]);
                            }
                        }
                    }
                }
            }
            return true;
        } catch (\Exception $e) {
            error_log("Error in syncApprovedIzinForDate: " . $e->getMessage());
            return false;
        }
    }

    public function getPegawaiByPin($pin)
    {
        $stmt = $this->db->prepare("SELECT * FROM sdm_pegawai WHERE pin_fingerspot = ?");
        $stmt->execute([$pin]);
        return $stmt->fetch();
    }

    public function savePresenceFromFinger($idPegawai, $date, $time, $idMesin = null, $statusScan = 0)
    {
        // Pastikan statusScan bertipe integer (0 = Masuk, 1 = Pulang)
        $statusScan = (int)$statusScan;

        // Cek apakah hari ini sudah ada barisnya
        $stmt = $this->db->prepare("SELECT * FROM sdm_presensi_log WHERE id_pegawai = ? AND tgl_presensi = ?");
        $stmt->execute([$idPegawai, $date]);
        $existing = $stmt->fetch();

        // Cek apakah ada Izin / Cuti yang sudah APPROVED untuk tanggal ini
        $stmtIzin = $this->db->prepare("SELECT id_izin, jenis_izin FROM sdm_izin WHERE id_pegawai = ? AND status = 'Approved' AND ? BETWEEN tgl_mulai AND tgl_selesai LIMIT 1");
        $stmtIzin->execute([$idPegawai, $date]);
        $approvedIzin = $stmtIzin->fetch();

        // Tentukan status kehadiran berdasarkan hirarki prioritas
        if ($approvedIzin) {
            // Level 2: Cuti / Izin Approved mengalahkan log mesin otomatis
            $status = (strpos(strtolower($approvedIzin['jenis_izin']), 'cuti') !== false) ? 'Cuti' : ((strpos(strtolower($approvedIzin['jenis_izin']), 'dinas luar') !== false) ? 'Dinas Luar' : 'Izin');
        } elseif ($existing && !empty($existing['is_koreksi'])) {
            // Level 1: Koreksi manual Admin adalah prioritas tertinggi, jangan ditimpa mesin
            $status = $existing['status_kehadiran'];
        } elseif ($existing && !in_array($existing['status_kehadiran'], ['Alpha', ''])) {
            $status = $existing['status_kehadiran'];
        } else {
            // Level 3: Pulihkan dari Alpha ke Hadir karena terdapat data scan fisik
            $status = 'Hadir';
        }

        if (!$existing) {
            // Belum ada data untuk hari ini
            if ($statusScan === 0) {
                // Absen Masuk: Simpan jam masuk awal
                $sql = "INSERT INTO sdm_presensi_log (id_pegawai, tgl_presensi, jam_masuk, id_mesin_masuk, status_kehadiran) VALUES (?, ?, ?, ?, ?)";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([$idPegawai, $date, $time, $idMesin, $status]);
            } elseif ($statusScan === 1) {
                // Absen Pulang: Simpan jam pulang awal
                $sql = "INSERT INTO sdm_presensi_log (id_pegawai, tgl_presensi, jam_pulang, id_mesin_pulang, status_kehadiran) VALUES (?, ?, ?, ?, ?)";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([$idPegawai, $date, $time, $idMesin, $status]);
            }
        } else {
            // Sudah ada data untuk hari ini
            $existingMasuk = $existing['jam_masuk'];
            $existingPulang = $existing['jam_pulang'];
            $idPresensi = $existing['id_presensi'];

            if ($statusScan === 0) {
                // STATUS 0 = ABSEN MASUK (Ambil yang paling awal)
                if (empty($existingMasuk)) {
                    $sql = "UPDATE sdm_presensi_log SET jam_masuk = ?, id_mesin_masuk = ?, status_kehadiran = ? WHERE id_presensi = ?";
                    $stmt = $this->db->prepare($sql);
                    $stmt->execute([$time, $idMesin, $status, $idPresensi]);
                } else {
                    // Update hanya jika waktu scan baru LEBIH AWAL dari jam masuk yang sudah ada
                    if (strtotime($time) < strtotime($existingMasuk)) {
                        $sql = "UPDATE sdm_presensi_log SET jam_masuk = ?, id_mesin_masuk = ?, status_kehadiran = ? WHERE id_presensi = ?";
                        $stmt = $this->db->prepare($sql);
                        $stmt->execute([$time, $idMesin, $status, $idPresensi]);
                    }
                }
            } elseif ($statusScan === 1) {
                // STATUS 1 = ABSEN PULANG (Ambil yang paling awal dari scan pulang)
                if (empty($existingPulang)) {
                    $sql = "UPDATE sdm_presensi_log SET jam_pulang = ?, id_mesin_pulang = ?, status_kehadiran = ? WHERE id_presensi = ?";
                    $stmt = $this->db->prepare($sql);
                    $stmt->execute([$time, $idMesin, $status, $idPresensi]);
                } else {
                    // Update hanya jika waktu scan baru LEBIH AWAL dari jam pulang yang sudah tercatat
                    if (strtotime($time) < strtotime($existingPulang)) {
                        $sql = "UPDATE sdm_presensi_log SET jam_pulang = ?, id_mesin_pulang = ?, status_kehadiran = ? WHERE id_presensi = ?";
                        $stmt = $this->db->prepare($sql);
                        $stmt->execute([$time, $idMesin, $status, $idPresensi]);
                    }
                }
            }
        }
    }

    // ============================================================
    // LOKAL AKUN MANAGEMENT
    // ============================================================

    public function saveAccount($data)
    {
        $idPegawai = $data['id_pegawai'] ?? 0;
        if (!$idPegawai) return false;

        $pegawai = $this->getPegawaiById($idPegawai);
        if (!$pegawai) return false;

        $newEmail = $data['email_institusi'] ?? $pegawai['email_institusi'];
        $oldEmail = $pegawai['email_institusi'];
        if (empty($newEmail)) return false;

        try {
            $this->db->beginTransaction();

            // Update or Insert into sdm_users table
            $checkUser = $this->db->prepare("SELECT * FROM sdm_users WHERE id_pegawai = :id");
            $checkUser->execute(['id' => $idPegawai]);
            $user = $checkUser->fetch();
            $userExists = $user ? true : false;

            if ($userExists) {
                // Jika sedang ganti password dari modal global (ada old_password)
                if (!empty($data['old_password'])) {
                    if (!password_verify($data['old_password'], $user['password'])) {
                        throw new \Exception("Password lama yang Anda masukkan salah.");
                    }
                }
                $sqlUser = "UPDATE sdm_users SET email = :new_email, role = :role";
                $paramsUser = ['new_email' => $newEmail, 'id' => $idPegawai, 'role' => !empty($data['role']) ? $data['role'] : ($user['role'] ?? 'user')];
                if (!empty($data['new_password'])) {
                    $sqlUser .= ", password = :password";
                    $paramsUser['password'] = password_hash($data['new_password'], PASSWORD_DEFAULT);
                }
                $sqlUser .= " WHERE id_pegawai = :id";
                $stmtUser = $this->db->prepare($sqlUser);
                $stmtUser->execute($paramsUser);
            } else {
                $sqlUser = "INSERT INTO sdm_users (id_pegawai, email, role";
                $paramsUser = ['id' => $idPegawai, 'email' => $newEmail, 'role' => !empty($data['role']) ? $data['role'] : 'user'];
                if (!empty($data['new_password'])) {
                    $sqlUser .= ", password";
                    $paramsUser['password'] = password_hash($data['new_password'], PASSWORD_DEFAULT);
                }
                $sqlUser .= ") VALUES (:id, :email, :role";
                if (!empty($data['new_password'])) {
                    $sqlUser .= ", :password";
                }
                $sqlUser .= ")";
                $stmtUser = $this->db->prepare($sqlUser);
                $stmtUser->execute($paramsUser);
            }

            // Update Email & PIN di tabel sdm_pegawai
            $pin = $data['pin_fingerspot'] ?? $pegawai['pin_fingerspot'];
            $sql = "UPDATE sdm_pegawai SET email_institusi = :email, pin_fingerspot = :pin WHERE id_pegawai = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute(['email' => $newEmail, 'pin' => $pin, 'id' => $idPegawai]);
            
            $this->syncEmployeeStatus($idPegawai);
            
            $this->db->commit();
            return true;
        } catch (\PDOException $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            error_log("Update Account Error: " . $e->getMessage());
            return false;
        } catch (\Exception $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
    public function getPresensiSettings()
    {
        $stmt = $this->db->query("SELECT * FROM sdm_presensi_setting ORDER BY id ASC");
        return $stmt->fetchAll();
    }

    public function getStandardHoursByDate($date)
    {
        $dayNames = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu'
        ];
        $dayName = $dayNames[date('l', strtotime($date))];
        $sql = "SELECT * FROM sdm_presensi_setting WHERE hari = :hari LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['hari' => $dayName]);
        return $stmt->fetch();
    }

    public function savePresensiSettings($data)
    {
        if (isset($data['ids'])) {
            foreach ($data['ids'] as $id) {
                $is_libur = isset($data['is_libur_' . $id]) ? 1 : 0;
                $jam_masuk = $data['jam_masuk_' . $id] ?? '08:00';
                $jam_pulang = $data['jam_pulang_' . $id] ?? '16:00';

                $sql = "UPDATE sdm_presensi_setting SET jam_masuk = :jam_masuk, jam_pulang = :jam_pulang, is_libur = :is_libur WHERE id = :id";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([
                    'jam_masuk' => $jam_masuk,
                    'jam_pulang' => $jam_pulang,
                    'is_libur' => $is_libur,
                    'id' => $id
                ]);
            }
            return true;
        }
        return false;
    }

    public function getMesinList()
    {
        return $this->db->query("SELECT * FROM sdm_fingerspot_mesin ORDER BY id DESC")->fetchAll();
    }

    private function ensureAppSettingTable(): void
    {
        $this->db->exec("CREATE TABLE IF NOT EXISTS `sdm_app_setting` (
            `setting_key` varchar(100) NOT NULL,
            `setting_value` text DEFAULT NULL,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`setting_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    }

    public function getAppSettings(): array
    {
        $defaults = [
            'surat_ketua_unit_jabatan' => 'Ketua Unit Kepegawaian',
            'surat_ketua_unit_nama'    => 'Administrator SDM',
            'surat_ketua_unit_nip'     => '',
        ];

        try {
            $this->ensureAppSettingTable();
            $rows = $this->db->query("SELECT setting_key, setting_value FROM sdm_app_setting")->fetchAll(\PDO::FETCH_ASSOC);
            foreach ($rows as $row) {
                if (isset($row['setting_key'])) {
                    $defaults[$row['setting_key']] = $row['setting_value'] ?? '';
                }
            }
        } catch (\Exception $e) {
            error_log('getAppSettings Error: ' . $e->getMessage());
        }

        return $defaults;
    }

    public function saveAppSettings(array $pairs): bool
    {
        $this->ensureAppSettingTable();
        $stmt = $this->db->prepare("INSERT INTO sdm_app_setting (setting_key, setting_value) VALUES (:k, :v)
                                    ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        foreach ($pairs as $key => $val) {
            $stmt->execute(['k' => (string) $key, 'v' => trim((string) $val)]);
        }
        return true;
    }

    public function getMesinById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM sdm_fingerspot_mesin WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function getMesinByCloudId($cloudId)
    {
        $stmt = $this->db->prepare("SELECT * FROM sdm_fingerspot_mesin WHERE cloud_id = ? LIMIT 1");
        $stmt->execute([$cloudId]);
        return $stmt->fetch();
    }

    public function saveMesin($data)
    {
        $id = $data['id_mesin'] ?? null;
        $nama = $data['nama_mesin'];
        $cloud = $data['cloud_id'];

        if ($id) {
            $sql = "UPDATE sdm_fingerspot_mesin SET nama_mesin = :nama, cloud_id = :cloud WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute(['nama' => $nama, 'cloud' => $cloud, 'id' => $id]);
        } else {
            $sql = "INSERT INTO sdm_fingerspot_mesin (nama_mesin, cloud_id) VALUES (:nama, :cloud)";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute(['nama' => $nama, 'cloud' => $cloud]);
        }
    }

    public function deleteMesin($id)
    {
        $stmt = $this->db->prepare("DELETE FROM sdm_fingerspot_mesin WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    // ============================================================
    // KATEGORI JAM KERJA CRUD
    // ============================================================
    public function getJamKerjaList()
    {
        return $this->db->query("SELECT * FROM sdm_jam_kerja ORDER BY id ASC")->fetchAll();
    }

    public function getJamKerjaById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM sdm_jam_kerja WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function saveJamKerja($data)
    {
        $id = $data['id'] ?? null;
        $nama = $data['nama_kategori'];
        $masuk = $data['jam_masuk'];
        $pulang = $data['jam_pulang'];
        $istirahat_mulai = $data['istirahat_mulai'] ?? null;
        $istirahat_selesai = $data['istirahat_selesai'] ?? null;
        $hari_libur = $data['hari_libur'] ?? null;
        $is_default = $data['is_default'] ?? 0;

        if ($id) {
            $sql = "UPDATE sdm_jam_kerja SET nama_kategori = :nama, jam_masuk = :masuk, jam_pulang = :pulang, 
                    istirahat_mulai = :istirahat_mulai, istirahat_selesai = :istirahat_selesai, 
                    hari_libur = :hari_libur, is_default = :is_default WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                'nama' => $nama, 'masuk' => $masuk, 'pulang' => $pulang, 
                'istirahat_mulai' => $istirahat_mulai, 'istirahat_selesai' => $istirahat_selesai, 
                'hari_libur' => $hari_libur, 'is_default' => $is_default, 'id' => $id
            ]);
        } else {
            $sql = "INSERT INTO sdm_jam_kerja (nama_kategori, jam_masuk, jam_pulang, istirahat_mulai, istirahat_selesai, hari_libur, is_default) 
                    VALUES (:nama, :masuk, :pulang, :istirahat_mulai, :istirahat_selesai, :hari_libur, :is_default)";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                'nama' => $nama, 'masuk' => $masuk, 'pulang' => $pulang, 
                'istirahat_mulai' => $istirahat_mulai, 'istirahat_selesai' => $istirahat_selesai, 
                'hari_libur' => $hari_libur, 'is_default' => $is_default
            ]);
        }
    }

    public function deleteJamKerja($id)
    {
        $stmt = $this->db->prepare("DELETE FROM sdm_jam_kerja WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    // ============================================================
    // IZIN/CUTI
    // ============================================================

    public function getAllIzin($params = [])
    {
        $where = ["1=1"];
        $bind = [];

        if (!empty($params['status'])) {
            $where[] = "i.status = :status";
            $bind['status'] = $params['status'];
        }
        if (!empty($params['jenis_izin'])) {
            if ($params['jenis_izin'] === 'Cuti') {
                $where[] = "i.jenis_izin LIKE '%Cuti%'";
            } elseif ($params['jenis_izin'] === 'Dinas Luar') {
                $where[] = "i.jenis_izin = 'Dinas Luar'";
            } elseif ($params['jenis_izin'] === 'Izin') {
                $where[] = "i.jenis_izin NOT LIKE '%Cuti%' AND i.jenis_izin != 'Dinas Luar'";
            } else {
                $where[] = "i.jenis_izin = :jenis_izin";
                $bind['jenis_izin'] = $params['jenis_izin'];
            }
        }
        if (!empty($params['exclude_jenis'])) {
            if ($params['exclude_jenis'] === 'Cuti') {
                $where[] = "i.jenis_izin NOT IN ('Cuti', 'Cuti Tahunan')";
            } else {
                $where[] = "i.jenis_izin != :exclude_jenis";
                $bind['exclude_jenis'] = $params['exclude_jenis'];
            }
        }
        if (!empty($params['search'])) {
            $where[] = "(p.nama_lengkap LIKE :search OR p.nip LIKE :search)";
            $bind['search'] = "%" . $params['search'] . "%";
        }
        if (!empty($params['start_date'])) {
            $where[] = "i.tgl_mulai >= :start";
            $bind['start'] = $params['start_date'];
        }
        if (!empty($params['end_date'])) {
            $where[] = "i.tgl_selesai <= :end";
            $bind['end'] = $params['end_date'];
        }

        $sql = "SELECT i.*, p.nama_lengkap, p.nip,
                GREATEST(0, 12 - COALESCE((SELECT SUM(DATEDIFF(tgl_selesai, tgl_mulai) + 1) FROM sdm_izin WHERE id_pegawai = i.id_pegawai AND status = 'Approved' AND jenis_izin IN ('Cuti', 'Cuti Tahunan') AND tgl_mulai LIKE CONCAT(YEAR(i.tgl_mulai), '-%')), 0)) as sisa_cuti
                FROM sdm_izin i 
                JOIN sdm_pegawai p ON i.id_pegawai = p.id_pegawai 
                WHERE " . implode(" AND ", $where) . " 
                ORDER BY i.tgl_pengajuan DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($bind);
        return $stmt->fetchAll();
    }

    public function getIzinByPegawai($idPegawai, $params = [])
    {
        $where = ["i.id_pegawai = :id"];
        $bind = ['id' => $idPegawai];

        if (!empty($params['status'])) {
            $where[] = "i.status = :status";
            $bind['status'] = $params['status'];
        }
        if (!empty($params['jenis_izin'])) {
            if ($params['jenis_izin'] === 'Cuti') {
                $where[] = "i.jenis_izin LIKE '%Cuti%'";
            } elseif ($params['jenis_izin'] === 'Dinas Luar') {
                $where[] = "i.jenis_izin = 'Dinas Luar'";
            } elseif ($params['jenis_izin'] === 'Izin') {
                $where[] = "i.jenis_izin NOT LIKE '%Cuti%' AND i.jenis_izin != 'Dinas Luar'";
            } else {
                $where[] = "i.jenis_izin = :jenis";
                $bind['jenis'] = $params['jenis_izin'];
            }
        }
        if (!empty($params['start_date'])) {
            $where[] = "i.tgl_mulai >= :start";
            $bind['start'] = $params['start_date'];
        }
        if (!empty($params['end_date'])) {
            $where[] = "i.tgl_selesai <= :end";
            $bind['end'] = $params['end_date'];
        }

        $sql = "SELECT i.*, p.nama_lengkap, p.nip, p.foto_profil,
                GREATEST(0, 12 - COALESCE((SELECT SUM(DATEDIFF(tgl_selesai, tgl_mulai) + 1) FROM sdm_izin WHERE id_pegawai = i.id_pegawai AND status = 'Approved' AND jenis_izin IN ('Cuti', 'Cuti Tahunan') AND tgl_mulai LIKE CONCAT(YEAR(i.tgl_mulai), '-%')), 0)) as sisa_cuti
                FROM sdm_izin i
                JOIN sdm_pegawai p ON i.id_pegawai = p.id_pegawai
                WHERE " . implode(" AND ", $where) . " 
                ORDER BY i.tgl_pengajuan DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($bind);
        return $stmt->fetchAll();
    }

    public function getIzinById($id)
    {
        $stmt = $this->db->prepare("SELECT i.*, p.nama_lengkap, p.gelar_depan, p.gelar_belakang, p.nip, p.foto_profil, p.kategori_pegawai,
                                    (SELECT mu.nama_unit FROM sdm_riwayat_jabatan rj JOIN sdm_master_unit mu ON rj.id_unit = mu.id_unit WHERE rj.id_pegawai = p.id_pegawai AND rj.status_aktif = 1 ORDER BY rj.is_utama DESC LIMIT 1) as unit_utama,
                                    approver.nama_lengkap as approved_by_name,
                                    GREATEST(0, 12 - COALESCE((SELECT SUM(DATEDIFF(tgl_selesai, tgl_mulai) + 1) FROM sdm_izin WHERE id_pegawai = i.id_pegawai AND status = 'Approved' AND jenis_izin IN ('Cuti', 'Cuti Tahunan') AND tgl_mulai LIKE CONCAT(YEAR(i.tgl_mulai), '-%')), 0)) as sisa_cuti
                                    FROM sdm_izin i 
                                    JOIN sdm_pegawai p ON i.id_pegawai = p.id_pegawai 
                                    LEFT JOIN sdm_pegawai approver ON i.approved_by = approver.id_pegawai
                                    WHERE i.id_izin = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    public function getApprovedLetterSequence(int $idIzin, int $year, bool $isCuti = false): int
    {
        $typeFilter = $isCuti
            ? "jenis_izin IN ('Cuti', 'Cuti Tahunan')"
            : "jenis_izin NOT IN ('Cuti', 'Cuti Tahunan')";

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM sdm_izin 
                                    WHERE status = 'Approved' 
                                      AND {$typeFilter}
                                      AND YEAR(COALESCE(tgl_approve, tgl_pengajuan)) = :yr 
                                      AND id_izin <= :id");
        $stmt->execute(['yr' => $year, 'id' => $idIzin]);
        return max(1, (int) $stmt->fetchColumn());
    }

    public function hasPendingIzin($idPegawai, $category = 'Izin')
    {
        if ($category === 'Cuti') {
            $sql = "SELECT id_izin, jenis_izin, tgl_mulai, tgl_selesai, tgl_pengajuan, status 
                    FROM sdm_izin 
                    WHERE id_pegawai = ? AND jenis_izin IN ('Cuti', 'Cuti Tahunan') AND status = 'Pending' 
                    ORDER BY id_izin DESC LIMIT 1";
        } elseif ($category === 'Dinas Luar') {
            $sql = "SELECT id_izin, jenis_izin, tgl_mulai, tgl_selesai, tgl_pengajuan, status 
                    FROM sdm_izin 
                    WHERE id_pegawai = ? AND jenis_izin = 'Dinas Luar' AND status = 'Pending' 
                    ORDER BY id_izin DESC LIMIT 1";
        } else {
            $sql = "SELECT id_izin, jenis_izin, tgl_mulai, tgl_selesai, tgl_pengajuan, status 
                    FROM sdm_izin 
                    WHERE id_pegawai = ? AND jenis_izin NOT IN ('Cuti', 'Cuti Tahunan', 'Dinas Luar') AND status = 'Pending' 
                    ORDER BY id_izin DESC LIMIT 1";
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idPegawai]);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    public function hasApprovedIzinDate($idPegawai, $date)
    {
        $stmt = $this->db->prepare("SELECT id_izin, jenis_izin, status, tgl_mulai, tgl_selesai 
                                    FROM sdm_izin 
                                    WHERE id_pegawai = ? AND status = 'Approved' 
                                    AND ? BETWEEN tgl_mulai AND tgl_selesai LIMIT 1");
        $stmt->execute([$idPegawai, $date]);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    public function checkDateOverlapIzin($idPegawai, $tglMulai, $tglSelesai, $excludeId = null)
    {
        $sql = "SELECT id_izin, jenis_izin, tgl_mulai, tgl_selesai, status 
                FROM sdm_izin 
                WHERE id_pegawai = ? 
                AND status IN ('Pending', 'Approved') 
                AND (
                    (tgl_mulai BETWEEN ? AND ?) 
                    OR (tgl_selesai BETWEEN ? AND ?) 
                    OR (? BETWEEN tgl_mulai AND tgl_selesai)
                )";
        $params = [$idPegawai, $tglMulai, $tglSelesai, $tglMulai, $tglSelesai, $tglMulai];
        if ($excludeId) {
            $sql .= " AND id_izin != ?";
            $params[] = $excludeId;
        }
        $sql .= " ORDER BY id_izin DESC LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    public function getIzinApprovers($idPegawai)
    {
        $atasan = 'Atasan Langsung';
        $ketua = 'Ketua STITMA';

        try {
            // 1. Cari Ketua STITMA dari sdm_riwayat_jabatan + sdm_master_jabatan
            $sqlKetua = "SELECT CONCAT_WS(' ', NULLIF(p.gelar_depan, ''), p.nama_lengkap, NULLIF(p.gelar_belakang, '')) AS full_name
                         FROM sdm_riwayat_jabatan rj
                         JOIN sdm_pegawai p ON p.id_pegawai = rj.id_pegawai
                         JOIN sdm_master_jabatan mj ON mj.id_jabatan = rj.id_jabatan
                         WHERE rj.status_aktif = 1
                           AND (LOWER(mj.nama_jabatan) = 'ketua' OR mj.level_hirarki = 1)
                         ORDER BY rj.is_utama DESC, rj.tgl_mulai DESC
                         LIMIT 1";
            $kRow = $this->db->query($sqlKetua)->fetch(\PDO::FETCH_ASSOC);
            if ($kRow && !empty(trim($kRow['full_name']))) {
                $ketua = trim(preg_replace('/\s+/', ' ', $kRow['full_name']));
            }

            // 2. Cari unit & level jabatan pegawai saat ini
            $sqlMe = "SELECT COALESCE(rj.id_unit, p.id_unit) AS my_unit,
                             COALESCE(mj.level_hirarki, 99) AS my_level,
                             mu.parent_id AS parent_unit_id,
                             pu.nama_unit AS parent_unit_name
                      FROM sdm_pegawai p
                      LEFT JOIN sdm_riwayat_jabatan rj ON rj.id_pegawai = p.id_pegawai AND rj.status_aktif = 1
                      LEFT JOIN sdm_master_jabatan mj ON mj.id_jabatan = rj.id_jabatan
                      LEFT JOIN sdm_master_unit mu ON mu.id_unit = COALESCE(rj.id_unit, p.id_unit)
                      LEFT JOIN sdm_master_unit pu ON pu.id_unit = mu.parent_id
                      WHERE p.id_pegawai = ?
                      ORDER BY rj.is_utama DESC
                      LIMIT 1";
            $stMe = $this->db->prepare($sqlMe);
            $stMe->execute([$idPegawai]);
            $me = $stMe->fetch(\PDO::FETCH_ASSOC);

            if ($me && !empty($me['my_unit'])) {
                // 2a. Cek atasan struktural di unit yang sama (level_hirarki lebih tinggi / angka lebih kecil)
                $sqlSame = "SELECT CONCAT_WS(' ', NULLIF(p.gelar_depan, ''), p.nama_lengkap, NULLIF(p.gelar_belakang, '')) AS full_name
                            FROM sdm_riwayat_jabatan rj
                            JOIN sdm_pegawai p ON p.id_pegawai = rj.id_pegawai
                            JOIN sdm_master_jabatan mj ON mj.id_jabatan = rj.id_jabatan
                            WHERE rj.status_aktif = 1
                              AND rj.id_unit = ?
                              AND rj.id_pegawai != ?
                              AND mj.level_hirarki < ?
                            ORDER BY mj.level_hirarki ASC, rj.is_utama DESC
                            LIMIT 1";
                $stSame = $this->db->prepare($sqlSame);
                $stSame->execute([$me['my_unit'], $idPegawai, $me['my_level']]);
                $aRow = $stSame->fetch(\PDO::FETCH_ASSOC);

                // 2b. Jika tidak ada di unit sendiri, cek pimpinan di parent_unit
                if ((!$aRow || empty(trim($aRow['full_name']))) && !empty($me['parent_unit_id'])) {
                    $sqlParent = "SELECT CONCAT_WS(' ', NULLIF(p.gelar_depan, ''), p.nama_lengkap, NULLIF(p.gelar_belakang, '')) AS full_name
                                  FROM sdm_riwayat_jabatan rj
                                  JOIN sdm_pegawai p ON p.id_pegawai = rj.id_pegawai
                                  JOIN sdm_master_jabatan mj ON mj.id_jabatan = rj.id_jabatan
                                  WHERE rj.status_aktif = 1
                                    AND rj.id_unit = ?
                                    AND rj.id_pegawai != ?
                                  ORDER BY mj.level_hirarki ASC, rj.is_utama DESC
                                  LIMIT 1";
                    $stParent = $this->db->prepare($sqlParent);
                    $stParent->execute([$me['parent_unit_id'], $idPegawai]);
                    $aRow = $stParent->fetch(\PDO::FETCH_ASSOC);
                }

                if ($aRow && !empty(trim($aRow['full_name']))) {
                    $atasan = trim(preg_replace('/\s+/', ' ', $aRow['full_name']));
                } elseif (!empty($me['parent_unit_name'])) {
                    $atasan = ($me['parent_unit_name'] === 'STITMA') ? $ketua : $me['parent_unit_name'];
                }
            }
        } catch (\Throwable $e) {
            // Fallback to default labels
        }

        return ['atasan' => $atasan, 'ketua' => $ketua];
    }

    public static function getIzinCutiRules()
    {
        return [
            'Sakit' => ['kelompok' => 'Izin', 'maks_hari_kerja' => null, 'wajib_lampiran' => true, 'label_lampiran' => 'Surat Keterangan Dokter', 'potong_saldo' => false],
            'Pernikahan Sendiri' => ['kelompok' => 'Izin', 'maks_hari_kerja' => 3, 'wajib_lampiran' => false, 'label_lampiran' => 'Lampiran Pendukung (Opsional)', 'potong_saldo' => false],
            'Menikahkan Anak' => ['kelompok' => 'Izin', 'maks_hari_kerja' => 2, 'wajib_lampiran' => false, 'label_lampiran' => 'Lampiran Pendukung (Opsional)', 'potong_saldo' => false],
            'Aqiqah / Khitan Anak' => ['kelompok' => 'Izin', 'maks_hari_kerja' => 2, 'wajib_lampiran' => false, 'label_lampiran' => 'Lampiran Pendukung (Opsional)', 'potong_saldo' => false],
            'Istri Melahirkan / Keguguran' => ['kelompok' => 'Izin', 'maks_hari_kerja' => 2, 'wajib_lampiran' => false, 'label_lampiran' => 'Lampiran Pendukung (Opsional)', 'potong_saldo' => false],
            'Keluarga Meninggal' => ['kelompok' => 'Izin', 'maks_hari_kerja' => 2, 'wajib_lampiran' => false, 'label_lampiran' => 'Lampiran Pendukung (Opsional)', 'potong_saldo' => false],
            'Ibadah Haji' => ['kelompok' => 'Izin', 'maks_hari_kerja' => null, 'wajib_lampiran' => true, 'label_lampiran' => 'Surat Keterangan dari Biro Travel', 'potong_saldo' => false],
            'Umrah Pertama' => ['kelompok' => 'Izin', 'maks_hari_kerja' => 9, 'wajib_lampiran' => true, 'label_lampiran' => 'Surat Keterangan dari Biro Travel', 'potong_saldo' => false],
            'Umrah Kedua dst' => ['kelompok' => 'Izin', 'maks_hari_kerja' => 9, 'wajib_lampiran' => true, 'label_lampiran' => 'Surat Keterangan dari Biro Travel', 'potong_saldo' => false],
            'Cuti Haid' => ['kelompok' => 'Cuti', 'maks_hari_kerja' => 2, 'wajib_lampiran' => true, 'label_lampiran' => 'Surat Keterangan Dokter', 'potong_saldo' => false],
            'Cuti Melahirkan' => ['kelompok' => 'Cuti', 'maks_hari_kerja' => 90, 'wajib_lampiran' => true, 'label_lampiran' => 'Surat Keterangan Dokter/Bidan', 'potong_saldo' => false],
            'Cuti Keguguran' => ['kelompok' => 'Cuti', 'maks_hari_kerja' => 30, 'wajib_lampiran' => true, 'label_lampiran' => 'Surat Keterangan Dokter', 'potong_saldo' => false],
            'Cuti Tahunan' => ['kelompok' => 'Cuti', 'maks_hari_kerja' => null, 'wajib_lampiran' => false, 'label_lampiran' => 'Lampiran Pendukung (Opsional)', 'potong_saldo' => true],
        ];
    }

    public function getUserLockedDates($idPegawai)
    {
        $locked = [];

        // 1. Dari sdm_presensi_log (sudah ada keputusan hadir/izin/cuti)
        $sqlLog = "SELECT tgl_presensi, status_kehadiran 
                   FROM sdm_presensi_log 
                   WHERE id_pegawai = ? 
                   AND (
                       status_kehadiran IN ('Hadir', 'Terlambat', 'Pulang Cepat', 'Dinas Luar', 'Izin', 'Sakit', 'Cuti')
                       OR (jam_masuk IS NOT NULL AND jam_masuk != '00:00:00' AND jam_masuk != '')
                       OR (jam_pulang IS NOT NULL AND jam_pulang != '00:00:00' AND jam_pulang != '')
                   )";
        $stmtLog = $this->db->prepare($sqlLog);
        $stmtLog->execute([$idPegawai]);
        while ($row = $stmtLog->fetch(\PDO::FETCH_ASSOC)) {
            $locked[$row['tgl_presensi']] = $row['status_kehadiran'] ?: 'Hadir';
        }

        // 2. Dari sdm_izin (Pending atau Approved)
        $sqlIzin = "SELECT jenis_izin, tgl_mulai, tgl_selesai, status 
                    FROM sdm_izin 
                    WHERE id_pegawai = ? AND status IN ('Pending', 'Approved')";
        $stmtIzin = $this->db->prepare($sqlIzin);
        $stmtIzin->execute([$idPegawai]);
        while ($row = $stmtIzin->fetch(\PDO::FETCH_ASSOC)) {
            $curr = strtotime($row['tgl_mulai']);
            $last = strtotime($row['tgl_selesai']);
            if (!$curr || !$last) continue;
            while ($curr <= $last) {
                $dStr = date('Y-m-d', $curr);
                $locked[$dStr] = $row['jenis_izin'] . ' (' . $row['status'] . ')';
                $curr = strtotime('+1 day', $curr);
            }
        }

        return $locked;
    }

    public function checkHadirConflict($idPegawai, $tglMulai, $tglSelesai)
    {
        $sql = "SELECT id_presensi, tgl_presensi, jam_masuk, jam_pulang, status_kehadiran 
                FROM sdm_presensi_log 
                WHERE id_pegawai = ? 
                AND tgl_presensi BETWEEN ? AND ? 
                AND (
                    status_kehadiran IN ('Hadir', 'Terlambat', 'Pulang Cepat', 'Dinas Luar', 'Izin', 'Sakit', 'Cuti')
                    OR (jam_masuk IS NOT NULL AND jam_masuk != '00:00:00' AND jam_masuk != '')
                    OR (jam_pulang IS NOT NULL AND jam_pulang != '00:00:00' AND jam_pulang != '')
                )
                ORDER BY tgl_presensi ASC LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idPegawai, $tglMulai, $tglSelesai]);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    public function saveIzin($data)
    {
        $id = $data['id_izin'] ?? null;
        if ($id) {
            $sql = "UPDATE sdm_izin SET 
                    jenis_izin = :jenis, tgl_mulai = :mulai, tgl_selesai = :selesai, 
                    keterangan = :keterangan, file_lampiran = :file 
                    WHERE id_izin = :id";
            $stmt = $this->db->prepare($sql);
            try {
                return $stmt->execute([
                    'jenis' => $data['jenis_izin'], 'mulai' => $data['tgl_mulai'], 
                    'selesai' => $data['tgl_selesai'], 'keterangan' => $data['keterangan'] ?? '', 
                    'file' => $data['file_lampiran'] ?? '', 'id' => $id
                ]);
            } catch (\PDOException $e) {
                // Fallback jika enum belum memiliki 'Cuti Tahunan', gunakan 'Cuti'
                if ($data['jenis_izin'] === 'Cuti Tahunan') {
                    return $stmt->execute([
                        'jenis' => 'Cuti', 'mulai' => $data['tgl_mulai'], 
                        'selesai' => $data['tgl_selesai'], 'keterangan' => $data['keterangan'] ?? '', 
                        'file' => $data['file_lampiran'] ?? '', 'id' => $id
                    ]);
                }
                throw $e;
            }
        } else {
            $sql = "INSERT INTO sdm_izin (id_pegawai, jenis_izin, tgl_mulai, tgl_selesai, keterangan, file_lampiran) 
                    VALUES (:id_pegawai, :jenis, :mulai, :selesai, :keterangan, :file)";
            $stmt = $this->db->prepare($sql);
            try {
                return $stmt->execute([
                    'id_pegawai' => $data['id_pegawai'], 'jenis' => $data['jenis_izin'], 
                    'mulai' => $data['tgl_mulai'], 'selesai' => $data['tgl_selesai'], 
                    'keterangan' => $data['keterangan'] ?? '', 'file' => $data['file_lampiran'] ?? ''
                ]);
            } catch (\PDOException $e) {
                // Fallback jika enum belum memiliki 'Cuti Tahunan', gunakan 'Cuti'
                if ($data['jenis_izin'] === 'Cuti Tahunan') {
                    return $stmt->execute([
                        'id_pegawai' => $data['id_pegawai'], 'jenis' => 'Cuti', 
                        'mulai' => $data['tgl_mulai'], 'selesai' => $data['tgl_selesai'], 
                        'keterangan' => $data['keterangan'] ?? '', 'file' => $data['file_lampiran'] ?? ''
                    ]);
                }
                throw $e;
            }
        }
    }

    public function updateIzinStatus($id, $status, $adminId)
    {
        $sql = "UPDATE sdm_izin SET status = :status, approved_by = :admin, tgl_approve = NOW() WHERE id_izin = :id";
        $stmt = $this->db->prepare($sql);
        $res = $stmt->execute(['status' => $status, 'admin' => $adminId, 'id' => $id]);

        // Otomatis sinkronkan durasi tanggal izin ke log absensi saat disetujui
        if ($status === 'Approved') {
            $this->syncIzinToPresensiLog($id);
        } elseif ($status === 'Rejected') {
            $this->removeIzinFromPresensiLog($id);
        }

        return $res;
    }

    public function syncIzinToPresensiLog($idIzin)
    {
        $stmt = $this->db->prepare("SELECT * FROM sdm_izin WHERE id_izin = ?");
        $stmt->execute([$idIzin]);
        $izin = $stmt->fetch();
        if (!$izin) return false;

        $idPegawai = $izin['id_pegawai'];
        $tglMulai = $izin['tgl_mulai'];
        $tglSelesai = $izin['tgl_selesai'];
        $jenisIzin = $izin['jenis_izin'] ?? 'Izin';
        $keterangan = $izin['keterangan'] ?? '';

        // Tentukan status kehadiran pada log presensi
        $statusKehadiran = 'Izin';
        $jLower = strtolower($jenisIzin);
        if (strpos($jLower, 'dinas luar') !== false) {
            $statusKehadiran = 'Dinas Luar';
        } elseif (strpos($jLower, 'cuti') !== false) {
            $statusKehadiran = 'Cuti';
        }

        $catatan = "Izin disetujui (" . $jenisIzin . ")" . (!empty($keterangan) ? ": " . $keterangan : "");

        try {
            $curr = strtotime($tglMulai);
            $last = strtotime($tglSelesai);
            if (!$curr || !$last) return false;

            while ($curr <= $last) {
                $dateStr = date('Y-m-d', $curr);

                // Cek apakah sudah ada log presensi pada tanggal tersebut
                $stmtCheck = $this->db->prepare("SELECT id_presensi, jam_masuk, jam_pulang, status_kehadiran FROM sdm_presensi_log WHERE id_pegawai = ? AND tgl_presensi = ?");
                $stmtCheck->execute([$idPegawai, $dateStr]);
                $existing = $stmtCheck->fetch();

                if (!$existing) {
                    // Masukkan data log presensi baru untuk tanggal ini
                    try {
                        $stmtInsert = $this->db->prepare("INSERT INTO sdm_presensi_log (id_pegawai, tgl_presensi, status_kehadiran, catatan_admin) VALUES (?, ?, ?, ?)");
                        $stmtInsert->execute([$idPegawai, $dateStr, $statusKehadiran, $catatan]);
                    } catch (\PDOException $e) {
                        // Fallback ke 'Izin' jika enum 'Cuti' belum ada di schema database
                        $stmtInsert = $this->db->prepare("INSERT INTO sdm_presensi_log (id_pegawai, tgl_presensi, status_kehadiran, catatan_admin) VALUES (?, ?, 'Izin', ?)");
                        $stmtInsert->execute([$idPegawai, $dateStr, $catatan]);
                    }
                } else {
                    // Jika log sudah ada dan belum ada scan masuk/pulang (misal tadinya Alpha), perbarui statusnya
                    if (empty($existing['jam_masuk']) && empty($existing['jam_pulang'])) {
                        try {
                            $stmtUpdate = $this->db->prepare("UPDATE sdm_presensi_log SET status_kehadiran = ?, catatan_admin = ? WHERE id_presensi = ?");
                            $stmtUpdate->execute([$statusKehadiran, $catatan, $existing['id_presensi']]);
                        } catch (\PDOException $e) {
                            $stmtUpdate = $this->db->prepare("UPDATE sdm_presensi_log SET status_kehadiran = 'Izin', catatan_admin = ? WHERE id_presensi = ?");
                            $stmtUpdate->execute([$catatan, $existing['id_presensi']]);
                        }
                    } else {
                        // Jika sudah ada jam scan fisik, tambahkan catatan keterangan izin
                        $stmtUpdate = $this->db->prepare("UPDATE sdm_presensi_log SET catatan_admin = ? WHERE id_presensi = ?");
                        $stmtUpdate->execute([$catatan, $existing['id_presensi']]);
                    }
                }

                $curr = strtotime('+1 day', $curr);
            }
            return true;
        } catch (\Exception $e) {
            error_log("Error in syncIzinToPresensiLog: " . $e->getMessage());
            return false;
        }
    }

    public function removeIzinFromPresensiLog($idIzin)
    {
        $stmt = $this->db->prepare("SELECT * FROM sdm_izin WHERE id_izin = ?");
        $stmt->execute([$idIzin]);
        $izin = $stmt->fetch();
        if (!$izin) return false;

        $idPegawai = $izin['id_pegawai'];
        $tglMulai = $izin['tgl_mulai'];
        $tglSelesai = $izin['tgl_selesai'];

        try {
            $curr = strtotime($tglMulai);
            $last = strtotime($tglSelesai);
            if (!$curr || !$last) return false;

            while ($curr <= $last) {
                $dateStr = date('Y-m-d', $curr);
                $stmtCheck = $this->db->prepare("SELECT id_presensi, jam_masuk, jam_pulang, status_kehadiran FROM sdm_presensi_log WHERE id_pegawai = ? AND tgl_presensi = ?");
                $stmtCheck->execute([$idPegawai, $dateStr]);
                $existing = $stmtCheck->fetch();

                if ($existing) {
                    $hasScan = (!empty($existing['jam_masuk']) && $existing['jam_masuk'] !== '00:00:00') || (!empty($existing['jam_pulang']) && $existing['jam_pulang'] !== '00:00:00');
                    if ($hasScan) {
                        // Jika ada data scan jam fisik dari mesin/GPS, kembalikan status ke Hadir
                        $stmtUpdate = $this->db->prepare("UPDATE sdm_presensi_log SET status_kehadiran = 'Hadir', catatan_admin = 'Admin: Izin dibatalkan/ditolak. Status beralih ke Hadir mengikuti data scan presensi.' WHERE id_presensi = ?");
                        $stmtUpdate->execute([$existing['id_presensi']]);
                    } else {
                        // Jika tanggal sudah lewat dan tidak ada scan sama sekali, tetapkan sebagai Alpha
                        if ($dateStr < date('Y-m-d')) {
                            $stmtUpdate = $this->db->prepare("UPDATE sdm_presensi_log SET status_kehadiran = 'Alpha', catatan_admin = 'Admin: Izin dibatalkan/ditolak. Status otomatis Alpha karena tidak ada data scan kehadiran.' WHERE id_presensi = ?");
                            $stmtUpdate->execute([$existing['id_presensi']]);
                        } else {
                            // Jika hari ini atau tanggal masa depan, hapus log agar pegawai bisa melakukan presensi normal
                            $stmtDelete = $this->db->prepare("DELETE FROM sdm_presensi_log WHERE id_presensi = ?");
                            $stmtDelete->execute([$existing['id_presensi']]);
                        }
                    }
                }

                $curr = strtotime('+1 day', $curr);
            }
            return true;
        } catch (\Exception $e) {
            error_log("Error in removeIzinFromPresensiLog: " . $e->getMessage());
            return false;
        }
    }

    public function deleteIzin($id)
    {
        $this->removeIzinFromPresensiLog($id);
        $stmt = $this->db->prepare("DELETE FROM sdm_izin WHERE id_izin = :id");
        return $stmt->execute(['id' => $id]);
    }

    public function getStatList($type)
    {
        $sql = "SELECT id_pegawai, nip, nama_lengkap, foto_profil, kategori_pegawai FROM sdm_pegawai WHERE nip != '" . Security::$admin_root_nip . "' ";
        $params = [];

        if ($type === 'dosen_l') {
            $sql .= " AND kategori_pegawai = 'Dosen' AND (gender = 'L' OR gender = 'Laki-laki')";
        } else if ($type === 'dosen_p') {
            $sql .= " AND kategori_pegawai = 'Dosen' AND (gender = 'P' OR gender = 'Perempuan')";
        } else if ($type === 'tendik_l') {
            $sql .= " AND (kategori_pegawai != 'Dosen' OR kategori_pegawai IS NULL) AND (gender = 'L' OR gender = 'Laki-laki')";
        } else if ($type === 'tendik_p') {
            $sql .= " AND (kategori_pegawai != 'Dosen' OR kategori_pegawai IS NULL) AND (gender = 'P' OR gender = 'Perempuan')";
        } else if (strpos($type, 'edu_') === 0) {
            $jenjang = strtoupper(substr($type, 4));
            $sql = "SELECT p.id_pegawai, p.nip, p.nama_lengkap, p.foto_profil, p.kategori_pegawai 
                    FROM sdm_pegawai p
                    WHERE p.nip != '" . Security::$admin_root_nip . "' AND p.id_pegawai IN (
                        SELECT id_pegawai FROM (
                            SELECT id_pegawai, 
                            SUBSTRING_INDEX(GROUP_CONCAT(jenjang ORDER BY CASE 
                                WHEN jenjang = 'S3' THEN 5 
                                WHEN jenjang = 'S2' THEN 4 
                                WHEN jenjang = 'S1' THEN 3 
                                WHEN jenjang = 'D3' THEN 2 
                                WHEN jenjang = 'SMA' THEN 1 
                                ELSE 0 END DESC), ',', 1) as latest_jenjang
                            FROM sdm_pendidikan
                            GROUP BY id_pegawai
                        ) as subedu
                        WHERE subedu.latest_jenjang = :jenjang
                    )";
            $params['jenjang'] = $jenjang;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    public function deletePresence($id)
    {
        // Ambil data sebelum dihapus untuk sinkronisasi jika log merupakan izin/cuti
        $stmtGet = $this->db->prepare("SELECT id_pegawai, tgl_presensi, status_kehadiran FROM sdm_presensi_log WHERE id_presensi = ?");
        $stmtGet->execute([$id]);
        $pres = $stmtGet->fetch();

        if ($pres && in_array($pres['status_kehadiran'], ['Cuti', 'Izin', 'Sakit'])) {
            $this->handleCancelOrAdjustIzinOnCorrection($pres['id_pegawai'], $pres['tgl_presensi'], $pres['status_kehadiran'], 'Dihapus');
        }

        $stmt = $this->db->prepare("DELETE FROM sdm_presensi_log WHERE id_presensi = ?");
        return $stmt->execute([$id]);
    }

    public function saveFingerspotUser($data)
    {
        $sql = "INSERT INTO sdm_fingerspot_users (
                    cloud_id, pin, name, privilege, finger, face, password, rfid, vein, template, trans_id
                ) VALUES (
                    :cloud_id, :pin, :name, :privilege, :finger, :face, :password, :rfid, :vein, :template, :trans_id
                ) ON DUPLICATE KEY UPDATE
                    name = VALUES(name),
                    privilege = VALUES(privilege),
                    finger = VALUES(finger),
                    face = VALUES(face),
                    password = VALUES(password),
                    rfid = VALUES(rfid),
                    vein = VALUES(vein),
                    template = VALUES(template),
                    trans_id = VALUES(trans_id)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'cloud_id'  => $data['cloud_id'] ?? '',
            'pin'       => $data['pin'] ?? '',
            'name'      => $data['name'] ?? null,
            'privilege' => isset($data['privilege']) ? (int)$data['privilege'] : null,
            'finger'    => $data['finger'] ?? null,
            'face'      => $data['face'] ?? null,
            'password'  => $data['password'] ?? null,
            'rfid'      => $data['rfid'] ?? null,
            'vein'      => $data['vein'] ?? null,
            'template'  => $data['template'] ?? null,
            'trans_id'  => $data['trans_id'] ?? null
        ]);
    }

    public function getFingerspotUsers()
    {
        $sql = "SELECT fu.*, m.nama_mesin 
                FROM sdm_fingerspot_users fu
                LEFT JOIN sdm_fingerspot_mesin m ON fu.cloud_id = m.cloud_id
                WHERE fu.pin != '' AND fu.pin IS NOT NULL AND fu.cloud_id != '' AND fu.cloud_id IS NOT NULL
                ORDER BY CAST(fu.pin AS UNSIGNED) ASC, fu.name ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll() ?: [];
    }

    // ============================================================
    // GEOLOKASI & PRESENSI LOKASI
    // ============================================================

    public function getAllLokasiPresensi($onlyActive = false)
    {
        $sql = "SELECT * FROM sdm_presensi_lokasi";
        if ($onlyActive) {
            $sql .= " WHERE is_aktif = 1";
        }
        $sql .= " ORDER BY id_lokasi ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll() ?: [];
    }

    public function getLokasiPresensiById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM sdm_presensi_lokasi WHERE id_lokasi = ? LIMIT 1");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function saveLokasiPresensi($data)
    {
        $id = !empty($data['id_lokasi']) ? (int)$data['id_lokasi'] : null;
        $nama = trim($data['nama_lokasi'] ?? '');
        $alamat = trim($data['alamat'] ?? '');
        $lat = (float)($data['latitude'] ?? 0);
        $lng = (float)($data['longitude'] ?? 0);
        $rad = !empty($data['radius_meter']) ? (int)$data['radius_meter'] : 100;
        $aktif = isset($data['is_aktif']) ? (int)$data['is_aktif'] : 1;

        if ($id) {
            $sql = "UPDATE sdm_presensi_lokasi 
                    SET nama_lokasi = :nama, alamat = :alamat, latitude = :lat, longitude = :lng, radius_meter = :rad, is_aktif = :aktif 
                    WHERE id_lokasi = :id";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                'nama'   => $nama,
                'alamat' => $alamat,
                'lat'    => $lat,
                'lng'    => $lng,
                'rad'    => $rad,
                'aktif'  => $aktif,
                'id'     => $id
            ]);
        } else {
            $sql = "INSERT INTO sdm_presensi_lokasi (nama_lokasi, alamat, latitude, longitude, radius_meter, is_aktif)
                    VALUES (:nama, :alamat, :lat, :lng, :rad, :aktif)";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                'nama'   => $nama,
                'alamat' => $alamat,
                'lat'    => $lat,
                'lng'    => $lng,
                'rad'    => $rad,
                'aktif'  => $aktif
            ]);
        }
    }

    public function deleteLokasiPresensi($id)
    {
        $stmt = $this->db->prepare("DELETE FROM sdm_presensi_lokasi WHERE id_lokasi = ?");
        return $stmt->execute([$id]);
    }

    public function updateLokasiStatus($id, $status)
    {
        $stmt = $this->db->prepare("UPDATE sdm_presensi_lokasi SET is_aktif = ? WHERE id_lokasi = ?");
        return $stmt->execute([(int)$status, (int)$id]);
    }

    /**
     * Hitung jarak dua koordinat GPS menggunakan formula Haversine (hasil dalam meter)
     */
    public function calculateDistanceMeters($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371000; // Meter
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }

    /**
     * Submit Presensi Berbasis Lokasi (GPS) Pegawai
     */
    public function submitPresensiLokasi($id_pegawai, $tanggal, $kategori, $lat, $lng, $catatan = '', $waktu = '', $fotoDepan = null, $fotoBelakang = null)
    {
        // Pastikan zona waktu selalu Indonesia Barat (WIB)
        date_default_timezone_set('Asia/Jakarta');

        $today = date('Y-m-d');
        // Validasi: hanya dapat dilakukan hari ini
        if ($tanggal !== $today) {
            throw new \Exception("Presensi hanya dapat dilakukan untuk hari ini (" . date('d-m-Y') . ").");
        }

        // Level 2: Cek apakah pegawai memiliki Izin / Cuti yang berstatus APPROVED hari ini
        $izinToday = $this->hasApprovedIzinDate($id_pegawai, $today);
        if ($izinToday) {
            throw new \Exception("Anda tidak dapat melakukan presensi karena Anda tercatat sedang " . $izinToday['jenis_izin'] . " resmi (Approved) hari ini. Hubungi admin jika ingin membatalkan izin/cuti untuk masuk kerja.");
        }

        $lat = (float)$lat;
        $lng = (float)$lng;
        if (empty($lat) || empty($lng)) {
            throw new \Exception("Koordinat lokasi GPS tidak valid atau belum terdeteksi.");
        }

        $kategori = strtolower(trim($kategori));
        if (!in_array($kategori, ['masuk', 'pulang'])) {
            throw new \Exception("Kategori presensi tidak valid. Pilih Presensi Masuk atau Presensi Pulang.");
        }

        // Ambil daftar lokasi aktif
        $lokasiList = $this->getAllLokasiPresensi(true);
        if (empty($lokasiList)) {
            $lokasiList = [[
                'id_lokasi'    => 1,
                'nama_lokasi'  => 'Kampus STIT Madani',
                'latitude'     => -7.801194,
                'longitude'    => 110.364917,
                'radius_meter' => 150
            ]];
        }

        // Verifikasi Geofence Radius
        $isInRadius = false;
        $minDistance = PHP_FLOAT_MAX;
        $matchedLocation = null;

        foreach ($lokasiList as $loc) {
            $dist = $this->calculateDistanceMeters($lat, $lng, (float)$loc['latitude'], (float)$loc['longitude']);
            if ($dist < $minDistance) {
                $minDistance = $dist;
                $matchedLocation = $loc;
            }
            if ($dist <= (int)$loc['radius_meter']) {
                $isInRadius = true;
                $matchedLocation = $loc;
                break;
            }
        }

        if ($isInRadius) {
            $statusKehadiran = 'Hadir';
            $idLokasi = $matchedLocation['id_lokasi'] ?? null;
            $namaLokasi = $matchedLocation['nama_lokasi'] ?? 'Kampus STIT Madani';
        } else {
            // User di luar radius resmi: presensi tetap diterima dan tercatat sebagai Dinas Luar
            $statusKehadiran = 'Dinas Luar';
            $idLokasi = null;
            $namaLokasi = $matchedLocation['nama_lokasi'] ?? 'Titik Kampus';
        }

        // Tentukan jam presensi (prioritaskan waktu dari running clock jika valid, fallback server WIB)
        if (!empty($waktu) && preg_match('/(\d{2}:\d{2}(?::\d{2})?)/', $waktu, $m)) {
            $jamSekarang = (strlen($m[1]) === 5) ? $m[1] . ':00' : $m[1];
        } else {
            $jamSekarang = date('H:i:s');
        }

        $coordsStr = $lat . ',' . $lng;

        // Cek log presensi hari ini
        $stmtCheck = $this->db->prepare("SELECT * FROM sdm_presensi_log WHERE id_pegawai = ? AND tgl_presensi = ? LIMIT 1");
        $stmtCheck->execute([$id_pegawai, $today]);
        $existing = $stmtCheck->fetch();

        if ($kategori === 'masuk') {
            if ($existing && !empty($existing['jam_masuk']) && $existing['jam_masuk'] !== '00:00:00') {
                throw new \Exception("Anda sudah melakukan presensi masuk hari ini pada pukul " . substr($existing['jam_masuk'], 0, 5) . " WIB.");
            }

            $catatanText = "Presensi Masuk via " . ($isInRadius ? "Lokasi (" . $namaLokasi . ")" : "Dinas Luar (~" . round($minDistance) . "m dari " . $namaLokasi . ")") . (!empty($catatan) ? " - " . $catatan : "");

            if ($existing) {
                $catatanBaru = !empty($existing['catatan_admin']) ? $existing['catatan_admin'] . " | " . $catatanText : $catatanText;
                $stmtUp = $this->db->prepare("UPDATE sdm_presensi_log 
                                              SET jam_masuk = ?, lat_long_masuk = ?, id_lokasi_masuk = ?, status_kehadiran = ?, catatan_admin = ?,
                                                  foto_masuk = COALESCE(?, foto_masuk),
                                                  foto_masuk_belakang = COALESCE(?, foto_masuk_belakang)
                                              WHERE id_presensi = ?");
                $stmtUp->execute([$jamSekarang, $coordsStr, $idLokasi, $statusKehadiran, $catatanBaru, $fotoDepan, $fotoBelakang, $existing['id_presensi']]);
            } else {
                $stmtIn = $this->db->prepare("INSERT INTO sdm_presensi_log 
                                              (id_pegawai, tgl_presensi, jam_masuk, lat_long_masuk, id_lokasi_masuk, status_kehadiran, catatan_admin, foto_masuk, foto_masuk_belakang) 
                                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmtIn->execute([$id_pegawai, $today, $jamSekarang, $coordsStr, $idLokasi, $statusKehadiran, $catatanText, $fotoDepan, $fotoBelakang]);
            }

            $lokasiLabel = $isInRadius ? $namaLokasi : 'Dinas Luar';
            return [
                'success' => true,
                'message' => "Presensi Masuk (" . $statusKehadiran . ") berhasil dicatat pada pukul " . substr($jamSekarang, 0, 5) . " WIB" . ($isInRadius ? " di " . $namaLokasi : " (Dinas Luar)") . ".",
                'jam'     => $jamSekarang,
                'lokasi'  => $lokasiLabel,
                'status'  => $statusKehadiran
            ];
        } else {
            // kategori == 'pulang'
            if ($existing && !empty($existing['jam_pulang']) && $existing['jam_pulang'] !== '00:00:00') {
                throw new \Exception("Anda sudah melakukan presensi pulang hari ini pada pukul " . substr($existing['jam_pulang'], 0, 5) . " WIB.");
            }

            $catatanText = "Presensi Pulang via " . ($isInRadius ? "Lokasi (" . $namaLokasi . ")" : "Dinas Luar (~" . round($minDistance) . "m dari " . $namaLokasi . ")") . (!empty($catatan) ? " - " . $catatan : "");

            // Jika status sebelumnya atau saat ini Dinas Luar, tetap pertahankan status Dinas Luar
            $finalStatus = ($existing && $existing['status_kehadiran'] === 'Dinas Luar') ? 'Dinas Luar' : $statusKehadiran;

            if ($existing) {
                $catatanBaru = !empty($existing['catatan_admin']) ? $existing['catatan_admin'] . " | " . $catatanText : $catatanText;
                $stmtUp = $this->db->prepare("UPDATE sdm_presensi_log 
                                              SET jam_pulang = ?, lat_long_pulang = ?, id_lokasi_pulang = ?, status_kehadiran = ?, catatan_admin = ?,
                                                  foto_pulang = COALESCE(?, foto_pulang),
                                                  foto_pulang_belakang = COALESCE(?, foto_pulang_belakang)
                                              WHERE id_presensi = ?");
                $stmtUp->execute([$jamSekarang, $coordsStr, $idLokasi, $finalStatus, $catatanBaru, $fotoDepan, $fotoBelakang, $existing['id_presensi']]);
            } else {
                $stmtIn = $this->db->prepare("INSERT INTO sdm_presensi_log 
                                              (id_pegawai, tgl_presensi, jam_pulang, lat_long_pulang, id_lokasi_pulang, status_kehadiran, catatan_admin, foto_pulang, foto_pulang_belakang) 
                                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmtIn->execute([$id_pegawai, $today, $jamSekarang, $coordsStr, $idLokasi, $finalStatus, $catatanText, $fotoDepan, $fotoBelakang]);
            }

            $lokasiLabel = $isInRadius ? $namaLokasi : 'Dinas Luar';
            return [
                'success' => true,
                'message' => "Presensi Pulang (" . $finalStatus . ") berhasil dicatat pada pukul " . substr($jamSekarang, 0, 5) . " WIB" . ($isInRadius ? " di " . $namaLokasi : " (Dinas Luar)") . ".",
                'jam'     => $jamSekarang,
                'lokasi'  => $lokasiLabel,
                'status'  => $finalStatus
            ];
        }
    }

    /**
     * Hak akses multi-modul: ambil semua (module_slug, role) milik akun.
     */
    public function getModuleAkses($idUser)
    {
        $stmt = $this->db->prepare(
            "SELECT module_slug, role FROM sdm_user_module_roles WHERE id_user = ? ORDER BY module_slug, role"
        );
        $stmt->execute([(int) $idUser]);
        return $stmt->fetchAll();
    }

    /**
     * Simpan hak akses multi-modul (replace semua baris akun).
     * $akses = [module_slug => [role, ...]]
     */
    public function saveModuleAkses($idUser, array $akses)
    {
        $this->db->prepare("DELETE FROM sdm_user_module_roles WHERE id_user = ?")->execute([(int) $idUser]);

        $stmt = $this->db->prepare(
            "INSERT IGNORE INTO sdm_user_module_roles (id_user, module_slug, role) VALUES (?, ?, ?)"
        );
        foreach ($akses as $moduleSlug => $roles) {
            if (!is_array($roles)) continue;
            foreach ($roles as $role) {
                if (!in_array($role, ['admin', 'user', 'viewer'], true)) continue;
                $stmt->execute([(int) $idUser, (string) $moduleSlug, $role]);
            }
        }
        return true;
    }
}