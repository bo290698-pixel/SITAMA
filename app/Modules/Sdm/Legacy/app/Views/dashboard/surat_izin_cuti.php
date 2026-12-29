<?php
$isCuti = stripos($izin['jenis_izin'] ?? '', 'cuti') !== false;
$judulSurat = $isCuti ? 'SURAT IZIN CUTI' : 'SURAT IZIN TIDAK MASUK KERJA';
$kodeSurat = $isCuti ? 'j.b' : 'j.a';

$namaLengkap = trim(
    (!empty($izin['gelar_depan']) ? $izin['gelar_depan'] . ' ' : '') .
    ($izin['nama_lengkap'] ?? '-') .
    (!empty($izin['gelar_belakang']) ? ', ' . $izin['gelar_belakang'] : '')
);

$tglMulai = strtotime($izin['tgl_mulai']);
$tglSelesai = strtotime($izin['tgl_selesai']);
$durasiHari = ($tglMulai && $tglSelesai) ? (int) round(abs($tglSelesai - $tglMulai) / 86400) + 1 : 1;

$bulanIndo = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];
$romawi = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];

$formatTglIndo = function ($ts) use ($bulanIndo) {
    if (!$ts) return '-';
    return date('d', $ts) . ' ' . $bulanIndo[(int) date('n', $ts)] . ' ' . date('Y', $ts);
};

$approveTs = !empty($izin['tgl_approve'])
    ? strtotime($izin['tgl_approve'])
    : (!empty($izin['tgl_pengajuan']) ? strtotime($izin['tgl_pengajuan']) : time());
$printTs = time();
$urut = isset($nomor_urut) ? (int) $nomor_urut : 1;
$noSurat = str_pad((string) $urut, 3, '0', STR_PAD_LEFT)
    . '/' . $kodeSurat . '/C-2/STITMA/' . $romawi[(int) date('n', $printTs)]
    . '/' . date('Y', $printTs);

$ketuaJabatan = !empty($surat_settings['surat_ketua_unit_jabatan'])
    ? $surat_settings['surat_ketua_unit_jabatan']
    : 'Ketua Unit Kepegawaian';
$ketuaNama = !empty($surat_settings['surat_ketua_unit_nama'])
    ? $surat_settings['surat_ketua_unit_nama']
    : ($izin['approved_by_name'] ?? 'Administrator SDM');
