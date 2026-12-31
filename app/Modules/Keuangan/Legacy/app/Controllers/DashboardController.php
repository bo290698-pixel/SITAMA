<?php

namespace Controllers;

use Core\Controller;

class DashboardController extends Controller
{
    public function index()
    {
        if (!isset($_SESSION['user_id'])) {
            legacy_keu_redirect('auth');
        }

        $role   = $_SESSION['user_role'] ?? 'pengaju';
        $userId = $_SESSION['user_id'];
        $name   = $_SESSION['user_name'] ?? 'User';

        $pengajuanModel = $this->model('PengajuanModel');
        $laporanModel   = $this->model('LaporanModel');
        $unitModel      = $this->model('UnitKerjaModel');
        $kategoriModel  = $this->model('KategoriModel');
        $userModel      = $this->model('UserModel');
        $settingModel   = $this->model('SettingModel');
        $appSettings    = $settingModel->getAll();

        $currentUser    = $userModel->findById($userId);
        $userEmail      = $currentUser['email'] ?? ($_SESSION['user_email'] ?? '');
        if (empty($_SESSION['user_email']) && !empty($userEmail)) {
            $_SESSION['user_email'] = $userEmail;
        }

        $unitList     = $unitModel->getAll();
        $kategoriList = $kategoriModel->getAll();

        if ($role === 'admin' || $role === 'approver') {
            $pengajuanList = $pengajuanModel->getAll();
            $laporanList   = $laporanModel->getAll();
            $userList      = $userModel->getAll();
            $unitStats     = $unitModel->getAnggaranRealisasi();
            $kategoriStats = $kategoriModel->getRealisasiByKategori();

            [$sdmPegawai, $keuanganRoles, $keuanganAccounts, $currentCoreUserId] = $this->buildKeuanganAccessData($userList);

            $totalAnggaran  = $pengajuanModel->getTotalApproved();
            $totalRealisasi = $laporanModel->getTotalRealisasi();
            $totalSaldo     = $totalAnggaran - $totalRealisasi;

            // Generate monthly chart data for Admin
            $monthlyUnitData = $this->buildAdminMonthlyData($pengajuanList, $laporanList, $unitList, $pengajuanModel, $laporanModel);

            $jsPengajuanList = $this->buildJsPengajuanList($pengajuanList, $pengajuanModel);
            $jsLaporanList   = $this->buildJsLaporanList($laporanList, $laporanModel);

            $data = [
                'judul'           => 'Dashboard SIMAKU',
                'user_role'       => $role,
                'user_name'       => $name,
                'user_email'      => $userEmail,
                'user_foto'       => null,
                'pengajuanList'   => $pengajuanList,
                'laporanList'     => $laporanList,
                'jsPengajuanList' => $jsPengajuanList,
                'jsLaporanList'   => $jsLaporanList,
                'unitList'        => $unitList,
                'unitStats'       => $unitStats,
                'kategoriList'    => $kategoriList,
                'kategoriStats'   => $kategoriStats,
                'userList'        => $userList,
                'sdmPegawai'      => $sdmPegawai,
                'keuanganRoles'   => $keuanganRoles,
                'keuanganAccounts'=> $keuanganAccounts,
                'currentCoreUserId' => $currentCoreUserId,
                'totalAnggaran'   => $totalAnggaran,
                'totalRealisasi'  => $totalRealisasi,
                'totalSaldo'      => $totalSaldo,
                'monthlyUnitData' => $monthlyUnitData,
                'appSettings'     => $appSettings
            ];
        } else {
            // Pengaju View
            $rawPengajuan = $pengajuanModel->getByUserId($userId);
            $rawLaporan   = $laporanModel->getByUserId($userId);

            $jsPengajuanList = $this->buildJsPengajuanList($rawPengajuan, $pengajuanModel);
            $jsLaporanList   = $this->buildJsLaporanList($rawLaporan, $laporanModel);

            $pencairanCount = count(array_filter($rawPengajuan, function($p) {
                return $p['status'] === 'completed';
            }));
            $laporanCount = count($rawLaporan);

            $totalPencairan = array_sum(array_map(function($p) {
                return $p['status'] === 'completed' ? (float)$p['nominal'] : 0;
            }, $rawPengajuan));

            $totalRealisasi = array_sum(array_map(function($l) {
                return in_array($l['status'], ['approved', 'completed']) ? (float)$l['total_realisasi'] : 0;
            }, $rawLaporan));

            $sisaSaldo = $totalPencairan - $totalRealisasi;

            $data = [
                'judul'           => 'Dashboard SIMAKU',
                'user_role'       => $role,
                'user_name'       => $name,
                'user_email'      => $userEmail,
                'user_foto'       => null,
                'unitList'        => $unitList,
                'kategoriList'    => $kategoriList,
                'jsPengajuanList' => $jsPengajuanList,
                'jsLaporanList'   => $jsLaporanList,
                'pencairanCount'  => $pencairanCount,
                'laporanCount'    => $laporanCount,
                'totalPencairan'  => $totalPencairan,
                'totalRealisasi'  => $totalRealisasi,
                'sisaSaldo'       => $sisaSaldo,
                'appSettings'     => $appSettings
            ];
        }

        $this->view('layouts/header', $data);
        $this->view('dashboard/index', $data);
        $this->view('layouts/footer', $data);
    }

