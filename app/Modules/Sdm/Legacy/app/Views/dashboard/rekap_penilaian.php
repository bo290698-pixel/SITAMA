<?php
/**
 * View for Performance Evaluation Report Export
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
        .badge { padding: 2px 5px; font-weight: bold; }
        .badge-green { color: #14544f; }
        .badge-orange { color: #ef6c00; }
        .badge-red { color: #c62828; }
    </style>
</head>
<body>
    <div class="header-title text-center">REKAPITULASI PENILAIAN KINERJA PEGAWAI</div>
    <div class="header-subtitle text-center">Tahun: <?= $year ?></div>

    <table>
        <thead>
            <tr>
                <th style="width: 40px; vertical-align: middle;">No</th>
                <th style="vertical-align: middle;">NIP</th>
                <th style="vertical-align: middle;">Nama Pegawai</th>
                <th style="vertical-align: middle;">Unit Kerja</th>
                <th class="text-center">Kedisiplinan</th>
                <th class="text-center">Kompetensi</th>
                <th class="text-center">Loyalitas</th>
                <th class="text-center">Nilai Akhir</th>
                <th class="text-center">Predikat</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($data)): ?>
                <tr><td colspan="9" class="text-center">Data tidak ditemukan atau belum ada sesi penilaian.</td></tr>
            <?php else: ?>
                <?php $no = 1; foreach ($data as $row): 
                    $score = round($row['final_score'], 2);
                    $predikat = 'Kurang';
                    $color = 'badge-red';
                    if ($score >= 90) { $predikat = 'Istimewa'; $color = 'badge-green'; }
                    elseif ($score >= 80) { $predikat = 'Sangat Baik'; $color = 'badge-green'; }
                    elseif ($score >= 70) { $predikat = 'Baik'; $color = 'badge-green'; }
                    elseif ($score >= 60) { $predikat = 'Cukup'; $color = 'badge-orange'; }
                ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td>'<?= $row['nip'] ?></td>
                        <td><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                        <td><?= htmlspecialchars($row['nama_unit'] ?: '-') ?></td>
                        <td class="text-center"><?= round($row['avg_kedisiplinan'], 2) ?></td>
                        <td class="text-center"><?= round($row['avg_kompetensi'], 2) ?></td>
                        <td class="text-center"><?= round($row['avg_loyalitas'], 2) ?></td>
                        <td class="text-center"><strong><?= $score ?></strong></td>
                        <td class="text-center"><span class="<?= $color ?>"><?= $predikat ?></span></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