$ketuaNip = trim((string) ($surat_settings['surat_ketua_unit_nip'] ?? ''));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($judulSurat . ' - ' . $namaLengkap); ?></title>
    <link rel="icon" href="/images/logo-stitma.jpg" type="image/jpeg">
    <link rel="shortcut icon" href="/images/logo-stitma.jpg" type="image/jpeg">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @page {
            size: A4 portrait;
            margin: 0;
        }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        body {
            margin: 0;
            padding: 20px 16px 40px;
            background: #eef1f5;
            font-family: "Times New Roman", Times, serif;
            color: #1a1a1a;
            line-height: 1.55;
        }
        .toolbar {
            max-width: 210mm;
            margin: 0 auto 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            background: #fff;
            padding: 12px 18px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            font-family: 'Segoe UI', Arial, sans-serif;
        }
        .toolbar-hint {
            font-size: 0.82rem;
            color: #555;
        }
        .toolbar-actions {
            display: flex;
            gap: 8px;
        }
        .btn {
            border: none;
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-print {
            background: #0d3b38;
            color: #fff;
        }
        .btn-print:hover {
            background: #0d47a1;
        }
        .btn-close {
            background: #e0e0e0;
            color: #333;
        }
        /* LEMBAR A4 MENGGUNAKAN KOP SURAT BARU SEBAGAI BACKGROUND TEMPLATE */
        .sheet {
            position: relative;
            width: 210mm;
            height: 297mm;
            margin: 0 auto;
            background-color: #fff;
            background-image: url('<?= legacy_sdm_url('img/kop_surat.jpg'); ?>');
            background-repeat: no-repeat;
            background-position: center top;
            background-size: 100% 100%;
            box-shadow: 0 4px 18px rgba(0,0,0,0.12);
            padding: 46mm 24mm 26mm;
            overflow: hidden;
        }
        .judul-surat {
            text-align: center;
            margin-bottom: 22px;
        }
        .judul-surat h2 {
            margin: 0;
            font-size: 14pt;
            text-decoration: underline;
            letter-spacing: 1px;
        }
        .judul-surat .nomor {
            font-size: 11.5pt;
            margin-top: 4px;
        }
        .paragraf {
            font-size: 11.5pt;
            text-align: justify;
            margin-bottom: 14px;
        }
        table.detail {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0 18px 14px;
            font-size: 11.5pt;
        }
        table.detail td {
            padding: 4px 6px;
            vertical-align: top;
        }
        table.detail td.label {
            width: 185px;
        }
        table.detail td.sep {
            width: 16px;
            text-align: center;
        }
        .status-box {
            color: #1a1a1a;
            font-weight: normal;
        }
        .ttd-area {
            margin-top: 30px;
            display: flex;
            justify-content: flex-end;
        }
        .ttd-box {
            width: 270px;
            font-size: 11.5pt;
        }
        .ttd-space {
            height: 86px;
            display: flex;
            align-items: center;
            margin: 6px 0;
        }
        .ttd-qr-wrapper {
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        #ttd-qrcode {
            width: 78px;
            height: 78px;
            padding: 3px;
            background: #fff;
            border: 1px solid #ddd;
        }
        #ttd-qrcode img,
        #ttd-qrcode canvas {
            width: 100% !important;
            height: 100% !important;
            display: block;
        }
        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .toolbar {
                display: none !important;
            }
            .sheet {
                box-shadow: none;
                margin: 0;
                width: 210mm;
                height: 297mm;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div class="toolbar-hint">
            <i class="fas fa-info-circle" style="color: #0d3b38;"></i>
            Klik <strong>Cetak / Download PDF</strong> lalu pilih tujuan <strong>"Save as PDF"</strong> pada dialog cetak browser (centang <em>Background graphics</em> jika belum aktif).
        </div>
        <div class="toolbar-actions">
            <button type="button" class="btn btn-print" onclick="window.print()">
                <i class="fas fa-print"></i> Cetak / Download PDF
            </button>
            <button type="button" class="btn btn-close" onclick="window.close()">
                <i class="fas fa-times"></i> Tutup
            </button>
        </div>
    </div>

    <div class="sheet">
        <div class="judul-surat">
            <h2><?= htmlspecialchars($judulSurat); ?></h2>
            <div class="nomor">Nomor: <?= htmlspecialchars($noSurat); ?></div>
        </div>

        <p class="paragraf">
            Berdasarkan pengajuan yang disampaikan melalui Sistem Informasi SDM Sekolah Tinggi Ilmu Tarbiyah (STIT) Madani Yogyakarta dan telah mendapatkan persetujuan resmi, bersama ini diberikan izin kepada pegawai yang bersangkutan dengan rincian sebagai berikut:
        </p>

        <table class="detail">
            <tr>
                <td class="label">Nama Lengkap</td>
                <td class="sep">:</td>
                <td><strong><?= htmlspecialchars($namaLengkap); ?></strong></td>
            </tr>
            <tr>
                <td class="label">NIP / ID Pegawai</td>
                <td class="sep">:</td>
                <td><?= htmlspecialchars($izin['nip'] ?? '-'); ?></td>
            </tr>
            <tr>
                <td class="label">Kategori / Unit Kerja</td>
                <td class="sep">:</td>
                <td><?= htmlspecialchars(trim(($izin['kategori_pegawai'] ?? 'Pegawai') . (!empty($izin['unit_utama']) ? ' - ' . $izin['unit_utama'] : ''))); ?></td>
            </tr>
            <tr>
                <td class="label">Jenis <?= $isCuti ? 'Cuti' : 'Izin'; ?></td>
                <td class="sep">:</td>
                <td><?= htmlspecialchars($izin['jenis_izin'] ?? '-'); ?></td>
            </tr>
            <tr>
                <td class="label">Tanggal Pelaksanaan</td>
                <td class="sep">:</td>
                <td>
                    <?= htmlspecialchars($formatTglIndo($tglMulai)); ?>
                    <?php if ($izin['tgl_mulai'] !== $izin['tgl_selesai']): ?>
                        s.d. <?= htmlspecialchars($formatTglIndo($tglSelesai)); ?>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td class="label">Lama Waktu</td>
                <td class="sep">:</td>
                <td><?= $durasiHari; ?> Hari Kalender</td>
            </tr>
            <tr>
                <td class="label">Alasan / Keterangan</td>
                <td class="sep">:</td>
                <td><?= nl2br(htmlspecialchars($izin['keterangan'] ?? '-')); ?></td>
            </tr>
            <tr>
                <td class="label">Status Persetujuan</td>
                <td class="sep">:</td>
                <td><span class="status-box">DISETUJUI (APPROVED)</span></td>
            </tr>
        </table>

        <p class="paragraf">
            Demikian surat ini diterbitkan untuk dipergunakan sebagaimana mestinya. Pegawai yang bersangkutan diharapkan kembali melaksanakan tugas sesuai jadwal setelah masa <?= $isCuti ? 'cuti' : 'izin'; ?> berakhir.
        </p>

        <div class="ttd-area">
            <div class="ttd-box">
                <div>Yogyakarta, <?= htmlspecialchars($formatTglIndo($printTs)); ?></div>
                <div><?= htmlspecialchars($ketuaJabatan); ?>,</div>
                <div class="ttd-space">
                    <div class="ttd-qr-wrapper">
                        <div id="ttd-qrcode" title="QR Code Verifikasi Surat"></div>
                    </div>
                </div>
                <div><strong><u><?= htmlspecialchars($ketuaNama); ?></u></strong></div>
                <?php if (!empty($ketuaNip)): ?>
                    <div style="font-size: 10.5pt;">NIP/NIY. <?= htmlspecialchars($ketuaNip); ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        (function () {
            const qrContainer = document.getElementById('ttd-qrcode');
            if (!qrContainer || typeof QRCode === 'undefined') return;
            const qrText = <?= json_encode(
                "SURAT RESMI STIT MADANI YOGYAKARTA\n"
                . "No: " . $noSurat . "\n"
                . "Pegawai: " . $namaLengkap . " (NIP: " . ($izin['nip'] ?? '-') . ")\n"
                . "Jenis: " . ($izin['jenis_izin'] ?? '-') . " (" . $durasiHari . " Hari)\n"
                . "Status: DISETUJUI (APPROVED)\n"
                . "Penandatangan: " . $ketuaNama . " (" . $ketuaJabatan . ")\n"
                . "Tgl Persetujuan: " . date('d/m/Y H:i', $approveTs) . " WIB",
                JSON_UNESCAPED_UNICODE
            ); ?>;
            new QRCode(qrContainer, {
                text: qrText,
                width: 156,
                height: 156,
                colorDark: "#000000",
                colorLight: "#ffffff",
                correctLevel: QRCode.CorrectLevel.M
            });
        })();
    </script>
</body>
</html>
