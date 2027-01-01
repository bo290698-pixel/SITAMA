<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Sesi — <?= htmlspecialchars((string) ($sesi['judul'] ?? 'Monitoring'), ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="icon" href="/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="<?= legacy_sdm_url('js/qrcode.min.js'); ?>?v=<?= @filemtime(public_path('assets/sdm/js/qrcode.min.js')) ?: '1'; ?>"></script>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(155deg, #0d3b38 0%, #14544f 55%, #0a2e2c 100%);
            color: #143836;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .qr-layout {
            width: 100%;
            max-width: 980px;
            display: grid;
            grid-template-columns: minmax(320px, 1.05fr) minmax(280px, 0.95fr);
            gap: 22px;
            align-items: stretch;
        }
        .qr-card {
            background: #ffffff;
            border-radius: 22px;
            padding: 26px 24px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.35);
            display: flex;
            flex-direction: column;
        }
        .qr-left {
            text-align: center;
            align-items: center;
            justify-content: center;
        }
        .qr-title {
            margin: 0;
            font-size: 1.3rem;
            font-weight: 700;
            color: #0d3b38;
        }
        .qr-meta {
            margin-top: 4px;
            font-size: 0.84rem;
            color: #64748b;
        }
        .qr-frame {
            display: inline-flex;
            padding: 22px;
            margin: 22px auto 4px;
            background: #ffffff;
            border: 2px solid #dbe6e4;
            border-radius: 16px;
            max-width: 100%;
        }
        .qr-frame img,
        .qr-frame canvas {
            image-rendering: pixelated;
            display: block;
            max-width: 100%;
            height: auto !important;
        }
        .qr-list-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding-bottom: 12px;
            border-bottom: 1.5px solid #eef3f2;
            margin-bottom: 12px;
        }
        .qr-list-head h2 {
            margin: 0;
            font-size: 1rem;
            font-weight: 700;
            color: #0d3b38;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .qr-list-body {
            flex: 1;
            overflow-y: auto;
            max-height: 430px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .qr-emp-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 12px;
            background: #f6faf9;
            border: 1px solid #e4eeec;
        }
        .qr-emp-name {
            font-size: 0.84rem;
            font-weight: 600;
            color: #143836;
        }
        .qr-emp-nip {
            font-size: 0.72rem;
            color: #64748b;
        }
        .qr-emp-time {
            font-size: 0.76rem;
            font-weight: 600;
            color: #008B5E;
            background: #e6f4f1;
            padding: 4px 10px;
            border-radius: 999px;
            white-space: nowrap;
        }
        .qr-empty {
            margin: auto;
            padding: 36px 12px;
            text-align: center;
            color: #889998;
            font-size: 0.84rem;
        }
        @media (max-width: 820px) {
            body { padding: 14px; }
            .qr-layout { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="qr-layout">
        <!-- KIRI: QR SESI -->
        <div class="qr-card qr-left">
            <h1 class="qr-title"><?= htmlspecialchars((string) ($sesi['judul'] ?? 'Monitoring Harian'), ENT_QUOTES, 'UTF-8'); ?></h1>
            <div class="qr-meta">
                <?= htmlspecialchars((string) ($sesi['tanggal'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?>
                &middot; <?= htmlspecialchars((string) ($sesi['waktu'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?>
                &middot; <?= htmlspecialchars((string) ($sesi['petugas_nama'] ?? 'Admin'), ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <div id="monSessionQrBox" class="qr-frame"></div>
        </div>

        <!-- KANAN: DAFTAR PEGAWAI YANG BERHASIL SCAN -->
        <div class="qr-card">
            <div class="qr-list-head">
                <h2><i class="fas fa-user-check" style="color:#008B5E;"></i> Pegawai Terscan</h2>
            </div>
            <div id="monQrScannedList" class="qr-list-body">
                <?php if (empty($scanned_list)): ?>
                    <div class="qr-empty">Belum ada pegawai yang scan.</div>
                <?php else: ?>
                    <?php foreach ($scanned_list as $row): ?>
                        <div class="qr-emp-item">
                            <div>
                                <div class="qr-emp-name"><?= htmlspecialchars((string) ($row['nama_lengkap'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></div>
                                <div class="qr-emp-nip">NIP: <?= htmlspecialchars((string) ($row['nip'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                            <span class="qr-emp-time"><?= htmlspecialchars((string) ($row['waktu_scan'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        const idSesi = <?= (int) ($sesi['id_sesi'] ?? 0); ?>;
        const sesiSig = <?= json_encode(hash_hmac('sha256', 'sitama_sesi:' . (int) ($sesi['id_sesi'] ?? 0), (string) config('app.key', ''))); ?>;
        const serverClockOffset = <?= time(); ?> - Math.floor(Date.now() / 1000);

        function escHtml(str) {
            return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        function renderQr() {
            const box = document.getElementById('monSessionQrBox');
            if (!box || typeof QRCode === 'undefined' || idSesi <= 0) return;

            const ts = Math.floor(Date.now() / 1000) + serverClockOffset;
            const payload = {
                type: 'sitama_sesi',
                id_sesi: idSesi,
                sig: sesiSig,
                ts: ts,
                exp: ts + 6,
                nonce: Math.random().toString(36).substring(2, 8)
            };
            box.innerHTML = '';
            new QRCode(box, {
                text: JSON.stringify(payload),
                width: 360,
                height: 360,
                colorDark: '#000000',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.L
            });
            const img = box.querySelector('img');
            if (img) img.style.imageRendering = 'pixelated';
        }

        async function refreshScannedList() {
            try {
                const res = await fetch('/sdm/index.php?url=dashboard/monitoring_qr_list/' + idSesi, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await res.json();
                const container = document.getElementById('monQrScannedList');
                if (!container || !data || !data.success || !Array.isArray(data.scanned)) return;

                if (data.scanned.length === 0) {
                    container.innerHTML = '<div class="qr-empty">Belum ada pegawai yang scan.</div>';
                    return;
                }
                container.innerHTML = data.scanned.map(r => `
                    <div class="qr-emp-item">
                        <div>
                            <div class="qr-emp-name">${escHtml(r.nama_lengkap || '-')}</div>
                            <div class="qr-emp-nip">NIP: ${escHtml(r.nip || '-')}</div>
                        </div>
                        <span class="qr-emp-time">${escHtml(r.waktu_scan || '-')}</span>
                    </div>
                `).join('');
            } catch (e) {}
        }

        renderQr();
        setInterval(renderQr, 3000);
        setInterval(refreshScannedList, 3000);
    </script>
</body>
</html>
