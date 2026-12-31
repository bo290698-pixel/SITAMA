<?php

namespace Controllers;

use Core\Controller;

class ApiController extends Controller
{
    private function jsonResponse($data, $statusCode = 200)
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data);
        exit;
    }

    private function checkAuth()
    {
        if (!isset($_SESSION['user_id'])) {
            $this->jsonResponse(['success' => false, 'message' => 'Unauthorized. Silakan login terlebih dahulu.'], 401);
        }
    }

    // --- PENGAJUAN ENDPOINTS ---

    public function pengajuan()
    {
        $this->checkAuth();
        $model = $this->model('PengajuanModel');
        $role  = $_SESSION['user_role'] ?? 'pengaju';

        if ($role === 'admin' || $role === 'approver') {
            $list = $model->getAll();
        } else {
            $list = $model->getByUserId($_SESSION['user_id']);
        }

        $this->jsonResponse(['success' => true, 'data' => $list]);
    }

    public function pengajuan_detail()
    {
        $this->checkAuth();
        $noOrId = $_GET['no'] ?? $_GET['id'] ?? '';
        if (empty($noOrId)) {
            $this->jsonResponse(['success' => false, 'message' => 'Parameter no atau id diperlukan.'], 400);
        }

        $model = $this->model('PengajuanModel');
        $p = is_numeric($noOrId) ? $model->getById($noOrId) : $model->getByNo($noOrId);
        if (!$p) {
            $this->jsonResponse(['success' => false, 'message' => 'Pengajuan tidak ditemukan.'], 404);
        }

        $items = $model->getRincian($p['id']);
        $p['items'] = $items;

        $this->jsonResponse(['success' => true, 'data' => $p]);
    }

    public function pengajuan_create()
    {
        $this->checkAuth();
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

        $judul = trim($input['judul'] ?? '');
        $nominal = (float)($input['nominal'] ?? 0);
        $items = $input['items'] ?? [];
        $status = strtolower($input['status'] ?? 'draft');
        if (!in_array($status, ['draft', 'submitted', 'approved', 'rejected', 'completed', 'revision'])) {
            $status = 'draft';
        }

        if (empty($judul)) {
            $this->jsonResponse(['success' => false, 'message' => 'Judul pengajuan wajib diisi.'], 400);
        }

        // Calculate total nominal from items if items are provided
        if (!empty($items)) {
            $calculatedNominal = 0;
            foreach ($items as $it) {
                $vol = (int)($it['qty'] ?? $it['volume'] ?? 1);
                $hrg = (float)($it['harga_satuan'] ?? $it['harga'] ?? 0);
                $sub = (float)($it['jumlah'] ?? $it['subtotal'] ?? ($vol * $hrg));
                $calculatedNominal += $sub;
            }
            if ($calculatedNominal > 0) {
                $nominal = $calculatedNominal;
            }
        }

        $tanggalPengajuan = date('Y-m-d');
        if (!empty($input['tanggal_pengajuan'])) {
            $tgl = trim($input['tanggal_pengajuan']);
            if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $tgl)) {
                $parts = explode('-', $tgl);
                $tanggalPengajuan = "{$parts[2]}-{$parts[1]}-{$parts[0]}";
            } else {
                $tanggalPengajuan = date('Y-m-d', strtotime($tgl));
            }
        }

        $model = $this->model('PengajuanModel');
        $id = !empty($input['id']) ? (int)$input['id'] : null;
        $noPengajuan = trim($input['no_pengajuan'] ?? '');

        // If ID is not given, check if no_pengajuan already exists
        if (!$id && !empty($noPengajuan)) {
            $existing = $model->getByNo($noPengajuan);
            if ($existing) {
                if (($_SESSION['user_role'] ?? '') === 'admin') {
                    $this->jsonResponse(['success' => false, 'message' => "Kode pengajuan \"{$noPengajuan}\" sudah digunakan. Silakan gunakan kode lain."], 400);
                }
                $id = (int)$existing['id'];
            }
        }

        // UPDATE EXISTING PENGAJUAN
        if ($id) {
            $existing = $model->getById($id);
            if (!$existing) {
                $this->jsonResponse(['success' => false, 'message' => 'Data pengajuan tidak ditemukan.'], 404);
            }

            // Security check: only owner or admin can update
            if ($_SESSION['user_role'] !== 'admin' && $existing['user_id'] != $_SESSION['user_id']) {
                $this->jsonResponse(['success' => false, 'message' => 'Akses ditolak.'], 403);
            }

            $updateData = [
                'judul'             => $judul,
                'nominal'           => $nominal,
                'status'            => $status,
                'tanggal_pengajuan' => $tanggalPengajuan
            ];
            if ($_SESSION['user_role'] === 'admin' && !empty($noPengajuan) && $noPengajuan !== $existing['no_pengajuan']) {
                $dup = $model->getByNo($noPengajuan);
                if ($dup && (int)$dup['id'] !== $id) {
                    $this->jsonResponse(['success' => false, 'message' => "Kode pengajuan \"{$noPengajuan}\" sudah digunakan oleh data lain."], 400);
                }
                $updateData['no_pengajuan'] = $noPengajuan;
            }
            if (isset($input['file_pendukung'])) {
                $updateData['file_pendukung'] = $input['file_pendukung'];
            }

            $model->update($id, $updateData);
            $model->deleteRincianByPengajuanId($id);
            foreach ($items as $item) {
                $model->addRincianItem($id, $item);
            }

            $msg = ($status === 'submitted') ? 'Pengajuan berhasil diajukan ke Keuangan.' : 'Draft pengajuan berhasil disimpan ke database.';
            $this->jsonResponse([
                'success' => true,
                'message' => $msg,
                'data'    => ['id' => $id, 'no_pengajuan' => $updateData['no_pengajuan'] ?? $existing['no_pengajuan']]
            ]);
        }

        // CREATE NEW PENGAJUAN
        $userUnitId = $_SESSION['user_unit'] ?? 2;
        $userId     = $_SESSION['user_id'];
        $unitKode   = !empty($_SESSION['unit_kode']) ? $_SESSION['unit_kode'] : 'PBA';

        $db = \Core\Database::getInstance();

        if (($_SESSION['user_role'] ?? '') === 'admin') {
            // 1. Sesuaikan unit dari data user atau sebaliknya
            if (!empty($input['user_id'])) {
                $userId = (int)$input['user_id'];
                $uModel = $this->model('UserModel');
                $targetUser = $uModel->getById($userId);
                if ($targetUser && !empty($targetUser['unit_kerja_id'])) {
                    $userUnitId = (int)$targetUser['unit_kerja_id'];
                }
            }
            if (!empty($input['unit_kerja_id'])) {
                $userUnitId = (int)$input['unit_kerja_id'];
                // Jika user_id belum diset atau masih admin, cari user yang terdaftar pada unit tersebut
                if (empty($input['user_id']) || $userId == $_SESSION['user_id']) {
                    $db->query("SELECT id FROM users WHERE unit_kerja_id = :uid AND role = 'pengaju' ORDER BY id ASC LIMIT 1");
                    $db->bind(':uid', $userUnitId);
                    $uRow = $db->single();
                    if (!$uRow) {
                        $db->query("SELECT id FROM users WHERE unit_kerja_id = :uid ORDER BY id ASC LIMIT 1");
                        $db->bind(':uid', $userUnitId);
                        $uRow = $db->single();
                    }
                    if ($uRow) {
                        $userId = (int)$uRow['id'];
                    }
                }
            }

            // Ambil kode unit yang sesuai
            $db->query("SELECT kode FROM unit_kerja WHERE id = :uid LIMIT 1");
            $db->bind(':uid', $userUnitId);
            $ukRow = $db->single();
            if ($ukRow && !empty($ukRow['kode'])) {
                $unitKode = $ukRow['kode'];
            }

            // 2. Jika pengajuan ditambah dari halaman admin maka ajuan langsung approve
            if ($status === 'submitted' || $status === 'approved') {
                $status = 'approved';
            }
        }

        if (empty($noPengajuan) || $model->getByNo($noPengajuan)) {
            $noPengajuan = $model->generateNoPengajuan($unitKode);
        }

        $data = [
            'no_pengajuan'      => $noPengajuan,
            'user_id'           => $userId,
            'unit_kerja_id'     => $userUnitId,
            'judul'             => $judul,
            'nominal'           => $nominal,
            'status'            => $status,
            'file_pendukung'    => $input['file_pendukung'] ?? null,
            'tanggal_pengajuan' => $tanggalPengajuan
        ];

        if ($status === 'approved') {
            $data['approved_by'] = $_SESSION['user_id'];
            $data['tanggal_approval'] = date('Y-m-d');
            $data['catatan_reviewer'] = 'Disetujui langsung oleh Admin Keuangan.';
        }

        $pengajuanId = $model->create($data);
        if ($pengajuanId) {
            foreach ($items as $item) {
                $model->addRincianItem($pengajuanId, $item);
            }

            if ($status === 'approved') {
                $msg = 'Pencairan kegiatan berhasil ditambahkan dan langsung disetujui.';
            } elseif ($status === 'submitted') {
                $msg = 'Pengajuan berhasil diajukan ke Keuangan.';
            } else {
                $msg = 'Draft pengajuan berhasil disimpan ke database.';
            }

            $this->jsonResponse([
                'success' => true,
                'message' => $msg,
                'data'    => ['id' => (int)$pengajuanId, 'no_pengajuan' => $noPengajuan]
            ]);
        }

        $this->jsonResponse(['success' => false, 'message' => 'Gagal menyimpan pengajuan ke database.'], 500);
    }

    public function pengajuan_save()
    {
        $this->pengajuan_create();
    }

    public function pengajuan_update_status()
    {
        $this->checkAuth();
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

        $idOrNo  = $input['id'] ?? $input['no_pengajuan'] ?? '';
        $status  = $input['status'] ?? '';
        $catatan = $input['catatan'] ?? null;

        if (empty($idOrNo) || empty($status)) {
            $this->jsonResponse(['success' => false, 'message' => 'ID/Nomor Pengajuan dan Status wajib diisi.'], 400);
        }

        $model = $this->model('PengajuanModel');
        $approvedBy = $_SESSION['user_id'];

        $res = $model->updateStatus($idOrNo, $status, $catatan, $approvedBy);
        if ($res) {
            $this->jsonResponse(['success' => true, 'message' => 'Status pengajuan berhasil diperbarui.']);
        }

        $this->jsonResponse(['success' => false, 'message' => 'Gagal memperbarui status pengajuan.'], 500);
    }

    public function pengajuan_delete()
    {
        $this->checkAuth();
        if (($_SESSION['user_role'] ?? '') === 'approver') {
            $this->jsonResponse(['success' => false, 'message' => 'Role Ketua hanya dapat melakukan verifikasi dan validasi.'], 403);
        }
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $idOrNo = $input['id'] ?? $input['no'] ?? '';

        if (empty($idOrNo)) {
            $this->jsonResponse(['success' => false, 'message' => 'ID/Nomor wajib diisi.'], 400);
        }

        $model = $this->model('PengajuanModel');
        if ($model->delete($idOrNo)) {
            $this->jsonResponse(['success' => true, 'message' => 'Pengajuan berhasil dihapus.']);
        }

        $this->jsonResponse(['success' => false, 'message' => 'Gagal menghapus pengajuan.'], 500);
    }

    public function pengajuan_template_xlsx()
    {
        $this->checkAuth();

        if (!class_exists('\\PhpOffice\\PhpSpreadsheet\\Spreadsheet')) {
            die('Library PhpSpreadsheet belum terpasang.');
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Pencairan');

        // Judul Utama
        $sheet->setCellValue('A1', 'TEMPLATE IMPORT PENCAIRAN DANA / PENGAJUAN KEGIATAN SIMAKU');
        $sheet->mergeCells('A1:J1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF009688');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        // Petunjuk Pengisian
        $sheet->setCellValue('A3', 'PETUNJUK PENGISIAN:');
        $sheet->getStyle('A3')->getFont()->setBold(true)->getColor()->setARGB('FF00796B');
        $sheet->setCellValue('A4', '1. Isi seluruh data pencairan dan rincian item belanja dalam 1 tabel di bawah ini mulai baris 10.');
        $sheet->setCellValue('A5', '2. Kolom "Kode Pengajuan" boleh diisi kode khusus atau dikosongkan agar digenerate otomatis oleh sistem.');
        $sheet->setCellValue('A6', '3. Kolom "Kode Unit" diisi kode resmi (PAI, PBA, UMUM, PERP, LPPM, REK) dan "Tanggal" format YYYY-MM-DD (contoh: ' . date('Y-m-d') . ').');
        $sheet->setCellValue('A7', '4. Untuk 1 pengajuan dengan beberapa item, kolom Kode Pengajuan, Kode Unit, Judul Kegiatan, Tanggal, dan Link Dokumen Pendukung pada baris item berikutnya dapat dikosongkan atau diisi sama.');

        // Header Tabel Tunggal (Baris 9)
        $headers = [
            'No',
            'Kode Pengajuan',
            'Kode Unit',
            'Judul Kegiatan',
            'Tanggal',
            'Link Dokumen Pendukung',
            'Nama Item / Spesifikasi Kegiatan',
            'Volume',
            'Satuan',
            'Harga Satuan (Rp)'
        ];
        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'];
        foreach ($headers as $idx => $h) {
            $sheet->setCellValue($cols[$idx] . '9', $h);
        }
        $sheet->getStyle('A9:J9')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A9:J9')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF00796B');
        $sheet->getStyle('A9:J9')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        // Contoh Data (Baris 10)
        $today = date('Y-m-d');
        $sampleKode = 'PKU/PBA/' . date('Y/m') . '/001';
        $dataSample = [
            [1, $sampleKode, 'PBA', 'Pengadaan Operasional Pembelajaran PBA 2026', $today, 'https://drive.google.com/...', 'Kertas HVS A4 80gsm Sinar Dunia', 15, 'Rim', 55000]
        ];

        foreach ($dataSample as $rIdx => $r) {
            $rNum = 10 + $rIdx;
            foreach ($r as $cIdx => $v) {
                $sheet->setCellValue($cols[$cIdx] . $rNum, $v);
            }
        }

        // Lebar kolom (kolom No dibuat kecil, sisanya auto)
        $sheet->getColumnDimension('A')->setWidth(6);
        foreach (array_slice($cols, 1) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Sheet 2: Referensi Kode Unit
        $refSheet = $spreadsheet->createSheet();
        $refSheet->setTitle('Referensi Kode Unit');
        $refSheet->setCellValue('A1', 'REFERENSI KODE UNIT KERJA SIMAKU');
        $refSheet->mergeCells('A1:B1');
        $refSheet->getStyle('A1')->getFont()->setBold(true)->setSize(12)->getColor()->setARGB('FFFFFFFF');
        $refSheet->getStyle('A1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF009688');
        $refSheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $refSheet->setCellValue('A3', 'Kode Unit');
        $refSheet->setCellValue('B3', 'Nama Unit Kerja');
        $refSheet->getStyle('A3:B3')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $refSheet->getStyle('A3:B3')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF00796B');

        $unitRows = $this->model('UnitKerjaModel')->getAll();
        if (empty($unitRows)) {
            $unitRows = [];
        }

        foreach ($unitRows as $idx => $u) {
            $rNum = 4 + $idx;
            $refSheet->setCellValue('A' . $rNum, $u['kode']);
            $refSheet->setCellValue('B' . $rNum, $u['nama']);
        }
        $refSheet->getColumnDimension('A')->setAutoSize(true);
        $refSheet->getColumnDimension('B')->setAutoSize(true);

        $spreadsheet->setActiveSheetIndex(0);

        $this->outputXlsx($spreadsheet, 'template_import_pencairan.xlsx');
    }

    public function pengajuan_import_xlsx()
    {
        $this->checkAuth();
        if (($_SESSION['user_role'] ?? '') !== 'admin') {
            $this->jsonResponse(['success' => false, 'message' => 'Hanya Admin Keuangan yang dapat melakukan import pencairan.'], 403);
        }

        if (empty($_FILES['file']['tmp_name']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
            $this->jsonResponse(['success' => false, 'message' => 'Silakan pilih berkas Excel (.xlsx) untuk diunggah.'], 400);
        }

        $uploadedFile = $_FILES['file']['tmp_name'];
        $fileName = $_FILES['file']['name'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (!in_array($ext, ['xlsx', 'xls', 'csv'])) {
            $this->jsonResponse(['success' => false, 'message' => 'Format berkas tidak valid. Harap unggah berkas .xlsx, .xls, atau .csv.'], 400);
        }

        try {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($uploadedFile);
            $spreadsheet = $reader->load($uploadedFile);
            $sheet = $spreadsheet->getActiveSheet();
            $highestRow = $sheet->getHighestRow();

            $db = \Core\Database::getInstance();
            $model = $this->model('PengajuanModel');

            // Cek apakah template lama menyertakan kolom Subtotal / Kategori
            $headerK9 = trim((string)$sheet->getCell('K9')->getValue());
            $hasSubtotalCol = stripos($headerK9, 'subtotal') !== false;
            $hasKategoriCol = stripos($headerK9, 'kategori') !== false;

            // Kelompokkan baris tabel (mulai baris 10) berdasarkan Kode Pengajuan / Metadata kegiatan
            $groups = [];
            $lastGroupKey = null;

            for ($row = 10; $row <= $highestRow; $row++) {
                $kodePengajuan = trim((string)$sheet->getCell('B' . $row)->getValue());
                $unitVal       = trim((string)$sheet->getCell('C' . $row)->getValue());
                $judulVal      = trim((string)$sheet->getCell('D' . $row)->getValue());
                $tglRaw        = $sheet->getCell('E' . $row)->getValue();
                $tglVal        = is_null($tglRaw) ? '' : trim((string)$tglRaw);
                $linkRaw       = trim((string)$sheet->getCell('F' . $row)->getValue());
                $uraian        = trim((string)$sheet->getCell('G' . $row)->getValue());

                if (empty($uraian)) {
                    continue;
                }

                if (!empty($kodePengajuan)) {
                    $groupKey = 'KODE:' . $kodePengajuan;
                } elseif (!empty($judulVal)) {
                    $groupKey = 'META:' . $unitVal . '|' . $judulVal . '|' . $tglVal;
                } elseif ($lastGroupKey !== null) {
                    $groupKey = $lastGroupKey;
                } else {
                    $groupKey = 'DEFAULT';
                }
                $lastGroupKey = $groupKey;

                if (!isset($groups[$groupKey])) {
                    $linkDrive = null;
                    if (preg_match('/(https?:\/\/[^\s]+)/i', $linkRaw, $m)) {
                        $linkDrive = $m[1];
                    }

                    $groups[$groupKey] = [
                        'kode_pengajuan' => $kodePengajuan,
                        'unit_val'       => $unitVal,
                        'judul_val'      => $judulVal,
                        'tgl_val'        => $tglVal,
                        'link_drive'     => $linkDrive,
                        'items'          => [],
                        'total_nominal'  => 0,
                    ];
                } else {
                    // Lengkapi metadata jika pada baris pertama belum terisi
                    if (empty($groups[$groupKey]['unit_val']) && !empty($unitVal)) {
                        $groups[$groupKey]['unit_val'] = $unitVal;
                    }
                    if (empty($groups[$groupKey]['judul_val']) && !empty($judulVal)) {
                        $groups[$groupKey]['judul_val'] = $judulVal;
                    }
                    if (empty($groups[$groupKey]['tgl_val']) && !empty($tglVal)) {
                        $groups[$groupKey]['tgl_val'] = $tglVal;
                    }
                    if (empty($groups[$groupKey]['link_drive']) && preg_match('/(https?:\/\/[^\s]+)/i', $linkRaw, $m)) {
                        $groups[$groupKey]['link_drive'] = $m[1];
                    }
                }

                $vol = (int)$sheet->getCell('H' . $row)->getValue();
                if ($vol <= 0) $vol = 1;

                $satuan = trim((string)$sheet->getCell('I' . $row)->getValue());
                if (empty($satuan)) $satuan = 'Unit';

                $harga = (float)$sheet->getCell('J' . $row)->getValue();
                if ($hasSubtotalCol) {
                    $subtotal = (float)$sheet->getCell('K' . $row)->getCalculatedValue();
                    if ($subtotal <= 0) {
                        $subtotal = $vol * $harga;
                    }
                    $kategori = trim((string)$sheet->getCell('L' . $row)->getValue());
                } else {
                    $subtotal = $vol * $harga;
                    $kategori = $hasKategoriCol ? trim((string)$sheet->getCell('K' . $row)->getValue()) : '';
                }
                if (empty($kategori)) $kategori = 'Umum';

                $groups[$groupKey]['total_nominal'] += $subtotal;
                $groups[$groupKey]['items'][] = [
                    'uraian'       => $uraian,
                    'qty'          => $vol,
                    'satuan'       => $satuan,
                    'harga_satuan' => $harga,
                    'jumlah'       => $subtotal,
                    'kategori'     => $kategori
                ];
            }

            if (empty($groups)) {
                $this->jsonResponse(['success' => false, 'message' => 'Tidak ditemukan rincian item belanja yang valid pada berkas Excel. Pastikan data tabel terisi mulai baris 10.'], 400);
            }

            // Validasi duplikasi Kode Pengajuan sebelum insert
            foreach ($groups as $grp) {
                if (!empty($grp['kode_pengajuan']) && $model->getByNo($grp['kode_pengajuan'])) {
                    $this->jsonResponse(['success' => false, 'message' => "Kode pengajuan \"{$grp['kode_pengajuan']}\" sudah terdaftar di sistem."], 400);
                }
            }

            $this->model('UnitKerjaModel')->syncFromSdm();
            $importedNos = [];
            $totalAllNominal = 0;
            $totalAllItems = 0;

            foreach ($groups as $grp) {
                $unitKerjaId = null;
                if (!empty($grp['unit_val'])) {
                    $db->query("SELECT id, kode FROM unit_kerja WHERE kode = :u OR nama LIKE :n LIMIT 1");
                    $db->bind(':u', $grp['unit_val']);
                    $db->bind(':n', '%' . $grp['unit_val'] . '%');
                    $uFound = $db->single();
                    if ($uFound) {
                        $unitKerjaId = (int)$uFound['id'];
                    }
                }
                if (!$unitKerjaId) {
                    $unitKerjaId = 2; // Default PBA
                }

                $db->query("SELECT kode, nama FROM unit_kerja WHERE id = :uid LIMIT 1");
                $db->bind(':uid', $unitKerjaId);
                $ukRow = $db->single();
                $unitKode = $ukRow ? $ukRow['kode'] : 'UMUM';
                $unitNama = $ukRow ? $ukRow['nama'] : 'Unit Kerja';

                $db->query("SELECT id FROM users WHERE unit_kerja_id = :uid AND role = 'pengaju' ORDER BY id ASC LIMIT 1");
                $db->bind(':uid', $unitKerjaId);
                $uRow = $db->single();
                if (!$uRow) {
                    $db->query("SELECT id FROM users WHERE unit_kerja_id = :uid ORDER BY id ASC LIMIT 1");
                    $db->bind(':uid', $unitKerjaId);
                    $uRow = $db->single();
                }
                $userId = $uRow ? (int)$uRow['id'] : $_SESSION['user_id'];

                $judul = !empty($_POST['judul'])
                    ? trim($_POST['judul'])
                    : (!empty($grp['judul_val']) ? $grp['judul_val'] : "Pencairan Kegiatan {$unitNama} (Import Excel)");

                $tanggalPengajuan = date('Y-m-d');
                if (!empty($grp['tgl_val'])) {
                    if (is_numeric($grp['tgl_val'])) {
                        $tanggalPengajuan = date('Y-m-d', \PhpOffice\PhpSpreadsheet\Shared\Date::excelToTimestamp($grp['tgl_val']));
                    } elseif (strtotime($grp['tgl_val'])) {
                        $tanggalPengajuan = date('Y-m-d', strtotime($grp['tgl_val']));
                    }
                }

                $noPengajuan = !empty($grp['kode_pengajuan']) ? $grp['kode_pengajuan'] : $model->generateNoPengajuan($unitKode);

                $dataPengajuan = [
                    'no_pengajuan'      => $noPengajuan,
                    'user_id'           => $userId,
                    'unit_kerja_id'     => $unitKerjaId,
                    'judul'             => $judul,
                    'nominal'           => $grp['total_nominal'],
                    'status'            => 'approved',
                    'file_pendukung'    => $grp['link_drive'],
                    'tanggal_pengajuan' => $tanggalPengajuan,
                    'tanggal_approval'  => date('Y-m-d'),
                    'approved_by'       => $_SESSION['user_id'],
                    'catatan_reviewer'  => 'Disetujui otomatis melalui Import Excel Admin Keuangan.'
                ];

                $pengajuanId = $model->create($dataPengajuan);
                if (!$pengajuanId) {
                    $this->jsonResponse(['success' => false, 'message' => 'Gagal menyimpan data pengajuan ke database.'], 500);
                }

                foreach ($grp['items'] as $item) {
                    $model->addRincianItem($pengajuanId, $item);
                }

                $importedNos[] = $noPengajuan;
                $totalAllNominal += $grp['total_nominal'];
                $totalAllItems += count($grp['items']);
            }

            $msg = count($importedNos) === 1
                ? "Berhasil mengimpor pencairan {$importedNos[0]} dengan {$totalAllItems} item belanja senilai Rp " . number_format($totalAllNominal, 0, ',', '.') . " dan langsung disetujui."
                : "Berhasil mengimpor " . count($importedNos) . " pencairan (" . implode(', ', $importedNos) . ") dengan total {$totalAllItems} item belanja senilai Rp " . number_format($totalAllNominal, 0, ',', '.') . " dan langsung disetujui.";

            $this->jsonResponse([
                'success'      => true,
                'message'      => $msg,
                'no_pengajuan' => $importedNos[0],
                'nominal'      => $totalAllNominal
            ]);

        } catch (\Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => 'Gagal membaca berkas Excel: ' . $e->getMessage()], 500);
        }
    }

    // --- LAPORAN (LPJ) ENDPOINTS ---

    public function laporan()
    {
        $this->checkAuth();
        $model = $this->model('LaporanModel');
        $role  = $_SESSION['user_role'] ?? 'pengaju';

        if ($role === 'admin' || $role === 'approver') {
            $list = $model->getAll();
        } else {
            $list = $model->getByUserId($_SESSION['user_id']);
        }

        $this->jsonResponse(['success' => true, 'data' => $list]);
    }

    public function laporan_create()
    {
        $this->checkAuth();
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

        $items   = $input['items'] ?? [];
        $nominal = (float)($input['total_realisasi'] ?? $input['nominal'] ?? 0);
        $status  = strtolower($input['status'] ?? 'draft');
        if (!in_array($status, ['draft', 'submitted', 'approved', 'rejected', 'completed', 'revision'])) {
            $status = 'draft';
        }

        // Calculate total nominal from items if provided
        if (!empty($items)) {
            $calcNominal = 0;
            foreach ($items as $it) {
                $vol = (float)($it['volume'] ?? $it['qty'] ?? 1);
                $hrg = (float)($it['harga'] ?? $it['harga_satuan'] ?? 0);
                $sub = (float)($it['subtotal'] ?? $it['jumlah'] ?? ($vol * $hrg));
                $calcNominal += $sub;
            }
            if ($calcNominal > 0) {
                $nominal = $calcNominal;
            }
        }

        $tanggalLapor = date('Y-m-d');
        if (!empty($input['tanggal_lapor'])) {
            $tgl = trim($input['tanggal_lapor']);
            if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $tgl)) {
                $parts = explode('-', $tgl);
                $tanggalLapor = "{$parts[2]}-{$parts[1]}-{$parts[0]}";
            } else {
                $tanggalLapor = date('Y-m-d', strtotime($tgl));
            }
        }

        // Resolve pengajuan_id from string reference (no_pengajuan)
        $pengajuanId = null;
        $refNo = $input['pengajuan_id'] ?? $input['refAjuan'] ?? null;
        if (!empty($refNo)) {
            if (is_numeric($refNo)) {
                $pengajuanId = (int)$refNo;
            } else {
                $pengajuanModel = $this->model('PengajuanModel');
                $p = $pengajuanModel->getByNo($refNo);
                if ($p) {
                    $pengajuanId = (int)$p['id'];
                }
            }
        }

        $model = $this->model('LaporanModel');
        $id = !empty($input['id']) ? (int)$input['id'] : null;
        $noLpj = trim($input['no_lpj'] ?? '');

        // If ID not given, check by no_lpj
        if (!$id && !empty($noLpj)) {
            $existing = $model->getByNo($noLpj);
            if ($existing) {
                $id = (int)$existing['id'];
            }
        }

        // UPDATE EXISTING LAPORAN
        if ($id) {
            $existing = $model->getById($id);
            if (!$existing) {
                $this->jsonResponse(['success' => false, 'message' => 'Data laporan tidak ditemukan.'], 404);
            }

            if ($_SESSION['user_role'] !== 'admin' && $existing['user_id'] != $_SESSION['user_id']) {
                $this->jsonResponse(['success' => false, 'message' => 'Akses ditolak.'], 403);
            }

            $fileBukti = $input['file_bukti'] ?? ($input['file'] ?? null);

            $updateData = [
                'pengajuan_id'    => $pengajuanId,
                'total_realisasi' => $nominal,
                'status'          => $status,
                'tanggal_lapor'   => $tanggalLapor,
                'catatan'         => $input['catatan'] ?? null,
                'file_bukti'      => $fileBukti
            ];
            $model->update($id, $updateData);
            $model->deleteItemsByLaporanId($id);
            foreach ($items as $item) {
                $model->addItem($id, $item);
            }

            $msg = ($status === 'submitted') ? 'LPJ berhasil diajukan ke Keuangan.' : 'Draft LPJ berhasil disimpan ke database.';
            $this->jsonResponse([
                'success' => true,
                'message' => $msg,
                'data'    => ['id' => $id, 'no_lpj' => $existing['no_lpj']]
            ]);
        }

        // CREATE NEW LAPORAN
        if (empty($noLpj) || $model->getByNo($noLpj)) {
            $noLpj = $model->generateNoLpj();
        }

        $fileBukti = $input['file_bukti'] ?? ($input['file'] ?? null);

        $data = [
            'no_lpj'          => $noLpj,
            'pengajuan_id'    => $pengajuanId,
            'user_id'         => $_SESSION['user_id'],
            'unit_kerja_id'   => $_SESSION['user_unit'] ?? 2,
            'total_realisasi' => $nominal,
            'status'          => $status,
            'catatan'         => $input['catatan'] ?? null,
            'tanggal_lapor'   => $tanggalLapor,
            'file_bukti'      => $fileBukti
        ];

        $laporanId = $model->create($data);
        if ($laporanId) {
            foreach ($items as $item) {
                $model->addItem($laporanId, $item);
            }

            $msg = ($status === 'submitted') ? 'LPJ berhasil diajukan ke Keuangan.' : 'Draft LPJ berhasil disimpan ke database.';
            $this->jsonResponse([
                'success' => true,
                'message' => $msg,
                'data'    => ['id' => (int)$laporanId, 'no_lpj' => $noLpj]
            ]);
        }

        $this->jsonResponse(['success' => false, 'message' => 'Gagal menyimpan laporan ke database.'], 500);
    }

    public function laporan_save()
    {
        $this->laporan_create();
    }

    public function laporan_update_status()
    {
        $this->checkAuth();
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

        $idOrNo  = $input['id'] ?? $input['no_lpj'] ?? '';
        $status  = $input['status'] ?? '';
        $catatan = $input['catatan'] ?? null;

        if (empty($idOrNo) || empty($status)) {
            $this->jsonResponse(['success' => false, 'message' => 'ID/Nomor LPJ dan Status wajib diisi.'], 400);
        }

        $model = $this->model('LaporanModel');
        $verifiedBy = $_SESSION['user_id'];

        $res = $model->updateStatus($idOrNo, $status, $catatan, $verifiedBy);
        if ($res) {
            $this->jsonResponse(['success' => true, 'message' => 'Status laporan LPJ berhasil diperbarui.']);
        }

        $this->jsonResponse(['success' => false, 'message' => 'Gagal memperbarui status laporan.'], 500);
    }

    public function laporan_delete()
    {
        $this->checkAuth();
        if (($_SESSION['user_role'] ?? '') === 'approver') {
            $this->jsonResponse(['success' => false, 'message' => 'Role Ketua hanya dapat melakukan verifikasi dan validasi.'], 403);
        }
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $idOrNo = $input['id'] ?? $input['no'] ?? '';

        if (empty($idOrNo)) {
            $this->jsonResponse(['success' => false, 'message' => 'ID/Nomor LPJ wajib diisi.'], 400);
        }

        $model = $this->model('LaporanModel');
        if ($model->delete($idOrNo)) {
            $this->jsonResponse(['success' => true, 'message' => 'Laporan berhasil dihapus.']);
        }

        $this->jsonResponse(['success' => false, 'message' => 'Gagal menghapus laporan.'], 500);
    }

    // --- USER MANAGEMENT ENDPOINTS ---

    public function user_save()
    {
        $this->checkAuth();
        if ($_SESSION['user_role'] !== 'admin') {
            $this->jsonResponse(['success' => false, 'message' => 'Akses ditolak. Khusus Admin Keuangan.'], 403);
        }

        $input      = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $pegawaiIds = array_values(array_unique(array_filter(array_map('intval', (array)($input['sdm_pegawai_ids'] ?? [])))));
        $roleSlugs  = array_values(array_unique(array_filter(array_map('strval', (array)($input['role_slugs'] ?? [])))));

        if (empty($pegawaiIds)) {
            $this->jsonResponse(['success' => false, 'message' => 'Pilih minimal satu pegawai dari SDM.'], 422);
        }
        if (empty($roleSlugs)) {
            $this->jsonResponse(['success' => false, 'message' => 'Pilih minimal satu peran Keuangan.'], 422);
        }

        $roles = \App\Core\Authorization\Role::where('module_slug', 'keuangan')
            ->whereIn('slug', $roleSlugs)
            ->get();

        if ($roles->isEmpty()) {
            $this->jsonResponse(['success' => false, 'message' => 'Peran Keuangan tidak valid.'], 422);
        }

        $keuRoleIdsAll = \App\Core\Authorization\Role::where('module_slug', 'keuangan')->pluck('id')->all();
        $roleIdsToSync = $roles->pluck('id')->all();
        $validSlugs    = $roles->pluck('slug')->all();

        $simakuRole = 'pengaju';
        if (in_array('keuangan.admin', $validSlugs, true)) {
            $simakuRole = 'admin';
        } elseif (in_array('keuangan.pimpinan', $validSlugs, true)) {
            $simakuRole = 'approver';
        }

        $sdmPdo = \App\Modules\Sdm\Compat\LegacyDb::pdo();
        $placeholders = implode(',', array_fill(0, count($pegawaiIds), '?'));
        $stmt = $sdmPdo->prepare("
            SELECT p.id_pegawai AS id,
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
            WHERE p.id_pegawai IN ({$placeholders})
            GROUP BY p.id_pegawai, p.nama_lengkap, u.email, p.email_institusi
        ");
        $stmt->execute($pegawaiIds);
        $employees = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        if (empty($employees)) {
            $this->jsonResponse(['success' => false, 'message' => 'Data pegawai SDM tidak ditemukan.'], 404);
        }

        $keuPdo    = \App\Modules\Keuangan\Compat\LegacyDb::pdo();
        $simakuUnits = $keuPdo->query("SELECT id, kode, nama FROM unit_kerja")->fetchAll(\PDO::FETCH_ASSOC);
        $processed = 0;

        foreach ($employees as $emp) {
            $email = trim((string)($emp['email'] ?? ''));
            if ($email === '') {
                continue;
            }

            $nama = trim((string)($emp['nama_lengkap'] ?? 'User'));
            $user = \App\Models\User::firstOrCreate(
                ['email' => $email],
                [
                    'name'      => $nama,
                    'password'  => bcrypt(\Illuminate\Support\Str::random(24)),
                    'is_active' => true,
                ]
            );

            $dirty = false;
            if (!$user->is_active) {
                $user->is_active = true;
                $dirty = true;
            }
            if (empty($user->name) && $nama !== '') {
                $user->name = $nama;
                $dirty = true;
            }
            if ($dirty) {
                $user->save();
            }

            if (!empty($keuRoleIdsAll)) {
                $user->roles()->detach($keuRoleIdsAll);
            }
            $user->roles()->attach($roleIdsToSync);

            $jabatanText = trim((string)($emp['nama_jabatan_utama'] ?: ($emp['nama_jabatan_any'] ?? '')));
            $unitText    = trim((string)($emp['nama_unit_utama'] ?: ($emp['nama_unit_any'] ?? '')));
            $simakuJabatan = $jabatanText !== '' ? $jabatanText : ($unitText !== '' ? $unitText : 'Pegawai');

            $matchedUnitId = null;
            if ($unitText !== '') {
                foreach ($simakuUnits as $su) {
                    if (stripos($su['nama'], $unitText) !== false || stripos($unitText, $su['nama']) !== false || (!empty($su['kode']) && stripos($unitText, $su['kode']) !== false)) {
                        $matchedUnitId = (int)$su['id'];
                        break;
                    }
                }
            }

            $findSimaku = $keuPdo->prepare("SELECT id FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1");
            $findSimaku->execute([$email]);
            $simakuId = $findSimaku->fetchColumn();

            if ($simakuId) {
                $upd = $keuPdo->prepare("UPDATE users SET nama_lengkap = ?, role = ?, jabatan = COALESCE(NULLIF(?, ''), jabatan), unit_kerja_id = COALESCE(?, unit_kerja_id), is_active = 1 WHERE id = ?");
                $upd->execute([$nama, $simakuRole, $simakuJabatan, $matchedUnitId, (int)$simakuId]);
            } else {
                $ins = $keuPdo->prepare("INSERT INTO users (nama_lengkap, email, password, role, unit_kerja_id, jabatan, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
                $ins->execute([
                    $nama,
                    $email,
                    password_hash(\Illuminate\Support\Str::random(24), PASSWORD_BCRYPT),
                    $simakuRole,
                    $matchedUnitId,
                    $simakuJabatan,
                ]);
            }

            $processed++;
        }

        if ($processed === 0) {
            $this->jsonResponse(['success' => false, 'message' => 'Pegawai yang dipilih belum memiliki email di SDM.'], 422);
        }

        try {
            \App\Core\Audit\Audit::log('keuangan.akun.assign', [
                'pegawai_ids' => $pegawaiIds,
                'roles'       => $validSlugs,
                'count'       => $processed,
            ], 'keuangan');
        } catch (\Throwable $e) {
            // Abaikan error audit agar respons simpan tetap sukses.
        }

        $this->jsonResponse([
            'success' => true,
            'message' => "{$processed} akun pegawai SDM berhasil didaftarkan ke modul Keuangan.",
        ]);
    }

    public function user_delete()
    {
        $this->checkAuth();
        if ($_SESSION['user_role'] !== 'admin') {
            $this->jsonResponse(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $input      = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $coreUserId = (int)($input['core_user_id'] ?? 0);
        $simakuId   = (int)($input['id'] ?? 0);
        $authUserId = (int)(function_exists('auth') ? (auth()->id() ?? 0) : 0);

        if ($coreUserId > 0 && $coreUserId === $authUserId) {
            $this->jsonResponse(['success' => false, 'message' => 'Tidak dapat mencabut akses akun sendiri.'], 400);
        }

        $targetEmail = '';
        if ($coreUserId > 0) {
            $coreUser = \App\Models\User::find($coreUserId);
            if ($coreUser) {
                $targetEmail = (string)$coreUser->email;
                $keuRoleIds = \App\Core\Authorization\Role::where('module_slug', 'keuangan')->pluck('id')->all();
                if (!empty($keuRoleIds)) {
                    $coreUser->roles()->detach($keuRoleIds);
                }
            }
        }

        $keuPdo = \App\Modules\Keuangan\Compat\LegacyDb::pdo();
        if ($simakuId <= 0 && $targetEmail !== '') {
            $find = $keuPdo->prepare("SELECT id FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1");
            $find->execute([$targetEmail]);
            $simakuId = (int)$find->fetchColumn();
        }

        if ($simakuId > 0 && $simakuId !== (int)($_SESSION['user_id'] ?? 0)) {
            $cntP = $keuPdo->prepare("SELECT COUNT(*) FROM pengajuan WHERE user_id = ?");
            $cntP->execute([$simakuId]);
            $cntL = $keuPdo->prepare("SELECT COUNT(*) FROM laporan WHERE user_id = ?");
            $cntL->execute([$simakuId]);

            if ((int)$cntP->fetchColumn() > 0 || (int)$cntL->fetchColumn() > 0) {
                $deact = $keuPdo->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
                $deact->execute([$simakuId]);
            } else {
                $del = $keuPdo->prepare("DELETE FROM users WHERE id = ?");
                $del->execute([$simakuId]);
            }
        }

        try {
            \App\Core\Audit\Audit::log('keuangan.akun.revoke', [
                'core_user_id' => $coreUserId,
                'email'        => $targetEmail,
            ], 'keuangan');
        } catch (\Throwable $e) {
            // Abaikan error audit.
        }

        $this->jsonResponse(['success' => true, 'message' => 'Akses modul Keuangan berhasil dicabut.']);
    }

    public function account_update()
    {
        $this->checkAuth();
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            $this->jsonResponse(['success' => false, 'message' => 'Sesi berakhir, silakan login kembali.'], 401);
        }

        $userModel = $this->model('UserModel');
        $user = $userModel->getById($userId);
        if (!$user) {
            $this->jsonResponse(['success' => false, 'message' => 'Data pengguna tidak ditemukan.'], 404);
        }

        $password = trim($input['password'] ?? '');
        $konfirmasi = trim($input['konfirmasi'] ?? '');

        if (!empty($password)) {
            if (strlen($password) < 6) {
                $this->jsonResponse(['success' => false, 'message' => 'Password baru minimal 6 karakter.'], 400);
            }
            if ($password !== $konfirmasi) {
                $this->jsonResponse(['success' => false, 'message' => 'Konfirmasi password tidak cocok.'], 400);
            }

            $userModel->update($userId, [
                'nama_lengkap'  => $user['nama_lengkap'],
                'email'         => $user['email'],
                'role'          => $user['role'],
                'unit_kerja_id' => $user['unit_kerja_id'],
                'jabatan'       => $user['jabatan'],
                'password'      => $password
            ]);
        }

        $this->jsonResponse(['success' => true, 'message' => 'Pengaturan akun berhasil disimpan.']);
    }

    public function settings_save()
    {
        $this->checkAuth();
        if (($_SESSION['user_role'] ?? '') !== 'admin') {
            $this->jsonResponse(['success' => false, 'message' => 'Hanya Admin Keuangan yang dapat mengubah pengaturan sistem.'], 403);
        }

        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $showPengajuan = !empty($input['kabag_show_btn_pengajuan']) && $input['kabag_show_btn_pengajuan'] !== '0' ? '1' : '0';
        $showLpj       = !empty($input['kabag_show_btn_lpj']) && $input['kabag_show_btn_lpj'] !== '0' ? '1' : '0';

        $settingModel = $this->model('SettingModel');
        $settingModel->setMany([
            'kabag_show_btn_pengajuan' => $showPengajuan,
            'kabag_show_btn_lpj'       => $showLpj
        ]);

        $this->jsonResponse(['success' => true, 'message' => 'Pengaturan berhasil disimpan.']);
    }

    // --- EXPORT EXCEL (.XLSX) ENDPOINTS ---

    private function outputXlsx($spreadsheet, $filename)
    {
        if (ob_get_length()) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    public function laporan_keuangan_export_xlsx()
    {
        $this->checkAuth();
        $role = $_SESSION['user_role'] ?? 'pengaju';
        if ($role !== 'admin' && $role !== 'approver') {
            $this->jsonResponse(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }
        if (!class_exists('\\PhpOffice\\PhpSpreadsheet\\Spreadsheet')) {
            die('Library PhpSpreadsheet belum terpasang.');
        }

        $startDate = trim($_GET['start_date'] ?? '');
        $endDate   = trim($_GET['end_date'] ?? '');
        $unitFilter = trim($_GET['unit'] ?? '');

        $pengajuanModel = $this->model('PengajuanModel');
        $laporanModel   = $this->model('LaporanModel');

        $pengajuanList = $pengajuanModel->getAll();
        $laporanList   = $laporanModel->getAll();

        $unitMap = [];
        $ensureUnit = function ($unitName) use (&$unitMap) {
            $name = (!empty($unitName) && $unitName !== '-') ? $unitName : 'Lainnya';
            if (!isset($unitMap[$name])) {
                $unitMap[$name] = [
                    'unit'      => $name,
                    'anggaran'  => 0,
                    'realisasi' => 0,
                    'kategori'  => []
                ];
            }
            return $name;
        };

        foreach ($pengajuanList as $p) {
            $st = strtolower($p['status'] ?? '');
            if ($st !== 'completed' && $st !== 'selesai') continue;
            $uName = (!empty($p['unit_nama']) && $p['unit_nama'] !== '-') ? $p['unit_nama'] : 'Lainnya';
            if ($unitFilter !== '' && $uName !== $unitFilter) continue;

            $tgl = !empty($p['tanggal_pengajuan']) ? date('Y-m-d', strtotime($p['tanggal_pengajuan'])) : date('Y-m-d', strtotime($p['created_at']));
            if ($startDate !== '' && $tgl < $startDate) continue;
            if ($endDate !== '' && $tgl > $endDate) continue;

            $key = $ensureUnit($uName);
            $unitMap[$key]['anggaran'] += (float)$p['nominal'];
        }

        foreach ($laporanList as $l) {
            $st = strtolower($l['status'] ?? '');
            if (!in_array($st, ['approved', 'completed', 'disetujui', 'selesai'])) continue;
            $uName = (!empty($l['unit_nama']) && $l['unit_nama'] !== '-') ? $l['unit_nama'] : 'Lainnya';
            if ($unitFilter !== '' && $uName !== $unitFilter) continue;

            $tgl = !empty($l['tanggal_lapor']) ? date('Y-m-d', strtotime($l['tanggal_lapor'])) : date('Y-m-d', strtotime($l['created_at']));
            if ($startDate !== '' && $tgl < $startDate) continue;
            if ($endDate !== '' && $tgl > $endDate) continue;

            $key = $ensureUnit($uName);
            $unitMap[$key]['realisasi'] += (float)$l['total_realisasi'];

            $items = $laporanModel->getItems($l['id']);
            if (!empty($items)) {
                foreach ($items as $it) {
                    $kat = $it['kategori_nama'] ?? 'Operasional';
                    $sub = (float)($it['jumlah'] ?? 0);
                    $unitMap[$key]['kategori'][$kat] = ($unitMap[$key]['kategori'][$kat] ?? 0) + $sub;
                }
            } elseif ((float)$l['total_realisasi'] > 0) {
                $unitMap[$key]['kategori']['Realisasi Umum'] = ($unitMap[$key]['kategori']['Realisasi Umum'] ?? 0) + (float)$l['total_realisasi'];
            }
        }

        $rows = array_values(array_filter($unitMap, function ($r) {
            return $r['anggaran'] > 0 || $r['realisasi'] > 0;
        }));
        usort($rows, function ($a, $b) {
            return strcmp($a['unit'], $b['unit']);
        });

        $periodeText = 'Semua Periode';
        if ($startDate !== '' && $endDate !== '') {
            $periodeText = date('d/m/Y', strtotime($startDate)) . ' - ' . date('d/m/Y', strtotime($endDate));
        } elseif ($startDate !== '') {
            $periodeText = 'Mulai ' . date('d/m/Y', strtotime($startDate));
        } elseif ($endDate !== '') {
            $periodeText = 's.d. ' . date('d/m/Y', strtotime($endDate));
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Keuangan');

        $sheet->setCellValue('A1', 'LAPORAN & REKAPITULASI REALISASI ANGGARAN SIMAKU');
        $sheet->mergeCells('A1:D1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF00796B');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('A2', 'Periode: ' . $periodeText . ($unitFilter !== '' ? ' | Bagian: ' . $unitFilter : ''));
        $sheet->mergeCells('A2:D2');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10);

        $headers = ['No', 'Nama Bagian', 'Jumlah Anggaran (Cair)', 'Jumlah Realisasi (LPJ)'];
        foreach ($headers as $idx => $h) {
            $col = chr(65 + $idx);
            $sheet->setCellValue($col . '4', $h);
        }
        $sheet->getStyle('A4:D4')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A4:D4')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF2E7D32');
        $sheet->getStyle('A4:D4')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $rowNum = 5;
        $totalAnggaran = 0;
        $totalRealisasi = 0;

        foreach ($rows as $idx => $r) {
            $totalAnggaran += $r['anggaran'];
            $totalRealisasi += $r['realisasi'];

            $sheet->setCellValue('A' . $rowNum, $idx + 1);
            $sheet->setCellValue('B' . $rowNum, $r['unit']);
            $sheet->setCellValue('C' . $rowNum, $r['anggaran']);
            $sheet->setCellValue('D' . $rowNum, $r['realisasi']);
            $sheet->getStyle('A' . $rowNum . ':D' . $rowNum)->getFont()->setBold(true);
            $sheet->getStyle('A' . $rowNum . ':D' . $rowNum)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FFF5F5F5');
            $sheet->getStyle('C' . $rowNum . ':D' . $rowNum)->getNumberFormat()->setFormatCode('#,##0');
            $rowNum++;

            foreach ($r['kategori'] as $kat => $sub) {
                $sheet->setCellValue('B' . $rowNum, '- ' . $kat);
                $sheet->setCellValue('D' . $rowNum, $sub);
                $sheet->getStyle('D' . $rowNum)->getNumberFormat()->setFormatCode('#,##0');
                $rowNum++;
            }
        }

        $sheet->setCellValue('A' . $rowNum, 'TOTAL KESELURUHAN');
        $sheet->mergeCells('A' . $rowNum . ':B' . $rowNum);
        $sheet->setCellValue('C' . $rowNum, $totalAnggaran);
        $sheet->setCellValue('D' . $rowNum, $totalRealisasi);
        $sheet->getStyle('A' . $rowNum . ':D' . $rowNum)->getFont()->setBold(true);
        $sheet->getStyle('A' . $rowNum . ':D' . $rowNum)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FFE8F5E9');
        $sheet->getStyle('C' . $rowNum . ':D' . $rowNum)->getNumberFormat()->setFormatCode('#,##0');

        $sheet->getStyle('A4:D' . $rowNum)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->getColumnDimension('A')->setWidth(6);
        foreach (['B', 'C', 'D'] as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $this->outputXlsx($spreadsheet, 'Rekap_Laporan_Keuangan_SIMAKU_' . date('Y-m-d') . '.xlsx');
    }

    public function laporan_single_export_xlsx()
    {
        $this->checkAuth();
        if (!class_exists('\\PhpOffice\\PhpSpreadsheet\\Spreadsheet')) {
            die('Library PhpSpreadsheet belum terpasang.');
        }

        $no = trim($_GET['no'] ?? '');
        if (empty($no)) {
            $this->jsonResponse(['success' => false, 'message' => 'Nomor LPJ wajib diisi.'], 400);
        }

        $model = $this->model('LaporanModel');
        $lapRaw = $model->getByNo($no);
        if (!$lapRaw) {
            $this->jsonResponse(['success' => false, 'message' => 'Data laporan tidak ditemukan.'], 404);
        }

        $role = $_SESSION['user_role'] ?? 'pengaju';
        if ($role !== 'admin' && $role !== 'approver' && $lapRaw['user_id'] != $_SESSION['user_id']) {
            $this->jsonResponse(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $lap = $model->getById($lapRaw['id']);
        $items = $model->getItems($lap['id']);

        $refNominal = 0;
        $judulAjuan = $lap['pengajuan_judul'] ?? '-';
        if (!empty($lap['pengajuan_id'])) {
            $pengajuanModel = $this->model('PengajuanModel');
            $ajuan = $pengajuanModel->getById($lap['pengajuan_id']);
            if ($ajuan) {
                $refNominal = (float)$ajuan['nominal'];
                if (empty($judulAjuan) || $judulAjuan === '-') {
                    $judulAjuan = $ajuan['judul'] ?? '-';
                }
            }
        }
        $totalRealisasi = (float)($lap['total_realisasi'] ?? 0);
        $sisaSaldo = $refNominal - $totalRealisasi;

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Detail LPJ');

        $sheet->setCellValue('A1', 'LAPORAN PERTANGGUNGJAWABAN (LPJ) KEUANGAN');
        $sheet->mergeCells('A1:F1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF00796B');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $tgl = !empty($lap['tanggal_lapor']) ? date('d-m-Y', strtotime($lap['tanggal_lapor'])) : date('d-m-Y', strtotime($lap['created_at']));
        $meta = [
            ['Nomor LPJ', $lap['no_lpj']],
            ['Kode Ajuan Referensi', $lap['no_pengajuan'] ?? '-'],
            ['Judul Kegiatan', $judulAjuan],
            ['Tanggal Pelaporan', $tgl],
            ['Status Verifikasi', ucfirst($lap['status'] ?? '-')],
            ['Link Drive / Bukti Nota', $lap['file_bukti'] ?? '-'],
            ['Petugas Verifikasi', $lap['verifier_nama'] ?? 'Bagian Keuangan'],
            ['Catatan Verifikator', !empty($lap['catatan_reviewer']) ? $lap['catatan_reviewer'] : ($lap['catatan'] ?? '-')],
        ];
        foreach ($meta as $idx => $m) {
            $r = 3 + $idx;
            $sheet->setCellValue('A' . $r, $m[0]);
            $sheet->mergeCells('A' . $r . ':B' . $r);
            $sheet->getStyle('A' . $r)->getFont()->setBold(true);
            $sheet->setCellValue('C' . $r, $m[1]);
            $sheet->mergeCells('C' . $r . ':F' . $r);
        }

        $headerRow = 12;
        $headers = ['No', 'Uraian Realisasi Belanja', 'Kategori', 'Volume', 'Harga Satuan', 'Subtotal'];
        foreach ($headers as $idx => $h) {
            $sheet->setCellValue(chr(65 + $idx) . $headerRow, $h);
        }
        $sheet->getStyle('A12:F12')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A12:F12')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF2E7D32');
        $sheet->getStyle('A12:F12')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $r = 13;
        if (empty($items)) {
            $sheet->setCellValue('A' . $r, 'Tidak ada rincian item realisasi.');
            $sheet->mergeCells('A' . $r . ':F' . $r);
            $r++;
        } else {
            foreach ($items as $idx => $it) {
                $sub = (float)($it['jumlah'] ?? 0);
                $sheet->setCellValue('A' . $r, $idx + 1);
                $sheet->setCellValue('B' . $r, $it['uraian'] ?? '-');
                $sheet->setCellValue('C' . $r, $it['kategori_nama'] ?? 'Operasional');
                $sheet->setCellValue('D' . $r, '1 Paket');
                $sheet->setCellValue('E' . $r, $sub);
                $sheet->setCellValue('F' . $r, $sub);
                $sheet->getStyle('E' . $r . ':F' . $r)->getNumberFormat()->setFormatCode('#,##0');
                $r++;
            }
        }

        $totals = [
            ['Total Dana Cair (Ajuan):', $refNominal, 'FFF5F5F5'],
            ['Total Realisasi Belanja:', $totalRealisasi, 'FFF5F5F5'],
            ['Sisa Lebih / (Kurang):', $sisaSaldo, $sisaSaldo >= 0 ? 'FFE8F5E9' : 'FFFFEBEE']
        ];
        foreach ($totals as $t) {
            $sheet->setCellValue('A' . $r, $t[0]);
            $sheet->mergeCells('A' . $r . ':E' . $r);
            $sheet->setCellValue('F' . $r, $t[1]);
            $sheet->getStyle('A' . $r . ':F' . $r)->getFont()->setBold(true);
            $sheet->getStyle('A' . $r . ':F' . $r)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB($t[2]);
            $sheet->getStyle('A' . $r)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle('F' . $r)->getNumberFormat()->setFormatCode('#,##0');
            $r++;
        }

        $sheet->getStyle('A12:F' . ($r - 1))->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->getColumnDimension('A')->setWidth(6);
        foreach (['B', 'C', 'D', 'E', 'F'] as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $cleanNo = preg_replace('/[\/\\\\?%*:|"<>]/', '_', $lap['no_lpj']);
        $this->outputXlsx($spreadsheet, 'LPJ_' . $cleanNo . '.xlsx');
    }

    public function laporan_rekap_export_xlsx()
    {
        $this->checkAuth();
        if (!class_exists('\\PhpOffice\\PhpSpreadsheet\\Spreadsheet')) {
            die('Library PhpSpreadsheet belum terpasang.');
        }

        $search = strtolower(trim($_GET['search'] ?? ''));
        $statusFilter = strtolower(trim($_GET['status'] ?? ''));

        $model = $this->model('LaporanModel');
        $role  = $_SESSION['user_role'] ?? 'pengaju';
        $list  = ($role === 'admin' || $role === 'approver')
            ? $model->getAll()
            : $model->getByUserId($_SESSION['user_id']);

        $filtered = array_values(array_filter($list, function ($l) use ($search, $statusFilter) {
            $no = strtolower($l['no_lpj'] ?? '');
            $ref = strtolower($l['no_pengajuan'] ?? '');
            $st = strtolower($l['status'] ?? '');
            $matchSearch = ($search === '') || (strpos($no, $search) !== false) || (strpos($ref, $search) !== false);
            $matchStatus = ($statusFilter === '') || ($st === $statusFilter);
            return $matchSearch && $matchStatus;
        }));

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap LPJ');

        $sheet->setCellValue('A1', 'REKAPITULASI LAPORAN PERTANGGUNGJAWABAN (LPJ)');
        $sheet->mergeCells('A1:I1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF00796B');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $headers = ['No', 'Nomor LPJ', 'Kode Ajuan Referensi', 'Tanggal Lapor', 'Total Realisasi', 'Status', 'Verifikator', 'Link Drive File Nota', 'Catatan'];
        foreach ($headers as $idx => $h) {
            $sheet->setCellValue(chr(65 + $idx) . '3', $h);
        }
        $sheet->getStyle('A3:I3')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A3:I3')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF2E7D32');
        $sheet->getStyle('A3:I3')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $r = 4;
        $total = 0;
        foreach ($filtered as $idx => $l) {
            $nom = (float)($l['total_realisasi'] ?? 0);
            $total += $nom;
            $tgl = !empty($l['tanggal_lapor']) ? date('d-m-Y', strtotime($l['tanggal_lapor'])) : date('d-m-Y', strtotime($l['created_at']));
            $cat = !empty($l['catatan_reviewer']) ? $l['catatan_reviewer'] : ($l['catatan'] ?? '-');

            $sheet->setCellValue('A' . $r, $idx + 1);
            $sheet->setCellValue('B' . $r, $l['no_lpj']);
            $sheet->setCellValue('C' . $r, $l['no_pengajuan'] ?? '-');
            $sheet->setCellValue('D' . $r, $tgl);
            $sheet->setCellValue('E' . $r, $nom);
            $sheet->setCellValue('F' . $r, ucfirst($l['status'] ?? '-'));
            $sheet->setCellValue('G' . $r, $l['verifier_nama'] ?? 'Bagian Keuangan');
            $sheet->setCellValue('H' . $r, $l['file_bukti'] ?? '-');
            $sheet->setCellValue('I' . $r, $cat);
            $sheet->getStyle('E' . $r)->getNumberFormat()->setFormatCode('#,##0');
            $r++;
        }

        $sheet->setCellValue('A' . $r, 'TOTAL PENGELUARAN REALISASI:');
        $sheet->mergeCells('A' . $r . ':D' . $r);
        $sheet->setCellValue('E' . $r, $total);
        $sheet->getStyle('A' . $r . ':I' . $r)->getFont()->setBold(true);
        $sheet->getStyle('A' . $r . ':I' . $r)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FFE8F5E9');
        $sheet->getStyle('A' . $r)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('E' . $r)->getNumberFormat()->setFormatCode('#,##0');

        $sheet->getStyle('A3:I' . $r)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->getColumnDimension('A')->setWidth(6);
        foreach (['B', 'C', 'D', 'E', 'F', 'G', 'H', 'I'] as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $this->outputXlsx($spreadsheet, 'Rekap_LPJ_SIMAKU_' . date('Y-m-d') . '.xlsx');
    }
}
