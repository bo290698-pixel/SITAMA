<?php

namespace Controllers;

use Core\Controller;
use Models\SDMModel;
use Config\Security;

/**
 * Dashboard Controller (Aplikasi SDM)
 * Dilengkapi dengan sistem keamanan internal
 * dan API Endpoints untuk semua operasi CRUD
 */
class DashboardController extends Controller
{
    private $sdmModel;

    public function __construct()
    {
        // Auth Check: Cek apakah session user_id sudah ada
        if (!isset($_SESSION['user_id'])) {
            // Jika request API (expects JSON), return error
            if ($this->isApiRequest()) {
                $this->jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
                return;
            }
            // Jika tidak ada, tendang balik ke Portal Login Lokal
            legacy_redirect('auth');
            exit;
        }

        // CSRF Protection untuk seluruh request POST di Dashboard
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
        }

        $this->sdmModel = new SDMModel();
    }

    // ============================================================
    // HELPER METHODS
    // ============================================================

    private function isAdmin(): bool
    {
        $role = $this->getUserRole();
        return $role === 'admin' || $role === 'superadmin';
    }

    private function isAdminOrViewer(): bool
    {
        $role = $this->getUserRole();
        return $role === 'admin' || $role === 'superadmin' || $role === 'viewer';
    }

    private function checkAdminOrViewer(): void
    {
        if (!$this->isAdminOrViewer()) {
            $this->jsonResponse(['success' => false, 'message' => 'Akses ditolak.'], 403);
            exit;
        }
    }

    private function requirePostMethod(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
            exit;
        }
    }

    private function requireOwnerOrAdmin($targetPegawaiId): void
    {
        if (!$this->isAdmin() && (int) $targetPegawaiId !== (int) ($_SESSION['user_id'] ?? 0)) {
            $this->jsonResponse(['success' => false, 'message' => 'Akses ditolak: Anda tidak memiliki izin atas data pegawai ini.'], 403);
            exit;
        }
    }

    private function isApiRequest()
    {
        return (
            isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false
        ) || (
            isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest'
        ) || $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    private function getUserRole()
    {
        return trim($_SESSION['user_role'] ?? 'user');
    }

    private function checkAdminOnly()
    {
        $role = $this->getUserRole();
        if ($role !== 'admin' && $role !== 'superadmin') {
            $this->jsonResponse(['success' => false, 'message' => 'Hanya Admin yang dapat melakukan aksi ini. (Role detected: ' . $role . ')'], 403);
            exit;
        }
    }

    private function handleException(\Exception $e, $defaultMsg = 'Terjadi kesalahan sistem internal.')
    {
        // Tentukan direktori log di root aplikasi/storage/logs
        $logDir = dirname(__DIR__, 2) . '/storage/logs/';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
            // Tambahkan proteksi agar folder storage tidak bisa dibuka lewat browser
            file_put_contents(dirname($logDir) . '/.htaccess', "Deny from all");
        }

        $logFile = $logDir . 'app_error.log';
        $timestamp = date('Y-m-d H:i:s');
        $errorMessage = "[$timestamp] SDM Error: " . $e->getMessage() . PHP_EOL;
        
        // Tulis ke file log aplikasi
        file_put_contents($logFile, $errorMessage, FILE_APPEND);

        $isDebug = function_exists('config') ? (bool) config('app.debug', false) : false;

        // Jika error mengandung SQLSTATE (Database Error) atau mode non-debug, sembunyikan detail teknis
        if (!$isDebug || strpos($e->getMessage(), 'SQLSTATE') !== false || $e instanceof \PDOException) {
            $this->jsonResponse(['success' => false, 'message' => $defaultMsg], 200);
        } else {
            // Tampilkan pesan error non-teknis saat debug lokal
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 200);
        }
    }

    // ============================================================
    // PAGE VIEWS
    // ============================================================

    /**
     * Dashboard Admin
     * Diakses via: /sistem_sdm/public/index.php?url=dashboard
     */
    public function index()
    {
        // Redirect non-admin & non-viewer to their specific dashboard
        if (!$this->isAdminOrViewer()) {
            legacy_redirect('dashboard/user');
            exit;
        }
        $role = $this->getUserRole();

        $date = $_GET['date'] ?? date('Y-m-d');

        // Automaticaly sync Alpha for yesterday
        $this->sdmModel->syncAlphaStatus();

        // Data master untuk dropdown di form
        $unit_list = $this->sdmModel->getAllUnit();
        $jabatan_list = $this->sdmModel->getAllJabatan();
        $pegawai_list = $this->sdmModel->getAllPegawai();
        $stats = $this->sdmModel->getStats();
        $presensi_data = $this->sdmModel->getPresensiByDate($date);

        // Filter & Gabung Sudah & Belum Absen
        $sudah_ids = array_column($presensi_data, 'id_pegawai');
        $presensi_all = [];

        // Data yang sudah absen
        foreach ($presensi_data as $pd) {
            $pd['is_absen'] = true;
            $presensi_all[] = $pd;
        }

        // Data yang belum absen (Data Diri diambil dari $pegawai_list)
        foreach ($pegawai_list as $p) {
            if (!in_array($p['id_pegawai'], $sudah_ids) && $p['nip'] !== Security::$admin_root_nip) {
                $p['is_absen'] = false;
                $p['jam_masuk'] = '-';
                $p['jam_pulang'] = '-';
                $p['status_kehadiran'] = 'Belum Absen';
                $p['mesin_masuk'] = '-';
                $p['mesin_pulang'] = '-';
                $p['is_koreksi'] = 0;
                $presensi_all[] = $p;
            }
        }

        // Urutkan berdasarkan Nama Lengkap
        usort($presensi_all, function($a, $b) {
            return strcmp($a['nama_lengkap'], $b['nama_lengkap']);
        });

        $user_email = $_SESSION['user_email'] ?? '';
        $loggedinUser = $this->sdmModel->getPegawaiByEmail($user_email);
        $user_foto = ($loggedinUser && !empty($loggedinUser['foto_profil'])) ? $loggedinUser['foto_profil'] : null;

        // Jam Operasional & Setting
        $working_hours = $this->sdmModel->getStandardHoursByDate($date);
        $presensi_settings = $this->sdmModel->getPresensiSettings();

        $data = [
            'judul'           => 'Dashboard SDM - STITMA',
            'user_name'       => $_SESSION['user_name'] ?? 'Pengguna',
            'user_role'       => $role,
            'user_foto'       => $user_foto,
            'unit_list'       => $unit_list,
            'jabatan_list'    => $jabatan_list,
            'pegawai_list'    => $pegawai_list,
            'stats'           => $stats,
            'presensi_all'    => $presensi_all,
            'filter_date'     => $date,
            'working_hours'   => $working_hours,
            'presensi_settings' => $presensi_settings,
            'mesin_list'      => $this->sdmModel->getMesinList(),
            'jam_kerja_list'  => $this->sdmModel->getJamKerjaList(),
            'lokasi_list'     => $this->sdmModel->getAllLokasiPresensi(),
            'surat_settings'  => $this->sdmModel->getAppSettings(),
            'webhook_url'     => url('api/webhook_fingerspot'),
            'webhook_token'   => \Core\Env::get('FINGERSPOT_WEBHOOK_TOKEN')
        ];

        $this->view('layouts/header', $data);
        $this->view('dashboard/index', $data);
        $this->view('layouts/footer', $data);
    }

    /**
     * API: Menarik Data Absen dari Fingerspot secara Manual
     * Endpoint: dashboard/fetch_fingerspot_attlog
     */
    /**
     * API: Mendapatkan data tren kehadiran 7 hari terakhir
     * Return JSON for Chart.js
     */
    public function get_trend_attendance()
    {
        $this->checkAdminOrViewer();
        $trend = $this->sdmModel->getTrendPresence();
        $this->jsonResponse(['success' => true, 'data' => $trend]);
    }

    public function save_presence_correction()
    {
        $this->checkAdminOnly();
        
        try {
            $data = [
                'id_pegawai'       => (int)($_POST['id_pegawai'] ?? 0),
                'tgl_presensi'     => $_POST['tgl_presensi'] ?? date('Y-m-d'),
                'jam_masuk'        => !empty($_POST['jam_masuk']) ? $_POST['jam_masuk'] : null,
                'jam_pulang'       => !empty($_POST['jam_pulang']) ? $_POST['jam_pulang'] : null,
                'status_kehadiran' => trim($_POST['status_kehadiran'] ?? 'Hadir'),
                'alasan'           => trim($_POST['alasan'] ?? ''),
                'catatan_admin'    => trim($_POST['catatan_admin'] ?? '')
            ];

            if ($data['id_pegawai'] <= 0) {
                return $this->jsonResponse(['success' => false, 'message' => 'Pegawai tidak valid.'], 400);
            }

            // Validasi saldo jika status diubah ke Cuti
            if ($data['status_kehadiran'] === 'Cuti') {
                $stats = $this->sdmModel->getUserStats($data['id_pegawai']);
                $existingCheck = $this->sdmModel->hasApprovedIzinDate($data['id_pegawai'], $data['tgl_presensi']);
                $isAlreadyCuti = $existingCheck && in_array($existingCheck['jenis_izin'], ['Cuti', 'Cuti Tahunan']);
                if (!$isAlreadyCuti && ($stats['sisa_cuti'] ?? 0) <= 0) {
                    return $this->jsonResponse(['success' => false, 'message' => 'Gagal mengubah ke Cuti: Saldo cuti tahunan pegawai ini sudah habis (0 hari).'], 400);
                }
            }
            
            if ($this->sdmModel->savePresenceCorrection($data)) {
                $this->jsonResponse(['success' => true, 'message' => 'Koreksi presensi berhasil disimpan dan disinkronkan dengan dokumen izin/cuti.']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'Gagal menyimpan koreksi presensi di Model']);
            }
        } catch (\Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => 'Exception: ' . $e->getMessage()]);
        }
    }

    public function delete_presence($id = null)
    {
        $this->checkAdminOnly();
        if (!$id) $this->jsonResponse(['success' => false, 'message' => 'ID Presensi tidak valid.'], 400);

        try {
            if ($this->sdmModel->deletePresence($id)) {
                $this->jsonResponse(['success' => true, 'message' => 'Data kehadiran berhasil dihapus.']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'Gagal menghapus data kehadiran.']);
            }
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    /**
     * Sinkronisasi Log Absensi dari Fingerspot Cloud API
     * Mendukung multi-mesin sesuai daftar mesin yang terdaftar.
     */
    public function fetch_fingerspot_attlog()
    {
        $this->checkAdminOnly();
        $api_token = 'VUH86GBXZ9GJLKW5'; // Default Token
        $mesin_list = $this->sdmModel->getMesinList();
        
        if (empty($mesin_list)) {
            $this->jsonResponse(['success' => false, 'message' => 'Belum ada mesin yang terdaftar untuk sinkronisasi.']);
        }

        $url = 'https://developer.fingerspot.io/api/get_attlog';
        $savedCountTotal = 0;
        $errors = [];

        foreach ($mesin_list as $mesin) {
            $cloud_id = $mesin['cloud_id'];
            $nama_mesin = $mesin['nama_mesin'];

            $postData = json_encode([
                "trans_id"   => "1",
                "cloud_id"   => $cloud_id,
                "start_date" => date('Y-m-d', strtotime('-1 days')),
                "end_date"   => date('Y-m-d')
            ]);
            
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', "Authorization: Bearer $api_token"]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            $result = curl_exec($ch);
            $errNo = curl_errno($ch);
            curl_close($ch);

            if ($errNo) {
                $errors[] = "Mesin $nama_mesin: Network Error.";
                continue;
            }

            $response = json_decode($result, true);
            if (!$response || !isset($response['success']) || !$response['success']) {
                $errors[] = "Mesin $nama_mesin: " . ($response['message'] ?? 'API Error');
                continue;
            }

            $logs = $response['data'] ?? [];
            foreach ($logs as $log) {
                $pin = $log['pin'];
                $scan_date = $log['scan_date'];
                $status_scan = $log['status_scan'] ?? 0; // 0: in, 1: out
                $date = date('Y-m-d', strtotime($scan_date));
                $time = date('H:i:s', strtotime($scan_date));

                $pegawai = $this->sdmModel->getPegawaiByPin($pin);
                if (!$pegawai) continue;

                $this->sdmModel->savePresenceFromFinger($pegawai['id_pegawai'], $date, $time, $mesin['id'], $status_scan);
                $savedCountTotal++;
            }
        }

        $finalMsg = "Sinkronisasi selesai. Berhasil memproses total $savedCountTotal data absen.";
        if (!empty($errors)) {
            $finalMsg .= " Catatan: " . implode(", ", $errors);
        }

        $this->jsonResponse(['success' => true, 'message' => $finalMsg]);
    }

    /**
     * API for Presence Data Filtering (AJAX)
     * Endpoint: dashboard/get_presence_api?date=YYYY-MM-DD
     */
    public function get_presence_api()
    {
        $this->checkAdminOrViewer();
        $date = $_GET['date'] ?? date('Y-m-d');
        $pegawai_list = $this->sdmModel->getAllPegawai();
        $presensi_data = $this->sdmModel->getPresensiByDate($date);

        $sudah_ids = array_column($presensi_data, 'id_pegawai');
        $presensi_sudah = $presensi_data;
        $presensi_belum = [];
        
        foreach ($pegawai_list as $p) {
            if (!in_array($p['id_pegawai'], $sudah_ids) && $p['nip'] !== Security::$admin_root_nip) {
                $presensi_belum[] = $p;
            }
        }

        $this->jsonResponse([
            'success' => true,
            'date' => $date,
            'working_hours' => $this->sdmModel->getStandardHoursByDate($date),
            'sudah' => $presensi_sudah,
            'belum' => $presensi_belum
        ]);
    }

    /**
     * Save Presence Settings
     */
    public function save_presensi_settings()
    {
        $this->checkAdminOnly();
        $this->sdmModel->savePresensiSettings($_POST);
        $role = $this->getUserRole();
        $this->jsonResponse(['success' => true, 'message' => "Pengaturan operasional berhasil disimpan."]);
    }

    public function save_surat_settings()
    {
        $this->checkAdminOnly();
        $this->requirePostMethod();

        $pairs = [
            'surat_ketua_unit_jabatan' => $_POST['surat_ketua_unit_jabatan'] ?? 'Ketua Unit Kepegawaian',
            'surat_ketua_unit_nama'    => $_POST['surat_ketua_unit_nama'] ?? '',
            'surat_ketua_unit_nip'     => $_POST['surat_ketua_unit_nip'] ?? '',
        ];

        $this->sdmModel->saveAppSettings($pairs);
        return $this->jsonResponse(['success' => true, 'message' => 'Pengaturan Ketua Unit pada surat berhasil disimpan.']);
    }

    /**
     * Machine CRUD
     */
    public function save_mesin()
    {
        $this->checkAdminOnly();
        
        $cloud_id = $_POST['cloud_id'] ?? '';
        $id_mesin = $_POST['id_mesin'] ?? null;
        
        if (empty($cloud_id)) {
            $this->jsonResponse(['success' => false, 'message' => 'Cloud ID wajib diisi.']);
            return;
        }

        // Verifikasi dan ambil nama mesin dari API Fingerspot (get_device)
        $api_token = 'VUH86GBXZ9GJLKW5';
        $url = 'https://developer.fingerspot.io/api/get_device';
        $data = '{"trans_id":"1", "cloud_id":"' . $cloud_id . '"}';
        $authorization = "Authorization: Bearer $api_token";

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json', $authorization));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
        $result = curl_exec($ch);
        curl_close($ch);

        $response = json_decode($result, true);

        if (!$response || !isset($response['success']) || !$response['success']) {
            $msg = $response['message'] ?? 'Cloud ID tidak valid atau tidak terdaftar di Fingerspot Cloud.';
            $this->jsonResponse(['success' => false, 'message' => $msg]);
            return;
        }

        // Ambil nama mesin dari response API
        $nama_mesin = $response['data']['device_name'] ?? ('Fingerspot ' . substr($cloud_id, 0, 8));
        
        $saveData = [
            'id_mesin'   => $id_mesin,
            'nama_mesin' => $nama_mesin,
            'cloud_id'   => $cloud_id
        ];

        $this->sdmModel->saveMesin($saveData);
        $this->jsonResponse(['success' => true, 'message' => "Mesin \"$nama_mesin\" berhasil ditambahkan."]);
    }

    public function delete_mesin($id = null)
    {
        $this->checkAdminOnly();
        if (!$id) $this->jsonResponse(['success' => false, 'message' => 'ID tidak valid.'], 400);
        $this->sdmModel->deleteMesin($id);
        $this->jsonResponse(['success' => true, 'message' => 'Mesin berhasil dihapus.']);
    }

    public function save_jam_kerja()
    {
        $this->checkAdminOnly();
        
        $data = [
            'id' => $_POST['id_jam_kerja'] ?? null,
            'nama_kategori' => $_POST['nama_kategori'] ?? '',
            'jam_masuk' => $_POST['jam_masuk'] ?? '08:00',
            'jam_pulang' => $_POST['jam_pulang'] ?? '16:00',
            'istirahat_mulai' => $_POST['istirahat_mulai'] ?? '12:00',
            'istirahat_selesai' => $_POST['istirahat_selesai'] ?? '13:00',
            'hari_libur' => isset($_POST['hari_libur']) ? implode(',', $_POST['hari_libur']) : null,
            'is_default' => isset($_POST['is_default']) ? 1 : 0
        ];

        if (empty($data['nama_kategori'])) {
            $this->jsonResponse(['success' => false, 'message' => 'Nama kategori wajib diisi.']);
            return;
        }

        $this->sdmModel->saveJamKerja($data);
        $this->jsonResponse(['success' => true, 'message' => 'Kategori jam kerja berhasil disimpan.']);
    }

    public function delete_jam_kerja($id = null)
    {
        $this->checkAdminOnly();
        if (!$id) $this->jsonResponse(['success' => false, 'message' => 'ID tidak valid.'], 400);
        
        $this->sdmModel->deleteJamKerja($id);
        $this->jsonResponse(['success' => true, 'message' => 'Kategori jam kerja berhasil dihapus.']);
    }

    public function get_izin_list()
    {
        $idPegawai = $_SESSION['user_id'] ?? null;
        if (!$idPegawai) return $this->jsonResponse(['success' => false, 'message' => 'Sesi berakhir.'], 401);
        
        $role = $this->getUserRole();
        $params = $_GET;
        
        if ($role === 'admin' || $role === 'superadmin' || $role === 'operator' || $role === 'viewer') {
            $list = $this->sdmModel->getAllIzin($params);
        } else {
            $list = $this->sdmModel->getIzinByPegawai($idPegawai, $params);
        }
        
        $stats = $this->sdmModel->getUserStats($idPegawai);
        
        return $this->jsonResponse(['success' => true, 'data' => $list, 'stats' => $stats]);
    }

    public function get_dinas_luar_list()
    {
        $this->checkAdminOnly();
        $params = $_GET;
        $params['jenis_izin'] = 'Dinas Luar';
        $list = $this->sdmModel->getAllIzin($params);
        return $this->jsonResponse(['success' => true, 'data' => $list]);
    }

    public function submit_izin()
    {
        $idPegawai = $_SESSION['user_id'] ?? null;
        if (!$idPegawai) return $this->jsonResponse(['success' => false, 'message' => 'Sesi berakhir.'], 401);

        $fileUrl = '';
        if (isset($_FILES['file_lampiran'])) {
            $fileUrl = $this->uploadToDriveOrLocal($_FILES['file_lampiran'], 'Izin_Cuti', 'izin') ?? '';
        }

        $jenisIzin = trim($_POST['jenis_izin'] ?? '');
        if ($jenisIzin === '') {
            return $this->jsonResponse(['success' => false, 'message' => 'Jenis pengajuan wajib dipilih.'], 400);
        }

        $tglMulai = $_POST['tgl_mulai'] ?? '';
        $tglSelesai = $_POST['tgl_selesai'] ?? '';
        if (empty($tglMulai) || empty($tglSelesai)) {
            return $this->jsonResponse(['success' => false, 'message' => 'Tanggal mulai dan selesai wajib diisi.'], 400);
        }

        if (strtotime($tglMulai) > strtotime($tglSelesai)) {
            return $this->jsonResponse(['success' => false, 'message' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.'], 400);
        }

        // Validasi Anti-Mundur: Pengajuan cuti dan izin tidak boleh berlaku surut
        $today = date('Y-m-d');
        if ($tglMulai < $today) {
            $label = (stripos($jenisIzin, 'cuti') !== false) ? 'cuti' : 'izin';
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Pengajuan ' . $label . ' tidak boleh berlaku surut (mundur). Tanggal mulai harus hari ini (' . date('d-m-Y') . ') atau setelahnya.'
            ], 400);
        }

        $rules = $this->sdmModel::getIzinCutiRules();
        if (isset($rules[$jenisIzin])) {
            $rule = $rules[$jenisIzin];
            if (!empty($rule['wajib_lampiran']) && $fileUrl === '') {
                return $this->jsonResponse([
                    'success' => false,
                    'message' => 'Lampiran wajib diunggah untuk ' . $jenisIzin . ' (' . $rule['label_lampiran'] . ').'
                ], 400);
            }
            if (!empty($rule['maks_hari_kerja'])) {
                $pegawai = $this->sdmModel->getPegawaiById($idPegawai);
                $holidays = !empty($pegawai['hari_libur']) ? explode(',', $pegawai['hari_libur']) : ['Minggu'];
                $indoDays = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
                $workDays = 0;
                $c = strtotime($tglMulai);
                $e = strtotime($tglSelesai);
                while ($c <= $e) {
                    $dn = $indoDays[date('l', $c)] ?? '';
                    if (!in_array($dn, $holidays)) $workDays++;
                    $c = strtotime('+1 day', $c);
                }
                if ($workDays > (int)$rule['maks_hari_kerja']) {
                    return $this->jsonResponse([
                        'success' => false,
                        'message' => 'Durasi ' . $jenisIzin . ' maksimal ' . $rule['maks_hari_kerja'] . ' hari kerja (Anda memilih ' . $workDays . ' hari kerja).'
                    ], 400);
                }
            }
            if (!empty($rule['potong_saldo'])) {
                $pegawai = $pegawai ?? $this->sdmModel->getPegawaiById($idPegawai);
                $holidays = !empty($pegawai['hari_libur']) ? explode(',', $pegawai['hari_libur']) : ['Minggu'];
                $indoDays = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
                $workDays = 0;
                $c = strtotime($tglMulai);
                $e = strtotime($tglSelesai);
                while ($c <= $e) {
                    $dn = $indoDays[date('l', $c)] ?? '';
                    if (!in_array($dn, $holidays)) $workDays++;
                    $c = strtotime('+1 day', $c);
                }
                $uStats = $this->sdmModel->getUserStats($idPegawai);
                $sisaCuti = (int)($uStats['sisa_cuti'] ?? 0);
                if ($workDays > $sisaCuti) {
                    return $this->jsonResponse([
                        'success' => false,
                        'message' => 'Sisa saldo Cuti Tahunan Anda (' . $sisaCuti . ' hari) tidak mencukupi untuk ' . $workDays . ' hari kerja.'
                    ], 400);
                }
            }
        }

        $idIzin = $_POST['id_izin'] ?? null;

        // Validasi Anti-Ketimpangan: Cek benturan tanggal dengan izin/cuti yang sudah Pending / Approved
        $overlap = $this->sdmModel->checkDateOverlapIzin($idPegawai, $tglMulai, $tglSelesai, $idIzin);
        if ($overlap) {
            $fMulai = date('d-m-Y', strtotime($overlap['tgl_mulai']));
            $fSelesai = date('d-m-Y', strtotime($overlap['tgl_selesai']));
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Tanggal yang dipilih bertabrakan dengan pengajuan ' . $overlap['jenis_izin'] . ' (' . $fMulai . ' s/d ' . $fSelesai . ') yang berstatus ' . $overlap['status'] . '.'
            ], 400);
        }

        // Validasi Anti-Ketimpangan: Cek benturan tanggal dengan keputusan kehadiran/izin/cuti di log presensi
        $hadirConflict = $this->sdmModel->checkHadirConflict($idPegawai, $tglMulai, $tglSelesai);
        if ($hadirConflict) {
            $fHadir = date('d-m-Y', strtotime($hadirConflict['tgl_presensi']));
            $stKet = $hadirConflict['status_kehadiran'] ?: 'Hadir';
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Pengajuan tidak dapat diproses karena tanggal ' . $fHadir . ' sudah terisi keputusan (' . $stKet . '). Hubungi admin jika membutuhkan penyesuaian.'
            ], 400);
        }

        if ($jenisIzin === 'Cuti') {
            $stats = $this->sdmModel->getUserStats($idPegawai);
            $sisaCuti = $stats['sisa_cuti'] ?? 0;

            try {
                $start = new \DateTime($tglMulai);
                $end = new \DateTime($tglSelesai);
                $days = $start->diff($end)->days + 1;
                
                if ($days > $sisaCuti) {
                    return $this->jsonResponse([
                        'success' => false, 
                        'message' => 'Jumlah hari cuti yang diajukan (' . $days . ' hari) melebihi sisa cuti Anda (' . $sisaCuti . ' hari).'
                    ]);
                }
            } catch (\Exception $e) {
                return $this->jsonResponse(['success' => false, 'message' => 'Format tanggal tidak valid.'], 400);
            }
        }

        // Pegawai diperbolehkan mengajukan lebih dari 1 pengajuan selama tanggal tidak bentrok (dicek oleh checkDateOverlapIzin di atas).

        $data = [
            'id_izin' => $idIzin,
            'id_pegawai' => $idPegawai,
            'jenis_izin' => $jenisIzin,
            'tgl_mulai' => $_POST['tgl_mulai'],
            'tgl_selesai' => $_POST['tgl_selesai'],
            'keterangan' => $_POST['keterangan'] ?? '',
            'file_lampiran' => $fileUrl
        ];

        $this->sdmModel->saveIzin($data);
        return $this->jsonResponse(['success' => true, 'message' => 'Pengajuan cuti/izin berhasil dikirim.']);
    }

    public function delete_izin($id = null)
    {
        $this->checkAdminOnly();
        $id = $id ?? $_POST['id_izin'] ?? $_GET['id'] ?? null;
        if (!$id) return $this->jsonResponse(['success' => false, 'message' => 'ID pengajuan tidak valid.'], 400);
        $this->sdmModel->deleteIzin($id);
        return $this->jsonResponse(['success' => true, 'message' => 'Pengajuan izin/cuti berhasil dihapus.']);
    }

    public function update_izin_status()
    {
        $this->checkAdminOnly();
        $id = $_POST['id_izin'];
        $status = $_POST['status'];
        $adminId = $_SESSION['user_id'] ?? null;

        $this->sdmModel->updateIzinStatus($id, $status, $adminId);
        return $this->jsonResponse(['success' => true, 'message' => 'Status izin diperbarui.']);
    }

    public function save_izin_admin()
    {
        $this->checkAdminOnly();
        $idIzin = $_POST['id_izin'] ?? null;
        if (!$idIzin) {
            return $this->jsonResponse(['success' => false, 'message' => 'ID pengajuan tidak valid.'], 400);
        }

        $existing = $this->sdmModel->getIzinById($idIzin);
        if (!$existing) {
            return $this->jsonResponse(['success' => false, 'message' => 'Data pengajuan tidak ditemukan.'], 404);
        }

        $jenisIzin = $_POST['jenis_izin'] ?? $existing['jenis_izin'];
        $tglMulai = $_POST['tgl_mulai'] ?? $existing['tgl_mulai'];
        $tglSelesai = $_POST['tgl_selesai'] ?? $existing['tgl_selesai'];
        $status = $_POST['status'] ?? $existing['status'];
        $keterangan = $_POST['keterangan'] ?? $existing['keterangan'];

        if (empty($tglMulai) || empty($tglSelesai)) {
            return $this->jsonResponse(['success' => false, 'message' => 'Tanggal mulai dan selesai wajib diisi.'], 400);
        }
        if (strtotime($tglMulai) > strtotime($tglSelesai)) {
            return $this->jsonResponse(['success' => false, 'message' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.'], 400);
        }

        // Cek file lampiran baru jika diunggah
        $fileUrl = $existing['file_lampiran'];
        if (isset($_FILES['file_lampiran']) && $_FILES['file_lampiran']['error'] === UPLOAD_ERR_OK) {
            $uploadedUrl = $this->uploadToDriveOrLocal($_FILES['file_lampiran'], 'Izin_Cuti', 'izin');
            if ($uploadedUrl) {
                $fileUrl = $uploadedUrl;
            }
        }

        $adminId = $_SESSION['user_id'] ?? null;
        $this->sdmModel->saveIzin([
            'id_izin' => $idIzin,
            'id_pegawai' => $existing['id_pegawai'],
            'jenis_izin' => $jenisIzin,
            'tgl_mulai' => $tglMulai,
            'tgl_selesai' => $tglSelesai,
            'keterangan' => $keterangan,
            'file_lampiran' => $fileUrl
        ]);

        // Update status & sinkronisasi log presensi
        $this->sdmModel->updateIzinStatus($idIzin, $status, $adminId);

        return $this->jsonResponse(['success' => true, 'message' => 'Data pengajuan izin/cuti berhasil diperbarui.']);
    }

    /**
     * Generate Surat Izin / Cuti (HTML Siap Cetak / Save as PDF)
     * Hanya untuk pengajuan berstatus Approved oleh pemilik atau Admin/Viewer.
     */
    public function cetak_surat_izin($id = null)
    {
        if (!$id) {
            http_response_code(400);
            die('ID pengajuan tidak valid.');
        }

        $izin = $this->sdmModel->getIzinById($id);
        if (!$izin) {
            http_response_code(404);
            die('Data pengajuan izin/cuti tidak ditemukan.');
        }

        if (!$this->isAdminOrViewer() && (int) $izin['id_pegawai'] !== (int) ($_SESSION['user_id'] ?? 0)) {
            http_response_code(403);
            die('Akses ditolak: Anda tidak memiliki izin untuk mengakses surat ini.');
        }

        if (($izin['status'] ?? '') !== 'Approved') {
            http_response_code(403);
            die('Surat hanya dapat digenerate untuk pengajuan yang sudah disetujui (Approved).');
        }

        $approveTs = !empty($izin['tgl_approve'])
            ? strtotime($izin['tgl_approve'])
            : (!empty($izin['tgl_pengajuan']) ? strtotime($izin['tgl_pengajuan']) : time());
        $isCuti = stripos($izin['jenis_izin'] ?? '', 'cuti') !== false;
        $seq = $this->sdmModel->getApprovedLetterSequence((int) $izin['id_izin'], (int) date('Y'), $isCuti);
        $suratSettings = $this->sdmModel->getAppSettings();
        $this->view('dashboard/surat_izin_cuti', [
            'izin' => $izin,
            'surat_settings' => $suratSettings,
            'nomor_urut' => $seq,
        ]);
    }

    /**
     * Dashboard untuk User / Pegawai biasa
     * Diakses via: /sistem_sdm/public/index.php?url=dashboard/user
     * @return void
     */
    public function user()
    {
        if ($this->isAdminOrViewer()) {
            legacy_redirect('dashboard');
            exit;
        }
        $role = $this->getUserRole();
        $user_email = $_SESSION['user_email'] ?? '';
        $id_pegawai = $_SESSION['user_id'] ?? null;

        // Ambil data pegawai berdasarkan email institusi
        $pegawai = $this->sdmModel->getPegawaiByEmail($user_email);
        if ($pegawai && !empty($pegawai['id_pegawai'])) {
            $id_pegawai = $pegawai['id_pegawai'];
        }
        $user_stats = $this->sdmModel->getUserStats($id_pegawai);
        $user_trend = $this->sdmModel->getUserTrendPresence($id_pegawai);

        $filterMonth = isset($_GET['month']) ? $_GET['month'] : date('m');
        $filterYear = isset($_GET['year']) ? $_GET['year'] : date('Y');
        $filterStatus = isset($_GET['status']) ? $_GET['status'] : '';

        // Automaticaly sync Alpha for the selected period to ensure it's recorded in DB
        $this->sdmModel->syncUserAlphaRange($id_pegawai, $filterMonth, $filterYear);

        $data = [
            'judul'           => 'Dashboard Pegawai',
            'user_name'       => $_SESSION['user_name'] ?? 'Pengguna',
            'user_role'       => $role,
            'user_foto'       => ($pegawai && !empty($pegawai['foto_profil'])) ? $pegawai['foto_profil'] : null,
            'pegawai'         => $pegawai,
            'stats'           => $user_stats,
            'trend'           => $user_trend,
            'has_pending_izin'=> $this->sdmModel->hasPendingIzin($id_pegawai, 'Izin'),
            'has_pending_cuti'=> $this->sdmModel->hasPendingIzin($id_pegawai, 'Cuti'),
            'list_pendidikan' => $this->sdmModel->getPendidikanByPegawai($id_pegawai),
            'list_keluarga'   => $this->sdmModel->getKeluargaByPegawai($id_pegawai),
            'list_jabatan_aktif' => $this->sdmModel->getJabatanAktif($id_pegawai),
            'list_jabatan_riwayat' => $this->sdmModel->getRiwayatJabatan($id_pegawai),
            'list_presensi'   => $this->sdmModel->getPresensiHistory($id_pegawai, $filterMonth, $filterYear),
            'list_izin_user'  => $this->sdmModel->getIzinByPegawai($id_pegawai),
            'izin_cuti_rules' => $this->sdmModel::getIzinCutiRules(),
            'izin_approvers'  => $this->sdmModel->getIzinApprovers($id_pegawai),
            'filter_month'    => $filterMonth,
            'filter_year'     => $filterYear,
            'filter_status'   => $filterStatus,
            'lokasi_list'     => $this->sdmModel->getAllLokasiPresensi(true)
        ];

        $this->view('layouts/header', $data);
        $this->view('dashboard/user', $data);
        $this->view('layouts/footer', $data);
    }

    // ============================================================
    // API: PEGAWAI
    // ============================================================

    /**
     * GET pegawai detail by NIP (JSON API)
     * Endpoint: dashboard/get_pegawai/{nip}
     */
    public function get_pegawai($nip = null)
    {
        if (!$nip) {
            $this->jsonResponse(['success' => false, 'message' => 'NIP tidak diberikan.'], 400);
        }

        $pegawai = $this->sdmModel->getPegawaiByNip($nip);
        if (!$pegawai) {
            $this->jsonResponse(['success' => false, 'message' => 'Pegawai tidak ditemukan.'], 404);
        }

        $this->requireOwnerOrAdmin($pegawai['id_pegawai']);

        $this->jsonResponse($pegawai);
    }

    /**
     * POST save/update pegawai data utama
     * Endpoint: dashboard/save_pegawai
     */
    public function save_pegawai()
    {
        $this->requirePostMethod();

        try {
            $data = $_POST;

            // Jika bukan admin, paksa hanya boleh mengedit profil sendiri & blokir eskalasi hak akses
            if (!$this->isAdmin()) {
                $sessionUserId = (int) ($_SESSION['user_id'] ?? 0);
                $ownPegawai = $this->sdmModel->getPegawaiById($sessionUserId);
                if (!$ownPegawai) {
                    return $this->jsonResponse(['success' => false, 'message' => 'Akses ditolak.'], 403);
                }
                $data['id_pegawai'] = $sessionUserId;
                $data['nip'] = $ownPegawai['nip'];
                $data['nip_display'] = $ownPegawai['nip'];
                $data['nip_hidden'] = $ownPegawai['nip'];
                unset($data['role'], $data['status_aktif'], $data['pin_fingerspot']);
            }

            // Map nip_display ke nip jika ada
            if (isset($data['nip_display']) && !empty($data['nip_display'])) {
                $data['nip'] = $data['nip_display'];
            }

            // Validasi Required
            if (empty($data['nip']) || empty($data['nama_lengkap'])) {
                $this->jsonResponse(['success' => false, 'message' => 'NIP dan Nama Lengkap wajib diisi.'], 400);
            }

            // Jika ada nip hidden (edit mode), set sebagai flag
            $data['nip_hidden'] = $data['nip'] ?? '';
            if (isset($_POST['nip']) && !empty($_POST['nip'])) {
                $data['nip_hidden'] = $_POST['nip'];
            }

            // Handling file upload for foto_profil
            if (isset($_FILES['foto_profil'])) {
                $fotoUrl = $this->uploadToDriveOrLocal($_FILES['foto_profil'], 'Profil', 'profil');
                if ($fotoUrl) {
                    $data['foto_profil'] = $fotoUrl;
                }
            }

            // 1. Cek Duplikasi NIP (Hanya jika NIP berubah atau Input Baru)
            $nipInput = $data['nip_display'] ?? null;
            $nipOld = $data['nip'] ?? null; // Nip dari hidden input (untuk cek perubahan)
            $idPegawai = $data['id_pegawai'] ?? null; // ID riil dari database (jika edit)
            
            if ($nipInput) {
                // Jika Add Mode (ID kosong) ATAU NIP input berbeda dengan NIP lama
                if (empty($idPegawai) || strtolower(trim($nipInput)) !== strtolower(trim($nipOld))) {
                    $checkNip = $this->sdmModel->getPegawaiByNip($nipInput);
                    // Jika NIP ditemukan dan (Add Mode ATAU pemilik NIP bukan kita)
                    if ($checkNip && (empty($idPegawai) || $checkNip['id_pegawai'] != $idPegawai)) {
                        return $this->jsonResponse(['success' => false, 'message' => "NIP '$nipInput' sudah digunakan oleh pegawai lain."], 400);
                    }
                }
            }

            // 2. Cek Duplikasi Email Institusi
            $emailInput = $data['email_institusi'] ?? null;
            if ($emailInput) {
                $checkEmail = $this->sdmModel->getPegawaiByEmail($emailInput);
                // Jika email ditemukan dan (Add Mode ATAU pemilik Email bukan kita)
                if ($checkEmail && (empty($idPegawai) || $checkEmail['id_pegawai'] != $idPegawai)) {
                    return $this->jsonResponse(['success' => false, 'message' => "Email '$emailInput' sudah digunakan oleh pegawai lain."], 400);
                }
            }

            $resPegawai = $this->sdmModel->savePegawai($data);

            // Unified Account Sync
            $pegawai = $this->sdmModel->getPegawaiByNip($data['nip']);
            if ($pegawai) {
                $accountData = $data;
                $accountData['id_pegawai'] = $pegawai['id_pegawai'];
                $this->sdmModel->saveAccount($accountData);
            }

            if ($resPegawai || $pegawai) {
                $this->jsonResponse(['success' => true, 'message' => 'Data pegawai berhasil disimpan.']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'Tidak ada data yang diubah.']);
            }
        } catch (\Exception $e) {
            $this->handleException($e, 'Gagal menyimpan data pegawai.');
        }
    }

    /**
     * POST save pegawai account (status, email, password, roles)
     * Endpoint: dashboard/save_pegawai_account
     */
    public function save_pegawai_account()
    {
        $this->requirePostMethod();

        try {
            $data = $_POST;

            // Jika bukan admin, paksa hanya akun sendiri & blokir manipulasi role/status
            if (!$this->isAdmin()) {
                $data['id_pegawai'] = (int) ($_SESSION['user_id'] ?? 0);
                unset($data['role'], $data['status_aktif']);
            }

            // Validasi Required
            if (empty($data['id_pegawai']) || empty($data['email_institusi'])) {
                $this->jsonResponse(['success' => false, 'message' => 'ID Pegawai dan Email Institusi wajib diisi.'], 400);
            }

            // Cek Duplikasi Email
            $checkEmail = $this->sdmModel->getPegawaiByEmail($data['email_institusi']);
            if ($checkEmail && $checkEmail['id_pegawai'] != $data['id_pegawai']) {
                return $this->jsonResponse(['success' => false, 'message' => "Email '{$data['email_institusi']}' sudah digunakan oleh pegawai lain."], 400);
            }

            // Handling file upload for foto_profil
            $foto_profil_updated = false;
            if (isset($_FILES['foto_profil'])) {
                $foto_profil_url = $this->uploadToDriveOrLocal($_FILES['foto_profil'], 'Profil', 'profil');
                if ($foto_profil_url) {
                    // Lakukan update foto_profil ke pegawai
                    $this->sdmModel->savePegawai([
                        'id_pegawai' => $data['id_pegawai'],
                        'foto_profil' => $foto_profil_url
                    ]);
                    $foto_profil_updated = true;
                }
            }

            $result = $this->sdmModel->saveAccount($data);

            // Hak akses multi-modul (hanya admin): [module_slug => [role, ...]]
            if ($this->isAdmin() && isset($data['akses']) && is_array($data['akses'])) {
                $pdoUser = \App\Modules\Sdm\Compat\LegacyDb::pdo()->prepare(
                    "SELECT id FROM sdm_users WHERE id_pegawai = ? LIMIT 1"
                );
                $pdoUser->execute([(int) $data['id_pegawai']]);
                $sdmUser = $pdoUser->fetch();
                if ($sdmUser) {
                    $this->sdmModel->saveModuleAkses($sdmUser['id'], $data['akses']);
                }
            }

            if ($result || $foto_profil_updated) {
                $this->jsonResponse(['success' => true, 'message' => 'Pengaturan akun berhasil diperbarui.']);
            } else {
                $this->jsonResponse(['success' => true, 'message' => 'Pengaturan akun berhasil diperbarui.']);
            }
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    /**
     * GET hak akses multi-modul pegawai
     * Endpoint: dashboard/get_module_akses/{id_pegawai}
     */
    public function get_module_akses($idPegawai = null)
    {
        $this->checkAdminOnly();
        $this->requirePostMethod();
        if (!$idPegawai) {
            $this->jsonResponse(['success' => false, 'message' => 'ID pegawai tidak ada.'], 400);
        }
        try {
            $pdoUser = \App\Modules\Sdm\Compat\LegacyDb::pdo()->prepare(
                "SELECT id FROM sdm_users WHERE id_pegawai = ? LIMIT 1"
            );
            $pdoUser->execute([(int) $idPegawai]);
            $sdmUser = $pdoUser->fetch();

            $rows = $sdmUser ? $this->sdmModel->getModuleAkses($sdmUser['id']) : [];
            $this->jsonResponse(['success' => true, 'akses' => $rows]);
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    /**
     * GET/POST soft-delete pegawai
     * Endpoint: dashboard/delete_pegawai/{nip}
     */
    public function delete_pegawai($nip = null)
    {
        $this->checkAdminOnly();
        $this->requirePostMethod();
        if (!$nip) {
            $this->jsonResponse(['success' => false, 'message' => 'NIP tidak diberikan.'], 400);
        }

        try {
            $result = $this->sdmModel->deletePegawai($nip);
            if ($result) {
                $this->jsonResponse(['success' => true, 'message' => 'Data pegawai berhasil dihapus secara permanen.']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'Gagal menghapus data.']);
            }
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    public function archive_pegawai($nip = null)
    {
        $this->checkAdminOnly();
        $this->requirePostMethod();
        if (!$nip) {
            $this->jsonResponse(['success' => false, 'message' => 'NIP tidak diberikan.'], 400);
        }

        try {
            $result = $this->sdmModel->archivePegawai($nip);
            if ($result) {
                $this->jsonResponse(['success' => true, 'message' => 'Data profil pegawai berhasil dihapus (riwayat tetap tersimpan).']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'Gagal menghapus data profil.']);
            }
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    // ============================================================
    // API: PENDIDIKAN
    // ============================================================

    /**
     * POST save/update riwayat pendidikan
     * Endpoint: dashboard/save_pegawai_edu
     */
    public function save_pegawai_edu()
    {
        $this->requirePostMethod();

        try {
            $data = $_POST;
            $idPegawai = $data['id_pegawai'] ?? 0;
            if (!$this->isAdmin()) {
                $idPegawai = (int) ($_SESSION['user_id'] ?? 0);
                $data['id_pegawai'] = $idPegawai;
            }
            if (!empty($data['id_pendidikan'])) {
                $existingEdu = $this->sdmModel->getPendidikanById($data['id_pendidikan']);
                if ($existingEdu) {
                    $this->requireOwnerOrAdmin($existingEdu['id_pegawai']);
                }
            }
            
            // Backend Logic: Check if employee has both SDM and User data
            $pegawai = $this->sdmModel->getPegawaiById($idPegawai);
            if (!$pegawai || empty($pegawai['email_institusi'])) {
                $this->jsonResponse(['success' => false, 'message' => 'Silakan simpan Data Diri dan Akun Pegawai terlebih dahulu sebelum menambahkan Pendidikan.'], 400);
            }

            $result = $this->sdmModel->savePendidikan($data);

            if ($result) {
                $this->jsonResponse(['success' => true, 'message' => 'Data pendidikan berhasil disimpan.']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'Gagal menyimpan data pendidikan.']);
            }
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    /**
     * GET/POST delete riwayat pendidikan
     * Endpoint: dashboard/delete_pegawai_edu/{id}
     */
    public function delete_pegawai_edu($id = null)
    {
        $this->requirePostMethod();
        if (!$id) {
            $this->jsonResponse(['success' => false, 'message' => 'ID tidak diberikan.'], 400);
        }

        $existingEdu = $this->sdmModel->getPendidikanById($id);
        if (!$existingEdu) {
            $this->jsonResponse(['success' => false, 'message' => 'Data pendidikan tidak ditemukan.'], 404);
        }
        $this->requireOwnerOrAdmin($existingEdu['id_pegawai']);

        try {
            $result = $this->sdmModel->deletePendidikan($id);
            if ($result) {
                $this->jsonResponse(['success' => true, 'message' => 'Data pendidikan berhasil dihapus.']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'Gagal menghapus data.']);
            }
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    // ============================================================
    // API: RIWAYAT JABATAN
    // ============================================================

    /**
     * POST save/update riwayat jabatan
     * Endpoint: dashboard/save_pegawai_job
     */
    public function save_pegawai_job()
    {
        $this->checkAdminOnly();
        $this->requirePostMethod();

        try {
            $data = $_POST;

                // Determine action_type otomatis jika tidak dikirim
            // (hidden field job-action-type tidak punya name attribute)
            $actionType = $data['action_type'] ?? '';
            if (empty($actionType)) {
                $idRiwayat = $data['id_riwayat'] ?? '';
                $statusAktif = $data['status_aktif'] ?? '1';
                if (empty($idRiwayat)) {
                    $actionType = 'add';
                } elseif ($statusAktif === '0') {
                    $actionType = 'stop';
                } else {
                    $actionType = 'edit';
                }
            }

            $idPegawai = $data['id_pegawai'] ?? 0;

            // Backend Logic: Check if employee has both SDM and User data
            $pegawai = $this->sdmModel->getPegawaiById($idPegawai);
            if (!$pegawai || empty($pegawai['email_institusi'])) {
                $this->jsonResponse(['success' => false, 'message' => 'Silakan simpan Data Diri dan Akun Pegawai terlebih dahulu sebelum menambahkan Jabatan.'], 400);
            }

            // Map form fields ke model
            $jobData = [
                'id_riwayat'      => $data['id_riwayat'] ?? '',
                'id_pegawai'      => $data['id_pegawai'] ?? 0,
                'id_unit'         => $data['id_unit'] ?? 0,
                'id_jabatan'      => $data['id_jabatan'] ?? 0,
                'is_utama'        => $data['is_utama'] ?? 0,
                'tgl_mulai'       => $data['tgl_mulai'] ?? null,
                'tgl_selesai'     => $data['tgl_selesai'] ?? null,
                'alasan_berhenti' => $data['alasan_berhenti'] ?? null,
                'link_sk'         => $data['link_sk'] ?? null,
                'link_jobdesk'    => $data['link_jobdesk'] ?? null,
                'status_aktif'    => $data['status_aktif'] ?? 1,
                'action_type'     => $actionType,
            ];

            $result = $this->sdmModel->saveJabatan($jobData);

            if ($result) {
                $this->jsonResponse(['success' => true, 'message' => 'Data jabatan berhasil disimpan.']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'Gagal menyimpan data jabatan.']);
            }
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    /**
     * GET/POST delete riwayat jabatan
     * Endpoint: dashboard/delete_pegawai_job/{id}
     */
    public function delete_pegawai_job($id = null)
    {
        $this->checkAdminOnly();
        $this->requirePostMethod();
        if (!$id) {
            $this->jsonResponse(['success' => false, 'message' => 'ID tidak diberikan.'], 400);
        }

        try {
            $result = $this->sdmModel->deleteJabatan($id);
            if ($result) {
                $this->jsonResponse(['success' => true, 'message' => 'Riwayat jabatan berhasil dihapus.']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'Gagal menghapus data.']);
            }
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    // ============================================================
    // API: KELUARGA
    // ============================================================

    /**
     * POST save/update data keluarga
     * Endpoint: dashboard/save_family
     */
    public function save_family()
    {
        $this->requirePostMethod();

        try {
            $data = $_POST;

            // Jika id_pegawai dikirim sebagai NIP, convert ke id_pegawai
            if (isset($data['id_pegawai']) && strlen($data['id_pegawai']) > 10) {
                // Ini NIP, bukan ID
                $pegawai = $this->sdmModel->getPegawaiByNip($data['id_pegawai']);
                if ($pegawai) {
                    $data['id_pegawai'] = $pegawai['id_pegawai'];
                }
            }

            $idPegawai = $data['id_pegawai'] ?? 0;
            if (!$this->isAdmin()) {
                $idPegawai = (int) ($_SESSION['user_id'] ?? 0);
                $data['id_pegawai'] = $idPegawai;
            }
            if (!empty($data['id_keluarga'])) {
                $existingFam = $this->sdmModel->getKeluargaById($data['id_keluarga']);
                if ($existingFam) {
                    $this->requireOwnerOrAdmin($existingFam['id_pegawai']);
                }
            }

            // Backend Logic: Check if employee has both SDM and User data
            $pegawai = $this->sdmModel->getPegawaiById($idPegawai);
            if (!$pegawai || empty($pegawai['email_institusi'])) {
                $this->jsonResponse(['success' => false, 'message' => 'Silakan simpan Data Diri dan Akun Pegawai terlebih dahulu sebelum menambahkan data Keluarga.'], 400);
            }

            $result = $this->sdmModel->saveKeluarga($data);

            if ($result) {
                $this->jsonResponse(['success' => true, 'message' => 'Data keluarga berhasil disimpan.']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'Gagal menyimpan data keluarga.']);
            }
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    /**
     * GET/POST delete data keluarga
     * Endpoint: dashboard/delete_family/{id}
     */
    public function delete_family($id = null)
    {
        $this->requirePostMethod();
        if (!$id) {
            $this->jsonResponse(['success' => false, 'message' => 'ID tidak diberikan.'], 400);
        }

        $existingFam = $this->sdmModel->getKeluargaById($id);
        if (!$existingFam) {
            $this->jsonResponse(['success' => false, 'message' => 'Data keluarga tidak ditemukan.'], 404);
        }
        $this->requireOwnerOrAdmin($existingFam['id_pegawai']);

        try {
            $result = $this->sdmModel->deleteKeluarga($id);
            if ($result) {
                $this->jsonResponse(['success' => true, 'message' => 'Data keluarga berhasil dihapus.']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'Gagal menghapus data.']);
            }
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    // ============================================================
    // API: STATISTIK DASHBOARD
    // ============================================================

    /**
     * GET dashboard statistics
     * Endpoint: dashboard/get_stats
     */
    public function get_stats()
    {
        $this->checkAdminOrViewer();
        try {
            $stats = $this->sdmModel->getStats();
            $this->jsonResponse(['success' => true, 'data' => $stats]);
        } catch (\Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * GET all pegawai list (for table rendering)
     * Endpoint: dashboard/get_all_pegawai
     */
    public function get_all_pegawai()
    {
        $this->checkAdminOnly();
        try {
            $list = $this->sdmModel->getAllPegawai();
            $this->jsonResponse(['success' => true, 'data' => $list]);
        } catch (\Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }
    /**
     * GET pegawai detail by Email (JSON API)
     * Endpoint: dashboard/get_pegawai_by_email/{email}
     */
    public function get_pegawai_by_email($email = null)
    {
        $this->checkAdminOnly();
        if (!$email) {
            $this->jsonResponse(['success' => false, 'message' => 'Email tidak diberikan.'], 400);
        }

        $pegawai = $this->sdmModel->getPegawaiByEmail($email);
        if (!$pegawai) {
            $this->jsonResponse(['success' => false, 'message' => 'Data pegawai tidak ditemukan.'], 404);
        }

        $this->jsonResponse(['success' => true, 'data' => $pegawai]);
    }

    /**
     * GET employee list for a statistic category
     * Endpoint: dashboard/get_stat_list?type={key}
     */
    public function get_stat_list()
    {
        $this->checkAdminOrViewer();
        $type = $_GET['type'] ?? '';
        if (!$type) {
            $this->jsonResponse(['success' => false, 'message' => 'Type is required'], 400);
        }

        $list = $this->sdmModel->getStatList($type);
        $this->jsonResponse($list);
    }
    public function downloadTemplateExcel()
    {
        $this->checkAdminOnly();
        require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

        $filename = "Template_Import_Pegawai_" . date('Ymd_His') . ".xlsx";

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $headers = [
            'NIP (14)', 'Gelar Depan', 'Nama Lengkap', 'Gelar Belakang', 
            'Kategori Pegawai (Mandatory - 1:Tendik, 2:Dosen)', 
            'Email Institusi (Mandatory)', 'Password Baru (Mandatory)', 
            'PIN Fingerspot (Mandatory)', 'Role Hak Akses (Mandatory - 1:admin, 2:user, 3:viewer)', 
            'Jenis Kelamin (1:L, 2:P)', 'No. WhatsApp (13)',
            'NIK (16)', 'NPWP (16)', 'Nama Bank', 'No. Rekening (15)',
            'BPJS TK (13)', 'BPJS Kesehatan (13)'
        ];

        $col = 'A';
        foreach ($headers as $index => $header) {
            $cell = $col . '1';
            $sheet->setCellValue($cell, $header);
            $sheet->getColumnDimension($col)->setAutoSize(true);
            
            $style = $sheet->getStyle($cell);
            $style->getFont()->setBold(true);

            // Mandatory columns: NIP(0), Nama(2), Kategori(4), Email(5), Pass(6), PIN(7), Role(8)
            $mandatoryIndices = [0, 2, 4, 5, 6, 7, 8];
            if (in_array($index, $mandatoryIndices)) {
                $style->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFFF4444'); // Light Red
                $style->getFont()->getColor()->setARGB('FFFFFFFF'); // White
            }

            $col++;
        }

        $sample = [
            '198001012020121001', 'Dr.', 'Ahmad Sopian', 'M.Kom', '2', 
            'ahmad@stitmadani.ac.id', 'Madani2024!', '43', '2',
            '1', '081234567890',
            '351501xxxxxxxxxx', '0123456789012345', 'BSI', '7001234567',
            '123456789xxxx', '000123456xxxx'
        ];
        $col = 'A';
        foreach ($sample as $val) {
            $sheet->setCellValue($col . '2', $val);
            $col++;
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    public function processImportExcel()
    {
        $this->checkAdminOnly();
        require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
        header('Content-Type: application/json');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['import_file']['tmp_name'])) {
            echo json_encode(['success' => false, 'message' => 'File tidak ditemukan.']);
            return;
        }

        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($_FILES['import_file']['tmp_name']);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'message' => 'Gagal membaca file Excel: ' . $e->getMessage()]);
            return;
        }

        $successCount = 0;
        $failCount = 0;
        $isFirstRow = true;
        $colMap = [];
        $errorMessages = [];
        $rowCount = 0;

        foreach ($rows as $data) {
            if(empty(array_filter($data))) continue;
            
            if ($isFirstRow) {
                foreach ($data as $index => $colName) {
                    $colName = strtolower(trim($colName));
                    if(strpos($colName, 'nip') !== false) $colMap['nip'] = $index;
                    elseif(strpos($colName, 'gelar depan') !== false) $colMap['gelar_depan'] = $index;
                    elseif(strpos($colName, 'nama lengkap') !== false) $colMap['nama_lengkap'] = $index;
                    elseif(strpos($colName, 'gelar belakang') !== false) $colMap['gelar_belakang'] = $index;
                    elseif(strpos($colName, 'kategori pegawai') !== false) $colMap['kategori_pegawai'] = $index;
                    elseif(strpos($colName, 'email institusi') !== false) $colMap['email_institusi'] = $index;
                    elseif(strpos($colName, 'password baru') !== false) $colMap['password_baru'] = $index;
                    elseif(strpos($colName, 'role hak akses') !== false) $colMap['role'] = $index;
                    elseif(strpos($colName, 'jenis kelamin') !== false) $colMap['gender'] = $index;
                    elseif(strpos($colName, 'whatsapp') !== false) $colMap['wa'] = $index;
                    elseif(strpos($colName, 'fingerspot') !== false) $colMap['pin_fingerspot'] = $index;
                    elseif(strpos($colName, 'nik') !== false) $colMap['nik'] = $index;
                    elseif(strpos($colName, 'npwp') !== false) $colMap['npwp'] = $index;
                    elseif(strpos($colName, 'nama bank') !== false) $colMap['bank_name'] = $index;
                    elseif(strpos($colName, 'rekening') !== false) $colMap['no_rekening'] = $index;
                    elseif(strpos($colName, 'bpjs tk') !== false) $colMap['bpjs_tk'] = $index;
                    elseif(strpos($colName, 'bpjs kesehatan') !== false) $colMap['bpjs_kes'] = $index;
                }
                $isFirstRow = false;
                continue;
            }

            $rowCount++;
            $getVal = function($key) use ($data, $colMap) {
                return (isset($colMap[$key]) && isset($data[$colMap[$key]])) ? trim($data[$colMap[$key]]) : '';
            };

            $nip = $getVal('nip');
            $nama = $getVal('nama_lengkap');
            $email = $getVal('email_institusi');
            $pin = $getVal('pin_fingerspot');
            $pass = $getVal('password_baru');
            $katRaw = $getVal('kategori_pegawai');
            $roleRaw = $getVal('role');
            
            // Validasi Field Wajib (NIP, Nama, Email, Password, PIN, Kategori, Role)
            if (trim($nip) === '' || trim($nama) === '' || trim($email) === '' || trim($pass) === '' || trim($pin) === '' || trim($katRaw) === '' || trim($roleRaw) === '') {
                $failCount++;
                $errorMessages[] = "Baris $rowCount: Data wajib ada yang kosong (NIP/Nama/Email/Pass/PIN/Kategori/Role).";
                continue;
            }

            try {
                // OPSI Mapping
                $genderRaw = $getVal('gender');

                $pegawaiData = [
                    'nip' => $nip,
                    'nip_hidden' => $nip, // Izinkan update jika NIP sudah ada
                    'gelar_depan' => $getVal('gelar_depan'),
                    'nama_lengkap' => $nama,
                    'gelar_belakang' => $getVal('gelar_belakang'),
                    'kategori_pegawai' => ($katRaw == '2') ? 'Dosen' : 'Tendik',
                    'email_institusi' => $email,
                    'gender' => ($genderRaw == '2') ? 'P' : 'L',
                    'wa' => $getVal('wa'),
                    'pin_fingerspot' => $pin,
                    'nik' => $getVal('nik'),
                    'npwp' => $getVal('npwp'),
                    'bank_name' => $getVal('bank_name'),
                    'no_rekening' => $getVal('no_rekening'),
                    'bpjs_tk' => $getVal('bpjs_tk'),
                    'bpjs_kes' => $getVal('bpjs_kes'),
                    'is_active' => 1
                ];

                $this->sdmModel->savePegawai($pegawaiData);
                
                $stored = $this->sdmModel->getPegawaiByNip($nip);
                if ($stored && !empty($stored['id_pegawai'])) {
                    if (!empty($email)) {
                        $roleMapped = 'user';
                        if ($roleRaw == '1') $roleMapped = 'admin';
                        elseif ($roleRaw == '3') $roleMapped = 'viewer';

                        $akunData = [
                            'id_pegawai' => $stored['id_pegawai'],
                            'email_institusi' => $email,
                            'role' => $roleMapped,
                            'new_password' => $pass
                        ];
                        $this->sdmModel->saveAccount($akunData);
                    }
                }
                $successCount++;
            } catch (\Exception $e) {
                $failCount++;
                $rawMsg = $e->getMessage();
                $friendlyMsg = $rawMsg;

                // Mapping Error ke Bahasa yang Mudah Dipahami
                if (strpos($rawMsg, 'already exists') !== false || strpos($rawMsg, 'Duplicate entry') !== false) {
                    $friendlyMsg = "Data sudah ada (NIP atau Email duplikat).";
                } elseif (strpos($rawMsg, 'sudah terdaftar') !== false) {
                    $friendlyMsg = $rawMsg; // Pesan dari model sudah cukup jelas
                } elseif (strpos($rawMsg, 'Column count doesn\'t match') !== false) {
                    $friendlyMsg = "Format kolom Excel tidak sesuai.";
                } elseif (strpos($rawMsg, 'Syntax error') !== false || strpos($rawMsg, '42000') !== false) {
                    $friendlyMsg = "Terjadi kesalahan teknis pada format data (SQL Error).";
                }

                $errorMessages[] = "Baris $rowCount ($nama): $friendlyMsg";
            }
        }

        if ($failCount > 0) {
            $msg = "Import selesai: $successCount berhasil, $failCount gagal.";
            echo json_encode([
                'success' => $successCount > 0, 
                'message' => $msg,
                'count' => ['success' => $successCount, 'fail' => $failCount],
                'details' => $errorMessages
            ]);
        } else {
            echo json_encode([
                'success' => true, 
                'message' => "Import Berhasil! Sebanyak $successCount data pegawai telah diproses.",
                'count' => ['success' => $successCount, 'fail' => 0]
            ]);
        }
        exit;
    }

    public function save_jabatan()
    {
        $this->checkAdminOnly();
        try {
            // DEBUG LOG POST DATA
            error_log("JABATAN POST RECEIVED: " . json_encode($_POST));

            $id_jabatan = $_POST['id_jabatan'] ?? null;
            if ($id_jabatan === '' || $id_jabatan === '0' || $id_jabatan === 0) $id_jabatan = null;
            
            $data = [
                'id_jabatan' => $id_jabatan,
                'nama_jabatan' => $_POST['nama_jabatan'] ?? '',
                'level_hirarki' => (int)($_POST['level_hirarki'] ?? 4),
                'tupoksi_template' => $_POST['tupoksi_template'] ?? ''
            ];

            if (isset($_POST['kategori'])) {
                $data['kategori'] = $_POST['kategori'];
            }

            if (empty($data['nama_jabatan'])) {
                return $this->jsonResponse(['success' => false, 'message' => 'Nama jabatan tidak boleh kosong.']);
            }

            $success = $this->sdmModel->saveMasterJabatan($data);
            if ($success) {
                $updatedRow = null;
                if ($id_jabatan) {
                    $all = $this->sdmModel->getAllJabatan();
                    foreach ($all as $j) {
                        if ($j['id_jabatan'] == $id_jabatan) {
                            $updatedRow = $j;
                            break;
                        }
                    }
                }
                return $this->jsonResponse(['success' => true, 'message' => 'Data jabatan berhasil disimpan.', 'updated' => $updatedRow]);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'Gagal menyimpan data jabatan.']);
            }
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    public function delete_jabatan($id)
    {
        $this->checkAdminOnly();
        try {
            $success = $this->sdmModel->deleteMasterJabatan($id);
            if ($success) {
                $this->jsonResponse(['success' => true, 'message' => 'Jabatan berhasil dihapus.']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'Gagal menghapus jabatan.']);
            }
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    public function get_report_data()
    {
        $this->checkAdminOrViewer();
        try {
            $tab = $_GET['tab'] ?? 'kehadiran';
            $month = $_GET['month'] ?? date('m');
            $year = $_GET['year'] ?? date('Y');
            $unit = $_GET['unit'] ?? null;
            $search = $_GET['search'] ?? null;

            if ($tab === 'kehadiran') {
                $daysInMonth = cal_days_in_month(CAL_GREGORIAN, (int)$month, (int)$year);
                $data = $this->sdmModel->getPresenceReport($month, $year, $unit, $search);
                $this->jsonResponse(['success' => true, 'data' => $data, 'days_in_month' => $daysInMonth]);
            } else {
                $data = $this->sdmModel->getEvaluationReport($month, $year, $unit, $search);
                $this->jsonResponse(['success' => true, 'data' => $data]);
            }
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    public function save_unit()
    {
        $this->checkAdminOnly();
        try {
            $id_unit = $_POST['id_unit'] ?? null;
            if ($id_unit === '' || $id_unit === '0' || $id_unit === 0) $id_unit = null;

            $data = [
                'id_unit'    => $id_unit,
                'nama_unit'  => $_POST['nama_unit'] ?? '',
                'kode_unit'  => $_POST['kode_unit'] ?? '',
                'level_unit' => $_POST['level_unit'] ?? 'Unit Kerja',
                'parent_id'  => $_POST['parent_id'] ?? null
            ];

            if (empty($data['nama_unit'])) {
                return $this->jsonResponse(['success' => false, 'message' => 'Nama unit tidak boleh kosong.']);
            }

            $success = $this->sdmModel->saveMasterUnit($data);
            if ($success) {
                return $this->jsonResponse(['success' => true, 'message' => 'Data unit kerja berhasil disimpan.']);
            } else {
                return $this->jsonResponse(['success' => false, 'message' => 'Gagal menyimpan data unit kerja.']);
            }
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    public function delete_unit($id)
    {
        $this->checkAdminOnly();
        try {
            $success = $this->sdmModel->deleteMasterUnit($id);
            if ($success) {
                $this->jsonResponse(['success' => true, 'message' => 'Unit kerja berhasil dihapus.']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'Gagal menghapus unit kerja.']);
            }
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    public function export_excel()
    {
        $this->checkAdminOrViewer();
        try {
            $tab = $_GET['tab'] ?? 'kehadiran';
            $month = $_GET['month'] ?? date('m');
            $year = $_GET['year'] ?? date('Y');
            $unit = $_GET['unit'] ?? null;
            $search = $_GET['search'] ?? null;

            $monthNames = [
                '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
                '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
                '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
            ];
            $monthName = $monthNames[$month] ?? '';

            if ($tab === 'kehadiran') {
                $daysInMonth = cal_days_in_month(CAL_GREGORIAN, (int)$month, (int)$year);
                $data = $this->sdmModel->getPresenceReport($month, $year, $unit, $search);
                $filename = "Rekap_Kehadiran_" . $monthName . "_" . $year . ".xls";
                header("Content-Type: application/vnd.ms-excel");
                header("Content-Disposition: attachment; filename=\"$filename\"");
                include '../app/Views/dashboard/rekap_kehadiran.php';
            } else {
                $data = $this->sdmModel->getEvaluationReport($month, $year, $unit, $search);
                $filename = "Rekap_Penilaian_" . $year . ".xls";
                header("Content-Type: application/vnd.ms-excel");
                header("Content-Disposition: attachment; filename=\"$filename\"");
                include '../app/Views/dashboard/rekap_penilaian.php';
            }
            exit;
        } catch (\Exception $e) {
            die("Export Error: " . $e->getMessage());
        }
    }

    public function export_excel_harian()
    {
        $this->checkAdminOrViewer();
        try {
            $date = $_GET['date'] ?? date('Y-m-d');
            $status = $_GET['status'] ?? null;
            $search = $_GET['search'] ?? null;

            // Load data same as dashboard index
            $pegawai_list = $this->sdmModel->getAllPegawai();
            $presensi_data = $this->sdmModel->getPresensiByDate($date);

            $sudah_ids = array_column($presensi_data, 'id_pegawai');
            $presensi_all = [];

            foreach ($presensi_data as $pd) {
                $pd['is_absen'] = true;
                $presensi_all[] = $pd;
            }

            foreach ($pegawai_list as $p) {
                if (!in_array($p['id_pegawai'], $sudah_ids) && $p['nip'] !== Security::$admin_root_nip) {
                    $p['is_absen'] = false;
                    $p['jam_masuk'] = '-';
                    $p['jam_pulang'] = '-';
                    $p['status_kehadiran'] = 'Belum Absen';
                    $p['mesin_masuk'] = '-';
                    $p['mesin_pulang'] = '-';
                    $p['is_koreksi'] = 0;
                    $presensi_all[] = $p;
                }
            }

            // Apply filters
            $filtered_data = [];
            foreach ($presensi_all as $p) {
                // Search filter (name, or unit, or jam kerja)
                if (!empty($search)) {
                    $searchLower = strtolower($search);
                    $nameMatch = strpos(strtolower($p['nama_lengkap']), $searchLower) !== false;
                    $unitMatch = strpos(strtolower($p['unit_utama'] ?? ''), $searchLower) !== false;
                    $kategoriMatch = strpos(strtolower($p['kategori_jam_kantor'] ?? $p['nama_jam_kerja'] ?? ''), $searchLower) !== false;
                    if (!$nameMatch && !$unitMatch && !$kategoriMatch) {
                        continue;
                    }
                }

                // Status filter
                if (!empty($status)) {
                    $status_kehadiran = $p['status_kehadiran'];
                    if (strpos(strtolower($status_kehadiran), 'terlambat') !== false) {
                        $status_kehadiran = 'Hadir';
                    }
                    if (strpos(strtolower($status_kehadiran), strtolower($status)) === false) {
                        continue;
                    }
                }

                $filtered_data[] = $p;
            }

            // Sort by Nama Lengkap
            usort($filtered_data, function($a, $b) {
                return strcmp($a['nama_lengkap'], $b['nama_lengkap']);
            });

            $dateFormatted = date('d-m-Y', strtotime($date));
            $filename = "Presensi_Harian_" . $dateFormatted . ".xls";

            header("Content-Type: application/vnd.ms-excel");
            header("Content-Disposition: attachment; filename=\"$filename\"");
            
            $data = $filtered_data;
            $filterDateStr = $dateFormatted;
            include '../app/Views/dashboard/rekap_presensi_harian.php';
            exit;
        } catch (\Exception $e) {
            die("Export Error: " . $e->getMessage());
        }
    }

    public function export_fingerspot_users()
    {
        $this->checkAdminOnly();
        try {
            $all_users = $this->sdmModel->getFingerspotUsers();

            // Tambahkan mapping rfid ke card untuk kompatibilitas tampilan
            foreach ($all_users as &$u) {
                $u['card'] = $u['rfid'] ?? null;
            }
            unset($u);

            $filename = "User_Mesin_Fingerspot_" . date('d-m-Y') . ".xls";

            // Bersihkan output buffer agar header file excel tidak rusak di hosting
            if (ob_get_length()) {
                ob_end_clean();
            }

            header("Content-Type: application/vnd.ms-excel; charset=utf-8");
            header("Content-Disposition: attachment; filename=\"$filename\"");
            header("Cache-Control: max-age=0");
            header("Pragma: public");

            $data = $all_users;
            $viewPath = dirname(__DIR__) . '/Views/dashboard/rekap_fingerspot_users.php';
            if (file_exists($viewPath)) {
                include $viewPath;
            } else {
                include '../app/Views/dashboard/rekap_fingerspot_users.php';
            }
            exit;
        } catch (\Exception $e) {
            die("Export Error: " . $e->getMessage());
        }
    }

    public function sync_fingerspot_users()
    {
        $this->checkAdminOnly();
        @set_time_limit(180); // Berikan batas waktu eksekusi yang cukup
        try {
            $api_token = 'VUH86GBXZ9GJLKW5';
            $url = 'https://developer.fingerspot.io/api/get_userinfo';
            
            $mesin_list = $this->sdmModel->getMesinList();
            if (empty($mesin_list)) {
                return $this->jsonResponse(['success' => false, 'message' => 'Belum ada mesin yang terdaftar.'], 400);
            }

            // 1. Kumpulkan PIN dari data pegawai (hanya yang numerik/valid)
            $pegawai_list = $this->sdmModel->getAllPegawai();
            $pins = [];
            foreach ($pegawai_list as $p) {
                $pinVal = trim($p['pin_fingerspot'] ?? '');
                if (!empty($pinVal) && ctype_digit($pinVal)) {
                    $pins[] = $pinVal;
                }
            }

            // 2. Sertakan juga PIN yang sudah pernah tercatat di sdm_fingerspot_users
            $existingUsers = $this->sdmModel->getFingerspotUsers();
            foreach ($existingUsers as $eu) {
                $pinVal = trim($eu['pin'] ?? '');
                if (!empty($pinVal) && ctype_digit($pinVal)) {
                    $pins[] = $pinVal;
                }
            }

            // 3. Jika ada parameter scan range (misal: ?max_pin=50 atau scan otomatis 1-70 jika diminta)
            if (isset($_GET['max_pin']) && is_numeric($_GET['max_pin'])) {
                $maxPin = min((int)$_GET['max_pin'], 200);
                for ($i = 1; $i <= $maxPin; $i++) {
                    $pins[] = (string)$i;
                }
            }

            $pins = array_values(array_unique($pins));

            if (empty($pins)) {
                return $this->jsonResponse(['success' => false, 'message' => 'Belum ada pegawai dengan PIN Fingerspot yang valid untuk ditarik.'], 400);
            }

            $successCount = 0;
            $failCount = 0;

            foreach ($mesin_list as $mesin) {
                $cloud_id = $mesin['cloud_id'];
                
                foreach ($pins as $pin) {
                    $postData = json_encode([
                        "trans_id" => "sync_" . time() . "_" . $pin,
                        "cloud_id" => $cloud_id,
                        "pin"      => (string)$pin
                    ]);

                    $ch = curl_init($url);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
                    curl_setopt($ch, CURLOPT_POST, 1);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
                    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', "Authorization: Bearer $api_token"]);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 4);
                    $result = curl_exec($ch);
                    $errNo = curl_errno($ch);
                    curl_close($ch);

                    if ($errNo) {
                        $failCount++;
                        continue;
                    }

                    $res = json_decode($result, true);
                    if (isset($res['success']) && $res['success']) {
                        $successCount++;
                    } else {
                        $failCount++;
                    }
                }
            }

            return $this->jsonResponse([
                'success' => true,
                'message' => "Perintah tarik data user berhasil dikirim untuk $successCount target PIN (Gagal/Skip: $failCount). Mesin akan mengirimkan data detail pengguna secara otomatis via webhook."
            ]);
        } catch (\Exception $e) {
            return $this->jsonResponse(['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()], 500);
        }
    }

public function check_uniqueness()
    {
        $this->checkAdminOnly();
        $type = $_GET['type'] ?? '';
        $value = $_GET['value'] ?? '';
        $excludeNip = $_GET['exclude_nip'] ?? null;

        if (empty($type) || empty($value)) {
            return $this->jsonResponse(['success' => false, 'message' => 'Invalid parameters.'], 400);
        }

        $exists = false;
        $message = '';

        if ($type === 'nip') {
            if ($excludeNip && strtolower(trim($value)) === strtolower(trim($excludeNip))) {
                $exists = false;
            } else {
                $exists = $this->sdmModel->getPegawaiByNip($value);
                if ($exists) $message = "NIP '$value' sudah digunakan oleh pegawai lain.";
            }
        } elseif ($type === 'email') {
            $exists = $this->sdmModel->getPegawaiByEmail($value);
            if ($exists && $excludeNip) {
                if (strtolower(trim($exists['nip'])) === strtolower(trim($excludeNip))) {
                    $exists = false;
                }
            }
            if ($exists) $message = "Email '$value' sudah digunakan oleh pegawai lain.";
        } elseif ($type === 'pin_fingerspot') {
            $exists = $this->sdmModel->getPegawaiByPin($value);
            if ($exists && $excludeNip) {
                if (strtolower(trim($exists['nip'])) === strtolower(trim($excludeNip))) {
                    $exists = false;
                }
            }
            if ($exists) $message = "PIN Fingerspot '$value' sudah digunakan oleh pegawai lain.";
        }

        if ($exists) {
            return $this->jsonResponse(['success' => false, 'message' => $message]);
        }
        return $this->jsonResponse(['success' => true]);
    }

    // ============================================================
    // API: LOKASI PRESENSI & PRESENSI LOKASI (GPS)
    // ============================================================

    public function get_lokasi_presensi()
    {
        try {
            $onlyActive = isset($_GET['active']) && $_GET['active'] === '1';
            $data = $this->sdmModel->getAllLokasiPresensi($onlyActive);
            $this->jsonResponse(['success' => true, 'data' => $data]);
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    public function save_lokasi_presensi()
    {
        $this->checkAdminOnly();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
        }

        try {
            $data = [
                'id_lokasi'    => !empty($_POST['id_lokasi']) ? $_POST['id_lokasi'] : null,
                'nama_lokasi'  => trim($_POST['nama_lokasi'] ?? ''),
                'alamat'       => trim($_POST['alamat'] ?? ''),
                'latitude'     => trim($_POST['latitude'] ?? ''),
                'longitude'    => trim($_POST['longitude'] ?? ''),
                'radius_meter' => (int)($_POST['radius_meter'] ?? 100),
                'is_aktif'     => isset($_POST['is_aktif']) ? (int)$_POST['is_aktif'] : 1
            ];

            if (empty($data['nama_lokasi']) || empty($data['latitude']) || empty($data['longitude'])) {
                $this->jsonResponse(['success' => false, 'message' => 'Nama Lokasi, Latitude, dan Longitude wajib diisi.'], 400);
            }

            $saved = $this->sdmModel->saveLokasiPresensi($data);
            if ($saved) {
                $this->jsonResponse(['success' => true, 'message' => 'Titik lokasi presensi berhasil disimpan.']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'Gagal menyimpan titik lokasi ke database.']);
            }
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    public function delete_lokasi_presensi($id = null)
    {
        $this->checkAdminOnly();
        if (!$id) {
            $this->jsonResponse(['success' => false, 'message' => 'ID lokasi presensi tidak valid.'], 400);
        }

        try {
            $deleted = $this->sdmModel->deleteLokasiPresensi($id);
            if ($deleted) {
                $this->jsonResponse(['success' => true, 'message' => 'Titik lokasi presensi berhasil dihapus.']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'Gagal menghapus titik lokasi presensi.']);
            }
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    public function toggle_lokasi_status($id = null)
    {
        $this->checkAdminOnly();
        if (!$id) {
            $this->jsonResponse(['success' => false, 'message' => 'ID lokasi presensi tidak valid.'], 400);
        }

        try {
            $loc = $this->sdmModel->getLokasiPresensiById($id);
            if (!$loc) {
                $this->jsonResponse(['success' => false, 'message' => 'Data lokasi tidak ditemukan.'], 404);
            }
            $newStatus = !empty($loc['is_aktif']) ? 0 : 1;
            $updated = $this->sdmModel->updateLokasiStatus($id, $newStatus);
            if ($updated) {
                $statusText = $newStatus === 1 ? 'diaktifkan' : 'dinonaktifkan';
                $this->jsonResponse(['success' => true, 'message' => "Titik lokasi \"{$loc['nama_lokasi']}\" berhasil {$statusText}."]);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'Gagal mengubah status lokasi.'], 500);
            }
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    /**
     * Submit Presensi Berbasis Lokasi (GPS) Pegawai
     * Endpoint: dashboard/submit_presensi_lokasi
     */
    public function submit_presensi_lokasi()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
        }

        $id_pegawai = $_SESSION['user_id'] ?? null;
        if (!$id_pegawai) {
            $this->jsonResponse(['success' => false, 'message' => 'Sesi login telah berakhir. Silakan login kembali.'], 401);
        }

        try {
            $tanggal  = trim($_POST['tanggal'] ?? date('Y-m-d'));
            $kategori = trim($_POST['kategori'] ?? 'masuk');
            $lat      = trim($_POST['latitude'] ?? '');
            $lng      = trim($_POST['longitude'] ?? '');
            $catatan  = trim($_POST['catatan'] ?? '');
            $waktu    = trim($_POST['waktu'] ?? '');

            // Validasi tanggal hanya hari ini
            $today = date('Y-m-d');
            if ($tanggal !== $today) {
                $this->jsonResponse(['success' => false, 'message' => 'Presensi hanya dapat dilakukan untuk hari ini (' . date('d-m-Y') . ').'], 400);
            }

            if (empty($lat) || empty($lng)) {
                $this->jsonResponse(['success' => false, 'message' => 'Koordinat GPS wajib terdeteksi untuk presensi lokasi.'], 400);
            }

            // Validasi foto kamera depan dan kamera belakang WAJIB
            $fotoDepanRaw    = $_POST['foto_depan'] ?? null;
            $fotoBelakangRaw = $_POST['foto_belakang'] ?? null;

            if (empty($fotoDepanRaw)) {
                $this->jsonResponse(['success' => false, 'message' => 'Foto selfie kamera depan wajib diambil.'], 400);
            }
            if (empty($fotoBelakangRaw)) {
                $this->jsonResponse(['success' => false, 'message' => 'Foto suasana/lokasi kamera belakang wajib diambil.'], 400);
            }

            $fotoDepanPath    = $this->savePresensiPhoto($fotoDepanRaw, $id_pegawai, $kategori, 'depan');
            $fotoBelakangPath = $this->savePresensiPhoto($fotoBelakangRaw, $id_pegawai, $kategori, 'belakang');

            if (empty($fotoDepanPath)) {
                $this->jsonResponse(['success' => false, 'message' => 'Format foto kamera depan tidak valid atau gagal disimpan.'], 400);
            }
            if (empty($fotoBelakangPath)) {
                $this->jsonResponse(['success' => false, 'message' => 'Format foto kamera belakang tidak valid atau gagal disimpan.'], 400);
            }

            $result = $this->sdmModel->submitPresensiLokasi($id_pegawai, $tanggal, $kategori, $lat, $lng, $catatan, $waktu, $fotoDepanPath, $fotoBelakangPath);
            $this->jsonResponse($result);
        } catch (\Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Helper simpan foto presensi (Base64 data URL atau File Upload)
     */
    private function savePresensiPhoto($dataUrlOrFile, $idPegawai, $kategori, $type = 'depan')
    {
        $uploadDir = dirname(__DIR__, 2) . '/public/uploads/presensi/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // 1. Cek jika dikirim via Base64 (Data URL dari kamera HTML5 Canvas)
        if (!empty($dataUrlOrFile) && is_string($dataUrlOrFile) && preg_match('/^data:image\/(\w+);base64,/', $dataUrlOrFile)) {
            $data = substr($dataUrlOrFile, strpos($dataUrlOrFile, ',') + 1);
            $decoded = base64_decode($data);
            if ($decoded !== false && strlen($decoded) > 100) {
                $filename = 'presensi_' . $kategori . '_' . $idPegawai . '_' . $type . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.jpg';
                $filePath = $uploadDir . $filename;
                if (file_put_contents($filePath, $decoded)) {
                    if (\Services\GoogleDriveService::isEnabled()) {
                        try {
                            $drive = new \Services\GoogleDriveService();
                            $resDrive = $drive->uploadFile($filePath, $filename, 'Presensi', 'image/jpeg');
                            @unlink($filePath); // Hapus file lokal agar hemat inodes
                            return $resDrive['url'];
                        } catch (\Exception $e) {
                            error_log('Google Drive Upload Presensi Fallback: ' . $e->getMessage());
                        }
                    }
                    return 'uploads/presensi/' . $filename;
                }
            }
        }

        // 2. Fallback jika dikirim via Multipart File Upload
        $fileKey = 'foto_' . $type . '_file';
        if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES[$fileKey]['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                $filename = 'presensi_' . $kategori . '_' . $idPegawai . '_' . $type . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                $filePath = $uploadDir . $filename;
                if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], $filePath)) {
                    if (\Services\GoogleDriveService::isEnabled()) {
                        try {
                            $drive = new \Services\GoogleDriveService();
                            $resDrive = $drive->uploadFile($filePath, $filename, 'Presensi', 'image/' . ($ext === 'jpg' ? 'jpeg' : $ext));
                            @unlink($filePath);
                            return $resDrive['url'];
                        } catch (\Exception $e) {
                            error_log('Google Drive Upload Presensi Multipart Fallback: ' . $e->getMessage());
                        }
                    }
                    return 'uploads/presensi/' . $filename;
                }
            }
        }

        return null;
    }

    /**
     * Helper terpadu untuk mengunggah file multipart ke Google Drive
     * dengan fallback otomatis ke folder lokal jika Drive belum aktif / gagal.
     */
    private function uploadToDriveOrLocal(array $file, string $driveSubFolder, string $localSubFolder): ?string
    {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return null;
        }

        // Batas ukuran maksimal 5 MB
        $maxBytes = 5 * 1024 * 1024;
        if (($file['size'] ?? 0) > $maxBytes) {
            throw new \Exception('Ukuran berkas melebihi batas maksimal 5MB.');
        }

        // Validasi whitelist ekstensi & MIME type asli
        $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
        $allowedExts = ($localSubFolder === 'profil')
            ? ['jpg', 'jpeg', 'png', 'webp']
            : ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

        if (!in_array($ext, $allowedExts, true)) {
            throw new \Exception('Format file tidak diizinkan. Gunakan: ' . strtoupper(implode(', ', $allowedExts)));
        }

        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            $allowedMimes = [
                'jpg'  => ['image/jpeg'],
                'jpeg' => ['image/jpeg'],
                'png'  => ['image/png'],
                'webp' => ['image/webp'],
                'pdf'  => ['application/pdf'],
            ];
            if (!isset($allowedMimes[$ext]) || !in_array($mime, $allowedMimes[$ext], true)) {
                throw new \Exception('Tipe konten file tidak valid atau tidak sesuai ekstensi.');
            }
        }

        $uploadDir = dirname(__DIR__, 2) . '/public/uploads/' . trim($localSubFolder, '/') . '/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($file['name']));
        $fileName = time() . '_' . bin2hex(random_bytes(4)) . '_' . $safeName;
        $targetPath = $uploadDir . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            return null;
        }

        if (\Services\GoogleDriveService::isEnabled()) {
            try {
                $drive = new \Services\GoogleDriveService();
                $resDrive = $drive->uploadFile($targetPath, $fileName, $driveSubFolder);
                @unlink($targetPath); // Hapus file lokal agar hemat inodes
                return $resDrive['url'];
            } catch (\Exception $e) {
                error_log("Google Drive Upload {$driveSubFolder} Fallback: " . $e->getMessage());
            }
        }

        return 'uploads/' . trim($localSubFolder, '/') . '/' . $fileName;
    }

    // ============================================================
    // MONITORING QR PEGAWAI (SESI & VALIDASI 30 DETIK)
    // ============================================================

    private function getMonitoringPdo(): \PDO
    {
        $pdo = \App\Modules\Sdm\Compat\LegacyDb::pdo();
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS sdm_monitoring_sesi (
                id_sesi INT AUTO_INCREMENT PRIMARY KEY,
                tanggal DATE NOT NULL,
                judul VARCHAR(150) NOT NULL DEFAULT 'Monitoring Harian',
                waktu VARCHAR(10) NOT NULL DEFAULT '',
                created_by INT NULL,
                petugas_nama VARCHAR(150) NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $colChk = $pdo->query("SHOW COLUMNS FROM sdm_monitoring_sesi LIKE 'petugas_nama'")->fetch(\PDO::FETCH_ASSOC);
        if (!$colChk) {
            $pdo->exec("ALTER TABLE sdm_monitoring_sesi ADD COLUMN petugas_nama VARCHAR(150) NULL AFTER created_by");
        }
        $colLat = $pdo->query("SHOW COLUMNS FROM sdm_monitoring_sesi LIKE 'latitude'")->fetch(\PDO::FETCH_ASSOC);
        if (!$colLat) {
            $pdo->exec("ALTER TABLE sdm_monitoring_sesi ADD COLUMN latitude DECIMAL(10,7) NULL AFTER petugas_nama, ADD COLUMN longitude DECIMAL(10,7) NULL AFTER latitude");
        }
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS sdm_monitoring_scan (
                id_scan INT AUTO_INCREMENT PRIMARY KEY,
                id_sesi INT NOT NULL,
                id_pegawai INT NOT NULL,
                scanned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                scanned_by INT NULL,
                UNIQUE KEY uq_sesi_pegawai (id_sesi, id_pegawai),
                CONSTRAINT fk_mon_scan_sesi FOREIGN KEY (id_sesi) REFERENCES sdm_monitoring_sesi(id_sesi) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        return $pdo;
    }

    private function fetchMonitoringSessionsList(\PDO $pdo): array
    {
        $sessions = $pdo->query("
            SELECT m.id_sesi, m.tanggal, m.judul, m.waktu, m.latitude, m.longitude,
                   COALESCE(NULLIF(m.petugas_nama, ''), p.nama_lengkap, 'Admin') AS petugas_nama
            FROM sdm_monitoring_sesi m
            LEFT JOIN sdm_pegawai p ON p.id_pegawai = m.created_by
            ORDER BY m.tanggal DESC, m.waktu DESC, m.id_sesi DESC
        ")->fetchAll(\PDO::FETCH_ASSOC);

        if (empty($sessions)) {
            return [];
        }

        $scans = $pdo->query("SELECT id_sesi, id_pegawai, scanned_at FROM sdm_monitoring_scan ORDER BY scanned_at DESC, id_scan DESC")->fetchAll(\PDO::FETCH_ASSOC);
        $bySession = [];
        $timesBySession = [];
        foreach ($scans as $sc) {
            $sid = (int) $sc['id_sesi'];
            $pid = (int) $sc['id_pegawai'];
            $bySession[$sid][] = $pid;
            if (!isset($timesBySession[$sid][(string) $pid]) && !empty($sc['scanned_at'])) {
                $timesBySession[$sid][(string) $pid] = date('H:i:s', strtotime($sc['scanned_at']));
            }
        }

        foreach ($sessions as &$s) {
            $id = (int) $s['id_sesi'];
            $s['id_sesi'] = $id;
            $s['scannedIds'] = array_values(array_unique($bySession[$id] ?? []));
            $s['scannedTimes'] = $timesBySession[$id] ?? [];
        }
        unset($s);

        return $sessions;
    }

    public function monitoring_sessions()
    {
        $this->checkAdminOrViewer();
        try {
            $pdo = $this->getMonitoringPdo();
            $this->jsonResponse([
                'success'  => true,
                'sessions' => $this->fetchMonitoringSessionsList($pdo),
            ]);
        } catch (\Exception $e) {
            $this->handleException($e, 'Gagal memuat sesi monitoring.');
        }
    }

    public function monitoring_save()
    {
        $this->requirePostMethod();
        $this->checkAdminOnly();

        try {
            $pdo = $this->getMonitoringPdo();
            $idSesi  = (int) ($_POST['id_sesi'] ?? 0);
            $tanggal = trim((string) ($_POST['tanggal'] ?? date('Y-m-d')));
            $judul   = trim((string) ($_POST['judul'] ?? 'Monitoring Harian'));
            $waktu   = trim((string) ($_POST['waktu'] ?? date('H:i')));
            $lat     = isset($_POST['latitude']) && $_POST['latitude'] !== '' ? (float) $_POST['latitude'] : null;
            $lng     = isset($_POST['longitude']) && $_POST['longitude'] !== '' ? (float) $_POST['longitude'] : null;
            $petugasNama = trim((string) ($_SESSION['user_name'] ?? 'Admin'));

            if ($judul === '') {
                $judul = 'Monitoring Harian';
            }
            if ($tanggal === '') {
                $tanggal = date('Y-m-d');
            }

            if ($idSesi > 0) {
                $stmt = $pdo->prepare("UPDATE sdm_monitoring_sesi SET tanggal = ?, judul = ?, waktu = ?, latitude = COALESCE(?, latitude), longitude = COALESCE(?, longitude) WHERE id_sesi = ?");
                $stmt->execute([$tanggal, $judul, $waktu, $lat, $lng, $idSesi]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO sdm_monitoring_sesi (tanggal, judul, waktu, created_by, petugas_nama, latitude, longitude) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$tanggal, $judul, $waktu, (int) ($_SESSION['user_id'] ?? 0), $petugasNama, $lat, $lng]);
                $idSesi = (int) $pdo->lastInsertId();
            }

            $this->jsonResponse([
                'success'  => true,
                'id_sesi'  => $idSesi,
                'sessions' => $this->fetchMonitoringSessionsList($pdo),
                'message'  => 'Sesi monitoring berhasil disimpan.',
            ]);
        } catch (\Exception $e) {
            $this->handleException($e, 'Gagal menyimpan sesi monitoring.');
        }
    }

    public function monitoring_delete()
    {
        $this->requirePostMethod();
        $this->checkAdminOnly();

        try {
            $pdo = $this->getMonitoringPdo();
            $idSesi = (int) ($_POST['id_sesi'] ?? 0);
            if ($idSesi <= 0) {
                $this->jsonResponse(['success' => false, 'message' => 'ID sesi tidak valid.'], 422);
            }

            $stmt = $pdo->prepare("DELETE FROM sdm_monitoring_sesi WHERE id_sesi = ?");
            $stmt->execute([$idSesi]);

            $this->jsonResponse([
                'success'  => true,
                'sessions' => $this->fetchMonitoringSessionsList($pdo),
                'message'  => 'Sesi monitoring berhasil dihapus.',
            ]);
        } catch (\Exception $e) {
            $this->handleException($e, 'Gagal menghapus sesi monitoring.');
        }
    }

    public function monitoring_scan()
    {
        $this->requirePostMethod();
        $this->checkAdminOnly();

        try {
            $pdo = $this->getMonitoringPdo();
            $idSesi = (int) ($_POST['id_sesi'] ?? 0);
            if ($idSesi <= 0) {
                $this->jsonResponse(['success' => false, 'message' => 'Sesi monitoring tidak valid.'], 422);
            }

            $chkSesi = $pdo->prepare("SELECT id_sesi FROM sdm_monitoring_sesi WHERE id_sesi = ?");
            $chkSesi->execute([$idSesi]);
            if (!$chkSesi->fetchColumn()) {
                $this->jsonResponse(['success' => false, 'message' => 'Sesi monitoring tidak ditemukan.'], 404);
            }

            $isManual = !empty($_POST['manual']);
            $idPegawai = 0;
            $namaPegawai = '';

            if ($isManual) {
                $idPegawai = (int) ($_POST['id_pegawai'] ?? 0);
                if ($idPegawai <= 0) {
                    $this->jsonResponse(['success' => false, 'message' => 'Pegawai tidak valid.'], 422);
                }

                $chkScan = $pdo->prepare("SELECT id_scan FROM sdm_monitoring_scan WHERE id_sesi = ? AND id_pegawai = ?");
                $chkScan->execute([$idSesi, $idPegawai]);
                if ($chkScan->fetchColumn()) {
                    $del = $pdo->prepare("DELETE FROM sdm_monitoring_scan WHERE id_sesi = ? AND id_pegawai = ?");
                    $del->execute([$idSesi, $idPegawai]);
                    $actionLabel = 'unscanned';
                } else {
                    $ins = $pdo->prepare("INSERT INTO sdm_monitoring_scan (id_sesi, id_pegawai, scanned_by) VALUES (?, ?, ?)");
                    $ins->execute([$idSesi, $idPegawai, (int) ($_SESSION['user_id'] ?? 0)]);
                    $actionLabel = 'scanned';
                }

                $this->jsonResponse([
                    'success'  => true,
                    'action'   => $actionLabel,
                    'sessions' => $this->fetchMonitoringSessionsList($pdo),
                ]);
            }

            // Mode Scan QR Kamera: Wajib validasi format JSON & masa berlaku 30 detik (exp)
            $qrRaw = trim((string) ($_POST['qr_raw'] ?? ''));
            $parsed = json_decode($qrRaw, true);
            if (!is_array($parsed) || ($parsed['type'] ?? '') !== 'sitama_pegawai') {
                $this->jsonResponse(['success' => false, 'message' => 'QR Code bukan identitas pegawai SITAMA yang valid.'], 422);
            }

            $ts  = (int) ($parsed['ts'] ?? 0);
            $exp = (int) ($parsed['exp'] ?? 0);
            $now = time();
            if ($ts <= 0 || $exp <= 0 || ($exp - $ts) > 35 || $now > ($exp + 5)) {
                $this->jsonResponse([
                    'success' => false,
                    'message' => 'QR Code sudah kadaluarsa (>30 detik). Minta pegawai membuka QR terbaru.',
                ], 422);
            }

            $idPegawai = (int) ($parsed['id_pegawai'] ?? 0);
            $sig       = (string) ($parsed['sig'] ?? '');
            $appKey    = function_exists('config') ? (string) config('app.key', '') : '';
            if ($appKey !== '' && $idPegawai > 0) {
                $expectedSig = hash_hmac('sha256', "sitama_pegawai:{$idPegawai}", $appKey);
                if ($sig === '' || !hash_equals($expectedSig, $sig)) {
                    $this->jsonResponse(['success' => false, 'message' => 'Signature QR pegawai tidak valid.'], 422);
                }
            }
            $nip       = trim((string) ($parsed['nip'] ?? ''));
            $emailQr   = trim((string) ($parsed['email'] ?? ''));
            $namaQr    = trim((string) ($parsed['nama'] ?? ''));

            $pegRow = false;
            if ($idPegawai > 0) {
                $pStmt = $pdo->prepare("SELECT id_pegawai, nama_lengkap FROM sdm_pegawai WHERE id_pegawai = ? LIMIT 1");
                $pStmt->execute([$idPegawai]);
                $pegRow = $pStmt->fetch(\PDO::FETCH_ASSOC);
            }
            if (!$pegRow && $nip !== '') {
                $pStmt = $pdo->prepare("SELECT id_pegawai, nama_lengkap FROM sdm_pegawai WHERE nip = ? LIMIT 1");
                $pStmt->execute([$nip]);
                $pegRow = $pStmt->fetch(\PDO::FETCH_ASSOC);
            }
            if (!$pegRow && $emailQr !== '') {
                $pStmt = $pdo->prepare("
                    SELECT p.id_pegawai, p.nama_lengkap
                    FROM sdm_pegawai p
                    LEFT JOIN sdm_users u ON u.id_pegawai = p.id_pegawai
                    WHERE LOWER(TRIM(p.email_institusi)) = LOWER(TRIM(?))
                       OR LOWER(TRIM(u.email)) = LOWER(TRIM(?))
                    LIMIT 1
                ");
                $pStmt->execute([$emailQr, $emailQr]);
                $pegRow = $pStmt->fetch(\PDO::FETCH_ASSOC);
            }
            if (!$pegRow && $namaQr !== '') {
                $pStmt = $pdo->prepare("SELECT id_pegawai, nama_lengkap FROM sdm_pegawai WHERE LOWER(TRIM(nama_lengkap)) = LOWER(TRIM(?)) LIMIT 1");
                $pStmt->execute([$namaQr]);
                $pegRow = $pStmt->fetch(\PDO::FETCH_ASSOC);
            }

            if (!$pegRow) {
                $this->jsonResponse(['success' => false, 'message' => 'Data pegawai pada QR tidak ditemukan di SDM.'], 404);
            }

            $idPegawai = (int) $pegRow['id_pegawai'];
            $namaPegawai = (string) $pegRow['nama_lengkap'];

            $ins = $pdo->prepare("
                INSERT INTO sdm_monitoring_scan (id_sesi, id_pegawai, scanned_at, scanned_by)
                VALUES (?, ?, NOW(), ?)
                ON DUPLICATE KEY UPDATE scanned_at = VALUES(scanned_at), scanned_by = VALUES(scanned_by)
            ");
            $ins->execute([$idSesi, $idPegawai, (int) ($_SESSION['user_id'] ?? 0)]);

            $this->jsonResponse([
                'success'    => true,
                'id_pegawai' => $idPegawai,
                'nama'       => $namaPegawai,
                'sessions'   => $this->fetchMonitoringSessionsList($pdo),
                'message'    => "Terscan: {$namaPegawai}",
            ]);
        } catch (\Exception $e) {
            $this->handleException($e, 'Gagal memproses scan QR monitoring.');
        }
    }

    /**
     * Scan QR Sesi Monitoring oleh Pegawai (tanpa koordinat GPS / foto).
     * Hanya menerima QR Code sesi valid yang dibuat oleh Admin di sdm_monitoring_sesi.
     */
    public function submit_presensi_sesi()
    {
        $this->requirePostMethod();

        if (!isset($_SESSION['user_id'])) {
            $this->jsonResponse(['success' => false, 'message' => 'Sesi login telah berakhir. Silakan login kembali.'], 401);
        }

        try {
            $pdo = $this->getMonitoringPdo();

            $qrRaw  = trim((string) ($_POST['qr_raw'] ?? ''));
            $parsed = json_decode($qrRaw, true);
            if (!is_array($parsed) || ($parsed['type'] ?? '') !== 'sitama_sesi') {
                $this->jsonResponse([
                    'success' => false,
                    'message' => 'QR Code tidak valid. Hanya berlaku untuk sesi monitoring yang dibuat Admin.',
                ], 422);
            }

            $ts  = (int) ($parsed['ts'] ?? 0);
            $exp = (int) ($parsed['exp'] ?? 0);
            $now = time();
            if ($ts <= 0 || $exp <= 0 || ($exp - $ts) > 35 || $now > ($exp + 2)) {
                $this->jsonResponse([
                    'success' => false,
                    'message' => 'QR Sesi sudah kadaluarsa. Silakan scan QR terbaru.',
                ], 422);
            }

            $idSesi = (int) ($parsed['id_sesi'] ?? 0);
            if ($idSesi <= 0) {
                $this->jsonResponse(['success' => false, 'message' => 'ID sesi pada QR tidak valid.'], 422);
            }

            $sig    = (string) ($parsed['sig'] ?? '');
            $appKey = function_exists('config') ? (string) config('app.key', '') : '';
            if ($appKey !== '') {
                $expectedSig = hash_hmac('sha256', "sitama_sesi:{$idSesi}", $appKey);
                if ($sig === '' || !hash_equals($expectedSig, $sig)) {
                    $this->jsonResponse(['success' => false, 'message' => 'Signature QR sesi tidak valid.'], 422);
                }
            }

            $sStmt = $pdo->prepare("SELECT id_sesi, judul, tanggal, waktu FROM sdm_monitoring_sesi WHERE id_sesi = ? LIMIT 1");
            $sStmt->execute([$idSesi]);
            $sesi = $sStmt->fetch(\PDO::FETCH_ASSOC);
            if (!$sesi) {
                $this->jsonResponse(['success' => false, 'message' => 'Sesi monitoring tidak ditemukan atau sudah dihapus Admin.'], 404);
            }

            // Resolve id_pegawai pegawai yang sedang login
            $idPegawai = (int) ($_SESSION['id_pegawai'] ?? ($_SESSION['user_id'] ?? 0));
            $pegRow = false;
            if ($idPegawai > 0) {
                $pStmt = $pdo->prepare("SELECT id_pegawai, nama_lengkap FROM sdm_pegawai WHERE id_pegawai = ? LIMIT 1");
                $pStmt->execute([$idPegawai]);
                $pegRow = $pStmt->fetch(\PDO::FETCH_ASSOC);
            }
            if (!$pegRow && !empty($_SESSION['user_email'])) {
                $pStmt = $pdo->prepare("
                    SELECT p.id_pegawai, p.nama_lengkap
                    FROM sdm_pegawai p
                    LEFT JOIN sdm_users u ON u.id_pegawai = p.id_pegawai
                    WHERE LOWER(TRIM(p.email_institusi)) = LOWER(TRIM(?))
                       OR LOWER(TRIM(u.email)) = LOWER(TRIM(?))
                    LIMIT 1
                ");
                $pStmt->execute([$_SESSION['user_email'], $_SESSION['user_email']]);
                $pegRow = $pStmt->fetch(\PDO::FETCH_ASSOC);
            }
            if (!$pegRow && !empty($_SESSION['user_name'])) {
                $pStmt = $pdo->prepare("SELECT id_pegawai, nama_lengkap FROM sdm_pegawai WHERE LOWER(TRIM(nama_lengkap)) = LOWER(TRIM(?)) LIMIT 1");
                $pStmt->execute([$_SESSION['user_name']]);
                $pegRow = $pStmt->fetch(\PDO::FETCH_ASSOC);
            }

            if (!$pegRow) {
                $this->jsonResponse(['success' => false, 'message' => 'Data pegawai Anda belum terhubung di SDM.'], 404);
            }

            $realPegawaiId = (int) $pegRow['id_pegawai'];
            $ins = $pdo->prepare("
                INSERT INTO sdm_monitoring_scan (id_sesi, id_pegawai, scanned_at, scanned_by)
                VALUES (?, ?, NOW(), ?)
                ON DUPLICATE KEY UPDATE scanned_at = VALUES(scanned_at), scanned_by = VALUES(scanned_by)
            ");
            $ins->execute([$idSesi, $realPegawaiId, $realPegawaiId]);

            $this->jsonResponse([
                'success' => true,
                'id_sesi' => $idSesi,
                'message' => 'Presensi sesi "' . ($sesi['judul'] ?? 'Monitoring') . '" berhasil dicatat.',
            ]);
        } catch (\Exception $e) {
            $this->handleException($e, 'Gagal memproses presensi sesi monitoring.');
        }
    }

    private function fetchScannedEmployeesForSession(\PDO $pdo, int $idSesi): array
    {
        $stmt = $pdo->prepare("
            SELECT p.id_pegawai, p.nama_lengkap, p.nip,
                   DATE_FORMAT(s.scanned_at, '%H:%i:%s') AS waktu_scan
            FROM sdm_monitoring_scan s
            JOIN sdm_pegawai p ON p.id_pegawai = s.id_pegawai
            WHERE s.id_sesi = ?
            ORDER BY s.scanned_at DESC, s.id_scan DESC
        ");
        $stmt->execute([$idSesi]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function monitoring_qr($id = null)
    {
        if (!$this->isAdminOrViewer()) {
            http_response_code(404);
            if (function_exists('\\view')) {
                echo \view('errors.404')->render();
            } else {
                echo 'Halaman Tidak Tersedia';
            }
            return;
        }

        $idSesi = (int) ($id ?: ($_GET['id'] ?? 0));
        $pdo = $this->getMonitoringPdo();

        $stmt = $pdo->prepare("
            SELECT m.id_sesi, m.tanggal, m.judul, m.waktu,
                   COALESCE(NULLIF(m.petugas_nama, ''), p.nama_lengkap, 'Admin') AS petugas_nama
            FROM sdm_monitoring_sesi m
            LEFT JOIN sdm_pegawai p ON p.id_pegawai = m.created_by
            WHERE m.id_sesi = ?
            LIMIT 1
        ");
        $stmt->execute([$idSesi]);
        $sesi = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$sesi) {
            http_response_code(404);
            if (function_exists('\\view')) {
                echo \view('errors.404')->render();
            } else {
                echo 'Halaman Tidak Tersedia';
            }
            return;
        }

        $scannedList = $this->fetchScannedEmployeesForSession($pdo, $idSesi);

        $this->view('dashboard/monitoring_qr', [
            'sesi'         => $sesi,
            'scanned_list' => $scannedList,
        ]);
    }

    public function monitoring_qr_list($id = null)
    {
        $this->checkAdminOrViewer();
        $idSesi = (int) ($id ?: ($_GET['id'] ?? 0));
        if ($idSesi <= 0) {
            $this->jsonResponse(['success' => false, 'scanned' => []], 422);
        }
        try {
            $pdo = $this->getMonitoringPdo();
            $this->jsonResponse([
                'success' => true,
                'scanned' => $this->fetchScannedEmployeesForSession($pdo, $idSesi),
            ]);
        } catch (\Exception $e) {
            $this->handleException($e, 'Gagal memuat daftar scan.');
        }
    }
}
