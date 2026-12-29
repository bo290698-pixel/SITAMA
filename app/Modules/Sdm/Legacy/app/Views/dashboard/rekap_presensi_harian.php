<?php
/**
 * View for Daily Attendance Report Export
 * Variable $data is passed from DashboardController
 */
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="/images/logo-stitma.jpg" type="image/jpeg">
    <style>
        .text-center { text-align: center; }
        .header-title { font-size: 1.4rem; font-weight: bold; margin-bottom: 5px; text-align: center; }
        .header-subtitle { font-size: 1rem; margin-bottom: 20px; text-align: center; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #000; padding: 8px; font-size: 0.9rem; }
        th { background-color: #f2f2f2; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header-title">LAPORAN KONTROL PRESENSI HARIAN PEGAWAI</div>
    <div class="header-subtitle">Tanggal: <?= $filterDateStr ?></div>

    <table>
        <thead>
            <tr>
                <th style="vertical-align: middle;">No</th>
                <th style="vertical-align: middle;">NIP</th>
                <th style="vertical-align: middle;">Nama Pegawai</th>
                <th style="vertical-align: middle;">Unit Kerja</th>
                <th style="vertical-align: middle;">Jam Kerja (Sch)</th>
                <th class="text-center" style="vertical-align: middle;">Jam Masuk</th>
                <th class="text-center" style="vertical-align: middle;">Jam Pulang</th>
                <th style="vertical-align: middle;">Mesin / Lokasi Masuk</th>
                <th style="vertical-align: middle;">Mesin / Lokasi Pulang</th>
                <th class="text-center" style="vertical-align: middle;">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($data)): ?>
                <tr><td colspan="10" class="text-center">Data tidak ditemukan untuk filter ini.</td></tr>
            <?php else: ?>
                <?php 
                $no = 1; 
                foreach ($data as $row): 
                    $sch_in = !empty($row['sch_masuk']) ? substr($row['sch_masuk'], 0, 5) : '08:00';
                    $sch_out = !empty($row['sch_pulang']) ? substr($row['sch_pulang'], 0, 5) : '16:00';
                    $jam_kerja = ($row['kategori_jam_kantor'] ?? $row['nama_jam_kerja'] ?? 'Reguler') . " ($sch_in - $sch_out)";
                    
                    $masuk_info = '-';
                    if (!empty($row['jam_masuk']) && $row['jam_masuk'] !== '-' && $row['jam_masuk'] !== '-- : --') {
                        $masuk_info = format_lokasi_mesin($row, 'masuk');
                    }

                    $pulang_info = '-';
                    if (!empty($row['jam_pulang']) && $row['jam_pulang'] !== '-' && $row['jam_pulang'] !== '-- : --' && $row['jam_pulang'] !== '-- : -- : --') {
                        $pulang_info = format_lokasi_mesin($row, 'pulang');
                    }
                ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td>'<?= $row['nip'] ?></td>
                        <td><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                        <td><?= htmlspecialchars($row['unit_utama'] ?: ($row['nama_unit'] ?? '-')) ?></td>
                        <td><?= htmlspecialchars($jam_kerja) ?></td>
                        <td class="text-center"><?= (!empty($row['jam_masuk']) && $row['jam_masuk'] !== '-' && $row['jam_masuk'] !== '-- : --') ? $row['jam_masuk'] : '-'; ?></td>
                        <td class="text-center"><?= (!empty($row['jam_pulang']) && $row['jam_pulang'] !== '-' && $row['jam_pulang'] !== '-- : --' && $row['jam_pulang'] !== '-- : -- : --') ? $row['jam_pulang'] : '-'; ?></td>
                        <td><?= htmlspecialchars($masuk_info) ?></td>
                        <td><?= htmlspecialchars($pulang_info) ?></td>
                        <td class="text-center"><?= htmlspecialchars($row['status_kehadiran']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
