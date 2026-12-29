<?php
/**
 * View for Fingerspot Machine Users Export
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
    <div class="header-title">DATA PENGGUNA (USERINFO) MESIN FINGERSPOT</div>
    <div class="header-subtitle">Tanggal Ekspor: <?= date('d-m-Y H:i:s') ?></div>

    <table>
        <thead>
            <tr>
                <th style="vertical-align: middle; width: 50px;">No</th>
                <th style="vertical-align: middle;">PIN Mesin</th>
                <th style="vertical-align: middle;">Nama di Mesin</th>
                <th style="vertical-align: middle;">Nama Mesin</th>
                <th style="vertical-align: middle;">Cloud ID</th>
                <th style="vertical-align: middle;">Password / Card</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($data)): ?>
                <tr><td colspan="6" class="text-center">Tidak ada data pengguna ditemukan atau gagal terhubung ke mesin.</td></tr>
            <?php else: ?>
                <?php 
                $no = 1; 
                foreach ($data as $row): 
                ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td>'<?= htmlspecialchars($row['pin']) ?></td>
                        <td><?= htmlspecialchars($row['name'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($row['nama_mesin'] ?? '-') ?></td>
                        <td style="font-family: monospace;"><?= htmlspecialchars($row['cloud_id'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($row['password'] ?? $row['card'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