    private function buildKeuanganAccessData(array $simakuUsers): array
    {
        $sdmPegawai = [];
        $sdmByEmail = [];
        try {
            $sdmPdo = \App\Modules\Sdm\Compat\LegacyDb::pdo();
            $rows = $sdmPdo->query("
                SELECT p.id_pegawai AS id,
                       p.nip,
                       p.nama_lengkap,
                       COALESCE(NULLIF(u.email, ''), p.email_institusi) AS email,
                       MAX(CASE WHEN rj.is_utama = 1 THEN mj.nama_jabatan ELSE NULL END) AS nama_jabatan_utama,
                       MAX(mj.nama_jabatan) AS nama_jabatan_any,
                       MAX(CASE WHEN rj.is_utama = 1 THEN mu.nama_unit ELSE NULL END) AS nama_unit_utama,
                       MAX(mu.nama_unit) AS nama_unit_any
                FROM sdm_pegawai p
                LEFT JOIN sdm_users u ON u.id_pegawai = p.id_pegawai
                LEFT JOIN sdm_riwayat_jabatan rj ON rj.id_pegawai = p.id_pegawai AND rj.status_aktif = 1
                LEFT JOIN sdm_master_jabatan mj ON mj.id_jabatan = rj.id_jabatan
                LEFT JOIN sdm_master_unit mu ON mu.id_unit = rj.id_unit
                GROUP BY p.id_pegawai, p.nip, p.nama_lengkap, u.email, p.email_institusi
                ORDER BY p.nama_lengkap ASC
            ")->fetchAll(\PDO::FETCH_ASSOC);

            foreach ($rows as $r) {
                $email = trim((string)($r['email'] ?? ''));
                if ($email === '') {
                    continue;
                }
                $jabatan = trim((string)($r['nama_jabatan_utama'] ?: ($r['nama_jabatan_any'] ?? '')));
                $unit    = trim((string)($r['nama_unit_utama'] ?: ($r['nama_unit_any'] ?? '')));
                $item = [
                    'id'           => (int)$r['id'],
                    'nip'          => (string)($r['nip'] ?? ''),
                    'nama_lengkap' => (string)($r['nama_lengkap'] ?? ''),
                    'email'        => $email,
                    'jabatan'      => $jabatan,
                    'unit'         => $unit,
                ];
                $sdmPegawai[] = $item;
                $sdmByEmail[strtolower($email)] = $item;
                $sdmByName[strtoupper(trim($item['nama_lengkap']))] = $item;
            }
        } catch (\Throwable $e) {
            // Abaikan jika tabel SDM belum tersedia; list kosong tetap aman.
        }

        $simakuByEmail = [];
        foreach ($simakuUsers as $su) {
            $em = strtolower(trim((string)($su['email'] ?? '')));
            if ($em !== '') {
                $simakuByEmail[$em] = $su;
            }
        }

        $keuanganRoles = \App\Core\Authorization\Role::where('module_slug', 'keuangan')
            ->orderBy('id')
            ->get();

        $users = \App\Models\User::with(['roles' => function ($q) {
            $q->where('module_slug', 'keuangan')->orderBy('id');
        }])
            ->whereHas('roles', function ($q) {
                $q->where('module_slug', 'keuangan');
            })
            ->orderBy('name')
            ->get();

        $keuanganAccounts = [];
        foreach ($users as $u) {
            $emKey  = strtolower(trim((string)$u->email));
            $nameKey = strtoupper(trim((string)$u->name));
            $sdm    = $sdmByEmail[$emKey] ?? ($sdmByName[$nameKey] ?? null);
            $simaku = $simakuByEmail[$emKey] ?? null;

            $unitJabParts = array_filter([
                $sdm['jabatan'] ?? ($simaku['jabatan'] ?? ''),
                $sdm['unit'] ?? ($simaku['unit_nama'] ?? ''),
            ]);

            $rolesDisplay = [];
            $roleSlugs = [];
            foreach ($u->roles as $r) {
                $rolesDisplay[] = ['slug' => $r->slug, 'name' => $r->name];
                $roleSlugs[] = $r->slug;
            }

            $keuanganAccounts[] = [
                'core_user_id' => (int)$u->id,
                'sdm_id'       => $sdm['id'] ?? 0,
                'simaku_id'    => (int)($simaku['id'] ?? 0),
                'nama_lengkap' => (string)$u->name,
                'email'        => (string)$u->email,
                'nip'          => (string)($sdm['nip'] ?? ''),
                'unit_jabatan' => !empty($unitJabParts) ? implode(' · ', array_unique($unitJabParts)) : '-',
                'roles'        => $rolesDisplay,
                'role_slugs'   => $roleSlugs,
            ];
        }

        $currentCoreUserId = (int)(function_exists('auth') ? (auth()->id() ?? 0) : 0);

        return [$sdmPegawai, $keuanganRoles, $keuanganAccounts, $currentCoreUserId];
    }

    private function buildJsPengajuanList($rawPengajuan, $pengajuanModel)
    {
        $jsPengajuanList = [];
        foreach ($rawPengajuan as $p) {
            $rincianRaw = $pengajuanModel->getRincian($p['id']);
            $items = [];
            $mainKategori = 'OP-01';
            foreach ($rincianRaw as $item) {
                if (!empty($item['kategori_kode'])) {
                    $mainKategori = $item['kategori_kode'];
                }
                $items[] = [
                    'uraian'   => $item['uraian'],
                    'volume'   => (int)($item['qty'] ?? 1),
                    'satuan'   => $item['satuan'] ?? 'Pcs',
                    'harga'    => (float)($item['harga_satuan'] ?? 0),
                    'subtotal' => (float)($item['jumlah'] ?? 0),
                    'kategori' => $item['kategori_nama'] ?? 'Umum'
                ];
            }

            $statusLabel = ucfirst($p['status']);
            if ($p['status'] === 'submitted') {
                $approvalText = 'Verifikasi Keuangan';
            } elseif ($p['status'] === 'approved') {
                $approvalText = 'Disetujui Ketua';
            } elseif ($p['status'] === 'completed') {
                $approvalText = 'Lunas Yayasan';
            } elseif ($p['status'] === 'rejected') {
                $approvalText = 'Ditolak: ' . ($p['catatan_reviewer'] ?? '');
            } else {
                $approvalText = 'Draft Pengajuan';
            }

            $tgl = !empty($p['tanggal_pengajuan']) ? date('d-m-Y', strtotime($p['tanggal_pengajuan'])) : date('d-m-Y', strtotime($p['created_at']));
            $tglApproval = !empty($p['tanggal_approval']) ? date('d-m-Y', strtotime($p['tanggal_approval'])) : (!empty($p['updated_at']) ? date('d-m-Y', strtotime($p['updated_at'])) : $tgl);

            $jsPengajuanList[] = [
                'id'              => (int)$p['id'],
                'no'              => $p['no_pengajuan'],
                'tanggal'         => $tgl,
                'tanggalApproval' => $tglApproval,
                'judul'           => $p['judul'],
                'kategori'        => $mainKategori,
                'nominal'         => (float)$p['nominal'],
                'status'          => $statusLabel,
                'approval'        => $approvalText,
                'items'           => $items,
                'file'            => $p['file_pendukung'] ?? null,
                'catatan'         => $p['catatan_reviewer'] ?? '',
                'approver'        => $p['approver_nama'] ?? 'Bagian Keuangan / Pimpinan',
                'pengaju'         => $p['pengaju_nama'] ?? 'Pengaju',
                'unit'            => $p['unit_nama'] ?? '-',
                'unit_id'         => $p['unit_kerja_id'] ?? null
            ];
        }
        return $jsPengajuanList;
    }

    private function buildJsLaporanList($rawLaporan, $laporanModel)
    {
        $jsLaporanList = [];
        foreach ($rawLaporan as $l) {
            $itemsRaw = $laporanModel->getItems($l['id']);
            $items = [];
            foreach ($itemsRaw as $item) {
                $items[] = [
                    'uraian'   => $item['uraian'],
                    'volume'   => 1,
                    'satuan'   => 'Paket',
                    'kategori' => $item['kategori_nama'] ?? 'Operasional',
                    'harga'    => (float)$item['jumlah'],
                    'subtotal' => (float)$item['jumlah']
                ];
            }

            $statusLabel = ucfirst($l['status']);
            if ($l['status'] === 'draft') {
                $approvalText = 'Draft LPJ';
            } elseif ($l['status'] === 'completed' || $l['status'] === 'approved') {
                $approvalText = 'Selesai Verifikasi';
            } elseif ($l['status'] === 'revision') {
                $approvalText = 'Perlu Revisi: ' . ($l['catatan_reviewer'] ?? '');
            } elseif ($l['status'] === 'rejected') {
                $approvalText = 'Ditolak: ' . ($l['catatan_reviewer'] ?? '');
            } else {
                $approvalText = 'Verifikasi Keuangan';
            }
            $tgl = !empty($l['tanggal_lapor']) ? date('d-m-Y', strtotime($l['tanggal_lapor'])) : date('d-m-Y', strtotime($l['created_at']));
            $tglVerifikasi = !empty($l['updated_at']) ? date('d-m-Y', strtotime($l['updated_at'])) : $tgl;

            $jsLaporanList[] = [
                'id'                => (int)$l['id'],
                'no'                => $l['no_lpj'],
                'refAjuan'          => $l['no_pengajuan'] ?? '',
                'tanggal'           => $tgl,
                'tanggalVerifikasi' => $tglVerifikasi,
                'nominal'           => (float)$l['total_realisasi'],
                'status'            => $statusLabel,
                'approval'          => $approvalText,
                'items'             => $items,
                'file'              => $l['file_bukti'] ?? null,
                'catatan'           => !empty($l['catatan_reviewer']) ? $l['catatan_reviewer'] : ($l['catatan'] ?? ''),
                'verifier'          => $l['verifier_nama'] ?? 'Bagian Keuangan',
                'pengaju'           => $l['pengaju_nama'] ?? 'Pengaju',
                'unit'              => $l['unit_nama'] ?? '-'
            ];
        }
        return $jsLaporanList;
    }

    private function buildAdminMonthlyData($pengajuanList, $laporanList, $unitList, $pengajuanModel, $laporanModel)
    {
        $bulanNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $monthlyData = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthlyData[$m] = [
                'bulan'    => $bulanNames[$m],
                'units'    => [],
                'kategori' => []
            ];
            foreach ($unitList as $u) {
                $monthlyData[$m]['units'][$u['nama']] = [
                    'anggaran'  => 0,
                    'realisasi' => 0
                ];
            }
        }

        // Process pengajuan
        foreach ($pengajuanList as $p) {
            $tgl = $p['tanggal_approval'] ?? $p['tanggal_pengajuan'] ?? $p['created_at'];
            $month = (int)date('n', strtotime($tgl));
            if ($month >= 1 && $month <= 12 && $p['status'] === 'completed') {
                $unitNama = $p['unit_nama'] ?? 'Bagian Umum';
                if (!isset($monthlyData[$month]['units'][$unitNama])) {
                    $monthlyData[$month]['units'][$unitNama] = ['anggaran' => 0, 'realisasi' => 0];
                }
                $monthlyData[$month]['units'][$unitNama]['anggaran'] += (float)$p['nominal'];
            }
        }

        // Process laporan & items
        foreach ($laporanList as $l) {
            $tgl = $l['tanggal_lapor'] ?? $l['created_at'];
            $month = (int)date('n', strtotime($tgl));
            if ($month >= 1 && $month <= 12 && in_array($l['status'], ['approved', 'completed'])) {
                $unitNama = $l['unit_nama'] ?? 'Bagian Umum';
                if (!isset($monthlyData[$month]['units'][$unitNama])) {
                    $monthlyData[$month]['units'][$unitNama] = ['anggaran' => 0, 'realisasi' => 0];
                }
                $monthlyData[$month]['units'][$unitNama]['realisasi'] += (float)$l['total_realisasi'];

                // Category items
                $items = $laporanModel->getItems($l['id']);
                foreach ($items as $item) {
                    $catNama = $item['kategori_nama'] ?? 'Lain-lain';
                    if (!isset($monthlyData[$month]['kategori'][$catNama])) {
                        $monthlyData[$month]['kategori'][$catNama] = 0;
                    }
                    $monthlyData[$month]['kategori'][$catNama] += (float)$item['jumlah'];
                }
            }
        }

        return array_values($monthlyData);
    }
}
