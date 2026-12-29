<?php
/**
 * View for Attendance Report Export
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
        .header-title { font-size: 1.4rem; font-weight: bold; margin-bottom: 5px; }
        .header-subtitle { font-size: 1rem; margin-bottom: 20px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #000; padding: 8px; font-size: 0.9rem; }
        th { background-color: #f2f2f2; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header-title text-center">REKAPITULASI PRESENSI PEGAWAI</div>
    <div class="header-subtitle text-center">Periode: <?= $monthName ?> <?= $year ?></div>

    <table>
        <thead>
            <tr>
                <th rowspan="2" style="vertical-align: middle;">No</th>
                <th rowspan="2" style="vertical-align: middle;">NIP</th>
                <th rowspan="2" style="vertical-align: middle;">Nama Pegawai</th>
                <th rowspan="2" style="vertical-align: middle;">Unit Kerja</th>
                <th colspan="4" class="text-center">Jumlah Hari</th>
                <th rowspan="2" class="text-center" style="vertical-align: middle;">% Kehadiran</th>
            </tr>
            <tr>
                <th class="text-center">Hadir</th>
                <th class="text-center">Izin</th>
                <th class="text-center">Cuti</th>
                <th class="text-center">Alpha</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($data)): ?>
                <tr><td colspan="9" class="text-center">Data tidak ditemukan.</td></tr>
            <?php else: ?>
                <?php 
                $no = 1; 
                $tHadir = 0; $tIzin = 0; $tCuti = 0; $tAlpha = 0;
                foreach ($data as $row): 
                    $total_target = $daysInMonth;
                    $effective_presence = $row['count_hadir'];
                    $percentage = $total_target > 0 ? round(($effective_presence / $total_target) * 100, 2) : 0;
                    
                    $tHadir += $row['count_hadir'];
                    $tIzin += $row['count_izin'];
                    $tCuti += $row['count_cuti'];
                    $tAlpha += $row['count_alpha'];
                ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td>'<?= $row['nip'] ?></td>
                        <td><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                        <td><?= htmlspecialchars($row['nama_unit'] ?: '-') ?></td>
                        <td class="text-center"><?= $row['count_hadir'] ?></td>
                        <td class="text-center"><?= $row['count_izin'] ?></td>
                        <td class="text-center"><?= $row['count_cuti'] ?></td>
                        <td class="text-center"><?= $row['count_alpha'] ?></td>
                        <td class="text-center"><?= $percentage ?>%</td>
                    </tr>
                <?php endforeach; ?>
                <tr style="background-color: #f2f2f2; font-weight: bold;">
                    <td colspan="4" class="text-center">TOTAL KESELURUHAN</td>
                    <td class="text-center"><?= $tHadir ?></td>
                    <td class="text-center"><?= $tIzin ?></td>
                    <td class="text-center"><?= $tCuti ?></td>
                    <td class="text-center"><?= $tAlpha ?></td>
                    <td class="text-center">-</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
