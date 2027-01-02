
<!-- SECTION 1: DASHBOARD SAYA (USER) -->
<div id="section-user-dashboard" class="view-section">
    <style>
        /* Konsistensi Tipografi Dashboard: Maksimal 3 ukuran (1.25rem, 0.88rem, 0.75rem) & 2 style (700 Bold, 500 Regular) */
        #section-user-dashboard { font-style: normal; }
        #section-user-dashboard .sdm-hero-title,
        #section-user-dashboard .stat-info h3,
        #section-user-dashboard .sdm-status-time {
            font-size: 1.25rem !important;
            font-weight: 700 !important;
            line-height: 1.25 !important;
        }
        #section-user-dashboard .sdm-card-heading,
        #section-user-dashboard .sdm-hero-badge,
        #section-user-dashboard .sdm-absen-btn {
            font-size: 0.88rem !important;
            font-weight: 700 !important;
            line-height: 1.3 !important;
        }
        #section-user-dashboard .sdm-hero-subtitle,
        #section-user-dashboard .stat-info p,
        #section-user-dashboard .sdm-status-label,
        #section-user-dashboard .sdm-status-loc {
            font-size: 0.75rem !important;
            font-weight: 500 !important;
            text-transform: none !important;
            letter-spacing: 0 !important;
            line-height: 1.35 !important;
        }
        .sdm-status-grid {
            display: grid;
            grid-template-columns: 1fr 1px 1fr;
            align-items: start;
            gap: 12px;
            margin-top: 12px;
        }
        .sdm-status-grid > div:not(.sdm-status-divider) {
            min-width: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .sdm-status-divider {
            width: 1px;
            min-height: 44px;
            height: 100%;
            align-self: stretch;
            background: #dce5e2;
        }
        .sdm-status-label { color: #6b7b79; margin-bottom: 2px; }
        .sdm-status-time { color: #1b2e2b; }
        .sdm-status-loc { color: #5f7a76; margin-top: 3px; }
        .sdm-mobile-br { display: none; }
        @media (min-width: 769px) {
            #section-user-dashboard .sdm-hero-title { font-size: 1.5rem !important; }
            #section-user-dashboard .sdm-hero-subtitle { font-size: 0.88rem !important; }
        }
        @media (max-width: 768px) {
            .sdm-mobile-br { display: inline; }
        }
    </style>

    <?php
        $todayJamMasuk = (!empty($stats['today']['jam_masuk']) && $stats['today']['jam_masuk'] !== '-- : --' && $stats['today']['jam_masuk'] !== '00:00:00') ? $stats['today']['jam_masuk'] : '-';
        $todayJamPulang = (!empty($stats['today']['jam_pulang']) && $stats['today']['jam_pulang'] !== '-- : --' && $stats['today']['jam_pulang'] !== '00:00:00') ? $stats['today']['jam_pulang'] : '-';
        $todayLokMasuk = ($todayJamMasuk !== '-') ? format_lokasi_mesin($stats['today'], 'masuk') : '';
        $todayLokPulang = ($todayJamPulang !== '-') ? format_lokasi_mesin($stats['today'], 'pulang') : '';
    ?>

    <div class="sdm-hero-banner">
        <div class="sdm-hero-content">
            <h2 class="sdm-hero-title">Assalamualaikum, <br class="sdm-mobile-br"><?= htmlspecialchars((string) ($user_name ?? 'Pengguna'), ENT_QUOTES, 'UTF-8'); ?></h2>
            <p class="sdm-hero-subtitle">
                NIP: <?= htmlspecialchars((string) ($pegawai['nip'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?>
                <?php if (!empty($list_jabatan_aktif)): ?>
                    &middot; <?= htmlspecialchars((string) $list_jabatan_aktif[0]['nama_jabatan'], ENT_QUOTES, 'UTF-8'); ?> <?= htmlspecialchars((string) $list_jabatan_aktif[0]['nama_unit'], ENT_QUOTES, 'UTF-8'); ?>
                <?php endif; ?>
            </p>
        </div>
        <div class="sdm-hero-actions" style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <div class="sdm-hero-badge" style="margin-bottom: 0; padding: 7px 14px; gap: 7px;">
                <i class="fas fa-user"></i>
                <span>Pegawai</span>
            </div>
            <button type="button" class="sdm-hero-badge" onclick="openUserBarcodeModal()" title="QR Identitas &amp; Scan Absensi" style="margin-bottom: 0; padding: 7px 14px; gap: 7px; cursor: pointer; border: 1px solid rgba(255,255,255,0.28); background: rgba(255,255,255,0.16); color: #fff;">
                <i class="fas fa-qrcode"></i>
                <span>Barcode</span>
            </button>
        </div>
    </div>
    
    <!-- Status Hari Ini (Mobile Only) -->
    <div class="card show-mobile-only" style="margin: 0 0 20px 0; background: linear-gradient(145deg, #ffffff, #f1f8e9);">
        <h4 class="sdm-card-heading" style="margin: 0; color: #14544f;"><i class="fas fa-fingerprint"></i> Status Hari Ini</h4>
        <div style="text-align: center; padding: 6px 0;">
            <div class="sdm-status-grid">
                <div>
                    <div class="sdm-status-label">Masuk</div>
                    <div class="sdm-status-time"><?= $todayJamMasuk; ?></div>
                    <?php if ($todayLokMasuk !== ''): ?>
                        <div class="sdm-status-loc"><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($todayLokMasuk, ENT_QUOTES, 'UTF-8'); ?></div>
                    <?php endif; ?>
                </div>
                <div class="sdm-status-divider"></div>
                <div>
                    <div class="sdm-status-label">Pulang</div>
                    <div class="sdm-status-time"><?= $todayJamPulang; ?></div>
                    <?php if ($todayLokPulang !== ''): ?>
                        <div class="sdm-status-loc"><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($todayLokPulang, ENT_QUOTES, 'UTF-8'); ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <div style="margin-top: 14px;">
                <button type="button" onclick="openUserAbsenModal()" class="btn-save sdm-absen-btn" style="padding: 8px 18px; border-radius: 20px; background: linear-gradient(135deg, #14544f, #1b5e20); color: white; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 6px rgba(46,125,50,0.3);">
                    <i class="fas fa-location-dot"></i> Absen Sekarang
                </button>
            </div>
        </div>
    </div>

    <!-- Top Stats -->
    <div class="stat-grid">
        <div class="stat-card" onclick="switchPage('user-presensi')" style="cursor: pointer;">
            <div class="stat-info">
                <h3 id="count-kehadiran"><?= $stats['count_hadir'] ?? 0; ?> Hari</h3>
                <p>Kehadiran Bulan Ini</p>
            </div>
            <div class="stat-icon" style="background: linear-gradient(135deg, #66bb6a, #43a047);">
                <i class="fas fa-calendar-check"></i>
            </div>
        </div>
        <div class="stat-card" onclick="switchPage('user-izin')" style="cursor: pointer;">
            <div class="stat-info">
                <h3 id="count-izin"><?= $stats['count_izin'] ?? 0; ?> Hari</h3>
                <p>Izin Bulan Ini</p>
            </div>
            <div class="stat-icon" style="background: linear-gradient(135deg, #ffa726, #fb8c00);">
                <i class="fas fa-envelope-open-text"></i>
            </div>
        </div>
        <div class="stat-card" onclick="openStatDetail('Sisa Cuti Tahunan', 'Detail saldo cuti Anda')" style="cursor: pointer;">
            <div class="stat-info">
                <h3 id="count-cuti"><?= $stats['sisa_cuti'] ?? 0; ?>/<?= $stats['max_cuti'] ?? 12; ?> Hari</h3>
                <p>Sisa Cuti Tahunan</p>
            </div>
            <div class="stat-icon" style="background: linear-gradient(135deg, #ab47bc, #7b1fa2);">
                <i class="fas fa-umbrella-beach"></i>
            </div>
        </div>
    </div>

    <div class="dashboard-flex-row">
        <!-- Left Column: Chart -->
        <div class="flex-2" style="display: flex; flex-direction: column; gap: 20px;">
            <!-- Grafik Kehadiran Pribadi -->
            <div class="card" style="margin: 0; flex: 1;">
                <h4 class="sdm-card-heading" style="margin-top: 0; color: #555;"><i class="fas fa-chart-line" style="color: var(--primary);"></i> Tren Kehadiran (7 Hari Terakhir)</h4>
                <canvas id="userAttendanceChart" height="100"></canvas>
            </div>
        </div>

        <!-- Right Column: Today's Status & Quick Actions -->
        <div class="flex-1" style="display: flex; flex-direction: column; gap: 20px;">
            <!-- Status Hari Ini -->
            <div class="card hide-mobile-only" style="margin: 0; background: linear-gradient(145deg, #ffffff, #f1f8e9);">
                <h4 class="sdm-card-heading" style="margin: 0; color: #14544f;"><i class="fas fa-fingerprint"></i> Status Hari Ini</h4>
                <div style="text-align: center; padding: 6px 0;">
                    <div class="sdm-status-grid">
                        <div>
                            <div class="sdm-status-label">Masuk</div>
                            <div class="sdm-status-time"><?= $todayJamMasuk; ?></div>
                            <?php if ($todayLokMasuk !== ''): ?>
                                <div class="sdm-status-loc"><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($todayLokMasuk, ENT_QUOTES, 'UTF-8'); ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="sdm-status-divider"></div>
                        <div>
                            <div class="sdm-status-label">Pulang</div>
                            <div class="sdm-status-time"><?= $todayJamPulang; ?></div>
                            <?php if ($todayLokPulang !== ''): ?>
                                <div class="sdm-status-loc"><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($todayLokPulang, ENT_QUOTES, 'UTF-8'); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="margin-top: 14px;">
                        <button type="button" onclick="openUserAbsenModal()" class="btn-save sdm-absen-btn" style="padding: 8px 18px; border-radius: 20px; background: linear-gradient(135deg, #14544f, #1b5e20); color: white; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 6px rgba(46,125,50,0.3);">
                            <i class="fas fa-location-dot"></i> Absen Sekarang
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- SECTION 2 (USER): PENGAJUAN IZIN -->
<?php
    $todayStatus = $stats['today']['status_kehadiran'] ?? '';
    $hasMasukToday = (!empty($stats['today']['jam_masuk']) && $stats['today']['jam_masuk'] !== '-- : --' && $stats['today']['jam_masuk'] !== '00:00:00');
    $hasPulangToday = (!empty($stats['today']['jam_pulang']) && $stats['today']['jam_pulang'] !== '-- : --' && $stats['today']['jam_pulang'] !== '00:00:00');
    $isHadirToday = $hasMasukToday || in_array($todayStatus, ['Hadir', 'Terlambat', 'Pulang Cepat', 'Dinas Luar']);
    $isIzinCutiToday = in_array($todayStatus, ['Izin', 'Sakit', 'Cuti']);
    $isAbsenLengkap = $hasMasukToday && $hasPulangToday;

    // Pegawai diperbolehkan mengajukan lebih dari 1 pengajuan (validasi bentrok tanggal tetap aktif)
    $isIzinPending = false;
    $isIzinDisabled = false;
    $izinDisabledReason = '';

    // 2. Cuti Disabled Condition: Hanya nonaktif jika saldo cuti tahunan habis
    $isCutiPending = false;
    $sisaCutiCount = (int)($stats['sisa_cuti'] ?? 0);
    $isCutiDisabled = ($sisaCutiCount <= 0);
    $cutiDisabledReason = '';
    if ($sisaCutiCount <= 0) {
        $cutiDisabledReason = 'Saldo cuti tahunan Anda telah habis (0 hari tersisa).';
    }

    // 3. Hadir / Presensi Lokasi Disabled Condition (khusus hari ini)
    $isAbsenDisabled = $isIzinCutiToday || $isAbsenLengkap;
    $absenDisabledReason = '';
    if ($isIzinCutiToday) {
        $absenDisabledReason = "Hari ini Anda tercatat sedang {$todayStatus} resmi (Approved). Tombol presensi dinonaktifkan untuk menghindari ketimpangan data.";
    } elseif ($isAbsenLengkap) {
        $absenDisabledReason = 'Presensi hari ini sudah lengkap (Masuk & Pulang telah tercatat).';
    }
?>
<div id="section-user-izin" class="view-section" style="display: none;">
    <div class="kamus-filter-bar" style="margin-bottom: 20px;">
        <h2 class="page-title" style="margin-bottom: 0;">Pengajuan Izin & Cuti</h2>
        <button class="btn-save btn-add-responsive" id="btn-tambah-izin" onclick="openIzinModal()"
            <?= $isIzinDisabled ? 'disabled style="opacity: 0.6; cursor: not-allowed; background: #9e9e9e;"' : '' ?>
            title="<?= htmlspecialchars($izinDisabledReason ?: 'Buat pengajuan izin atau cuti baru'); ?>">
            <i class="fas fa-plus"></i> Buat Pengajuan
        </button>
    </div>
    
    <div class="card">
        <!-- Riwayat Pengajuan -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
            <h4 style="margin: 0; color: #555;"><i class="fas fa-list-check" style="color: var(--primary);"></i> Riwayat Pengajuan Izin & Cuti</h4>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <select id="user-filter-izin-jenis" class="form-control" style="width: 130px; font-size: 0.8rem;" onchange="loadUserIzinList()">
                    <option value="">Semua Jenis</option>
                    <option value="Izin">Izin</option>
                    <option value="Cuti">Cuti</option>
                </select>
                <select id="user-filter-izin-status" class="form-control" style="width: 130px; font-size: 0.8rem;" onchange="loadUserIzinList()">
                <option value="">Semua Status</option>
                <option value="Pending">Pending</option>
                <option value="Approved">Setuju</option>
                <option value="Rejected">Ditolak</option>
            </select>
            </div>
        </div>
        <div id="tbody-user-izin" style="display: flex; flex-direction: column; gap: 10px;">
            <!-- Data ditarik via AJAX -->
            <div style="text-align: center; color: #999; padding: 20px;">Memuat riwayat...</div>
        </div>
    </div>
</div>

<!-- SECTION 2B (USER): PENGAJUAN CUTI -->
<div id="section-user-cuti" class="view-section" style="display: none;">
    <div class="kamus-filter-bar" style="margin-bottom: 20px;">
        <div style="display: flex; flex-direction: column;">
            <h2 class="page-title" style="margin-bottom: 5px;">Pengajuan Cuti</h2>
            <span style="font-size: 0.85rem; color: #666;">Sisa Saldo Cuti Tahunan Anda: <strong id="user-header-sisa-cuti" style="color: var(--primary); font-size: 1rem;"><?= $stats['sisa_cuti'] ?? 0; ?></strong> / <?= $stats['max_cuti'] ?? 12; ?> Hari</span>
        </div>
        <button class="btn-save btn-add-responsive" id="btn-tambah-cuti" onclick="openCutiModal()" 
            style="background: <?= $isCutiDisabled ? '#9e9e9e' : '#ab47bc' ?>; <?= $isCutiDisabled ? 'opacity: 0.6; cursor: not-allowed;' : '' ?>"
            <?= $isCutiDisabled ? 'disabled' : '' ?>
            title="<?= htmlspecialchars($cutiDisabledReason ?: 'Ajukan cuti baru'); ?>">
            <i class="fas fa-plus"></i> Ajukan Cuti
        </button>
    </div>
    
    <!-- Alert jika masih ada pending cuti -->
    <div id="user-cuti-pending-banner" style="display: <?= $isCutiPending ? 'flex' : 'none' ?>; background: #fdf2e9; border-left: 4px solid #e67e22; padding: 12px 16px; border-radius: 8px; margin-bottom: 15px; align-items: center; gap: 12px; color: #795548; font-size: 0.85rem;">
        <i class="fas fa-clock" style="font-size: 1.2rem; color: #e67e22;"></i>
        <div>
            <strong>Pengajuan Cuti Sedang Diproses:</strong> Anda masih memiliki permohonan cuti yang berstatus <strong>Pending</strong> (menunggu keputusan). Pengajuan baru dapat diajukan setelah permohonan ini disetujui atau ditolak oleh admin.
        </div>
    </div>

    <!-- Alert jika saldo cuti habis -->
    <div id="user-cuti-habis-banner" style="display: <?= (!$isCutiPending && $sisaCutiCount <= 0) ? 'flex' : 'none' ?>; background: #ffebee; border-left: 4px solid #d32f2f; padding: 12px 16px; border-radius: 8px; margin-bottom: 15px; align-items: center; gap: 12px; color: #b71c1c; font-size: 0.85rem;">
        <i class="fas fa-ban" style="font-size: 1.2rem; color: #d32f2f;"></i>
        <div>
            <strong>Saldo Cuti Tahunan Habis:</strong> Kuota cuti tahunan Anda telah habis (0 hari tersisa). Anda tidak dapat mengajukan permohonan cuti baru tahun ini.
        </div>
    </div>
    
    <div class="card">
        <!-- Riwayat Cuti -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
            <h4 style="margin: 0; color: #555;"><i class="fas fa-umbrella-beach" style="color: #ab47bc;"></i> Riwayat Cuti Saya</h4>
            <select id="user-filter-cuti-status" class="form-control" style="width: 130px; font-size: 0.8rem;" onchange="loadUserCutiList()">
                <option value="">Semua Status</option>
                <option value="Pending">Pending</option>
                <option value="Approved">Setuju</option>
                <option value="Rejected">Ditolak</option>
            </select>
        </div>
        <div id="tbody-user-cuti" style="display: flex; flex-direction: column; gap: 10px;">
            <!-- Data ditarik via AJAX -->
            <div style="text-align: center; color: #999; padding: 20px;">Memuat riwayat...</div>
        </div>
    </div>
</div>


<!-- SECTION 3 (USER): RIWAYAT PRESENSI -->
<div id="section-user-presensi" class="view-section" style="display: none;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px;">
        <h2 class="page-title" style="margin-bottom: 0;">Riwayat Presensi Saya</h2>
    </div>

    <!-- Banner Info Presensi Dinonaktifkan jika Cuti/Izin atau Lengkap -->
    <?php if ($isIzinCutiToday): ?>
    <div style="background: #e4f1ef; border-left: 4px solid #14544f; padding: 12px 16px; border-radius: 8px; margin-bottom: 15px; align-items: center; gap: 12px; color: #0d47a1; font-size: 0.85rem; display: flex;">
        <i class="fas fa-info-circle" style="font-size: 1.2rem; color: #14544f;"></i>
        <div>
            <strong>Status Presensi Hari Ini:</strong> Anda tercatat sedang <strong><?= $todayStatus; ?></strong> resmi (Approved). Tombol presensi kehadiran mandiri dinonaktifkan untuk menjaga konsistensi dan mencegah ketimpangan data.
        </div>
    </div>
    <?php elseif ($isAbsenLengkap): ?>
    <div style="background: #e4f1ef; border-left: 4px solid #14544f; padding: 12px 16px; border-radius: 8px; margin-bottom: 15px; align-items: center; gap: 12px; color: #1b5e20; font-size: 0.85rem; display: flex;">
        <i class="fas fa-circle-check" style="font-size: 1.2rem; color: #14544f;"></i>
        <div>
            <strong>Presensi Hari Ini Lengkap:</strong> Anda telah melakukan presensi <strong>Masuk</strong> (<?= substr($stats['today']['jam_masuk'], 0, 5); ?> WIB) dan presensi <strong>Pulang</strong> (<?= substr($stats['today']['jam_pulang'], 0, 5); ?> WIB). Terima kasih!
        </div>
    </div>
    <?php endif; ?>

    <div class="card">
        <div class="kamus-filter-bar" style="margin-bottom: 20px;">
            <div class="kamus-filter-inputs">
                <select id="user-bulan-filter" onchange="filterUserHistory()">
                    <?php 
                        $months = [
                            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
                            '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
                            '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
                        ];
                        $curM = (int)date('m');
                        $curY = (int)date('Y');
                        
                        foreach ($months as $m => $name):
                            $isFuture = ($filter_year == $curY && (int)$m > $curM) || ($filter_year > $curY);
                    ?>
                        <option value="<?= $m ?>" <?= $m == $filter_month ? 'selected' : '' ?> <?= $isFuture ? 'disabled style="color:#ccc;"' : '' ?>><?= $name ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="user-tahun-filter" onchange="filterUserHistory()">
                    <?php 
                        $curY = date('Y');
                        for($y = $curY; $y >= 2024; $y--): 
                    ?>
                        <option value="<?= $y ?>" <?= $y == $filter_year ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
                <select id="user-status-filter" onchange="filterUserHistory()">
                    <option value="">Semua Status</option>
                    <option value="Hadir" <?= ($filter_status ?? '') == 'Hadir' ? 'selected' : '' ?>>Hadir</option>
                    <option value="Izin" <?= ($filter_status ?? '') == 'Izin' ? 'selected' : '' ?>>Izin</option>
                    <option value="Cuti" <?= ($filter_status ?? '') == 'Cuti' ? 'selected' : '' ?>>Cuti</option>
                    <option value="Belum Absen" <?= ($filter_status ?? '') == 'Belum Absen' ? 'selected' : '' ?>>Belum Absen</option>
                    <option value="Alpha" <?= ($filter_status ?? '') == 'Alpha' ? 'selected' : '' ?>>Alpha</option>
                </select>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                <?php
                    // Pre-process list_presensi into a map indexed by date
                    $presenceMap = [];
                    foreach ($list_presensi as $lp) {
                        $presenceMap[$lp['tgl_presensi']] = $lp;
                    }

                    // Pre-process list_izin_user into a map indexed by date (priority: Approved > Pending > Rejected)
                    $izinDateMap = [];
                    $izinItemsById = [];
                    $statusPriority = ['Approved' => 3, 'Pending' => 2, 'Rejected' => 1];
                    foreach (($list_izin_user ?? []) as $iz) {
                        $idIz = $iz['id_izin'] ?? null;
                        if ($idIz) {
                            $izinItemsById[$idIz] = $iz;
                        }
                        $curr = strtotime($iz['tgl_mulai'] ?? '');
                        $last = strtotime($iz['tgl_selesai'] ?? '');
                        if (!$curr || !$last) continue;
                        $st = $iz['status'] ?? 'Pending';
                        $prio = $statusPriority[$st] ?? 0;
                        while ($curr <= $last) {
                            $dStr = date('Y-m-d', $curr);
                            $existingPrio = isset($izinDateMap[$dStr]) ? ($statusPriority[$izinDateMap[$dStr]['status'] ?? ''] ?? 0) : -1;
                            if ($prio >= $existingPrio) {
                                $izinDateMap[$dStr] = $iz;
                            }
                            $curr = strtotime('+1 day', $curr);
                        }
                    }

                    // Determine range of days to display
                    $targetMonth = (int)$filter_month;
                    $targetYear = (int)$filter_year;
                    $curMonth = (int)date('m');
                    $curYear = (int)date('Y');
                    $today = date('Y-m-d');
                    $daysInMonth = (int)date('t', strtotime(sprintf('%04d-%02d-01', $targetYear, $targetMonth)));
                    $firstWeekday = (int)date('N', strtotime(sprintf('%04d-%02d-01', $targetYear, $targetMonth))); // 1 (Mon) .. 7 (Sun)

                    if ($targetYear > $curYear || ($targetYear == $curYear && $targetMonth > $curMonth)) {
                        $maxDay = 0; // Future month
                    } elseif ($targetYear == $curYear && $targetMonth == $curMonth) {
                        $maxDay = (int)date('d'); // Current month
                    } else {
                        $maxDay = $daysInMonth; // Past month
                    }

                    $h = 0; $i = 0; $iIzin = 0; $iCuti = 0; $a = 0;
                    $calendarDays = [];

                    // Get Holiday List from Pegawai/Admin Setting
                    $adminHolidays = !empty($pegawai['hari_libur']) ? explode(',', $pegawai['hari_libur']) : ['Minggu'];
                    $indoDays = [
                        'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
                        'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
                    ];
                    $indoMonths = [
                        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
                        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                    ];
                    $filterS = $filter_status ?? '';
                ?>
            </div>
        </div>
        <?php
                    for ($d = 1; $d <= $daysInMonth; $d++) {
                        $dateStr = sprintf('%04d-%02d-%02d', $targetYear, $targetMonth, $d);
                        $dayNameEn = date('l', strtotime($dateStr));
                        $dayNameId = $indoDays[$dayNameEn];
                        $isHoliday = in_array($dayNameId, $adminHolidays);
                        $isToday = ($dateStr === $today);
                        $isPastOrToday = ($d <= $maxDay);

                        $dayData = isset($presenceMap[$dateStr]) ? $presenceMap[$dateStr] : [
                            'tgl_presensi' => $dateStr,
                            'jam_masuk' => null,
                            'jam_pulang' => null,
                            'mesin_masuk' => null,
                            'mesin_pulang' => null,
                            'lokasi_masuk' => null,
                            'lokasi_pulang' => null,
                            'lat_long_masuk' => null,
                            'lat_long_pulang' => null,
                            'status_kehadiran' => $isHoliday ? 'Libur' : ($isToday ? 'Belum Absen' : ($isPastOrToday ? 'Alpha' : 'Mendatang')),
                            'is_koreksi' => 0
                        ];

                        $rs = strtolower($dayData['status_kehadiran'] ?? '');
                        $hasMasuk = !empty($dayData['jam_masuk']) && $dayData['jam_masuk'] !== '-- : --' && $dayData['jam_masuk'] !== '-- : -- : --';
                        $hasPulang = !empty($dayData['jam_pulang']) && $dayData['jam_pulang'] !== '-- : --' && $dayData['jam_pulang'] !== '-- : -- : --';
                        $hasLog = $hasMasuk || $hasPulang;

                        $izInfo = $izinDateMap[$dateStr] ?? null;
                        $izJenis = strtolower($izInfo['jenis_izin'] ?? '');
                        $izStatus = $izInfo['status'] ?? '';

                        // Determine effective status & category
                        $currentStatus = 'Mendatang';
                        $sourceType = ''; // 'GPS' | 'Mesin' | 'Manual'

                        if (strpos($rs, 'dinas') !== false) {
                            if ($isPastOrToday) $h++;
                            $currentStatus = 'Hadir';
                            $sourceType = 'Dinas Luar';
                        } elseif ($hasLog || strpos($rs, 'hadir') !== false || strpos($rs, 'tepat') !== false || strpos($rs, 'terlambat') !== false) {
                            if ($isPastOrToday) $h++;
                            $currentStatus = 'Hadir';
                            $isGps = !empty($dayData['lokasi_masuk']) || !empty($dayData['lokasi_pulang']) ||
                                     !empty($dayData['lat_long_masuk']) || !empty($dayData['lat_long_pulang']) ||
                                     !empty($dayData['foto_masuk']) || !empty($dayData['foto_pulang']);
                            $isMesin = !empty($dayData['mesin_masuk']) || !empty($dayData['mesin_pulang']);
                            $sourceType = $isGps ? 'GPS' : ($isMesin ? 'Mesin' : 'Manual');
                        } elseif (strpos($rs, 'cuti') !== false || ($izInfo && strpos($izJenis, 'cuti') !== false && $izStatus !== 'Rejected')) {
                            if ($isPastOrToday && (!$izInfo || $izStatus === 'Approved')) { $i++; $iCuti++; }
                            $currentStatus = 'Cuti';
                        } elseif (strpos($rs, 'izin') !== false || strpos($rs, 'sakit') !== false || ($izInfo && $izStatus !== 'Rejected')) {
                            if ($isPastOrToday && (!$izInfo || $izStatus === 'Approved')) { $i++; $iIzin++; }
                            $currentStatus = 'Izin';
                        } elseif ($rs === 'libur' || $isHoliday) {
                            $currentStatus = 'Libur';
                        } elseif ($isToday && !$hasLog && $rs !== 'alpha') {
                            $currentStatus = 'Belum Absen';
                        } elseif ($isPastOrToday) {
                            $a++;
                            $currentStatus = 'Alpha';
                        }

                        $matchesFilter = ($filterS === '' || $currentStatus === $filterS);

                        $calendarDays[$dateStr] = [
                            'date' => $dateStr,
                            'day' => $d,
                            'day_label' => $dayNameId . ', ' . $d . ' ' . ($indoMonths[$targetMonth] ?? '') . ' ' . $targetYear,
                            'status' => $currentStatus,
                            'source_type' => $sourceType,
                            'is_today' => $isToday,
                            'is_future' => ($dateStr > $today),
                            'is_holiday' => ($currentStatus === 'Libur'),
                            'matches_filter' => $matchesFilter,
                            'jam_masuk' => $hasMasuk ? $dayData['jam_masuk'] : '-',
                            'jam_pulang' => $hasPulang ? $dayData['jam_pulang'] : '-',
                            'lokasi_masuk' => $hasMasuk ? format_lokasi_mesin($dayData, 'masuk') : '-',
                            'lokasi_pulang' => $hasPulang ? format_lokasi_mesin($dayData, 'pulang') : '-',
                            'lat_long_masuk' => $dayData['lat_long_masuk'] ?? '',
                            'lat_long_pulang' => $dayData['lat_long_pulang'] ?? '',
                            'foto_masuk' => $dayData['foto_masuk'] ?? '',
                            'foto_masuk_belakang' => $dayData['foto_masuk_belakang'] ?? '',
                            'foto_pulang' => $dayData['foto_pulang'] ?? '',
                            'foto_pulang_belakang' => $dayData['foto_pulang_belakang'] ?? '',
                            'id_izin' => $izInfo['id_izin'] ?? null,
                            'izin_status' => $izStatus,
                            'izin_jenis' => $izInfo['jenis_izin'] ?? '',
                        ];
                    }
                ?>
        <style>
            .sdm-cal-wrapper { width: 100%; }
            .sdm-cal-grid {
                display: grid;
                grid-template-columns: repeat(7, minmax(0, 1fr));
                gap: 6px;
            }
            .sdm-cal-weekday {
                text-align: center;
                font-size: 0.72rem;
                font-weight: 700;
                color: #5f7a76;
                padding: 8px 4px;
                background: #f4f8f7;
                border-radius: 8px;
                text-transform: uppercase;
                letter-spacing: 0.03em;
            }
            .sdm-cal-weekday.is-sun { color: #c62828; background: #fff5f5; }
            .sdm-cal-cell {
                min-height: 78px;
                border: 1px solid #e4ecea;
                border-radius: 10px;
                padding: 7px 6px;
                background: #fff;
                cursor: pointer;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
                position: relative;
                text-align: left;
                user-select: none;
            }
            .sdm-cal-cell:hover {
                transform: translateY(-2px);
                box-shadow: 0 6px 14px rgba(13, 59, 56, 0.09);
                border-color: #14544f;
            }
            .sdm-cal-cell.is-empty {
                background: transparent;
                border-color: transparent;
                cursor: default;
                pointer-events: none;
            }
            .sdm-cal-cell.is-today {
                border: 2px solid #0d3b38;
                box-shadow: 0 0 0 3px rgba(20, 84, 79, 0.12);
            }
            .sdm-cal-cell.is-dimmed { opacity: 0.28; }
            .sdm-cal-cell.st-hadir { background: #f2fbf6; border-color: #cdebd8; }
            .sdm-cal-cell.st-izin { background: #eef6ff; border-color: #c8e0fa; }
            .sdm-cal-cell.st-cuti { background: #faf1fc; border-color: #e6c6ef; }
            .sdm-cal-cell.st-alpha { background: #fff5f5; border-color: #f6cdcd; }
            .sdm-cal-cell.st-libur { background: #f7f8f9; border-color: #e5e8eb; }
            .sdm-cal-cell.st-belum { background: #fffaf0; border-color: #ffe0b2; }
            .sdm-cal-date-row {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 4px;
            }
            .sdm-cal-num {
                font-size: 0.85rem;
                font-weight: 700;
                color: #1f2d2b;
                line-height: 1;
            }
            .sdm-cal-cell.st-libur .sdm-cal-num { color: #8c9695; }
            .sdm-cal-cell.st-alpha .sdm-cal-num { color: #c62828; }
            .sdm-cal-today-dot {
                font-size: 0.58rem;
                font-weight: 700;
                background: #0d3b38;
                color: #fff;
                padding: 1px 5px;
                border-radius: 999px;
            }
            .sdm-cal-badge {
                display: inline-flex;
                align-items: center;
                gap: 4px;
                font-size: 0.65rem;
                font-weight: 700;
                padding: 3px 6px;
                border-radius: 6px;
                line-height: 1.15;
                max-width: 100%;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
            .sdm-cal-badge.b-gps,
            .sdm-cal-badge.b-mesin { background: #dcf5e6; color: #146c43; }
            .sdm-cal-badge.b-dl { background: #dbeafe; color: #1d4ed8; }
            .sdm-cal-badge.b-izin { background: #dbeafe; color: #0369a1; }
            .sdm-cal-badge.b-izin-pending { background: #fef3c7; color: #b45309; }
            .sdm-cal-badge.b-cuti { background: #f3e8ff; color: #7e22ce; }
            .sdm-cal-badge.b-alpha { background: #fee2e2; color: #b91c1c; }
            .sdm-cal-badge.b-libur { background: #eceff1; color: #607d8b; }
            .sdm-cal-badge.b-belum { background: #ffedd5; color: #c2410c; }
            .sdm-cal-time {
                font-size: 0.62rem;
                color: #546e6a;
                margin-top: 2px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .sdm-cal-legend {
                display: flex;
                flex-wrap: wrap;
                gap: 10px;
                margin-top: 14px;
                padding-top: 12px;
                border-top: 1px dashed #e1e8e6;
                font-size: 0.72rem;
                color: #555;
            }
            .sdm-cal-legend-item { display: inline-flex; align-items: center; gap: 5px; }
            .sdm-cal-dot { width: 10px; height: 10px; border-radius: 3px; display: inline-block; }

            @media (max-width: 768px) {
                .sdm-cal-grid { gap: 4px; }
                .sdm-cal-weekday { font-size: 0.65rem; padding: 6px 2px; }
                .sdm-cal-cell { min-height: 58px; padding: 5px 4px; border-radius: 8px; }
                .sdm-cal-num { font-size: 0.78rem; }
                .sdm-cal-today-dot { display: none; }
                .sdm-cal-badge { font-size: 0.56rem; padding: 2px 4px; gap: 2px; }
                .sdm-cal-badge .cal-lbl-long { display: none; }
                .sdm-cal-time { display: none; }
            }
            @media (min-width: 769px) {
                .sdm-cal-badge .cal-lbl-short { display: none; }
            }
        </style>

        <div class="sdm-cal-wrapper">
            <div class="sdm-cal-grid">
                <div class="sdm-cal-weekday">Sen</div>
                <div class="sdm-cal-weekday">Sel</div>
                <div class="sdm-cal-weekday">Rab</div>
                <div class="sdm-cal-weekday">Kam</div>
                <div class="sdm-cal-weekday">Jum</div>
                <div class="sdm-cal-weekday">Sab</div>
                <div class="sdm-cal-weekday is-sun">Min</div>

                <?php for ($e = 1; $e < $firstWeekday; $e++): ?>
                    <div class="sdm-cal-cell is-empty"></div>
                <?php endfor; ?>

                <?php foreach ($calendarDays as $dateStr => $cDay):
                    $st = $cDay['status'];
                    $cellClass = '';
                    $badgeClass = '';
                    $badgeIcon = '';
                    $labelLong = '';
                    $labelShort = '';

                    if ($st === 'Hadir') {
                        $cellClass = 'st-hadir';
                        $badgeClass = 'b-gps';
                        $badgeIcon = 'fa-check-circle';
                        $labelLong = 'Hadir';
                        $labelShort = 'Hadir';
                    } elseif ($st === 'Izin') {
                        $cellClass = 'st-izin';
                        $isPend = ($cDay['izin_status'] === 'Pending');
                        $badgeClass = $isPend ? 'b-izin-pending' : 'b-izin';
                        $badgeIcon = $isPend ? 'fa-clock' : 'fa-file-signature';
                        $labelLong = $isPend ? 'Izin (Pending)' : 'Izin';
                        $labelShort = $isPend ? 'Izin*' : 'Izin';
                    } elseif ($st === 'Cuti') {
                        $cellClass = 'st-cuti';
                        $isPend = ($cDay['izin_status'] === 'Pending');
                        $badgeClass = 'b-cuti';
                        $badgeIcon = $isPend ? 'fa-clock' : 'fa-umbrella-beach';
                        $labelLong = $isPend ? 'Cuti (Pending)' : 'Cuti';
                        $labelShort = $isPend ? 'Cuti*' : 'Cuti';
                    } elseif ($st === 'Alpha') {
                        $cellClass = 'st-alpha';
                        $badgeClass = 'b-alpha';
                        $badgeIcon = 'fa-times-circle';
                        $labelLong = 'Alpha';
                        $labelShort = 'Alpha';
                    } elseif ($st === 'Libur') {
                        $cellClass = 'st-libur';
                        $badgeClass = 'b-libur';
                        $badgeIcon = 'fa-mug-hot';
                        $labelLong = 'Libur';
                        $labelShort = 'Libur';
                    } elseif ($st === 'Belum Absen') {
                        $cellClass = 'st-belum';
                        $badgeClass = 'b-belum';
                        $badgeIcon = 'fa-hourglass-half';
                        $labelLong = 'Belum Absen';
                        $labelShort = 'Absen';
                    }
                ?>
                    <button type="button"
                        class="sdm-cal-cell <?= $cellClass; ?> <?= $cDay['is_today'] ? 'is-today' : ''; ?> <?= !$cDay['matches_filter'] ? 'is-dimmed' : ''; ?>"
                        onclick="openCalendarDay('<?= $dateStr; ?>')"
                        title="<?= htmlspecialchars($cDay['day_label'] . ' - ' . $st); ?>">
                        <div class="sdm-cal-date-row">
                            <span class="sdm-cal-num"><?= $cDay['day']; ?></span>
                            <?php if ($cDay['is_today']): ?>
                                <span class="sdm-cal-today-dot">Hari Ini</span>
                            <?php endif; ?>
                        </div>
                        <?php if ($badgeClass): ?>
                            <div>
                                <span class="sdm-cal-badge <?= $badgeClass; ?>">
                                    <i class="fas <?= $badgeIcon; ?>"></i>
                                    <span class="cal-lbl-long"><?= $labelLong; ?></span>
                                    <span class="cal-lbl-short"><?= $labelShort; ?></span>
                                </span>
                                <?php if ($st === 'Hadir' && $cDay['jam_masuk'] !== '-'): ?>
                                    <div class="sdm-cal-time">
                                        <?= substr($cDay['jam_masuk'], 0, 5); ?><?= ($cDay['jam_pulang'] !== '-') ? ' - ' . substr($cDay['jam_pulang'], 0, 5) : ''; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div style="font-size: 0.6rem; color: #9eb0ad;">+ Aksi</div>
                        <?php endif; ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-top: 14px; padding-top: 12px; border-top: 1px dashed #e1e8e6;">
                <div style="display: flex; gap: 7px; flex-wrap: wrap; align-items: center;">
                    <span style="display: inline-flex; align-items: center; gap: 6px; background: #dcf5e6; color: #146c43; padding: 5px 10px; border-radius: 6px; font-size: 0.7rem; font-weight: 600;">
                        <span class="sdm-cal-dot" style="background: #146c43;"></span> Hadir: <strong><?= $h; ?></strong>
                    </span>
                    <span style="display: inline-flex; align-items: center; gap: 6px; background: #dbeafe; color: #0369a1; padding: 5px 10px; border-radius: 6px; font-size: 0.7rem; font-weight: 600;">
                        <span class="sdm-cal-dot" style="background: #0369a1;"></span> Izin: <strong><?= $iIzin; ?></strong>
                    </span>
                    <span style="display: inline-flex; align-items: center; gap: 6px; background: #f3e8ff; color: #7e22ce; padding: 5px 10px; border-radius: 6px; font-size: 0.7rem; font-weight: 600;">
                        <span class="sdm-cal-dot" style="background: #7e22ce;"></span> Cuti: <strong><?= $iCuti; ?></strong>
                    </span>
                    <span style="display: inline-flex; align-items: center; gap: 6px; background: #fee2e2; color: #b91c1c; padding: 5px 10px; border-radius: 6px; font-size: 0.7rem; font-weight: 600;">
                        <span class="sdm-cal-dot" style="background: #b91c1c;"></span> Alpha: <strong><?= $a; ?></strong>
                    </span>
                    <span style="display: inline-flex; align-items: center; gap: 6px; background: #eceff1; color: #607d8b; padding: 5px 10px; border-radius: 6px; font-size: 0.7rem; font-weight: 600;">
                        <span class="sdm-cal-dot" style="background: #607d8b;"></span> Libur
                    </span>
                </div>
                <p style="font-size: 0.68rem; color: #777; font-style: italic; margin: 0;">
                    * Ketuk tanggal untuk detail atau aksi. Jika ada ketidaksesuaian data,
                    <a href="https://wa.me/6285773060881" target="_blank" style="color: #25d366; font-weight: 700; text-decoration: none;">
                        <i class="fab fa-whatsapp"></i> Hubungi Admin
                    </a>
                </p>
            </div>
        </div>

        <script>
            window.userCalendarDays = <?= json_encode($calendarDays, JSON_UNESCAPED_UNICODE); ?>;
            window.izinDataMap = window.izinDataMap || {};
            <?php if (!empty($izinItemsById)): ?>
            Object.assign(window.izinDataMap, <?= json_encode($izinItemsById, JSON_UNESCAPED_UNICODE); ?>);
            <?php endif; ?>
        </script>
    </div>
</div>



<!-- SECTION 4 (USER): PROFIL SAYA (HIGH FIDELITY) -->
<div id="section-user-profil" class="view-section" style="display: none;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2 class="page-title" style="margin: 0;">Profil Saya</h2>
        <div style="display: flex; gap: 10px;">
            <button class="btn-save" id="btn-user-main-save" onclick="saveUserProfileChanges()">
                <i class="fas fa-save"></i> Simpan Semua Perubahan
            </button>
        </div>
    </div>

    <div class="card" style="padding: 0; overflow: hidden; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.05);">
        <!-- Tab Navigation (Mirrored from Admin) -->
        <div style="background: #f8f9fa; border-bottom: 1px solid #eee; padding: 10px 10px 0 10px;">
            <div class="tabs-nav" style="margin-bottom: 0;">
                <button class="tab-btn active" onclick="activateInternalTab('user-tab-diri', this)">Data Diri</button>
                <button class="tab-btn" onclick="activateInternalTab('user-tab-keluarga', this)">Data Keluarga</button>
                <button class="tab-btn" onclick="activateInternalTab('user-tab-pendidikan', this)">Pendidikan</button>
                <button class="tab-btn" onclick="activateInternalTab('user-tab-jabatan', this)">Riwayat Jabatan</button>
            </div>
        </div>

        <div style="padding: 30px;">
            <!-- Tab 1: Data Diri -->
            <div id="user-tab-diri" class="internal-tab-content">
                <form id="form-user-profil-utama">
                    <input type="hidden" id="pegawai-nip-hidden" value="<?= $pegawai['nip'] ?? ''; ?>">
                    <!-- Identitas Dasar -->
                    <h5 class="section-divider-small"><i class="fas fa-id-card"></i> Identitas Utama</h5>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>NIP</label>
                            <input type="text" class="form-control" value="<?= $pegawai['nip'] ?? ''; ?>" readonly style="background: #f8f9fa; font-weight: 600;">
                        </div>
                        <div class="form-group">
                            <label>NIK</label>
                            <div class="sensitive-input-wrap">
                                <input type="password" inputmode="numeric" maxlength="16" class="form-control" name="nik" value="<?= $pegawai['nik'] ?? ''; ?>" placeholder="16 Digit NIK" autocomplete="off" oninput="this.value = this.value.replace(/\D/g, '').slice(0, 16);">
                                <button type="button" class="btn-toggle-sensitive" onclick="toggleSensitiveField(this)" title="Lihat / Sembunyikan"><i class="fas fa-eye"></i></button>
                            </div>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 0.8fr 2fr 0.8fr; gap: 15px; margin-top: 15px;">
                        <div class="form-group">
                            <label>Gelar Depan</label>
                            <input type="text" class="form-control" name="gelar_depan" value="<?= $pegawai['gelar_depan'] ?? ''; ?>" placeholder="Dr.">
                        </div>
                        <div class="form-group">
                            <label>Nama Lengkap (Tanpa Gelar)</label>
                            <input type="text" class="form-control" name="nama_lengkap" value="<?= $pegawai['nama_lengkap'] ?? ($user_name ?? ''); ?>" placeholder="Nama Lengkap">
                        </div>
                        <div class="form-group">
                            <label>Gelar Belakang</label>
                            <input type="text" class="form-control" name="gelar_belakang" value="<?= $pegawai['gelar_belakang'] ?? ''; ?>" placeholder="S.Kom, M.T">
                        </div>
                    </div>

                    <div class="form-group" style="margin-top: 5px;">
                        <label>Link / Scan KTP (E-KTP)</label>
                        <div style="display: flex; gap: 5px;">
                            <input type="text" class="form-control" name="link_ktp" id="user-link-ktp" value="<?= e($pegawai['link_ktp'] ?? ''); ?>" placeholder="Link Google Drive / Cloud Storage Scan KTP">
                            <button type="button" class="btn-save" style="padding: 0 15px; background: var(--primary-dark); white-space: nowrap;" title="Buka Link KTP" onclick="const url = document.getElementById('user-link-ktp').value; if(url) { if(url.startsWith('http')) window.open(url, '_blank'); else showAlert('Format link tidak valid!', 'warning'); } else showAlert('Link KTP belum diisi!', 'warning');">
                                <i class="fas fa-external-link-alt"></i> Lihat KTP
                            </button>
                        </div>
                    </div>

                    <div class="form-group" style="margin-top: 15px;">
                        <label>Kategori Pegawai</label>
                        <select class="form-control" disabled style="background-color: #f8f9fa; cursor: not-allowed;">
                            <option value="Tendik" <?= ($pegawai['kategori_pegawai'] ?? '') == 'Tendik' ? 'selected' : ''; ?>>Tendik (Tenaga Kependidikan)</option>
                            <option value="Dosen" <?= ($pegawai['kategori_pegawai'] ?? '') == 'Dosen' ? 'selected' : ''; ?>>Dosen</option>
                        </select>
                        <small style="color: #888; font-size: 0.7rem;">*Hanya dapat diubah oleh Admin SDM</small>
                    </div>

                    <!-- Data Sosial & Fisik -->
                    <h5 class="section-divider-small"><i class="fas fa-user-tag"></i> Data Sosial & Fisik</h5>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Tempat Lahir</label>
                            <input type="text" class="form-control" name="tempat_lahir" value="<?= e($pegawai['tempat_lahir'] ?? ''); ?>" placeholder="Kota Kelahiran">
                        </div>
                        <div class="form-group">
                            <label>Tanggal Lahir</label>
                            <input type="date" class="form-control" name="tgl_lahir" value="<?= $pegawai['tgl_lahir'] ?? ''; ?>">
                        </div>
                        <div class="form-group">
                            <label>Jenis Kelamin</label>
                            <select class="form-control" name="gender">
                                <option value="L" <?= ($pegawai['gender'] ?? '') == 'L' ? 'selected' : ''; ?>>Laki-laki</option>
                                <option value="P" <?= ($pegawai['gender'] ?? '') == 'P' ? 'selected' : ''; ?>>Perempuan</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Status Pernikahan</label>
                            <select class="form-control" name="status_nikah">
                                <option value="Belum Kawin" <?= ($pegawai['status_nikah'] ?? '') == 'Belum Kawin' ? 'selected' : ''; ?>>Belum Kawin</option>
                                <option value="Kawin" <?= ($pegawai['status_nikah'] ?? '') == 'Kawin' ? 'selected' : ''; ?>>Kawin</option>
                                <option value="Cerai Hidup" <?= ($pegawai['status_nikah'] ?? '') == 'Cerai Hidup' ? 'selected' : ''; ?>>Cerai Hidup</option>
                                <option value="Cerai Mati" <?= ($pegawai['status_nikah'] ?? '') == 'Cerai Mati' ? 'selected' : ''; ?>>Cerai Mati</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Golongan Darah</label>
                            <select class="form-control" name="gol_darah">
                                <option value="-" <?= ($pegawai['gol_darah'] ?? '') == '-' ? 'selected' : ''; ?>>-</option>
                                <option value="A" <?= ($pegawai['gol_darah'] ?? '') == 'A' ? 'selected' : ''; ?>>A</option>
                                <option value="B" <?= ($pegawai['gol_darah'] ?? '') == 'B' ? 'selected' : ''; ?>>B</option>
                                <option value="AB" <?= ($pegawai['gol_darah'] ?? '') == 'AB' ? 'selected' : ''; ?>>AB</option>
                                <option value="O" <?= ($pegawai['gol_darah'] ?? '') == 'O' ? 'selected' : ''; ?>>O</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Nomor WhatsApp</label>
                            <div style="display: flex; gap: 5px;">
                                <span style="background: #eee; display: flex; align-items: center; padding: 0 10px; border-radius: 6px; font-size: 0.7rem;">+62</span>
                                <input type="number" class="form-control" name="wa" value="<?= $pegawai['wa'] ?? ''; ?>" placeholder="812xxxx" oninput="if(this.value.length > 13) this.value = this.value.slice(0, 13);">
                            </div>
                        </div>
                    </div>

                    <!-- Alamat -->
                    <h5 class="section-divider-small"><i class="fas fa-map-location-dot"></i> Alamat & Domisili</h5>
                    <div class="form-grid">
                        <div class="form-group" style="grid-column: span 2;">
                            <label>Alamat sesuai KTP</label>
                            <textarea class="form-control" name="alamat_ktp" rows="2" placeholder="Jalan, RT/RW, Kelurahan, Kecamatan..."><?= e($pegawai['alamat_ktp'] ?? ''); ?></textarea>
                        </div>
                        <div class="form-group" style="grid-column: span 2;">
                            <label>Alamat Domisili (Sekarang)</label>
                            <textarea class="form-control" name="alamat_domisili" rows="2" placeholder="Isi jika berbeda dengan KTP"><?= e($pegawai['alamat_domisili'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <!-- Data Keuangan & Jaminan -->
                    <h5 class="section-divider-small" style="color: var(--primary-dark);"><i class="fas fa-wallet" style="color: var(--primary);"></i> Data Keuangan &amp; Jaminan</h5>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>NPWP</label>
                            <div class="sensitive-input-wrap">
                                <input type="password" inputmode="numeric" maxlength="16" class="form-control" name="npwp" value="<?= $pegawai['npwp'] ?? ''; ?>" placeholder="16 Digit NPWP" autocomplete="off" oninput="this.value = this.value.replace(/\D/g, '').slice(0, 16);">
                                <button type="button" class="btn-toggle-sensitive" onclick="toggleSensitiveField(this)" title="Lihat / Sembunyikan"><i class="fas fa-eye"></i></button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Nomor Rekening</label>
                            <div style="display: flex; gap: 5px;">
                                <select class="form-control" name="bank_name" style="width: 100px;">
                                    <option value="BSI" <?= (isset($pegawai['bank_name']) && $pegawai['bank_name'] == 'BSI') ? 'selected' : ''; ?>>BSI</option>
                                    <option value="Mandiri" <?= (isset($pegawai['bank_name']) && $pegawai['bank_name'] == 'Mandiri') ? 'selected' : ''; ?>>Mandiri</option>
                                    <option value="BCA" <?= (isset($pegawai['bank_name']) && $pegawai['bank_name'] == 'BCA') ? 'selected' : ''; ?>>BCA</option>
                                    <option value="BRI" <?= (isset($pegawai['bank_name']) && $pegawai['bank_name'] == 'BRI') ? 'selected' : ''; ?>>BRI</option>
                                </select>
                                <div class="sensitive-input-wrap">
                                    <input type="password" inputmode="numeric" maxlength="15" class="form-control" name="no_rekening" value="<?= $pegawai['no_rekening'] ?? ''; ?>" placeholder="Max 15 Digit" autocomplete="off" oninput="this.value = this.value.replace(/\D/g, '').slice(0, 15);">
                                    <button type="button" class="btn-toggle-sensitive" onclick="toggleSensitiveField(this)" title="Lihat / Sembunyikan"><i class="fas fa-eye"></i></button>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>BPJS Ketenagakerjaan</label>
                            <div class="sensitive-input-wrap">
                                <input type="password" inputmode="numeric" maxlength="13" class="form-control" name="bpjs_tk" value="<?= $pegawai['bpjs_tk'] ?? ''; ?>" placeholder="13 Digit BPJS TK" autocomplete="off" oninput="this.value = this.value.replace(/\D/g, '').slice(0, 13);">
                                <button type="button" class="btn-toggle-sensitive" onclick="toggleSensitiveField(this)" title="Lihat / Sembunyikan"><i class="fas fa-eye"></i></button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>BPJS Kesehatan</label>
                            <div class="sensitive-input-wrap">
                                <input type="password" inputmode="numeric" maxlength="13" class="form-control" name="bpjs_kes" value="<?= $pegawai['bpjs_kes'] ?? ''; ?>" placeholder="13 Digit BPJS Kes" autocomplete="off" oninput="this.value = this.value.replace(/\D/g, '').slice(0, 13);">
                                <button type="button" class="btn-toggle-sensitive" onclick="toggleSensitiveField(this)" title="Lihat / Sembunyikan"><i class="fas fa-eye"></i></button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Tab 2: Pendidikan (Mirroring Admin tab-data-pendidikan) -->
            <div id="user-tab-pendidikan" class="internal-tab-content" style="display: none;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <h5 style="margin: 0; color: var(--primary-dark); font-size: 0.9rem; font-weight: 600; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-graduation-cap"></i> Riwayat Pendidikan Formal
                    </h5>
                    <button class="btn-save" style="font-size: 0.7rem; padding: 6px 15px; background: var(--primary-dark);" onclick="openEduActionModal('add')">
                        <i class="fas fa-plus-circle"></i> Tambah Data Pendidikan
                    </button>
                </div>
                
                <div class="table-container">
                    <table class="custom-table table-to-cards" style="border: 1px solid #eee;">
                        <thead>
                            <tr>
                                <th style="width: 15%;">Jenjang</th>
                                <th style="width: 40%;">Institusi & Jurusan</th>
                                <th style="width: 15%;">Tahun Lulus</th>
                                <th style="width: 18%;">Lampiran</th>
                                <th style="width: 12%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($list_pendidikan)): ?>
                                <tr>
                                    <td colspan="5" class="text-center" style="padding: 20px; color: #999;">Belum ada data pendidikan.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($list_pendidikan as $edu): ?>
                                <tr>
                                    <td><?= e($edu['jenjang']); ?></td>
                                    <td><strong><?= e($edu['institusi']); ?></strong><br><small style="color: #888;"><?= e($edu['jurusan']); ?></small></td>
                                    <td><?= e($edu['tahun_lulus']); ?></td>
                                    <td>
                                        <?php if ($edu['file_ijazah']): ?>
                                            <a href="<?= legacy_sdm_url($edu['file_ijazah']); ?>" target="_blank" class="badge bg-blue" title="Buka Ijazah" style="text-decoration:none;">
                                                <i class="fas fa-file-pdf"></i> Lihat Ijazah
                                            </a>
                                        <?php else: ?>
                                            <span style="color: #ccc; font-size: 0.7rem;">Tidak ada file</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="action-btn" style="background:#f0f0f0; color:#555;" title="Edit" onclick='openEduActionModal("edit", <?= json_encode($edu); ?>)'><i class="fas fa-edit"></i></button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab 3: Riwayat Jabatan ( Mirroring Admin tab-data-jabatan) -->
            <div id="user-tab-jabatan" class="internal-tab-content" style="display: none;">
                <h5 style="margin: 0 0 15px; color: var(--primary-dark); font-size: 0.9rem; font-weight: 600; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-id-card-clip"></i> Daftar Jabatan Aktif
                </h5>
                <div class="table-container" style="margin-bottom: 25px;">
                    <table class="custom-table table-to-cards" style="border: 1px solid #eee;">
                        <thead>
                            <tr>
                                <th style="width: 25%;">Jabatan</th>
                                <th style="width: 30%;">Unit Kerja</th>
                                <th style="width: 15%;">Tgl Mulai</th>
                                <th style="width: 18%;">Lampiran</th>
                                <th style="width: 12%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($list_jabatan_aktif)): ?>
                                <tr>
                                    <td colspan="5" class="text-center" style="padding: 20px; color: #999;">Tidak ada jabatan aktif.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($list_jabatan_aktif as $job): ?>
                                <tr>
                                    <td><strong><?= e($job['nama_jabatan']); ?></strong></td>
                                    <td><?= e($job['nama_unit']); ?></td>
                                    <td><?= date('d M Y', strtotime($job['tgl_mulai'])); ?></td>
                                    <td>
                                        <div style="display: flex; gap: 4px; justify-content: flex-start; flex-wrap: wrap;">
                                            <?php if ($job['link_sk']): ?>
                                                <a href="<?= e($job['link_sk']); ?>" target="_blank" class="badge bg-blue" title="Buka SK" style="text-decoration:none;">
                                                    <i class="fas fa-file-contract"></i> SK
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($job['link_jobdesk']): ?>
                                                <a href="<?= e($job['link_jobdesk']); ?>" target="_blank" class="badge bg-green" title="Buka Jobdesk" style="text-decoration:none;">
                                                    <i class="fas fa-briefcase"></i> JD
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <button class="action-btn" style="background:#f0f0f0; color:#555;" title="Lihat Detail" onclick='openJobViewModal(<?= json_encode($job); ?>)'><i class="fas fa-eye"></i></button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <h5 style="margin: 0 0 15px; color: #888; font-size: 0.8rem; font-weight: 600; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-history"></i> Riwayat Jabatan Sebelumnya
                </h5>
                <div class="table-container">
                    <table class="custom-table table-to-cards" style="border: 1px solid #eee; background: #fafafa;">
                        <thead>
                            <tr>
                                <th style="width: 25%;">Jabatan</th>
                                <th style="width: 35%;">Unit Kerja</th>
                                <th style="width: 25%;">Masa Tugas</th>
                                <th style="width: 15%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($list_jabatan_riwayat)): ?>
                                <tr>
                                    <td colspan="4" class="text-center" style="padding: 15px; color: #ccc; font-style: italic;">Tidak ada riwayat jabatan sebelumnya.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($list_jabatan_riwayat as $job): ?>
                                <tr>
                                    <td style="color: #888;"><?= e($job['nama_jabatan']); ?></td>
                                    <td style="color: #888;"><?= e($job['nama_unit']); ?></td>
                                    <td style="color: #888;"><?= date('Y', strtotime($job['tgl_mulai'])); ?> - <?= $job['tgl_selesai'] ? date('Y', strtotime($job['tgl_selesai'])) : 'Selesai'; ?></td>
                                    <td>
                                        <button class="action-btn" style="background:#f0f0f0; color:#555;" title="Lihat Detail" onclick='openJobViewModal(<?= json_encode($job); ?>)'><i class="fas fa-eye"></i></button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab 4: Data Keluarga (Tanggungan) -->
            <div id="user-tab-keluarga" class="internal-tab-content" style="display: none;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <h5 style="margin: 0; color: var(--primary-dark); font-size: 0.9rem; font-weight: 600; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-users-viewfinder"></i> Data Keluarga & Tanggungan
                    </h5>
                    <button class="btn-save" style="font-size: 0.7rem; padding: 5px 12px; background: var(--primary-dark);" onclick="openFamilyActionModal('add')">
                        <i class="fas fa-plus-circle"></i> Tambah Anggota
                    </button>
                </div>
                
                <div class="table-container">
                    <table class="custom-table table-to-cards" style="border: 1px solid #eee;">
                        <thead>
                            <tr>
                                <th style="width: 40%;">Nama Anggota</th>
                                <th style="width: 40%;">Hubungan</th>
                                <th style="width: 20%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($list_keluarga)): ?>
                                <tr>
                                    <td colspan="3" class="text-center" style="padding: 20px; color: #999;">Belum ada data keluarga.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($list_keluarga as $fam): ?>
                                <tr>
                                    <td><strong><?= e($fam['nama']); ?></strong></td>
                                    <td>
                                        <?php 
                                            $bClass = 'bg-green';
                                            if ($fam['hubungan'] == 'Anak') $bClass = 'bg-blue';
                                            if ($fam['hubungan'] == 'Orang Tua') $bClass = 'bg-yellow';
                                        ?>
                                        <span class="badge <?= $bClass; ?>" style="font-size: 0.65rem;"><?= e($fam['hubungan']); ?></span>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 5px;">
                                            <button class="action-btn" style="background:#f0f0f0; color:#555;" title="Edit" onclick='openFamilyActionModal("edit", <?= json_encode($fam); ?>)'><i class="fas fa-edit"></i></button>
                                            <button class="action-btn" style="background:#fff1f0; color:#ff4d4f; border-color: #ffa39e;" title="Hapus" onclick="confirmDeleteFamily(<?= $fam['id_keluarga']; ?>)"><i class="fas fa-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div style="margin-top: 15px; padding: 12px; background: #fffde7; border-radius: 8px; border: 1px solid #fff59d; display: flex; gap: 12px; align-items: flex-start;">
                    <i class="fas fa-circle-info" style="color: #fbc02d; margin-top: 2px;"></i>
                    <p style="font-size: 0.75rem; color: #827717; margin: 0; line-height: 1.4;">
                        <strong>Informasi:</strong> Data keluarga digunakan untuk keperluan administrasi kepegawaian, asuransi (BPJS), dan tunjangan keluarga (jika berlaku). Pastikan data yang dimasukkan sudah sesuai dengan Kartu Keluarga terbaru.
                    </p>
                </div>
            </div>



        </div>

    </div>
</div>

<!-- MODAL SUB-ACTION: TAMBAH / EDIT KELUARGA (USER SIDE) -->
<div id="familyActionModal" class="modal-overlay" style="z-index: 1200; display: none;">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h4 id="familyActionTitle">Tambah Anggota Keluarga</h4>
            <button class="btn-close-modal" onclick="closeFamilyActionModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="form-family-action">
                <input type="hidden" name="id_pegawai" id="fam-pegawai-id" value="<?= $_SESSION['id_pegawai'] ?? ''; ?>">
                <input type="hidden" name="id_keluarga" id="fam-id">
                <div class="form-group">
                    <label>Nama Anggota Keluarga</label>
                    <input type="text" class="form-control" name="nama" id="fam-nama" placeholder="Nama Lengkap">
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Hubungan</label>
                        <select class="form-control" name="hubungan" id="fam-hubungan">
                            <option value="Suami">Pasangan</option>
                            <option value="Anak">Anak</option>
                            <option value="Orang Tua">Orang Tua</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Jenis Kelamin</label>
                        <select class="form-control" name="gender" id="fam-gender">
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Tempat Lahir</label>
                        <input type="text" class="form-control" name="tempat_lahir" id="fam-tempat-lahir" placeholder="Kota Lahir">
                    </div>
                    <div class="form-group">
                        <label>Tanggal Lahir</label>
                        <input type="date" class="form-control" name="tanggal_lahir" id="fam-tgl-lahir">
                    </div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn-cancel" onclick="closeFamilyActionModal()">Batal</button>
            <button class="btn-save" onclick="saveFamilyChanges()">Simpan Data</button>
        </div>
    </div>
</div>

<!-- MODAL SUB-ACTION: TAMBAH / EDIT PENDIDIKAN (USER SIDE) -->
<div id="eduActionModal" class="modal-overlay" style="z-index: 1200; display: none;">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h4 id="eduActionTitle">Tambah Riwayat Pendidikan</h4>
            <button class="btn-close-modal" id="btn-close-edu-modal" onclick="document.getElementById('eduActionModal').style.display='none';">&times;</button>
        </div>
        <div class="modal-body">
            <form id="form-edu-action">
                <input type="hidden" name="id_pegawai" id="edu-pegawai-id" value="<?= $_SESSION['id_pegawai'] ?? ''; ?>">
                <input type="hidden" name="id_pendidikan" id="edu-id">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Jenjang Pendidikan</label>
                        <select class="form-control" name="jenjang" id="edu-jenjang">
                            <option value="S3">S3 - Doktoral</option>
                            <option value="S2">S2 - Magister</option>
                            <option value="S1">S1/D4 - Sarjana</option>
                            <option value="D3">D3 - Ahli Madya</option>
                            <option value="SMA">SMA/Sederajat</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Tahun Lulus</label>
                        <input type="number" class="form-control" name="tahun_lulus" id="edu-tahun" placeholder="Contoh: 2020">
                    </div>
                </div>
                <div class="form-group">
                    <label>Nama Institusi / Kampus</label>
                    <input type="text" class="form-control" name="institusi" id="edu-institusi" placeholder="Nama Sekolah/Perguruan Tinggi">
                </div>
                <div class="form-group">
                    <label>Fakultas / Jurusan</label>
                    <input type="text" class="form-control" name="jurusan" id="edu-jurusan" placeholder="Contoh: Teknik Elektro / Informatika">
                </div>
                <div class="form-group">
                    <label>Link / Scan Ijazah</label>
                    <input type="text" class="form-control" name="file_ijazah" id="edu-file" placeholder="Link Google Drive / Cloud storage">
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn-cancel" id="btn-batal-edu-modal" onclick="document.getElementById('eduActionModal').style.display='none';">Batal</button>
            <button class="btn-save" onclick="saveEduChanges()">Simpan Data</button>
        </div>
    </div>
</div>

<!-- MODAL USER PENGAJUAN IZIN & CUTI DINAMIS -->
<div id="userIzinModal" class="modal-overlay" style="z-index: 1200; display: none;">
    <div class="modal-content" style="max-width: 520px;">
        <div class="modal-header">
            <h4 id="userIzinTitle">Form Pengajuan Izin & Cuti</h4>
            <button class="btn-close-modal" onclick="closeIzinModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="form-user-izin" onsubmit="event.preventDefault(); if (validateIzinWorkingDays()) submitIzinForm()">
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; margin-bottom: 14px; background: #f6faf9; border: 1px solid #e1ece9; border-radius: 10px; padding: 8px;">
                    <div style="text-align: center; padding: 4px 2px;">
                        <div style="width: 22px; height: 22px; border-radius: 50%; background: #0d3b38; color: #fff; font-size: 0.68rem; font-weight: 700; display: inline-flex; align-items: center; justify-content: center;">1</div>
                        <div style="font-size: 0.68rem; font-weight: 700; color: #0d3b38; margin-top: 3px;">Pengajuan</div>
                    </div>
                    <div style="text-align: center; padding: 4px 2px; border-left: 1px dashed #d3e2de; border-right: 1px dashed #d3e2de;">
                        <div style="width: 22px; height: 22px; border-radius: 50%; background: #e4f1ef; color: #0d3b38; font-size: 0.68rem; font-weight: 700; display: inline-flex; align-items: center; justify-content: center;">2</div>
                        <div style="font-size: 0.68rem; font-weight: 700; color: #334; margin-top: 3px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= htmlspecialchars($izin_approvers['atasan'] ?? 'Atasan Langsung'); ?>">Atasan</div>
                    </div>
                    <div style="text-align: center; padding: 4px 2px;">
                        <div style="width: 22px; height: 22px; border-radius: 50%; background: #e4f1ef; color: #0d3b38; font-size: 0.68rem; font-weight: 700; display: inline-flex; align-items: center; justify-content: center;">3</div>
                        <div style="font-size: 0.68rem; font-weight: 700; color: #334; margin-top: 3px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= htmlspecialchars($izin_approvers['ketua'] ?? 'Ketua'); ?>">Ketua</div>
                    </div>
                </div>
                <div class="form-grid" style="margin-bottom: 12px;">
                    <div class="form-group">
                        <label>Kategori</label>
                        <select class="form-control" id="izin-kategori-select" onchange="onIzinKategoriChange()">
                            <option value="Izin">Izin</option>
                            <option value="Cuti">Cuti</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Jenis Pengajuan</label>
                        <select class="form-control" name="jenis_izin" id="izin-jenis-select" onchange="onIzinJenisChange()" required>
                            <option value="">-- Pilih Jenis --</option>
                        </select>
                    </div>
                </div>
                <div id="izin-saldo-cuti-box" style="display: none; background: #f3e5f5; padding: 10px 14px; border-radius: 8px; margin-bottom: 12px; font-size: 0.8rem; color: #7b1fa2; font-weight: 600; justify-content: space-between; align-items: center;">
                    <span><i class="fas fa-umbrella-beach"></i> Sisa Saldo Cuti Tahunan:</span>
                    <span style="font-size: 0.92rem;"><strong id="izin-sisa-cuti-val"><?= $stats['sisa_cuti'] ?? 0; ?></strong> / <?= $stats['max_cuti'] ?? 12; ?> Hari</span>
                </div>
                <div id="izin-rule-info" style="display: none; margin-bottom: 12px; padding: 10px 12px; border-radius: 8px; font-size: 0.78rem; background: #f2fbf8; border: 1px solid #cce3df; color: #0d3b38;"></div>
                <div class="form-grid" style="grid-template-columns: 1fr 1fr 0.85fr;">
                    <div class="form-group">
                        <label>Dari Tanggal</label>
                        <input type="date" class="form-control" name="tgl_mulai" id="izin-tgl-mulai" min="<?= date('Y-m-d'); ?>" onchange="validateIzinDates(); validateIzinWorkingDays();" required>
                    </div>
                    <div class="form-group">
                        <label>Sampai Tanggal</label>
                        <input type="date" class="form-control" name="tgl_selesai" id="izin-tgl-selesai" min="<?= date('Y-m-d'); ?>" onchange="validateIzinDates(); validateIzinWorkingDays();" required>
                    </div>
                    <div class="form-group">
                        <label>Jumlah Hari</label>
                        <input type="text" class="form-control" id="izin-jumlah-hari" value="0 Hari" readonly style="background: #f8f9fa; font-weight: 700; color: #0d3b38; text-align: center;">
                    </div>
                </div>
                <div id="izin-date-conflict-alert" style="display: none; margin-top: 12px; padding: 10px 14px; border-radius: 8px; font-size: 0.8rem; background: #ffebee; border: 1px solid #ffcdd2; color: #c62828;"></div>
                <div class="form-group" style="margin-top: 15px;">
                    <label>Alasan / Keterangan</label>
                    <textarea class="form-control" name="keterangan" id="izin-keterangan-input" rows="3" placeholder="Jelaskan detail pengajuan Anda..." oninput="updateIzinSubmitState()" required></textarea>
                </div>
                <div class="form-group" style="margin-top: 15px;">
                    <label id="izin-lampiran-label">Lampiran / File (Opsional)</label>
                    <input type="file" class="form-control" name="file_lampiran" id="izin-file-lampiran" onchange="updateIzinSubmitState()">
                    <small id="izin-lampiran-help" style="color: #888; font-size: 0.7rem;">Format: PDF/JPG/PNG (Maks 2MB).</small>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn-cancel" onclick="closeIzinModal()">Batal</button>
            <button class="btn-save" id="btn-submit-izin" onclick="document.getElementById('form-user-izin').requestSubmit()"><i class="fas fa-paper-plane"></i> Kirim Pengajuan</button>
        </div>
    </div>
</div>

<!-- MODAL VIEW DETAIL IZIN & CUTI (USER) -->
<div id="izinViewModal" class="modal-overlay" style="z-index: 1200; display: none;">
    <div class="modal-content" style="max-width: 520px; border-radius: 12px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
        <div class="modal-header" style="background: linear-gradient(135deg, #14544f 0%, #0d3b38 100%); color: #fff; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center;">
            <h4 style="margin: 0; font-size: 1.05rem; font-weight: 600; color: #fff; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-file-signature"></i> Detail Pengajuan
            </h4>
            <button class="btn-close-modal" onclick="closeIzinDetailModal()" style="color: #fff; opacity: 0.8; font-size: 1.4rem; background: none; border: none; cursor: pointer;">&times;</button>
        </div>
        <div class="modal-body" style="padding: 20px;">
            <div id="view-izin-user-row" style="display: flex; align-items: center; gap: 12px; padding-bottom: 12px; margin-bottom: 12px; border-bottom: 1px solid #eee;">
                <div id="view-izin-avatar" class="avatar-circle" style="width: 44px; height: 44px; font-size: 1rem; font-weight: bold; background: #e4f1ef; color: #14544f; display: flex; align-items: center; justify-content: center; border-radius: 50%;">??</div>
                <div style="flex: 1;">
                    <div id="view-izin-nama" style="font-weight: 700; font-size: 0.95rem; color: #333;">-</div>
                    <div id="view-izin-nip" style="font-size: 0.75rem; color: #777;">NIP: -</div>
                </div>
                <div id="view-izin-status-badge"></div>
            </div>

            <div id="view-izin-workflow" style="margin-bottom: 16px; background: #eef5f3; border: 1px solid #dce9e6; border-radius: 12px; padding: 5px;"></div>

            <!-- Halaman 1: Diajukan -->
            <div id="izin-page-diajukan">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                    <div style="background: #f8f9fa; padding: 10px 12px; border-radius: 8px; border: 1px solid #e9ecef;">
                        <small style="color: #888; font-size: 0.7rem; display: block; margin-bottom: 3px;">Jenis Pengajuan</small>
                        <span id="view-izin-jenis" style="font-weight: 600; font-size: 0.85rem; color: #14544f;">-</span>
                    </div>
                    <div style="background: #f8f9fa; padding: 10px 12px; border-radius: 8px; border: 1px solid #e9ecef;">
                        <small style="color: #888; font-size: 0.7rem; display: block; margin-bottom: 3px;">Durasi</small>
                        <span id="view-izin-durasi-hari" style="font-weight: 600; font-size: 0.85rem; color: #14544f;">-</span>
                    </div>
                </div>

                <!-- Box Perhitungan Saldo Cuti (Khusus Cuti Tahunan) -->
                <div id="view-cuti-saldo-box" style="display: none; margin-bottom: 14px;"></div>

                <div style="margin-bottom: 14px;">
                    <label style="font-size: 0.75rem; font-weight: 600; color: #555; display: block; margin-bottom: 5px;">
                        <i class="fas fa-calendar-alt" style="color: #14544f; margin-right: 4px;"></i> Rentang Tanggal
                    </label>
                    <div id="view-izin-rentang" style="font-size: 0.85rem; font-weight: 600; color: #333; background: #f8f9fa; padding: 8px 12px; border-radius: 6px; border: 1px solid #e9ecef;">-</div>
                </div>

                <div style="margin-bottom: 14px;">
                    <label style="font-size: 0.75rem; font-weight: 600; color: #555; display: block; margin-bottom: 5px;">
                        <i class="fas fa-align-left" style="color: #14544f; margin-right: 4px;"></i> Keterangan
                    </label>
                    <div id="view-izin-keterangan" style="font-size: 0.85rem; color: #444; background: #f8f9fa; padding: 10px 12px; border-radius: 6px; border: 1px solid #e9ecef; min-height: 46px; line-height: 1.4; white-space: pre-wrap;">-</div>
                </div>

                <div style="margin-bottom: 4px;">
                    <label style="font-size: 0.75rem; font-weight: 600; color: #555; display: block; margin-bottom: 5px;">
                        <i class="fas fa-paperclip" style="color: #14544f; margin-right: 4px;"></i> Lampiran
                    </label>
                    <div id="view-izin-lampiran-container" style="background: #f8f9fa; padding: 10px 12px; border-radius: 6px; border: 1px solid #e9ecef;"></div>
                </div>
            </div>

            <!-- Halaman 2: Atasan -->
            <div id="izin-page-atasan" style="display: none;"></div>

            <!-- Halaman 3: Ketua -->
            <div id="izin-page-ketua" style="display: none;"></div>
        </div>
        <div class="modal-footer" style="padding: 12px 20px; background: #fafafa; border-top: 1px solid #eee; display: flex; justify-content: flex-end; align-items: center; gap: 10px;">
            <button type="button" class="btn-cancel" onclick="closeIzinDetailModal()" style="padding: 7px 16px; font-size: 0.8rem; border-radius: 6px;">Tutup</button>
            <div id="view-izin-action-buttons" style="display: none;"></div>
        </div>
    </div>
</div>

<!-- MODAL USER PENGAJUAN CUTI -->
<div id="userCutiModal" class="modal-overlay" style="z-index: 1200; display: none;">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header" style="background: linear-gradient(135deg, #ab47bc, #7b1fa2); color: white;">
            <h4 id="userCutiTitle">Form Pengajuan Cuti Baru</h4>
            <button class="btn-close-modal" onclick="closeCutiModal()" style="color: white;">&times;</button>
        </div>
        <div class="modal-body">
            <div id="cuti-pending-alert" style="display: <?= !empty($has_pending_cuti) ? 'flex' : 'none' ?>; background: #fff3cd; color: #856404; border: 1px solid #ffeeba; padding: 12px 14px; border-radius: 8px; margin-bottom: 15px; font-size: 0.82rem; line-height: 1.4; align-items: flex-start; gap: 10px;">
                <i class="fas fa-exclamation-triangle" style="font-size: 1rem; color: #d39e00; margin-top: 2px;"></i>
                <div>
                    <strong>Perhatian:</strong> Anda masih memiliki pengajuan cuti yang berstatus <strong>Pending</strong> (menunggu keputusan). Pengajuan baru dapat diajukan setelah pengajuan sebelumnya disetujui atau ditolak oleh admin.
                </div>
            </div>
            <form id="form-user-cuti" onsubmit="event.preventDefault(); submitUserCutiForm()">
                <input type="hidden" name="jenis_izin" value="Cuti">
                <div style="background: #f3e5f5; padding: 10px 15px; border-radius: 8px; margin-bottom: 15px; font-size: 0.8rem; color: #7b1fa2; font-weight: 600; display: flex; justify-content: space-between; align-items: center;">
                    <span>Sisa Saldo Cuti Anda:</span>
                    <span style="font-size: 0.95rem;"><strong id="user-sisa-cuti-val"><?= $stats['sisa_cuti'] ?? 0; ?></strong> / <?= $stats['max_cuti'] ?? 12; ?> Hari</span>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Dari Tanggal</label>
                        <input type="date" class="form-control" name="tgl_mulai" id="cuti-tgl-mulai" min="<?= date('Y-m-d'); ?>" onchange="calcCutiDays()" required>
                    </div>
                    <div class="form-group">
                        <label>Sampai Tanggal</label>
                        <input type="date" class="form-control" name="tgl_selesai" id="cuti-tgl-selesai" min="<?= date('Y-m-d'); ?>" onchange="calcCutiDays()" required>
                    </div>
                </div>

                <!-- Keterangan Jumlah Hari Cuti yang Diambil -->
                <div id="cuti-duration-info" style="margin-top: 12px; padding: 10px 14px; border-radius: 8px; font-size: 0.8rem; display: none; transition: all 0.2s ease;"></div>

                <div class="form-group" style="margin-top: 15px;">
                    <label>Alasan / Keperluan Cuti</label>
                    <textarea class="form-control" name="keterangan" rows="3" placeholder="Jelaskan keperluan cuti Anda..." required></textarea>
                </div>
                <div class="form-group" style="margin-top: 15px;">
                    <label>Lampiran Pendukung (Opsional)</label>
                    <input type="file" class="form-control" name="file_lampiran">
                    <small style="color: #888; font-size: 0.7rem;">Format: PDF/JPG/PNG (Maks 2MB).</small>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn-cancel" onclick="closeCutiModal()">Batal</button>
            <button type="button" class="btn-save" id="btn-submit-cuti" style="background: #ab47bc;" onclick="submitUserCutiForm()"><i class="fas fa-paper-plane"></i> Kirim Pengajuan</button>
        </div>
    </div>
</div>

<!-- MODAL DETAIL PRESENSI HADIR (GPS / MESIN) -->
<div id="userPresensiDetailModal" class="modal-overlay" style="z-index: 1200; display: none;">
    <div class="modal-content" style="max-width: 460px; border-radius: 14px; overflow: hidden;">
        <div class="modal-header" style="background: linear-gradient(135deg, #14544f 0%, #0d3b38 100%); color: #fff;">
            <h4 id="detail-presensi-title" style="margin: 0; color: #fff; font-size: 1rem; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-calendar-check"></i> Detail Kehadiran
            </h4>
            <button class="btn-close-modal" onclick="closePresensiDetailModal()" style="color: #fff;">&times;</button>
        </div>
        <div class="modal-body" style="padding: 18px 20px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid #eee; gap: 8px; flex-wrap: wrap;">
                <div id="detail-presensi-date" style="font-weight: 700; font-size: 0.95rem; color: #0d3b38;">-</div>
                <span id="detail-presensi-badge" class="badge bg-green">Hadir</span>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div id="detail-box-masuk" style="background: #f4f9f7; border: 1px solid #dcebe7; border-radius: 10px; padding: 12px; transition: all 0.15s ease;">
                    <div style="font-size: 0.7rem; color: #667; margin-bottom: 4px; display: flex; justify-content: space-between; align-items: center;">
                        <span><i class="fas fa-sign-in-alt" style="color: #2e7d32;"></i> Masuk</span>
                        <span id="detail-masuk-icon" style="display: none; color: #0d3b38;"><i class="fas fa-camera"></i></span>
                    </div>
                    <div id="detail-presensi-masuk" style="font-weight: 700; font-size: 1.05rem; color: #1b3a36;">-</div>
                    <div id="detail-presensi-lok-masuk" style="font-size: 0.72rem; color: #5f7a76; margin-top: 4px;">-</div>
                </div>
                <div id="detail-box-pulang" style="background: #f9f6f6; border: 1px solid #eee3e3; border-radius: 10px; padding: 12px; transition: all 0.15s ease;">
                    <div style="font-size: 0.7rem; color: #667; margin-bottom: 4px; display: flex; justify-content: space-between; align-items: center;">
                        <span><i class="fas fa-sign-out-alt" style="color: #c62828;"></i> Pulang</span>
                        <span id="detail-pulang-icon" style="display: none; color: #0d3b38;"><i class="fas fa-camera"></i></span>
                    </div>
                    <div id="detail-presensi-pulang" style="font-weight: 700; font-size: 1.05rem; color: #1b3a36;">-</div>
                    <div id="detail-presensi-lok-pulang" style="font-size: 0.72rem; color: #5f7a76; margin-top: 4px;">-</div>
                </div>
            </div>
        </div>
        <div class="modal-footer" style="justify-content: flex-end;">
            <button type="button" class="btn-cancel" onclick="closePresensiDetailModal()">Tutup</button>
        </div>
    </div>
</div>

<!-- MODAL PILIHAN CEPAT AKSI TANGGAL KALENDER -->
<div id="calendarQuickActionModal" class="modal-overlay" style="z-index: 1200; display: none;">
    <div class="modal-content" style="max-width: 420px; border-radius: 14px; overflow: hidden;">
        <div class="modal-header" style="background: linear-gradient(135deg, #14544f 0%, #0d3b38 100%); color: #fff;">
            <h4 style="margin: 0; color: #fff; font-size: 1rem; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-bolt"></i> Pilih Aksi Tanggal
            </h4>
            <button class="btn-close-modal" onclick="closeQuickActionModal()" style="color: #fff;">&times;</button>
        </div>
        <div class="modal-body" style="padding: 18px 20px;">
            <div style="margin-bottom: 14px;">
                <div id="quick-action-date-label" style="font-weight: 700; font-size: 0.95rem; color: #0d3b38;">-</div>
                <div id="quick-action-status-note" style="font-size: 0.78rem; color: #666; margin-top: 2px;">Pilih pengajuan atau presensi untuk tanggal ini:</div>
            </div>

            <div style="display: flex; flex-direction: column; gap: 10px;">
                <button type="button" id="qa-btn-absen" onclick="quickActionAbsen()" style="display: flex; align-items: center; gap: 12px; padding: 12px 14px; border-radius: 10px; border: 1px solid #cce3df; background: #f2fbf8; cursor: pointer; text-align: left;">
                    <span style="width: 36px; height: 36px; border-radius: 9px; background: #0d3b38; color: #fff; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <i class="fas fa-location-dot"></i>
                    </span>
                    <div style="flex: 1;">
                        <div style="font-weight: 700; font-size: 0.88rem; color: #0d3b38;">Presensi Lokasi (GPS)</div>
                        <div id="qa-absen-sub" style="font-size: 0.73rem; color: #5f7a76;">Catat kehadiran masuk/pulang hari ini</div>
                    </div>
                    <i class="fas fa-chevron-right" style="color: #8ba8a4;"></i>
                </button>

                <button type="button" id="qa-btn-izin" onclick="quickActionIzin()" style="display: flex; align-items: center; gap: 12px; padding: 12px 14px; border-radius: 10px; border: 1px solid #cbe0f7; background: #f2f8ff; cursor: pointer; text-align: left;">
                    <span style="width: 36px; height: 36px; border-radius: 9px; background: #0277bd; color: #fff; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <i class="fas fa-file-signature"></i>
                    </span>
                    <div style="flex: 1;">
                        <div style="font-weight: 700; font-size: 0.88rem; color: #0d47a1;">Ajukan Izin</div>
                        <div id="qa-izin-sub" style="font-size: 0.73rem; color: #546e7a;">Buka form pengajuan izin untuk tanggal ini</div>
                    </div>
                    <i class="fas fa-chevron-right" style="color: #90a4ae;"></i>
                </button>

                <button type="button" id="qa-btn-cuti" onclick="quickActionCuti()" style="display: flex; align-items: center; gap: 12px; padding: 12px 14px; border-radius: 10px; border: 1px solid #e5c6ee; background: #faf2fc; cursor: pointer; text-align: left;">
                    <span style="width: 36px; height: 36px; border-radius: 9px; background: #8e24aa; color: #fff; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <i class="fas fa-umbrella-beach"></i>
                    </span>
                    <div style="flex: 1;">
                        <div style="font-weight: 700; font-size: 0.88rem; color: #6a1b9a;">Ajukan Cuti</div>
                        <div id="qa-cuti-sub" style="font-size: 0.73rem; color: #7b6085;">Buka form pengajuan cuti untuk tanggal ini</div>
                    </div>
                    <i class="fas fa-chevron-right" style="color: #b39ddb;"></i>
                </button>
            </div>
        </div>
        <div class="modal-footer" style="justify-content: flex-end;">
            <button type="button" class="btn-cancel" onclick="closeQuickActionModal()">Batal</button>
        </div>
    </div>
</div>

<!-- MODAL USER: TAMBAH ABSEN PRESENSI (LOKASI & MAP) -->
<div id="userAbsenModal" class="modal-overlay" style="z-index: 1200; display: none; background: rgba(7, 36, 42, 0.48); backdrop-filter: blur(4px);">
    <div class="modal-content" style="max-width: 620px; width: 95%; border-radius: 16px; overflow: hidden; box-shadow: 0 24px 56px rgba(7, 36, 42, 0.28); border: 1px solid #dfece9;">
        <div class="modal-header" style="background: linear-gradient(90deg, #096781 0%, #008B5E 100%); color: white; padding: 14px 20px;">
            <h4 id="userAbsenTitle" style="margin: 0; font-size: 0.95rem; font-weight: 700; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-location-dot"></i> Presensi Lokasi
            </h4>
            <button type="button" class="btn-close-modal" onclick="closeUserAbsenModal()" style="color: white; font-size: 1.25rem; cursor: pointer; background: none; border: none; line-height: 1;">&times;</button>
        </div>
        <form id="form-user-absen" onsubmit="event.preventDefault(); submitUserAbsenForm()" style="background: white; margin: 0;">
            <div class="modal-body" style="padding: 18px 20px; max-height: 75vh; overflow-y: auto;">
                
                <?php 
                    $todayStatus = $stats['today']['status_kehadiran'] ?? '';
                    $isIzinCutiToday = in_array($todayStatus, ['Izin', 'Sakit', 'Cuti']);
                ?>
                <?php if ($isIzinCutiToday): ?>
                <div style="background: #fff8e6; color: #8a5a00; border: 1px solid #f6e0a8; padding: 11px 14px; border-radius: 10px; margin-bottom: 14px; font-size: 0.8rem; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 1.05rem; color: #d39e00;"></i>
                    <div>Hari ini Anda tercatat <strong><?= $todayStatus; ?></strong> resmi. Presensi mandiri dinonaktifkan.</div>
                </div>
                <?php endif; ?>

                <!-- Input Tanggal, Waktu Real-time, & Kategori -->
                <div class="m-grid-3" style="margin-bottom: 14px;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 0.72rem; color: #4c6462;">Tanggal</label>
                        <input type="text" class="form-control" id="absen-tanggal-display" value="<?= date('d-m-Y'); ?>" readonly style="height: 39px; padding: 0 12px; border-radius: 10px; font-size: 0.82rem; border: 1.5px solid #dbe6e4; background: #f2f6f5; font-weight: 600; color: #096781; width: 100%; box-sizing: border-box; cursor: not-allowed;">
                        <input type="hidden" id="absen-tanggal" name="tanggal" value="<?= date('Y-m-d'); ?>" required>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 0.72rem; color: #4c6462;">Waktu</label>
                        <div style="position: relative;">
                            <input type="text" class="form-control" id="absen-waktu" name="waktu" value="<?= date('H:i:s'); ?> WIB" readonly style="height: 39px; padding: 0 32px 0 12px; border-radius: 10px; font-size: 0.82rem; border: 1.5px solid #dbe6e4; background: #f2f6f5; font-weight: 600; color: #096781; width: 100%; box-sizing: border-box; cursor: not-allowed;">
                            <i class="fas fa-clock" style="position: absolute; right: 11px; top: 50%; transform: translateY(-50%); color: #096781; font-size: 0.82rem;"></i>
                        </div>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 0.72rem; color: #4c6462;">Kategori</label>
                        <select class="form-control" id="absen-kategori" name="kategori" required style="height: 39px; padding: 0 12px; border-radius: 10px; font-size: 0.82rem; border: 1.5px solid #dbe6e4; background: #fbfdfd; color: #143836; width: 100%; box-sizing: border-box; font-weight: 600;">
                            <option value="masuk">Masuk</option>
                            <option value="pulang">Pulang</option>
                        </select>
                    </div>
                </div>

                <!-- Peta Deteksi Lokasi -->
                <div style="margin-bottom: 14px; border: 1.5px solid #dfece9; border-radius: 12px; overflow: hidden; background: #fbfdfd;">
                    <div style="padding: 9px 14px; background: #f2f8f7; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #dfece9; flex-wrap: wrap; gap: 8px;">
                        <span style="font-size: 0.76rem; font-weight: 700; color: #096781; display: flex; align-items: center; gap: 6px;">
                            <i class="fas fa-map-location-dot" style="color: #008B5E;"></i> Lokasi GPS
                        </span>
                        <button type="button" id="btn-detect-gps" onclick="detectUserLocationGps()" style="font-size: 0.72rem; padding: 5px 11px; background: #ffffff; color: #096781; border: 1px solid #ccebe3; border-radius: 8px; display: inline-flex; align-items: center; gap: 5px; cursor: pointer; font-weight: 600;">
                            <i class="fas fa-crosshairs"></i> Perbarui Titik
                        </button>
                    </div>

                    <!-- Wadah Map Leaflet -->
                    <div id="user-absen-map" style="width: 100%; height: 220px; background: #e8efee; position: relative;"></div>
                    
                    <div style="padding: 8px 14px; font-size: 0.73rem; color: #4c6462; background: #f8fbfa; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; border-top: 1px solid #e6f0ee;">
                        <div style="display: flex; align-items: center; gap: 6px;">
                            <i id="user-geo-icon" class="fas fa-circle-exclamation" style="color: #f57c00;"></i>
                            <span id="user-geo-status" style="font-weight: 600;">Menunggu sinyal GPS...</span>
                        </div>
                        <span id="user-distance-badge" class="badge" style="background: #eef4f3; color: #5b7371; border: 1px solid #dbe6e4; font-size: 0.66rem;">
                            <i class="fas fa-location-dot"></i> Belum Terkunci
                        </span>
                    </div>
                </div>

                <!-- Section Foto Bukti -->
                <div style="margin-bottom: 14px; border: 1.5px solid #dfece9; border-radius: 12px; overflow: hidden; background: #fbfdfd;">
                    <div style="padding: 9px 14px; background: #f2f8f7; border-bottom: 1px solid #dfece9; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 6px;">
                        <span style="font-size: 0.76rem; font-weight: 700; color: #096781; display: flex; align-items: center; gap: 6px;">
                            <i class="fas fa-camera" style="color: #008B5E;"></i> Foto Bukti
                        </span>
                    </div>

                    <div style="padding: 12px; display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px;">
                        
                        <!-- Slot 1: Kamera Depan -->
                        <div style="border: 1px solid #e6f0ee; border-radius: 10px; padding: 10px; background: white; text-align: center; display: flex; flex-direction: column;">
                            <div style="font-size: 0.74rem; font-weight: 600; color: #143836; margin-bottom: 8px; display: flex; align-items: center; justify-content: center; gap: 6px;">
                                <i class="fas fa-user" style="color: #008B5E;"></i> Kamera Depan
                            </div>
                            
                            <div id="preview-box-depan" style="width: 100%; height: 155px; background: #f6faf9; border-radius: 8px; overflow: hidden; position: relative; display: flex; align-items: center; justify-content: center; border: 1.5px dashed #bfd6d2;">
                                <video id="video-depan" autoplay playsinline style="width: 100%; height: 100%; object-fit: cover; display: none; transform: scaleX(-1);"></video>
                                <img id="img-preview-depan" src="" alt="Preview Depan" style="width: 100%; height: 100%; object-fit: cover; display: none;">
                                <div id="placeholder-depan" style="color: #889998; font-size: 0.72rem; padding: 10px;">
                                    <i class="fas fa-camera" style="font-size: 1.65rem; margin-bottom: 6px; display: block; color: #b6cbc8;"></i>
                                    Belum ada foto
                                </div>
                                <div id="badge-depan-ready" style="display: none; position: absolute; top: 6px; right: 6px; background: #008B5E; color: white; padding: 2px 8px; border-radius: 999px; font-size: 0.62rem; font-weight: 600;">
                                    <i class="fas fa-check"></i> Siap
                                </div>
                            </div>

                            <div style="margin-top: 8px; display: flex; gap: 6px; justify-content: center; flex-wrap: wrap;">
                                <button type="button" id="btn-start-depan" onclick="startCamera('depan')" style="font-size: 0.72rem; padding: 6px 12px; background: linear-gradient(180deg, #008B5E 0%, #096781 100%); color: white; border: none; border-radius: 8px; cursor: pointer; display: inline-flex; align-items: center; gap: 5px; font-weight: 600;">
                                    <i class="fas fa-video"></i> Buka Kamera
                                </button>
                                <button type="button" id="btn-snap-depan" onclick="capturePhoto('depan')" style="display: none; font-size: 0.72rem; padding: 6px 14px; background: #d32f2f; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600;">
                                    <i class="fas fa-camera-retro"></i> Jepret
                                </button>
                                <button type="button" id="btn-retake-depan" onclick="startCamera('depan')" style="display: none; font-size: 0.72rem; padding: 6px 12px; background: #f2f8f7; color: #096781; border: 1px solid #ccebe3; border-radius: 8px; cursor: pointer; font-weight: 600;">
                                    <i class="fas fa-rotate"></i> Ulangi
                                </button>
                            </div>
                        </div>

                        <!-- Slot 2: Kamera Belakang -->
                        <div style="border: 1px solid #e6f0ee; border-radius: 10px; padding: 10px; background: white; text-align: center; display: flex; flex-direction: column;">
                            <div style="font-size: 0.74rem; font-weight: 600; color: #143836; margin-bottom: 8px; display: flex; align-items: center; justify-content: center; gap: 6px;">
                                <i class="fas fa-image" style="color: #008B5E;"></i> Kamera Belakang
                            </div>
                            
                            <div id="preview-box-belakang" style="width: 100%; height: 155px; background: #f6faf9; border-radius: 8px; overflow: hidden; position: relative; display: flex; align-items: center; justify-content: center; border: 1.5px dashed #bfd6d2;">
                                <video id="video-belakang" autoplay playsinline style="width: 100%; height: 100%; object-fit: cover; display: none;"></video>
                                <img id="img-preview-belakang" src="" alt="Preview Belakang" style="width: 100%; height: 100%; object-fit: cover; display: none;">
                                <div id="placeholder-belakang" style="color: #889998; font-size: 0.72rem; padding: 10px;">
                                    <i class="fas fa-camera" style="font-size: 1.65rem; margin-bottom: 6px; display: block; color: #b6cbc8;"></i>
                                    Belum ada foto
                                </div>
                                <div id="badge-belakang-ready" style="display: none; position: absolute; top: 6px; right: 6px; background: #008B5E; color: white; padding: 2px 8px; border-radius: 999px; font-size: 0.62rem; font-weight: 600;">
                                    <i class="fas fa-check"></i> Siap
                                </div>
                            </div>

                            <div style="margin-top: 8px; display: flex; gap: 6px; justify-content: center; flex-wrap: wrap;">
                                <button type="button" id="btn-start-belakang" onclick="startCamera('belakang')" style="font-size: 0.72rem; padding: 6px 12px; background: linear-gradient(180deg, #008B5E 0%, #096781 100%); color: white; border: none; border-radius: 8px; cursor: pointer; display: inline-flex; align-items: center; gap: 5px; font-weight: 600;">
                                    <i class="fas fa-video"></i> Buka Kamera
                                </button>
                                <button type="button" id="btn-snap-belakang" onclick="capturePhoto('belakang')" style="display: none; font-size: 0.72rem; padding: 6px 14px; background: #d32f2f; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600;">
                                    <i class="fas fa-camera-retro"></i> Jepret
                                </button>
                                <button type="button" id="btn-retake-belakang" onclick="startCamera('belakang')" style="display: none; font-size: 0.72rem; padding: 6px 12px; background: #f2f8f7; color: #096781; border: 1px solid #ccebe3; border-radius: 8px; cursor: pointer; font-weight: 600;">
                                    <i class="fas fa-rotate"></i> Ulangi
                                </button>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Hidden Input Foto Base64 -->
                <input type="hidden" id="foto-depan-data" name="foto_depan" value="">
                <input type="hidden" id="foto-belakang-data" name="foto_belakang" value="">

                <!-- Hidden Input Koordinat GPS -->
                <input type="hidden" id="user-loc-lat" name="latitude" value="">
                <input type="hidden" id="user-loc-long" name="longitude" value="">

                <div class="form-group" style="margin-bottom: 4px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 0.72rem; color: #4c6462;">Catatan</label>
                    <input type="text" class="form-control" id="absen-catatan" name="catatan" placeholder="Tambahkan catatan jika perlu..." style="height: 39px; padding: 0 12px; border-radius: 10px; font-size: 0.82rem; border: 1.5px solid #dbe6e4; background: #fbfdfd; width: 100%; box-sizing: border-box;">
                </div>
            </div>
            <div class="modal-footer" style="padding: 12px 20px; background: #fafcfb; display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #eef3f2;">
                <button type="button" class="btn-cancel" onclick="closeUserAbsenModal()" style="height: 38px; padding: 0 16px; border-radius: 10px; font-size: 0.8rem; font-weight: 600; border: 1px solid #dce7e5; background: #f2f6f5; color: #096781; cursor: pointer;">Batal</button>
                <button type="submit" class="btn-save" id="btn-submit-absen" disabled style="background: linear-gradient(180deg, #008B5E 0%, #096781 100%); height: 38px; padding: 0 18px; border-radius: 10px; font-size: 0.8rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; opacity: 0.6; cursor: not-allowed; transition: all 0.25s ease;">
                    <i class="fas fa-lock"></i> Aktifkan GPS
                </button>
            </div>
        </form>
    </div>
</div>



<script>
/**
 * Switch logic for internal tabs in User Profile
 */
function activateInternalTab(tabId, btn) {
    document.querySelectorAll('.internal-tab-content').forEach(content => {
        content.style.display = 'none';
    });
    const parentContainer = btn.closest('.tabs-nav');
    parentContainer.querySelectorAll('.tab-btn').forEach(b => {
        b.classList.remove('active');
    });
    document.getElementById(tabId).style.display = 'block';
    btn.classList.add('active');

    // Refresh dirty check state for User Dashboard
    if (typeof updateMainSaveButtonState === 'function') {
        const nipHidden = document.getElementById('pegawai-nip-hidden');
        const isEditMode = nipHidden && nipHidden.value;
        updateMainSaveButtonState(isEditMode, 'btn-user-main-save');
    }
}

// Pasang event listener secara langsung tanpa bergantung pada onclick attribute
(function() {
    function attachEduModalListeners() {
        var btnClose = document.getElementById('btn-close-edu-modal');
        var btnBatal = document.getElementById('btn-batal-edu-modal');
        if (btnClose) btnClose.addEventListener('click', function(e) { e.stopPropagation(); closeEduActionModal(); });
        if (btnBatal) btnBatal.addEventListener('click', function(e) { e.stopPropagation(); closeEduActionModal(); });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', attachEduModalListeners);
    } else {
        attachEduModalListeners();
    }
})();

</script>

<style>
/* Synchronizing with Admin styles for internal tabs if not yet defined */
.internal-tab-content {
    animation: fadeIn 0.4s ease;
}
</style>

<!-- Chart.js Initialization for User Dashboard -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Form Change Tracking for User Dashboard
    if (typeof trackFormChanges === 'function') {
        trackFormChanges(['form-user-profil-utama'], 'btn-user-main-save', 'pegawai-nip-hidden');
    }

    const canvas = document.getElementById('userAttendanceChart');
    if (canvas) {
        const ctx = canvas.getContext('2d');
        const trendData = <?= json_encode($trend ?? ['labels' => [], 'data' => []], JSON_INVALID_UTF8_SUBSTITUTE) ?: '{"labels":[],"data":[]}'; ?>;
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: trendData.labels,
                datasets: [{
                    label: 'Skor Kehadiran',
                    data: trendData.data,
                    backgroundColor: 'rgba(0, 150, 136, 0.1)',
                    borderColor: '#14544f',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 4,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#14544f'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let val = context.parsed.y;
                                if (val === 1) return 'Hadir Penuh';
                                if (val === 0.7) return 'Terlambat';
                                if (val === 0.5) return 'Izin/Sakit';
                                return 'Tidak Hadir';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 1.2,
                        ticks: { display: false },
                        grid: { display: false }
                    },
                    x: {
                        ticks: { font: { size: 10, weight: '600' } },
                        grid: { display: false }
                    }
                }
            }
        });
    }
});

function filterUserHistory() {
    const month = document.getElementById('user-bulan-filter').value;
    const year = document.getElementById('user-tahun-filter').value;
    const status = document.getElementById('user-status-filter').value;
    
    showLoading();
    const currentUrl = new URL(window.location.href);
    currentUrl.searchParams.set('month', month);
    currentUrl.searchParams.set('year', year);
    if (status) {
        currentUrl.searchParams.set('status', status);
    } else {
        currentUrl.searchParams.delete('status');
    }
    window.location.href = currentUrl.toString();
}

window.hasPendingIzin = <?= !empty($has_pending_izin) ? 'true' : 'false' ?>;
window.hasPendingCuti = <?= !empty($has_pending_cuti) ? 'true' : 'false' ?>;
window.userSisaCuti = <?= (int)($stats['sisa_cuti'] ?? 0); ?>;
window.isIzinCutiToday = <?= $isIzinCutiToday ? 'true' : 'false' ?>;
window.isHadirToday = <?= $isHadirToday ? 'true' : 'false' ?>;
window.isAbsenLengkap = <?= $isAbsenLengkap ? 'true' : 'false' ?>;
window.todayStatusText = "<?= addslashes(htmlspecialchars($todayStatus)); ?>";
window.userLockedDates = <?= json_encode($stats['locked_dates'] ?? new \stdClass()); ?>;
window.selectedCalendarDate = '';

function openCalendarDay(dateStr) {
    const day = (window.userCalendarDays || {})[dateStr];
    if (!day) return;

    if (day.status === 'Hadir') {
        openPresensiDetailModal(dateStr);
        return;
    }

    if (day.status === 'Izin' || day.status === 'Cuti') {
        if (day.id_izin && window.izinDataMap && window.izinDataMap[day.id_izin] && typeof openIzinDetailModal === 'function') {
            openIzinDetailModal(day.id_izin, day.status.toLowerCase(), true);
            return;
        }
    }

    openQuickActionModal(dateStr);
}

function openPresensiDetailModal(dateStr) {
    const day = (window.userCalendarDays || {})[dateStr];
    if (!day) return;

    document.getElementById('detail-presensi-date').innerText = day.day_label || dateStr;

    const badgeEl = document.getElementById('detail-presensi-badge');
    if (badgeEl) {
        badgeEl.className = 'badge bg-green';
        badgeEl.innerText = 'Hadir';
    }

    const masukEl = document.getElementById('detail-presensi-masuk');
    const pulangEl = document.getElementById('detail-presensi-pulang');
    masukEl.innerText = day.jam_masuk || '-';
    pulangEl.innerText = day.jam_pulang || '-';
    document.getElementById('detail-presensi-lok-masuk').innerText = day.lokasi_masuk || '-';
    document.getElementById('detail-presensi-lok-pulang').innerText = day.lokasi_pulang || '-';

    const canGpsToday = day.is_today && !window.isAbsenLengkap && !window.isIzinCutiToday;
    const hasMasukPhoto = Boolean(day.foto_masuk || day.foto_masuk_belakang);
    const hasPulangPhoto = Boolean(day.foto_pulang || day.foto_pulang_belakang);
    const hasAnyPhoto = hasMasukPhoto || hasPulangPhoto;

    const locPayload = {
        lokMasuk: day.lokasi_masuk || '',
        latLongMasuk: day.lat_long_masuk || '',
        lokPulang: day.lokasi_pulang || '',
        latLongPulang: day.lat_long_pulang || ''
    };
    const openPhotoEvidence = function() {
        viewPresensiPhotos(
            day.foto_masuk || '',
            day.foto_masuk_belakang || '',
            day.foto_pulang || '',
            day.foto_pulang_belakang || '',
            day.day_label || dateStr,
            'Presensi <?= htmlspecialchars(addslashes($user_name ?? ''), ENT_QUOTES); ?>',
            locPayload
        );
    };

    const boxMasuk = document.getElementById('detail-box-masuk');
    const iconMasuk = document.getElementById('detail-masuk-icon');
    if (boxMasuk && iconMasuk) {
        if (hasMasukPhoto && typeof viewPresensiPhotos === 'function') {
            boxMasuk.style.cursor = 'pointer';
            boxMasuk.title = 'Klik untuk lihat foto bukti presensi';
            iconMasuk.innerHTML = '<i class="fas fa-camera"></i>';
            iconMasuk.style.display = 'inline';
            boxMasuk.onclick = openPhotoEvidence;
        } else if (canGpsToday && (!day.jam_masuk || day.jam_masuk === '-')) {
            boxMasuk.style.cursor = 'pointer';
            boxMasuk.title = 'Klik untuk presensi GPS';
            iconMasuk.innerHTML = '<i class="fas fa-location-dot"></i>';
            iconMasuk.style.display = 'inline';
            boxMasuk.onclick = function() {
                closePresensiDetailModal();
                if (typeof openUserAbsenModal === 'function') openUserAbsenModal();
            };
        } else {
            boxMasuk.style.cursor = 'default';
            boxMasuk.title = '';
            iconMasuk.style.display = 'none';
            boxMasuk.onclick = null;
        }
    }

    const boxPulang = document.getElementById('detail-box-pulang');
    const iconPulang = document.getElementById('detail-pulang-icon');
    if (boxPulang && iconPulang) {
        if (hasPulangPhoto && typeof viewPresensiPhotos === 'function') {
            boxPulang.style.cursor = 'pointer';
            boxPulang.title = 'Klik untuk lihat foto bukti presensi';
            iconPulang.innerHTML = '<i class="fas fa-camera"></i>';
            iconPulang.style.display = 'inline';
            boxPulang.onclick = openPhotoEvidence;
        } else if (canGpsToday && (!day.jam_pulang || day.jam_pulang === '-')) {
            boxPulang.style.cursor = 'pointer';
            boxPulang.title = 'Klik untuk presensi GPS';
            iconPulang.innerHTML = '<i class="fas fa-location-dot"></i>';
            iconPulang.style.display = 'inline';
            pulangEl.innerText = '+ Presensi';
            pulangEl.style.color = '#0d3b38';
            boxPulang.onclick = function() {
                closePresensiDetailModal();
                if (typeof openUserAbsenModal === 'function') openUserAbsenModal();
            };
        } else if (hasAnyPhoto && typeof viewPresensiPhotos === 'function') {
            boxPulang.style.cursor = 'pointer';
            boxPulang.title = 'Klik untuk lihat foto bukti presensi';
            iconPulang.innerHTML = '<i class="fas fa-camera"></i>';
            iconPulang.style.display = 'inline';
            pulangEl.style.color = '#1b3a36';
            boxPulang.onclick = openPhotoEvidence;
        } else {
            boxPulang.style.cursor = 'default';
            boxPulang.title = '';
            iconPulang.style.display = 'none';
            pulangEl.style.color = '#1b3a36';
            boxPulang.onclick = null;
        }
    }

    const modal = document.getElementById('userPresensiDetailModal');
    if (modal) {
        modal.style.display = 'flex';
        modal.style.alignItems = 'center';
        modal.style.justifyContent = 'center';
    }
}

function closePresensiDetailModal() {
    const modal = document.getElementById('userPresensiDetailModal');
    if (modal) modal.style.display = 'none';
}

function openQuickActionModal(dateStr) {
    const day = (window.userCalendarDays || {})[dateStr];
    if (!day) return;
    window.selectedCalendarDate = dateStr;

    document.getElementById('quick-action-date-label').innerText = day.day_label || dateStr;
    const statusNote = document.getElementById('quick-action-status-note');
    if (statusNote) {
        statusNote.innerText = 'Status: ' + day.status + ' — Pilih modal aksi di bawah:';
    }

    const btnAbsen = document.getElementById('qa-btn-absen');
    const subAbsen = document.getElementById('qa-absen-sub');
    if (btnAbsen && subAbsen) {
        if (day.is_today && !window.isAbsenLengkap && !window.isIzinCutiToday) {
            btnAbsen.disabled = false;
            btnAbsen.style.opacity = '1';
            btnAbsen.style.cursor = 'pointer';
            subAbsen.innerText = 'Catat kehadiran masuk/pulang hari ini';
        } else {
            btnAbsen.disabled = true;
            btnAbsen.style.opacity = '0.5';
            btnAbsen.style.cursor = 'not-allowed';
            subAbsen.innerText = day.is_today
                ? (window.isIzinCutiToday ? 'Terkunci karena Izin/Cuti hari ini' : 'Presensi hari ini sudah lengkap')
                : 'Presensi GPS hanya tersedia untuk tanggal hari ini';
        }
    }

    const btnIzin = document.getElementById('qa-btn-izin');
    const subIzin = document.getElementById('qa-izin-sub');
    const todayStr = '<?= date('Y-m-d'); ?>';
    if (btnIzin && subIzin) {
        const isPast = dateStr < todayStr;
        if (isPast) {
            btnIzin.disabled = true;
            btnIzin.style.opacity = '0.5';
            btnIzin.style.cursor = 'not-allowed';
            subIzin.innerText = 'Pengajuan izin hanya untuk hari ini atau mendatang';
        } else {
            btnIzin.disabled = false;
            btnIzin.style.opacity = '1';
            btnIzin.style.cursor = 'pointer';
            subIzin.innerText = 'Buka form pengajuan izin untuk tanggal ini';
        }
    }

    const btnCuti = document.getElementById('qa-btn-cuti');
    const subCuti = document.getElementById('qa-cuti-sub');
    if (btnCuti && subCuti) {
        const isPast = dateStr < todayStr;
        if (isPast) {
            btnCuti.disabled = true;
            btnCuti.style.opacity = '0.5';
            btnCuti.style.cursor = 'not-allowed';
            subCuti.innerText = 'Pengajuan cuti hanya untuk hari ini atau mendatang';
        } else {
            btnCuti.disabled = false;
            btnCuti.style.opacity = '1';
            btnCuti.style.cursor = 'pointer';
            subCuti.innerText = 'Buka form pengajuan cuti untuk tanggal ini';
        }
    }

    const modal = document.getElementById('calendarQuickActionModal');
    if (modal) {
        modal.style.display = 'flex';
        modal.style.alignItems = 'center';
        modal.style.justifyContent = 'center';
    }
}

function closeQuickActionModal() {
    const modal = document.getElementById('calendarQuickActionModal');
    if (modal) modal.style.display = 'none';
}

function quickActionAbsen() {
    closeQuickActionModal();
    if (typeof openUserAbsenModal === 'function') openUserAbsenModal();
}

function quickActionIzin() {
    const d = window.selectedCalendarDate;
    closeQuickActionModal();
    openIzinModal();
    if (d) {
        const mEl = document.getElementById('izin-tgl-mulai');
        const sEl = document.getElementById('izin-tgl-selesai');
        if (mEl) mEl.value = d;
        if (sEl) sEl.value = d;
        if (typeof validateIzinDates === 'function') validateIzinDates();
    }
}

function quickActionCuti() {
    const d = window.selectedCalendarDate;
    closeQuickActionModal();
    openCutiModal();
    if (d) {
        const mEl = document.getElementById('cuti-tgl-mulai');
        const sEl = document.getElementById('cuti-tgl-selesai');
        if (mEl) mEl.value = d;
        if (sEl) sEl.value = d;
        if (typeof calcCutiDays === 'function') calcCutiDays();
    }
}

window.izinCutiRules = <?= json_encode($izin_cuti_rules ?? [], JSON_UNESCAPED_UNICODE); ?>;
window.izinApprovers = <?= json_encode($izin_approvers ?? ['atasan' => 'Atasan Langsung', 'ketua' => 'Ketua'], JSON_UNESCAPED_UNICODE); ?>;
window.userHariLibur = <?= json_encode(!empty($pegawai['hari_libur']) ? explode(',', $pegawai['hari_libur']) : ['Minggu']); ?>;

function onIzinKategoriChange() {
    const katEl = document.getElementById('izin-kategori-select');
    const jenisEl = document.getElementById('izin-jenis-select');
    if (!katEl || !jenisEl) return;
    const kat = katEl.value || 'Izin';
    const rules = window.izinCutiRules || {};

    let opts = '<option value="">-- Pilih Jenis --</option>';
    Object.keys(rules).forEach(nama => {
        if (rules[nama].kelompok === kat) {
            opts += `<option value="${nama}">${nama}</option>`;
        }
    });
    jenisEl.innerHTML = opts;
    onIzinJenisChange();
}

function onIzinJenisChange() {
    const jenisEl = document.getElementById('izin-jenis-select');
    const infoEl = document.getElementById('izin-rule-info');
    const fileLabel = document.getElementById('izin-lampiran-label');
    const fileInput = document.getElementById('izin-file-lampiran');
    const fileHelp = document.getElementById('izin-lampiran-help');
    if (!jenisEl) return;

    const val = jenisEl.value;
    const rule = (window.izinCutiRules || {})[val];

    if (!rule) {
        if (infoEl) infoEl.style.display = 'none';
        if (fileLabel) fileLabel.innerText = 'Lampiran / File (Opsional)';
        if (fileInput) fileInput.required = false;
        if (fileHelp) fileHelp.innerText = 'Format: PDF/JPG/PNG (Maks 2MB).';
        return;
    }

    if (fileInput) fileInput.required = Boolean(rule.wajib_lampiran);
    if (fileLabel) {
        fileLabel.innerHTML = rule.wajib_lampiran
            ? `Lampiran (${rule.label_lampiran}) <span style="color:#d32f2f;">*</span>`
            : `Lampiran / File (Opsional)`;
    }
    if (fileHelp) {
        fileHelp.innerText = rule.wajib_lampiran
            ? `Wajib unggah ${rule.label_lampiran} (PDF/JPG/PNG, Maks 2MB).`
            : 'Format: PDF/JPG/PNG (Maks 2MB).';
    }

    const saldoBox = document.getElementById('izin-saldo-cuti-box');
    const saldoVal = document.getElementById('izin-sisa-cuti-val');
    if (saldoBox) {
        saldoBox.style.display = (rule && rule.potong_saldo) ? 'flex' : 'none';
        if (saldoVal) saldoVal.innerText = window.userSisaCuti || 0;
    }

    if (infoEl) {
        if (rule.maks_hari_kerja) {
            infoEl.innerHTML = `<i class="fas fa-circle-info"></i> Maksimal <strong>${rule.maks_hari_kerja} hari kerja</strong>`;
            infoEl.style.display = 'block';
        } else {
            infoEl.style.display = 'none';
        }
    }
    validateIzinWorkingDays();
}

function countWorkingDays(startStr, endStr) {
    if (!startStr || !endStr) return 0;
    const s = new Date(startStr + 'T00:00:00');
    const e = new Date(endStr + 'T00:00:00');
    if (e < s) return 0;
    const holidays = window.userHariLibur || ['Minggu'];
    const dayMap = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    let count = 0;
    for (let d = new Date(s); d <= e; d.setDate(d.getDate() + 1)) {
        if (!holidays.includes(dayMap[d.getDay()])) count++;
    }
    return count;
}

function validateIzinWorkingDays() {
    const jenisEl = document.getElementById('izin-jenis-select');
    const startEl = document.getElementById('izin-tgl-mulai');
    const endEl = document.getElementById('izin-tgl-selesai');
    const alertEl = document.getElementById('izin-date-conflict-alert');
    const btn = document.getElementById('btn-submit-izin');
    if (!jenisEl || !startEl || !endEl) return true;

    const val = jenisEl.value;
    const rule = (window.izinCutiRules || {})[val];
    const workDays = countWorkingDays(startEl.value, endEl.value);
    const jmlEl = document.getElementById('izin-jumlah-hari');
    if (jmlEl) jmlEl.value = workDays + ' Hari';
    if (!rule || workDays <= 0) {
        if (alertEl) alertEl.style.display = 'none';
        if (btn) btn.disabled = false;
        return true;
    }

    if (rule.maks_hari_kerja && workDays > rule.maks_hari_kerja) {
        if (alertEl) {
            alertEl.innerHTML = `<i class="fas fa-exclamation-circle"></i> Melebihi batas maksimal <strong>${rule.maks_hari_kerja} hari kerja</strong> (dipilih ${workDays} hari kerja).`;
            alertEl.style.display = 'block';
        }
        if (btn) btn.disabled = true;
        return false;
    }
    if (rule.potong_saldo && workDays > (window.userSisaCuti || 0)) {
        if (alertEl) {
            alertEl.innerHTML = `<i class="fas fa-exclamation-circle"></i> Sisa saldo Cuti Tahunan tidak mencukupi (${workDays} hari kerja > ${window.userSisaCuti || 0} hari).`;
            alertEl.style.display = 'block';
        }
        if (btn) btn.disabled = true;
        return false;
    }
    if (alertEl) alertEl.style.display = 'none';
    if (typeof updateIzinSubmitState === 'function') updateIzinSubmitState();
    return true;
}

function updateIzinSubmitState() {
    const btn = document.getElementById('btn-submit-izin');
    if (!btn) return;
    const jenisEl = document.getElementById('izin-jenis-select');
    const startEl = document.getElementById('izin-tgl-mulai');
    const endEl = document.getElementById('izin-tgl-selesai');
    const ketEl = document.getElementById('izin-keterangan-input');
    const fileEl = document.getElementById('izin-file-lampiran');

    const val = jenisEl ? jenisEl.value : '';
    const rule = (window.izinCutiRules || {})[val];
    const workDays = countWorkingDays(startEl?.value, endEl?.value);
    const hasKet = Boolean(ketEl && ketEl.value.trim().length > 0);
    const hasFile = Boolean(fileEl && fileEl.files && fileEl.files.length > 0);

    let valid = Boolean(val && rule && startEl?.value && endEl?.value && workDays > 0 && hasKet);
    if (valid && rule.wajib_lampiran && !hasFile) valid = false;
    if (valid && rule.maks_hari_kerja && workDays > rule.maks_hari_kerja) valid = false;
    if (valid && rule.potong_saldo && workDays > (window.userSisaCuti || 0)) valid = false;

    btn.disabled = !valid;
    btn.style.opacity = valid ? '1' : '0.55';
    btn.style.cursor = valid ? 'pointer' : 'not-allowed';
}

function openIzinModal(defaultKategori = 'Izin') {
    if (window.hasPendingIzin && false) {
        if (typeof showAlert === 'function') {
            showAlert('Pengajuan Dibatasi', 'Anda masih memiliki permohonan yang berstatus Pending. Tunggu keputusan admin terlebih dahulu.', 'warning');
        } else {
            alert('Anda masih memiliki permohonan yang berstatus Pending.');
        }
        return;
    }
    if (typeof updateIzinFormPendingState === 'function') {
        updateIzinFormPendingState();
    }
    const katEl = document.getElementById('izin-kategori-select');
    if (katEl) {
        katEl.value = (defaultKategori === 'Cuti') ? 'Cuti' : 'Izin';
        onIzinKategoriChange();
    }
    var modal = document.getElementById('userIzinModal');
    if (modal) {
        modal.style.display = 'flex';
        modal.style.alignItems = 'center';
        modal.style.justifyContent = 'center';
        if (typeof validateIzinDates === 'function') validateIzinDates();
        validateIzinWorkingDays();
    }
}

function closeIzinModal() {
    var modal = document.getElementById('userIzinModal');
    if (modal) {
        modal.style.display = 'none';
    }
}

function openCutiModal() {
    openIzinModal('Cuti');
}

function closeCutiModal() {
    var modal = document.getElementById('userCutiModal');
    if (modal) {
        modal.style.display = 'none';
    }
}

// ==========================================
// ==========================================
// LOGIKA PRESENSI BERBASIS LOKASI & MAP (GPS WAJIB)
// ==========================================
let userAbsenMap = null;
let userAbsenMarker = null;
let campusCircles = [];
let isGpsLocked = false;
let userAbsenClockTimer = null;

<?php
$primaryLoc = !empty($lokasi_list) ? $lokasi_list[0] : null;
$defaultLat = $primaryLoc['latitude'] ?? -7.801194;
$defaultLng = $primaryLoc['longitude'] ?? 110.364917;
$defaultRadius = $primaryLoc['radius_meter'] ?? 150;
$defaultLocName = $primaryLoc['nama_lokasi'] ?? 'Kampus Utama STIT Madani';
?>

// Titik Kampus Utama & Daftar Lokasi Aktif dari Database
const KAMPUS_LAT = <?= (float)$defaultLat; ?>;
const KAMPUS_LNG = <?= (float)$defaultLng; ?>;
const KAMPUS_RADIUS = <?= (int)$defaultRadius; ?>;
const KAMPUS_NAME = "<?= addslashes(htmlspecialchars($defaultLocName)); ?>";
const LOKASI_AKTIF = <?= json_encode(array_map(function($l) {
    return [
        'id'     => (int)($l['id_lokasi'] ?? 0),
        'nama'   => (string)($l['nama_lokasi'] ?? ''),
        'lat'    => (float)($l['latitude'] ?? 0),
        'lng'    => (float)($l['longitude'] ?? 0),
        'radius' => (int)($l['radius_meter'] ?? 150)
    ];
}, !empty($lokasi_list) ? $lokasi_list : []), JSON_INVALID_UTF8_SUBSTITUTE) ?: '[]'; ?>;

function updateAbsenLiveClock() {
    const waktuEl = document.getElementById('absen-waktu');
    if (!waktuEl) return;
    const now = new Date();
    const h = String(now.getHours()).padStart(2, '0');
    const m = String(now.getMinutes()).padStart(2, '0');
    const s = String(now.getSeconds()).padStart(2, '0');
    waktuEl.value = `${h}:${m}:${s} WIB`;
}

function startAbsenLiveClock() {
    updateAbsenLiveClock();
    if (userAbsenClockTimer) clearInterval(userAbsenClockTimer);
    userAbsenClockTimer = setInterval(updateAbsenLiveClock, 1000);
}

function stopAbsenLiveClock() {
    if (userAbsenClockTimer) {
        clearInterval(userAbsenClockTimer);
        userAbsenClockTimer = null;
    }
}

/**
 * Reset Total Status & Koordinat GPS
 * Selalu dipanggil saat modal dibuka, ditutup, dan sesudah submit berhasil.
 */
function resetUserGpsState() {
    isGpsLocked = false;
    const latInput = document.getElementById('user-loc-lat');
    const longInput = document.getElementById('user-loc-long');
    const statusEl = document.getElementById('user-geo-status');
    const iconEl = document.getElementById('user-geo-icon');
    const badgeEl = document.getElementById('user-distance-badge');
    const btnSubmit = document.getElementById('btn-submit-absen');

    // 1. Kosongkan nilai koordinat GPS
    if (latInput) latInput.value = '';
    if (longInput) longInput.value = '';

    // 2. Kunci tombol submit presensi
    if (btnSubmit) {
        btnSubmit.disabled = true;
        btnSubmit.style.opacity = '0.6';
        btnSubmit.style.cursor = 'not-allowed';
        btnSubmit.style.background = '#0d3b38';
        btnSubmit.innerHTML = '<i class="fas fa-lock"></i> Menunggu GPS';
    }

    // 3. Reset Status Bar
    if (iconEl) {
        iconEl.className = 'fas fa-circle-exclamation';
        iconEl.style.color = '#f57c00';
    }
    if (statusEl) {
        statusEl.innerText = 'Menunggu sinyal GPS...';
        statusEl.style.color = '#555';
    }
    if (badgeEl) {
        badgeEl.style.background = '#f5f5f5';
        badgeEl.style.color = '#757575';
        badgeEl.style.borderColor = '#ddd';
        badgeEl.innerHTML = '<i class="fas fa-location-dot"></i> Belum Terkunci';
    }

    // 4. Kembalikan marker posisi map ke default
    if (userAbsenMarker && userAbsenMap) {
        userAbsenMarker.setLatLng([KAMPUS_LAT, KAMPUS_LNG]);
        if (campusCircles.length > 1) {
            const group = L.featureGroup(campusCircles);
            userAbsenMap.fitBounds(group.getBounds().pad(0.2));
        } else {
            userAbsenMap.setView([KAMPUS_LAT, KAMPUS_LNG], 16);
        }
        userAbsenMarker.bindPopup('<b>Titik Kampus</b><br>Menunggu sinyal GPS...').openPopup();
    }
}

function focusCampusLocation(lat, lng) {
    if (!userAbsenMap) return;
    userAbsenMap.setView([lat, lng], 17, { animate: true });
}

function openUserAbsenModal() {
    if (window.isIzinCutiToday) {
        if (typeof showAlert === 'function') {
            showAlert('Presensi Dinonaktifkan', 'Hari ini Anda tercatat sedang ' + (window.todayStatusText || 'Cuti/Izin') + ' resmi (Approved). Presensi mandiri dinonaktifkan untuk menjaga validitas data.', 'warning');
        } else {
            alert('Hari ini Anda tercatat sedang ' + (window.todayStatusText || 'Cuti/Izin') + ' resmi (Approved). Presensi mandiri dinonaktifkan.');
        }
        return;
    }
    if (window.isAbsenLengkap) {
        if (typeof showAlert === 'function') {
            showAlert('Presensi Lengkap', 'Presensi hari ini sudah lengkap (Masuk & Pulang telah tercatat).', 'info');
        } else {
            alert('Presensi hari ini sudah lengkap.');
        }
        return;
    }

    const modal = document.getElementById('userAbsenModal');
    if (!modal) {
        console.error('userAbsenModal tidak ditemukan di DOM');
        return;
    }
    
    // 1. Tampilkan modal langsung
    modal.classList.add('active');
    modal.style.display = 'flex';

    if (typeof toggleModal === 'function') {
        try { toggleModal('userAbsenModal', true); } catch (e) {}
    }

    // 2. Reset GPS & Kamera secara aman
    try { resetUserGpsState(); } catch (e) { console.warn('Reset GPS warning:', e); }
    try { resetCameraSlots(); } catch (e) { console.warn('Reset camera warning:', e); }

    try { startAbsenLiveClock(); } catch (e) {}

    const wibYmd = new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Jakarta',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit'
    }).format(new Date());
    const [wibY, wibM, wibD] = wibYmd.split('-');
    const tglInput = document.getElementById('absen-tanggal');
    if (tglInput) {
        tglInput.value = wibYmd;
    }
    const tglDisplay = document.getElementById('absen-tanggal-display');
    if (tglDisplay) {
        tglDisplay.value = `${wibD}-${wibM}-${wibY}`;
    }

    // Inisialisasi peta Leaflet & picu deteksi GPS perangkat
    setTimeout(() => {
        try { initUserAbsenMap(); } catch (e) { console.error('Map init error:', e); }
        try { detectUserLocationGps(); } catch (e) { console.error('GPS error:', e); }
        if (userAbsenMap) userAbsenMap.invalidateSize();
    }, 250);
}

function closeUserAbsenModal() {
    try { stopAbsenLiveClock(); } catch (e) {}
    try { stopAllCameras(); } catch (e) {}
    try { resetUserGpsState(); } catch (e) {}

    const modal = document.getElementById('userAbsenModal');
    if (modal) {
        modal.classList.remove('active');
        modal.style.display = 'none';
    }
    if (typeof toggleModal === 'function') {
        try { toggleModal('userAbsenModal', false); } catch (e) {}
    }
}

function initUserAbsenMap() {
    const mapContainer = document.getElementById('user-absen-map');
    if (!mapContainer || typeof L === 'undefined') return;

    if (!userAbsenMap) {
        userAbsenMap = L.map('user-absen-map').setView([KAMPUS_LAT, KAMPUS_LNG], 16);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(userAbsenMap);

        // Gambar lingkaran radius untuk semua lokasi resmi yang aktif
        const targets = (Array.isArray(LOKASI_AKTIF) && LOKASI_AKTIF.length > 0)
            ? LOKASI_AKTIF
            : [{ nama: KAMPUS_NAME, lat: KAMPUS_LAT, lng: KAMPUS_LNG, radius: KAMPUS_RADIUS }];

        // Bersihkan layer sebelumnya jika ada
        campusCircles.forEach(c => {
            try { userAbsenMap.removeLayer(c); } catch(e){}
        });
        campusCircles = [];

        targets.forEach(loc => {
            const circle = L.circle([loc.lat, loc.lng], {
                color: '#0d3b38',
                fillColor: '#80cbc4',
                fillOpacity: 0.22,
                radius: loc.radius
            }).addTo(userAbsenMap).bindPopup(`<b>${loc.nama}</b><br>Area radius resmi: ${loc.radius} meter`);
            campusCircles.push(circle);
        });

        // Marker posisi user (awal di pusat kampus, menunggu sinyal GPS)
        userAbsenMarker = L.marker([KAMPUS_LAT, KAMPUS_LNG], {
            draggable: false
        }).addTo(userAbsenMap).bindPopup('<b>Posisi Presensi</b><br>Menunggu sinyal GPS Anda...').openPopup();

        // Fit bounds agar semua kawasan terlihat jelas
        if (campusCircles.length > 1) {
            const group = L.featureGroup(campusCircles);
            userAbsenMap.fitBounds(group.getBounds().pad(0.2));
        }
    } else {
        userAbsenMap.invalidateSize();
        if (campusCircles.length > 1) {
            const group = L.featureGroup(campusCircles);
            userAbsenMap.fitBounds(group.getBounds().pad(0.2));
        }
    }
}

/**
 * Handle ketika GPS gagal / izin ditolak / tidak tersedia
 */
function handleGpsError(message) {
    isGpsLocked = false;
    const latInput = document.getElementById('user-loc-lat');
    const longInput = document.getElementById('user-loc-long');
    const btnSubmit = document.getElementById('btn-submit-absen');
    const statusEl = document.getElementById('user-geo-status');
    const iconEl = document.getElementById('user-geo-icon');
    const badgeEl = document.getElementById('user-distance-badge');
    const btnDetect = document.getElementById('btn-detect-gps');

    if (btnDetect) {
        btnDetect.disabled = false;
        btnDetect.innerHTML = '<i class="fas fa-crosshairs"></i> Refresh Titik GPS';
    }

    if (latInput) latInput.value = '';
    if (longInput) longInput.value = '';

    if (btnSubmit) {
        btnSubmit.disabled = true;
        btnSubmit.style.opacity = '0.6';
        btnSubmit.style.cursor = 'not-allowed';
        btnSubmit.innerHTML = '<i class="fas fa-lock"></i> GPS Belum Aktif';
    }

    if (iconEl) {
        iconEl.className = 'fas fa-circle-xmark';
        iconEl.style.color = '#c62828';
    }
    if (statusEl) {
        statusEl.innerText = message;
        statusEl.style.color = '#c62828';
    }
    if (badgeEl) {
        badgeEl.style.background = '#ffebee';
        badgeEl.style.color = '#c62828';
        badgeEl.style.borderColor = '#ffcdd2';
        badgeEl.innerHTML = '<i class="fas fa-triangle-exclamation"></i> Gagal';
    }
}

/**
 * Deteksi Posisi GPS Perangkat User (Wajib Akurat)
 */
function detectUserLocationGps() {
    const statusEl = document.getElementById('user-geo-status');
    const iconEl = document.getElementById('user-geo-icon');
    const badgeEl = document.getElementById('user-distance-badge');
    const latInput = document.getElementById('user-loc-lat');
    const longInput = document.getElementById('user-loc-long');
    const btnSubmit = document.getElementById('btn-submit-absen');
    const btnDetect = document.getElementById('btn-detect-gps');

    isGpsLocked = false;
    if (latInput) latInput.value = '';
    if (longInput) longInput.value = '';
    if (btnSubmit) {
        btnSubmit.disabled = true;
        btnSubmit.style.opacity = '0.6';
        btnSubmit.style.cursor = 'not-allowed';
        btnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memvalidasi...';
    }
    if (btnDetect) {
        btnDetect.disabled = true;
        btnDetect.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mendeteksi...';
    }

    if (iconEl) {
        iconEl.className = 'fas fa-spinner fa-spin';
        iconEl.style.color = '#0d3b38';
    }
    if (statusEl) {
        statusEl.innerText = 'Mencari sinyal GPS perangkat Anda...';
        statusEl.style.color = '#0d3b38';
    }
    if (badgeEl) {
        badgeEl.style.background = '#fff3e0';
        badgeEl.style.color = '#b78103';
        badgeEl.style.borderColor = '#ffe0b2';
        badgeEl.innerHTML = '<i class="fas fa-clock"></i> Memproses';
    }

    if (!navigator.geolocation) {
        handleGpsError('Browser tidak mendukung Geolocation/GPS.');
        return;
    }

    navigator.geolocation.getCurrentPosition(
        (pos) => {
            if (btnDetect) {
                btnDetect.disabled = false;
                btnDetect.innerHTML = '<i class="fas fa-crosshairs"></i> Refresh Titik GPS';
            }

            const uLat = pos.coords.latitude;
            const uLng = pos.coords.longitude;
            const accuracy = pos.coords.accuracy ? Math.round(pos.coords.accuracy) : null;

            // Simpan koordinat riil GPS
            if (latInput) latInput.value = uLat.toFixed(6);
            if (longInput) longInput.value = uLng.toFixed(6);

            // Perbarui posisi marker pada peta
            if (userAbsenMap && userAbsenMarker) {
                const newLatLng = new L.LatLng(uLat, uLng);
                userAbsenMarker.setLatLng(newLatLng);
                userAbsenMap.panTo(newLatLng);
                userAbsenMarker.bindPopup(`<b>Posisi GPS</b><br>Lat: ${uLat.toFixed(6)}, Lng: ${uLng.toFixed(6)}${accuracy ? `<br>Akurasi: ±${accuracy}m` : ''}`).openPopup();
            }

            // Hitung jarak ke lokasi resmi kampus yang aktif
            let minDistance = Infinity;
            let matchedLoc = null;
            let isInRadius = false;

            const targets = (Array.isArray(LOKASI_AKTIF) && LOKASI_AKTIF.length > 0)
                ? LOKASI_AKTIF
                : [{ nama: KAMPUS_NAME, lat: KAMPUS_LAT, lng: KAMPUS_LNG, radius: KAMPUS_RADIUS }];

            targets.forEach(loc => {
                const dist = getDistanceMeters(uLat, uLng, loc.lat, loc.lng);
                if (dist < minDistance) {
                    minDistance = dist;
                    matchedLoc = loc;
                }
                if (dist <= loc.radius) {
                    isInRadius = true;
                    matchedLoc = loc;
                }
            });

            const roundDist = Math.round(minDistance);
            const locName = matchedLoc ? matchedLoc.nama : 'Area Kampus';

            isGpsLocked = true;

            if (isInRadius) {
                // Di dalam radius kampus
                if (btnSubmit) {
                    btnSubmit.disabled = false;
                    btnSubmit.style.opacity = '1';
                    btnSubmit.style.cursor = 'pointer';
                    btnSubmit.style.background = 'linear-gradient(180deg, #008B5E 0%, #096781 100%)';
                    btnSubmit.innerHTML = '<i class="fas fa-check"></i> Simpan';
                }

                if (iconEl) {
                    iconEl.className = 'fas fa-circle-check';
                    iconEl.style.color = '#14544f';
                }
                if (statusEl) {
                    statusEl.innerHTML = `Terdeteksi di <b>${locName}</b> (~${roundDist}m)`;
                    statusEl.style.color = '#14544f';
                }
                if (badgeEl) {
                    badgeEl.style.background = '#e4f1ef';
                    badgeEl.style.color = '#14544f';
                    badgeEl.style.borderColor = '#c8e6c9';
                    badgeEl.innerHTML = '<i class="fas fa-check"></i> Dalam Radius';
                }
            } else {
                // Di luar radius kampus: Presensi berstatus Dinas Luar
                if (btnSubmit) {
                    btnSubmit.disabled = false;
                    btnSubmit.style.opacity = '1';
                    btnSubmit.style.cursor = 'pointer';
                    btnSubmit.style.background = 'linear-gradient(180deg, #008B5E 0%, #096781 100%)';
                    btnSubmit.innerHTML = '<i class="fas fa-check"></i> Simpan';
                }

                if (iconEl) {
                    iconEl.className = 'fas fa-briefcase';
                    iconEl.style.color = '#1d7068';
                }
                if (statusEl) {
                    statusEl.innerHTML = `Di luar area <b>${locName}</b> (~${roundDist}m)`;
                    statusEl.style.color = '#0d3b38';
                }
                if (badgeEl) {
                    badgeEl.style.background = '#e4f1ef';
                    badgeEl.style.color = '#0d3b38';
                    badgeEl.style.borderColor = '#90caf9';
                    badgeEl.innerHTML = '<i class="fas fa-briefcase"></i> Dinas Luar';
                }
            }
        },
        (err) => {
            let errMsg = 'Izin lokasi tidak diberikan atau GPS belum aktif.';
            if (err.code === 1) { // PERMISSION_DENIED
                errMsg = 'Izin lokasi ditolak. Silakan izinkan akses lokasi pada peramban.';
            } else if (err.code === 2) { // POSITION_UNAVAILABLE
                errMsg = 'Sinyal lokasi tidak tersedia.';
            } else if (err.code === 3) { // TIMEOUT
                errMsg = 'Waktu permintaan lokasi habis. Silakan klik Refresh Titik GPS.';
            }
            handleGpsError(errMsg);
        },
        { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
    );
}

function getDistanceMeters(lat1, lon1, lat2, lon2) {
    const R = 6371e3;
    const phi1 = lat1 * Math.PI / 180;
    const phi2 = lat2 * Math.PI / 180;
    const deltaPhi = (lat2 - lat1) * Math.PI / 180;
    const deltaLambda = (lon2 - lon1) * Math.PI / 180;

    const a = Math.sin(deltaPhi / 2) * Math.sin(deltaPhi / 2) +
              Math.cos(phi1) * Math.cos(phi2) *
              Math.sin(deltaLambda / 2) * Math.sin(deltaLambda / 2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    return R * c;
}

// ==========================================
// KAMERA DUAL (DEPAN & BELAKANG) PRESENSI GPS
// ==========================================
let streamDepan = null;
let streamBelakang = null;

async function startCamera(type) {
    const isFront = (type === 'depan');
    const otherType = isFront ? 'belakang' : 'depan';
    const videoEl = document.getElementById(isFront ? 'video-depan' : 'video-belakang');
    const imgEl = document.getElementById(isFront ? 'img-preview-depan' : 'img-preview-belakang');
    const placeholderEl = document.getElementById(isFront ? 'placeholder-depan' : 'placeholder-belakang');
    const badgeEl = document.getElementById(isFront ? 'badge-depan-ready' : 'badge-belakang-ready');
    const btnStart = document.getElementById(isFront ? 'btn-start-depan' : 'btn-start-belakang');
    const btnSnap = document.getElementById(isFront ? 'btn-snap-depan' : 'btn-snap-belakang');
    const btnRetake = document.getElementById(isFront ? 'btn-retake-depan' : 'btn-retake-belakang');

    // Wajib bergantian: matikan kamera slot lain yang sedang aktif agar tidak bentrok di HP
    if ((isFront && streamBelakang) || (!isFront && streamDepan)) {
        stopCamera(otherType);
        const oVideo = document.getElementById(`video-${otherType}`);
        const oImg = document.getElementById(`img-preview-${otherType}`);
        const oPh = document.getElementById(`placeholder-${otherType}`);
        const oBadge = document.getElementById(`badge-${otherType}-ready`);
        const oStart = document.getElementById(`btn-start-${otherType}`);
        const oSnap = document.getElementById(`btn-snap-${otherType}`);
        const oRetake = document.getElementById(`btn-retake-${otherType}`);
        const oData = document.getElementById(`foto-${otherType}-data`);
        const hasPhoto = Boolean(oData && oData.value);

        if (oVideo) { oVideo.srcObject = null; oVideo.style.display = 'none'; }
        if (oSnap) oSnap.style.display = 'none';
        if (hasPhoto) {
            if (oImg) oImg.style.display = 'block';
            if (oBadge) oBadge.style.display = 'inline-block';
            if (oRetake) oRetake.style.display = 'inline-flex';
            if (oStart) oStart.style.display = 'none';
            if (oPh) oPh.style.display = 'none';
        } else {
            if (oImg) oImg.style.display = 'none';
            if (oBadge) oBadge.style.display = 'none';
            if (oRetake) oRetake.style.display = 'none';
            if (oStart) { oStart.disabled = false; oStart.innerHTML = '<i class="fas fa-video"></i> Buka Kamera'; oStart.style.display = 'inline-flex'; }
            if (oPh) oPh.style.display = 'block';
        }
    }

    // Hentikan stream yang sedang berjalan untuk slot ini jika ada
    stopCamera(type);

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        alert('Browser Anda tidak mendukung akses kamera langsung. Silakan gunakan peramban modern yang mendukung fitur kamera.');
        return;
    }

    if (btnStart) {
        btnStart.disabled = true;
        btnStart.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Membuka...';
    }

    let stream = null;
    const constraintsPrimary = {
        video: {
            facingMode: isFront ? 'user' : { ideal: 'environment' },
            width: { ideal: 640 },
            height: { ideal: 480 }
        },
        audio: false
    };

    try {
        stream = await navigator.mediaDevices.getUserMedia(constraintsPrimary);
    } catch (e1) {
        console.warn('Gagal dengan facingMode, mencoba constraint fallback...', e1);
        try {
            // Fallback tanpa facingMode spesifik (berguna di perangkat laptop / webcam standar)
            stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
        } catch (e2) {
            console.error('Kamera gagal diakses:', e2);
            if (btnStart) {
                btnStart.disabled = false;
                btnStart.innerHTML = '<i class="fas fa-video"></i> Buka Kamera';
            }
            alert('Tidak dapat mengakses kamera: ' + (e2.message || 'Izin kamera ditolak') + '.\nSilakan periksa izin akses kamera di pengaturan peramban perangkat Anda.');
            return;
        }
    }

    if (isFront) {
        streamDepan = stream;
    } else {
        streamBelakang = stream;
    }

    if (videoEl) {
        videoEl.srcObject = stream;
        videoEl.style.display = 'block';
        try { await videoEl.play(); } catch(err){}
    }
    if (imgEl) imgEl.style.display = 'none';
    if (placeholderEl) placeholderEl.style.display = 'none';
    if (badgeEl) badgeEl.style.display = 'none';

    if (btnStart) {
        btnStart.disabled = false;
        btnStart.style.display = 'none';
    }
    if (btnRetake) btnRetake.style.display = 'none';
    if (btnSnap) btnSnap.style.display = 'inline-flex';
}

function capturePhoto(type) {
    const isFront = (type === 'depan');
    const videoEl = document.getElementById(isFront ? 'video-depan' : 'video-belakang');
    const imgEl = document.getElementById(isFront ? 'img-preview-depan' : 'img-preview-belakang');
    const placeholderEl = document.getElementById(isFront ? 'placeholder-depan' : 'placeholder-belakang');
    const badgeEl = document.getElementById(isFront ? 'badge-depan-ready' : 'badge-belakang-ready');
    const btnSnap = document.getElementById(isFront ? 'btn-snap-depan' : 'btn-snap-belakang');
    const btnRetake = document.getElementById(isFront ? 'btn-retake-depan' : 'btn-retake-belakang');
    const hiddenInput = document.getElementById(isFront ? 'foto-depan-data' : 'foto-belakang-data');

    if (!videoEl || !videoEl.videoWidth) {
        alert('Tunggu hingga video kamera aktif sebelum mengambil foto.');
        return;
    }

    const canvas = document.createElement('canvas');
    canvas.width = videoEl.videoWidth || 640;
    canvas.height = videoEl.videoHeight || 480;
    const ctx = canvas.getContext('2d');

    if (isFront) {
        // Efek cermin untuk selfie depan agar terlihat natural
        ctx.translate(canvas.width, 0);
        ctx.scale(-1, 1);
    }
    ctx.drawImage(videoEl, 0, 0, canvas.width, canvas.height);

    const dataUrl = canvas.toDataURL('image/jpeg', 0.85);

    if (hiddenInput) hiddenInput.value = dataUrl;

    if (imgEl) {
        imgEl.src = dataUrl;
        imgEl.style.display = 'block';
    }
    if (videoEl) videoEl.style.display = 'none';
    if (placeholderEl) placeholderEl.style.display = 'none';
    if (badgeEl) badgeEl.style.display = 'inline-block';

    if (btnSnap) btnSnap.style.display = 'none';
    if (btnRetake) btnRetake.style.display = 'inline-flex';

    // Matikan stream kamera setelah foto berhasil diambil untuk hemat baterai
    stopCamera(type);
}

function stopCamera(type) {
    const isFront = (type === 'depan');
    const activeStream = isFront ? streamDepan : streamBelakang;
    if (activeStream) {
        try {
            activeStream.getTracks().forEach(track => track.stop());
        } catch (e) {}
    }
    if (isFront) streamDepan = null;
    else streamBelakang = null;
}

function stopAllCameras() {
    stopCamera('depan');
    stopCamera('belakang');
}

function resetCameraSlots() {
    stopAllCameras();

    ['depan', 'belakang'].forEach(type => {
        const isFront = (type === 'depan');
        const hiddenInput = document.getElementById(isFront ? 'foto-depan-data' : 'foto-belakang-data');
        const imgEl = document.getElementById(isFront ? 'img-preview-depan' : 'img-preview-belakang');
        const videoEl = document.getElementById(isFront ? 'video-depan' : 'video-belakang');
        const placeholderEl = document.getElementById(isFront ? 'placeholder-depan' : 'placeholder-belakang');
        const badgeEl = document.getElementById(isFront ? 'badge-depan-ready' : 'badge-belakang-ready');
        const btnStart = document.getElementById(isFront ? 'btn-start-depan' : 'btn-start-belakang');
        const btnSnap = document.getElementById(isFront ? 'btn-snap-depan' : 'btn-snap-belakang');
        const btnRetake = document.getElementById(isFront ? 'btn-retake-depan' : 'btn-retake-belakang');

        if (hiddenInput) hiddenInput.value = '';
        if (imgEl) {
            imgEl.src = '';
            imgEl.style.display = 'none';
        }
        if (videoEl) {
            videoEl.srcObject = null;
            videoEl.style.display = 'none';
        }
        if (placeholderEl) placeholderEl.style.display = 'block';
        if (badgeEl) badgeEl.style.display = 'none';
        if (btnStart) {
            btnStart.style.display = 'inline-flex';
            btnStart.disabled = false;
        }
        if (btnSnap) btnSnap.style.display = 'none';
        if (btnRetake) btnRetake.style.display = 'none';
    });
}

function submitUserAbsenForm() {
    <?php if ($isIzinCutiToday): ?>
    const warnIzin = 'Hari ini Anda tercatat sedang <?= $todayStatus; ?> resmi (Approved). Anda tidak dapat melakukan presensi mandiri.';
    if (typeof showAlert === 'function') {
        showAlert('Presensi Dinonaktifkan', warnIzin, 'warning');
    } else {
        alert(warnIzin);
    }
    return;
    <?php endif; ?>

    const tgl = document.getElementById('absen-tanggal')?.value;
    const kategori = document.getElementById('absen-kategori')?.value;
    const lat = document.getElementById('user-loc-lat')?.value;
    const lng = document.getElementById('user-loc-long')?.value;
    const catatan = document.getElementById('absen-catatan')?.value || '';
    const btn = document.getElementById('btn-submit-absen');

    if (!tgl || !kategori) {
        if (typeof showAlert === 'function') showAlert('Peringatan', 'Tanggal dan Kategori Absen wajib dipilih.', 'warning');
        else alert('Tanggal dan Kategori Absen wajib dipilih.');
        return;
    }

    // Validasi WAJIB GPS Aktif & Terkunci
    if (!lat || !lng || !isGpsLocked) {
        const warnGps = 'Presensi wajib menggunakan sinyal GPS aktif perangkat Anda. Silakan aktifkan GPS lalu klik Refresh Titik GPS.';
        if (typeof showAlert === 'function') {
            showAlert('GPS Wajib Diaktifkan', warnGps, 'warning');
        } else {
            alert(warnGps);
        }
        return;
    }

    const fotoDepan = document.getElementById('foto-depan-data')?.value || '';
    const fotoBelakang = document.getElementById('foto-belakang-data')?.value || '';

    // Validasi WAJIB Foto Kamera Depan (Selfie)
    if (!fotoDepan) {
        const warnFotoDepan = 'Foto selfie kamera depan wajib diambil sebelum menyimpan presensi.';
        if (typeof showAlert === 'function') {
            showAlert('Foto Depan Wajib', warnFotoDepan, 'warning');
        } else {
            alert(warnFotoDepan);
        }
        return;
    }

    // Validasi WAJIB Foto Kamera Belakang (Suasana Lingkungan)
    if (!fotoBelakang) {
        const warnFotoBelakang = 'Foto suasana/lokasi kamera belakang wajib diambil sebelum menyimpan presensi.';
        if (typeof showAlert === 'function') {
            showAlert('Foto Belakang Wajib', warnFotoBelakang, 'warning');
        } else {
            alert(warnFotoBelakang);
        }
        return;
    }

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
    }

    const formData = new FormData();
    const waktu = document.getElementById('absen-waktu')?.value || '';
    formData.append('tanggal', tgl);
    formData.append('waktu', waktu);
    formData.append('kategori', kategori);
    formData.append('latitude', lat);
    formData.append('longitude', lng);
    formData.append('catatan', catatan);
    formData.append('foto_depan', fotoDepan);
    formData.append('foto_belakang', fotoBelakang);

    if (typeof showLoading === 'function') showLoading();

    fetch(getBaseUrl() + 'index.php?url=dashboard/submit_presensi_lokasi', {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(async (res) => {
        const isJson = res.headers.get('content-type')?.includes('application/json');
        const data = isJson ? await res.json() : null;
        if (!res.ok) {
            throw new Error(data?.message || 'HTTP ' + res.status);
        }
        return data;
    })
    .then((res) => {
        if (typeof hideLoading === 'function') hideLoading();

        if (res && res.success) {
            // ==========================================
            // RESET GPS & KAMERA SETELAH PRESENSI BERHASIL
            // ==========================================
            stopAllCameras();
            resetCameraSlots();
            resetUserGpsState();
            closeUserAbsenModal();

            const successText = res.message || `Presensi ${kategori === 'masuk' ? 'Masuk' : 'Pulang'} berhasil dicatat.`;
            if (typeof showAlert === 'function') {
                showAlert('Presensi Berhasil', successText, 'success');
            } else {
                alert(successText);
            }
            sessionStorage.setItem('activePage', 'user-presensi');
            window.location.hash = 'user-presensi';
            setTimeout(() => window.location.reload(), 1500);
        } else {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-check"></i> Simpan';
            }
            const warnText = res?.message || 'Presensi tidak dapat diproses.';
            if (typeof showAlert === 'function') {
                showAlert('Presensi Ditolak', warnText, 'warning');
            } else {
                alert(warnText);
            }
        }
    })
    .catch((err) => {
        if (typeof hideLoading === 'function') hideLoading();
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-check"></i> Simpan';
        }
        if (typeof showAlert === 'function') {
            showAlert('Gagal', err.message || 'Gagal menghubungi server.', 'error');
        } else {
            alert('Gagal: ' + err.message);
        }
    });
}
</script>

<!-- MODAL BARCODE IDENTITAS & SCAN ABSENSI -->
<div id="modalUserBarcode" class="modal-overlay" style="display: none; z-index: 2100;">
    <div class="modal-content" style="max-width: 420px; width: 92%; border-radius: 16px; overflow: hidden;">
        <div class="modal-header" style="background: linear-gradient(135deg, #0d3b38, #14544f); color: #fff; padding: 14px 18px; display: flex; justify-content: space-between; align-items: center;">
            <h4 style="margin: 0; font-size: 0.95rem; font-weight: 700; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-qrcode"></i> Barcode Pegawai
            </h4>
            <button type="button" class="btn-close-modal" onclick="closeUserBarcodeModal()" style="color: #fff; background: transparent; border: none; font-size: 1.3rem; cursor: pointer;">&times;</button>
        </div>
        <div class="modal-body" style="padding: 16px 18px;">
            <div style="display: flex; gap: 8px; margin-bottom: 16px; background: #f1f5f4; padding: 4px; border-radius: 10px;">
                <button type="button" id="btnTabQrIdentitas" onclick="switchBarcodeTab('identitas')" style="flex: 1; padding: 8px 10px; border: none; border-radius: 8px; font-size: 0.8rem; font-weight: 600; cursor: pointer; background: #008B5E; color: #fff;">
                    <i class="fas fa-id-card"></i> QR Identitas
                </button>
                <button type="button" id="btnTabQrScan" onclick="switchBarcodeTab('scan')" style="flex: 1; padding: 8px 10px; border: none; border-radius: 8px; font-size: 0.8rem; font-weight: 600; cursor: pointer; background: transparent; color: #334e4c;">
                    <i class="fas fa-camera"></i> Scan Absensi
                </button>
            </div>

            <div id="tabQrIdentitas" style="text-align: center;">
                <div id="userQrCodeBox" style="display: inline-flex; padding: 20px; background: #fff; border: 1.5px solid #dbe6e4; border-radius: 12px; margin-bottom: 12px;"></div>
                <div style="font-weight: 700; font-size: 0.9rem; color: #143836;"><?= htmlspecialchars((string) ($user_name ?? 'Pengguna'), ENT_QUOTES, 'UTF-8'); ?></div>
                <div style="font-size: 0.78rem; color: #64748b; margin-top: 2px;">NIP: <?= htmlspecialchars((string) ($pegawai['nip'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></div>
            </div>

            <div id="tabQrScan" style="display: none; text-align: center; padding: 28px 10px;">
                <button type="button" class="btn-save" onclick="openUserCameraModal()" style="padding: 12px 24px; font-size: 0.86rem; border-radius: 10px; display: inline-flex; align-items: center; gap: 8px; background: #008B5E; color: #fff; border: none; cursor: pointer;">
                    <i class="fas fa-camera"></i> Buka Kamera
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL POP UP CAMERA VIEW PEGAWAI (FULL SCREEN MOBILE) -->
<style>
    .user-cam-dialog {
        width: 94%;
        max-width: 520px;
        border-radius: 16px;
        overflow: hidden;
        background: #0b1615;
        display: flex;
        flex-direction: column;
        box-shadow: 0 24px 56px rgba(0, 0, 0, 0.45);
    }
    .user-cam-viewport {
        position: relative;
        width: 100%;
        height: 380px;
        background: #000;
        overflow: hidden;
    }
    #userQrReader {
        width: 100%;
        height: 100%;
    }
    #userQrReader video {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    @media (max-width: 768px) {
        #modalUserCamera {
            padding: 0 !important;
        }
        #modalUserCamera .user-cam-dialog {
            width: 100vw !important;
            max-width: 100vw !important;
            height: 100dvh !important;
            max-height: 100dvh !important;
            border-radius: 0 !important;
            margin: 0 !important;
        }
        #modalUserCamera .user-cam-viewport {
            flex: 1 1 auto !important;
            height: auto !important;
        }
    }
</style>
<div id="modalUserCamera" class="modal-overlay" style="display: none; z-index: 2200; background: rgba(0, 0, 0, 0.85);">
    <div class="user-cam-dialog">
        <div class="modal-header" style="background: #0d3b38; color: #fff; padding: 12px 16px; display: flex; justify-content: space-between; align-items: center; gap: 8px;">
            <h4 style="margin: 0; font-size: 0.92rem; color: #fff; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-qrcode"></i> Scan QR Absensi
            </h4>
            <div style="display: flex; align-items: center; gap: 8px;">
                <button type="button" id="btnSwitchUserCam" onclick="switchUserCamera()" style="display: none; align-items: center; gap: 5px; padding: 6px 10px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.28); background: rgba(255,255,255,0.14); color: #fff; font-size: 0.74rem; cursor: pointer;">
                    <i class="fas fa-sync-alt"></i> Ganti
                </button>
                <button type="button" class="btn-close-modal" onclick="closeUserCameraModal()" style="color: #fff; background: transparent; border: none; font-size: 1.4rem; line-height: 1; cursor: pointer;">&times;</button>
            </div>
        </div>
        <div class="user-cam-viewport">
            <div id="userQrReader"></div>
            <div style="pointer-events: none; position: absolute; inset: 0; display: flex; align-items: center; justify-content: center;">
                <div style="width: 66%; max-width: 260px; aspect-ratio: 1 / 1; border: 2px solid rgba(0, 230, 140, 0.9); border-radius: 14px; box-shadow: 0 0 0 9999px rgba(0, 0, 0, 0.32);"></div>
            </div>
            <div id="userQrScanStatus" style="position: absolute; bottom: 18px; left: 50%; transform: translateX(-50%); width: calc(100% - 32px); max-width: 340px; text-align: center; font-size: 0.78rem; color: #fff; background: rgba(11, 22, 21, 0.82); border: 1px solid rgba(255,255,255,0.16); border-radius: 10px; padding: 8px 12px; font-weight: 600;">Membuka kamera...</div>
        </div>
    </div>
</div>

<script src="<?= legacy_sdm_url('js/qrcode.min.js'); ?>?v=<?= @filemtime(public_path('assets/sdm/js/qrcode.min.js')) ?: '1'; ?>"></script>
<script src="<?= legacy_sdm_url('js/jsqr.min.js'); ?>?v=<?= @filemtime(public_path('assets/sdm/js/jsqr.min.js')) ?: '1'; ?>"></script>
<script>
<?php
$qrPegawaiId = (int) ($pegawai['id_pegawai'] ?? ($_SESSION['id_pegawai'] ?? 0));
$qrPegawaiNip = (string) ($pegawai['nip'] ?? '');
$qrPegawaiEmail = (string) ($pegawai['email_institusi'] ?? ($_SESSION['user_email'] ?? ''));
$qrPegawaiNama = (string) ($pegawai['nama_lengkap'] ?? ($user_name ?? ''));
if (($qrPegawaiId <= 0 || $qrPegawaiNip === '') && class_exists(\App\Modules\Sdm\Compat\LegacyDb::class)) {
    try {
        $qrPdo = \App\Modules\Sdm\Compat\LegacyDb::pdo();
        $qrRow = false;
        if ($qrPegawaiId > 0) {
            $st = $qrPdo->prepare('SELECT id_pegawai, nip, nama_lengkap FROM sdm_pegawai WHERE id_pegawai = ? LIMIT 1');
            $st->execute([$qrPegawaiId]);
            $qrRow = $st->fetch(\PDO::FETCH_ASSOC);
        }
        if (!$qrRow && $qrPegawaiEmail !== '') {
            $st = $qrPdo->prepare('SELECT p.id_pegawai, p.nip, p.nama_lengkap FROM sdm_pegawai p LEFT JOIN sdm_users u ON u.id_pegawai = p.id_pegawai WHERE LOWER(TRIM(p.email_institusi)) = LOWER(TRIM(?)) OR LOWER(TRIM(u.email)) = LOWER(TRIM(?)) LIMIT 1');
            $st->execute([$qrPegawaiEmail, $qrPegawaiEmail]);
            $qrRow = $st->fetch(\PDO::FETCH_ASSOC);
        }
        if (!$qrRow && $qrPegawaiNama !== '') {
            $st = $qrPdo->prepare('SELECT id_pegawai, nip, nama_lengkap FROM sdm_pegawai WHERE LOWER(TRIM(nama_lengkap)) = LOWER(TRIM(?)) LIMIT 1');
            $st->execute([$qrPegawaiNama]);
            $qrRow = $st->fetch(\PDO::FETCH_ASSOC);
        }
        if ($qrRow) {
            $qrPegawaiId = (int) $qrRow['id_pegawai'];
            $qrPegawaiNip = (string) ($qrRow['nip'] ?? '');
        }
    } catch (\Throwable $e) {}
}
?>
const userBarcodePayload = <?= json_encode([
    'type'       => 'sitama_pegawai',
    'id_pegawai' => $qrPegawaiId,
    'nip'        => $qrPegawaiNip,
    'nama'       => $qrPegawaiNama,
    'sig'        => hash_hmac('sha256', "sitama_pegawai:{$qrPegawaiId}", (string) config('app.key', '')),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;

let userQrTimer = null;
let userHtml5QrScanner = null;
const userQrServerOffsetSec = <?= time(); ?> - Math.floor(Date.now() / 1000);

function renderDynamicUserQr() {
    if (typeof QRCode === 'undefined') return;
    const box = document.getElementById('userQrCodeBox');
    if (!box) return;

    const ts = Math.floor(Date.now() / 1000) + userQrServerOffsetSec;
    const nonce = Math.random().toString(36).substring(2, 8);
    const payload = {
        ...userBarcodePayload,
        ts: ts,
        exp: ts + 30,
        nonce: nonce
    };

    box.innerHTML = '';
    new QRCode(box, {
        text: JSON.stringify(payload),
        width: 260,
        height: 260,
        colorDark: '#000000',
        colorLight: '#ffffff',
        correctLevel: QRCode.CorrectLevel.L
    });
    const qrImg = box.querySelector('img');
    if (qrImg) {
        qrImg.style.imageRendering = 'pixelated';
    }
}

function startUserQrTimer() {
    stopUserQrTimer();
    renderDynamicUserQr();
    userQrTimer = setInterval(renderDynamicUserQr, 30000);
}

function stopUserQrTimer() {
    if (userQrTimer) {
        clearInterval(userQrTimer);
        userQrTimer = null;
    }
}

function openUserBarcodeModal() {
    const modal = document.getElementById('modalUserBarcode');
    if (!modal) return;
    modal.style.display = 'flex';
    switchBarcodeTab('identitas');
}

function closeUserBarcodeModal() {
    stopUserQrScanner();
    stopUserQrTimer();
    const modal = document.getElementById('modalUserBarcode');
    if (modal) modal.style.display = 'none';
}

function switchBarcodeTab(tab) {
    const tabId = document.getElementById('tabQrIdentitas');
    const tabScan = document.getElementById('tabQrScan');
    const btnId = document.getElementById('btnTabQrIdentitas');
    const btnScan = document.getElementById('btnTabQrScan');

    if (tab === 'scan') {
        stopUserQrTimer();
        tabId.style.display = 'none';
        tabScan.style.display = 'block';
        btnId.style.background = 'transparent';
        btnId.style.color = '#334e4c';
        btnScan.style.background = '#008B5E';
        btnScan.style.color = '#fff';
    } else {
        stopUserQrScanner();
        tabId.style.display = 'block';
        tabScan.style.display = 'none';
        btnId.style.background = '#008B5E';
        btnId.style.color = '#fff';
        btnScan.style.background = 'transparent';
        btnScan.style.color = '#334e4c';
        startUserQrTimer();
    }
}

let userQrStream = null;
let userQrRafId = null;
let userQrVideoEl = null;
let userQrCanvasEl = null;
let userQrDetector = null;
let userQrBusy = false;
let userQrDevices = [];
let userQrDeviceIdx = 0;

function openUserCameraModal() {
    const camModal = document.getElementById('modalUserCamera');
    if (!camModal) return;
    camModal.style.display = 'flex';
    startUserQrScanner();
}

function closeUserCameraModal() {
    stopUserQrScanner();
}

async function switchUserCamera() {
    if (userQrDevices.length < 2) return;
    userQrDeviceIdx = (userQrDeviceIdx + 1) % userQrDevices.length;
    stopUserQrStreamsOnly();
    const camModal = document.getElementById('modalUserCamera');
    if (camModal && camModal.style.display === 'flex') {
        startUserQrScanner(userQrDevices[userQrDeviceIdx].deviceId);
    }
}

async function startUserQrScanner(forcedDeviceId = null) {
    const statusEl = document.getElementById('userQrScanStatus');
    const btnSwitch = document.getElementById('btnSwitchUserCam');
    const readerEl = document.getElementById('userQrReader');
    if (userQrStream || !readerEl) return;

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        if (statusEl) statusEl.innerHTML = '<span style="color:#fca5a5;">Browser tidak mendukung akses kamera (pastikan memakai HTTPS).</span>';
        return;
    }

    if (statusEl) statusEl.textContent = 'Membuka kamera...';
    try {
        if (forcedDeviceId) {
            userQrStream = await navigator.mediaDevices.getUserMedia({
                video: { deviceId: { exact: forcedDeviceId }, width: { ideal: 1920 }, height: { ideal: 1080 } },
                audio: false
            });
        } else {
            try {
                userQrStream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } },
                    audio: false
                });
            } catch (e) {
                userQrStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
            }
        }

        const track = userQrStream.getVideoTracks()[0];
        if (track && typeof track.applyConstraints === 'function') {
            const caps = track.getCapabilities ? track.getCapabilities() : {};
            if (caps.focusMode && Array.isArray(caps.focusMode) && caps.focusMode.includes('continuous')) {
                track.applyConstraints({ advanced: [{ focusMode: 'continuous' }] }).catch(() => {});
            }
        }

        try {
            const allDevs = await navigator.mediaDevices.enumerateDevices();
            userQrDevices = allDevs.filter(d => d.kind === 'videoinput');
            if (btnSwitch) btnSwitch.style.display = userQrDevices.length > 1 ? 'inline-flex' : 'none';
        } catch (e) {}

        readerEl.innerHTML = '';
        userQrVideoEl = document.createElement('video');
        userQrVideoEl.setAttribute('playsinline', 'true');
        userQrVideoEl.muted = true;
        userQrVideoEl.autoplay = true;
        userQrVideoEl.style.width = '100%';
        userQrVideoEl.style.display = 'block';
        userQrVideoEl.srcObject = userQrStream;
        readerEl.appendChild(userQrVideoEl);
        await userQrVideoEl.play();

        if (!userQrCanvasEl) userQrCanvasEl = document.createElement('canvas');
        if ('BarcodeDetector' in window && !userQrDetector) {
            try { userQrDetector = new BarcodeDetector({ formats: ['qr_code'] }); } catch (e) { userQrDetector = null; }
        }
        if (statusEl) statusEl.textContent = 'Arahkan kamera ke QR Code absensi.';

        const tickUserScan = async () => {
            if (!userQrStream || !userQrVideoEl) return;
            if (!userQrBusy && userQrVideoEl.readyState >= 2 && userQrVideoEl.videoWidth > 0) {
                userQrBusy = true;
                try {
                    let decoded = '';
                    if (userQrDetector) {
                        try {
                            const codes = await userQrDetector.detect(userQrVideoEl);
                            if (codes && codes.length > 0 && codes[0].rawValue) decoded = codes[0].rawValue;
                        } catch (e) {}
                    }
                    if (!decoded && typeof jsQR === 'function') {
                        const vw = userQrVideoEl.videoWidth;
                        const vh = userQrVideoEl.videoHeight;
                        const cropSize = Math.floor(Math.min(vw, vh) * 0.68);
                        const sx = Math.floor((vw - cropSize) / 2);
                        const sy = Math.floor((vh - cropSize) / 2);
                        const targetSize = Math.min(720, cropSize);
                        userQrCanvasEl.width = targetSize;
                        userQrCanvasEl.height = targetSize;
                        const ctx = userQrCanvasEl.getContext('2d', { willReadFrequently: true });
                        ctx.drawImage(userQrVideoEl, sx, sy, cropSize, cropSize, 0, 0, targetSize, targetSize);
                        const imgData = ctx.getImageData(0, 0, targetSize, targetSize);
                        const res = jsQR(imgData.data, targetSize, targetSize, { inversionAttempts: 'attemptBoth' });
                        if (res && res.data) decoded = res.data;
                    }
                    if (decoded) {
                        stopUserQrScanner();
                        handleScannedAbsensiQr(decoded);
                        return;
                    }
                } finally {
                    userQrBusy = false;
                }
            }
            if (userQrStream) {
                userQrRafId = setTimeout(() => requestAnimationFrame(tickUserScan), 100);
            }
        };
        requestAnimationFrame(tickUserScan);
    } catch (err) {
        stopUserQrStreamsOnly();
        if (statusEl) statusEl.innerHTML = `<span style="color:#fca5a5;">Kamera tidak dapat diakses: ${err?.message || err}</span>`;
    }
}

function stopUserQrStreamsOnly() {
    const btnSwitch = document.getElementById('btnSwitchUserCam');
    const readerEl = document.getElementById('userQrReader');
    if (btnSwitch) btnSwitch.style.display = 'none';
    if (userQrRafId) {
        clearTimeout(userQrRafId);
        userQrRafId = null;
    }
    if (userQrStream) {
        userQrStream.getTracks().forEach(t => t.stop());
        userQrStream = null;
    }
    if (userQrVideoEl) {
        userQrVideoEl.srcObject = null;
        userQrVideoEl = null;
    }
    if (readerEl) readerEl.innerHTML = '';
    userQrBusy = false;
}

function stopUserQrScanner() {
    stopUserQrStreamsOnly();
    const camModal = document.getElementById('modalUserCamera');
    if (camModal) camModal.style.display = 'none';
}

function handleScannedAbsensiQr(decodedText) {
    const statusEl = document.getElementById('userQrScanStatus');

    let parsed = null;
    try {
        parsed = JSON.parse(decodedText);
    } catch (e) {
        parsed = null;
    }

    if (!parsed || parsed.type !== 'sitama_sesi' || !Number(parsed.id_sesi)) {
        closeUserCameraModal();
        if (typeof showAlert === 'function') {
            showAlert('QR Tidak Valid', 'Scan hanya berlaku untuk QR sesi monitoring yang dibuat oleh Admin.', 'warning');
        }
        return;
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || <?= json_encode($_SESSION['csrf_token'] ?? (function_exists('csrf_token') ? csrf_token() : '')); ?>;
    const formData = new FormData();
    formData.append('csrf_token', csrfToken);
    formData.append('qr_raw', decodedText);

    fetch(getBaseUrl() + 'index.php?url=dashboard/submit_presensi_sesi', {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken
        }
    })
    .then(r => r.json())
    .then(res => {
        closeUserBarcodeModal();
        if (res && res.success) {
            if (typeof showAlert === 'function') showAlert('Presensi Berhasil', res.message || 'Presensi sesi berhasil dicatat.', 'success');
        } else {
            if (typeof showAlert === 'function') showAlert('Presensi Ditolak', res?.message || 'QR sesi tidak dapat diproses.', 'warning');
        }
    })
    .catch((err) => {
        if (statusEl) statusEl.innerHTML = `<span style="color:#fca5a5;">Gagal mengirim presensi: ${err?.message || 'Error'}</span>`;
    });
}
</script>
