
<!-- SECTION 1: DASHBOARD SAYA (USER) -->
<div id="section-user-dashboard" class="view-section">
    <div class="sdm-hero-banner">
        <div class="sdm-hero-content">
            <h2 class="sdm-hero-title">Assalamualaikum, <?= htmlspecialchars((string) ($user_name ?? 'Pengguna'), ENT_QUOTES, 'UTF-8'); ?></h2>
            <p class="sdm-hero-subtitle">
                Selamat datang di Modul SDM. NIP: <?= htmlspecialchars((string) ($pegawai['nip'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?>
                <?php if (!empty($list_jabatan_aktif)): ?>
                    &middot; <?= htmlspecialchars((string) $list_jabatan_aktif[0]['nama_jabatan'], ENT_QUOTES, 'UTF-8'); ?> <?= htmlspecialchars((string) $list_jabatan_aktif[0]['nama_unit'], ENT_QUOTES, 'UTF-8'); ?>
                <?php endif; ?>
            </p>
        </div>
        <div class="sdm-hero-actions">
            <div class="sdm-hero-badge" style="margin-bottom: 0; font-size: 0.92rem; padding: 8px 16px; font-weight: 600; gap: 8px;">
                <i class="fas fa-user"></i>
                <span>Pegawai</span>
            </div>
        </div>
    </div>
    
    <!-- Status Hari Ini (Mobile Only) -->
    <div class="card show-mobile-only" style="margin: 0 0 20px 0; background: linear-gradient(145deg, #ffffff, #f1f8e9);">
        <h4 style="margin-top: 0; color: #14544f;"><i class="fas fa-fingerprint"></i> Status Hari Ini</h4>
        <div style="text-align: center; padding: 8px 0;">
            <div style="display: flex; justify-content: space-around; align-items: center; margin-top: 15px;">
                <div>
                    <div style="font-size: 0.65rem; color: #aaa; text-transform: uppercase;">Masuk</div>
                    <div style="font-size: 1.2rem; font-weight: 700; color: #333;"><?= (!empty($stats['today']['jam_masuk']) && $stats['today']['jam_masuk'] !== '-- : --') ? $stats['today']['jam_masuk'] : '-'; ?></div>
                    <div style="font-size: 0.6rem; color: #888; margin-top: 2px;"><i class="fas fa-map-marker-alt" style="font-size: 0.55rem;"></i> <?= (!empty($stats['today']['jam_masuk']) && $stats['today']['jam_masuk'] !== '-- : --') ? format_lokasi_mesin($stats['today'], 'masuk') : '-'; ?></div>
                </div>
                <div style="height: 30px; width: 1px; background: #ddd;"></div>
                <div>
                    <div style="font-size: 0.65rem; color: #aaa; text-transform: uppercase;">Pulang</div>
                    <div style="font-size: 1.2rem; font-weight: 700; color: #333;"><?= (!empty($stats['today']['jam_pulang']) && $stats['today']['jam_pulang'] !== '-- : --') ? $stats['today']['jam_pulang'] : '-'; ?></div>
                    <div style="font-size: 0.6rem; color: #888; margin-top: 2px;"><i class="fas fa-map-marker-alt" style="font-size: 0.55rem;"></i> <?= (!empty($stats['today']['jam_pulang']) && $stats['today']['jam_pulang'] !== '-- : --') ? format_lokasi_mesin($stats['today'], 'pulang') : '-'; ?></div>
                </div>
            </div>
            <?php 
                $todayStatus = $stats['today']['status_kehadiran'] ?? null;
                $todayHasLog = (!empty($stats['today']['jam_masuk']) && $stats['today']['jam_masuk'] !== '-- : --') || (!empty($stats['today']['jam_pulang']) && $stats['today']['jam_pulang'] !== '-- : --');
                
                if ($todayStatus && in_array($todayStatus, ['Izin', 'Sakit', 'Cuti'])) {
                    $badgeText = $todayStatus;
                    $badgeStyle = 'background: #14544f; color: white;';
                } elseif ($todayStatus === 'Dinas Luar') {
                    $badgeText = 'Dinas Luar';
                    $badgeStyle = 'background: #14544f; color: white;';
                } elseif ($todayHasLog || ($todayStatus && in_array($todayStatus, ['Hadir', 'Terlambat', 'Pulang Cepat']))) {
                    $badgeText = $todayStatus ?: 'Hadir';
                    $badgeStyle = 'background: #14544f; color: white;';
                } elseif ($todayStatus === 'Alpha') {
                    $badgeText = 'Alpha';
                    $badgeStyle = 'background: #d32f2f; color: white;';
                } else {
                    $badgeText = 'Belum Absen';
                    $badgeStyle = 'background: #f5f5f5; color: #757575; border: 1px solid #ddd;';
                }
            ?>
            <div style="margin-top: 15px;">
                <button type="button" onclick="openUserAbsenModal()" class="btn-save" style="padding: 8px 18px; font-size: 0.78rem; border-radius: 20px; background: linear-gradient(135deg, #14544f, #1b5e20); color: white; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 6px rgba(46,125,50,0.3);">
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
                <h4 style="margin-top: 0; color: #555;"><i class="fas fa-chart-line" style="color: var(--primary);"></i> Tren Kehadiran (7 Hari Terakhir)</h4>
                <canvas id="userAttendanceChart" height="100"></canvas>
            </div>
        </div>

        <!-- Right Column: Today's Status & Quick Actions -->
        <div class="flex-1" style="display: flex; flex-direction: column; gap: 20px;">
            <!-- Status Hari Ini -->
            <div class="card hide-mobile-only" style="margin: 0; background: linear-gradient(145deg, #ffffff, #f1f8e9);">
                <h4 style="margin-top: 0; color: #14544f;"><i class="fas fa-fingerprint"></i> Status Hari Ini</h4>
                <div style="text-align: center; padding: 8px 0;">
                    <div style="display: flex; justify-content: space-around; align-items: center; margin-top: 15px;">
                        <div>
                            <div style="font-size: 0.65rem; color: #aaa; text-transform: uppercase;">Masuk</div>
                            <div style="font-size: 1.2rem; font-weight: 700; color: #333;"><?= (!empty($stats['today']['jam_masuk']) && $stats['today']['jam_masuk'] !== '-- : --') ? $stats['today']['jam_masuk'] : '-'; ?></div>
                            <div style="font-size: 0.6rem; color: #888; margin-top: 2px;"><i class="fas fa-map-marker-alt" style="font-size: 0.55rem;"></i> <?= (!empty($stats['today']['jam_masuk']) && $stats['today']['jam_masuk'] !== '-- : --') ? format_lokasi_mesin($stats['today'], 'masuk') : '-'; ?></div>
                        </div>
                        <div style="height: 30px; width: 1px; background: #ddd;"></div>
                        <div>
                            <div style="font-size: 0.65rem; color: #aaa; text-transform: uppercase;">Pulang</div>
                            <div style="font-size: 1.2rem; font-weight: 700; color: #333;"><?= (!empty($stats['today']['jam_pulang']) && $stats['today']['jam_pulang'] !== '-- : --') ? $stats['today']['jam_pulang'] : '-'; ?></div>
                            <div style="font-size: 0.6rem; color: #888; margin-top: 2px;"><i class="fas fa-map-marker-alt" style="font-size: 0.55rem;"></i> <?= (!empty($stats['today']['jam_pulang']) && $stats['today']['jam_pulang'] !== '-- : --') ? format_lokasi_mesin($stats['today'], 'pulang') : '-'; ?></div>
                        </div>
                    </div>
                    <?php 
                        $todayStatusD = $stats['today']['status_kehadiran'] ?? null;
                        $todayHasLogD = (!empty($stats['today']['jam_masuk']) && $stats['today']['jam_masuk'] !== '-- : --') || (!empty($stats['today']['jam_pulang']) && $stats['today']['jam_pulang'] !== '-- : --');
                        
                        if ($todayStatusD && in_array($todayStatusD, ['Izin', 'Sakit', 'Cuti'])) {
                            $badgeTextD = $todayStatusD;
                            $badgeStyleD = 'background: #14544f; color: white;';
                        } elseif ($todayStatusD === 'Dinas Luar') {
                            $badgeTextD = 'Dinas Luar';
                            $badgeStyleD = 'background: #14544f; color: white;';
                        } elseif ($todayHasLogD || ($todayStatusD && in_array($todayStatusD, ['Hadir', 'Terlambat', 'Pulang Cepat']))) {
                            $badgeTextD = $todayStatusD ?: 'Hadir';
                            $badgeStyleD = 'background: #14544f; color: white;';
                        } elseif ($todayStatusD === 'Alpha') {
                            $badgeTextD = 'Alpha';
                            $badgeStyleD = 'background: #d32f2f; color: white;';
                        } else {
                            $badgeTextD = 'Belum Absen';
                            $badgeStyleD = 'background: #f5f5f5; color: #757575; border: 1px solid #ddd;';
                        }
                    ?>
                    <div style="margin-top: 15px;">
                        <button type="button" onclick="openUserAbsenModal()" class="btn-save" style="padding: 8px 18px; font-size: 0.78rem; border-radius: 20px; background: linear-gradient(135deg, #14544f, #1b5e20); color: white; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 6px rgba(46,125,50,0.3);">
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

    // 1. Izin Disabled Condition: Hanya nonaktif jika ada permohonan izin berstatus Pending
    $isIzinPending = !empty($has_pending_izin);
    $isIzinDisabled = $isIzinPending;
    $izinDisabledReason = $isIzinPending ? 'Anda masih memiliki permohonan izin yang menunggu keputusan (Pending).' : '';

    // 2. Cuti Disabled Condition: Hanya nonaktif jika ada permohonan cuti Pending atau saldo cuti habis
    $isCutiPending = !empty($has_pending_cuti);
    $sisaCutiCount = (int)($stats['sisa_cuti'] ?? 0);
    $isCutiDisabled = $isCutiPending || ($sisaCutiCount <= 0);
    $cutiDisabledReason = '';
    if ($isCutiPending) {
        $cutiDisabledReason = 'Anda masih memiliki permohonan cuti yang menunggu keputusan (Pending).';
    } elseif ($sisaCutiCount <= 0) {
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
        <h2 class="page-title" style="margin-bottom: 0;">Pengajuan Izin</h2>
        <button class="btn-save btn-add-responsive" id="btn-tambah-izin" onclick="openIzinModal()"
            <?= $isIzinDisabled ? 'disabled style="opacity: 0.6; cursor: not-allowed; background: #9e9e9e;"' : '' ?>
            title="<?= htmlspecialchars($izinDisabledReason ?: 'Buat pengajuan izin baru'); ?>">
            <i class="fas fa-plus"></i> Buat Pengajuan
        </button>
    </div>
    
    <!-- Alert jika masih ada pending izin -->
    <div id="user-izin-pending-banner" style="display: <?= $isIzinPending ? 'flex' : 'none' ?>; background: #fff8e1; border-left: 4px solid #ffa000; padding: 12px 16px; border-radius: 8px; margin-bottom: 15px; align-items: center; gap: 12px; color: #795548; font-size: 0.85rem;">
        <i class="fas fa-clock" style="font-size: 1.2rem; color: #ffa000;"></i>
        <div>
            <strong>Pengajuan Izin Sedang Diproses:</strong> Anda masih memiliki permohonan izin yang berstatus <strong>Pending</strong> (menunggu keputusan). Pengajuan baru dapat diajukan setelah permohonan ini disetujui atau ditolak oleh admin.
        </div>
    </div>
    
    <div class="card">
        <!-- Riwayat Pengajuan -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
            <h4 style="margin: 0; color: #555;"><i class="fas fa-list-check" style="color: var(--primary);"></i> Riwayat Pengajuan Izin</h4>
            <select id="user-filter-izin-status" class="form-control" style="width: 130px; font-size: 0.8rem;" onchange="loadUserIzinList()">
                <option value="">Semua Status</option>
                <option value="Pending">Pending</option>
                <option value="Approved">Setuju</option>
                <option value="Rejected">Ditolak</option>
            </select>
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
        <button class="btn-save btn-add-responsive" id="btn-tambah-absen" onclick="openUserAbsenModal()" 
            style="background: <?= $isAbsenDisabled ? '#9e9e9e' : '#0d3b38' ?>; display: flex; align-items: center; gap: 8px; padding: 8px 16px; border-radius: 8px; font-size: 0.8rem; <?= $isAbsenDisabled ? 'opacity: 0.6; cursor: not-allowed;' : '' ?>"
            <?= $isAbsenDisabled ? 'disabled' : '' ?>
            title="<?= htmlspecialchars($absenDisabledReason ?: 'Tambah Absen (Lokasi GPS)'); ?>">
            <i class="fas fa-location-dot"></i> Tambah Absen (Lokasi)
        </button>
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

                    // Determine range of days to display
                    $targetMonth = (int)$filter_month;
                    $targetYear = (int)$filter_year;
                    $curMonth = (int)date('m');
                    $curYear = (int)date('Y');
                    $today = date('Y-m-d');
                    
                    if ($targetYear > $curYear || ($targetYear == $curYear && $targetMonth > $curMonth)) {
                        $maxDay = 0; // Future month
                    } elseif ($targetYear == $curYear && $targetMonth == $curMonth) {
                        $maxDay = (int)date('d'); // Current month
                    } else {
                        $maxDay = (int)date('t', strtotime("$targetYear-$targetMonth-01")); // Past month
                    }

                    $h = 0; $i = 0; $a = 0;
                    $fullHistory = [];

                    // Get Holiday List from Pegawai/Admin Setting
                    $adminHolidays = !empty($pegawai['hari_libur']) ? explode(',', $pegawai['hari_libur']) : ['Minggu'];
                    $indoDays = [
                        'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 
                        'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
                    ];

                    for ($d = $maxDay; $d >= 1; $d--) {
                        $dateStr = sprintf('%04d-%02d-%02d', $targetYear, $targetMonth, $d);
                        $dayNameEn = date('l', strtotime($dateStr));
                        $dayNameId = $indoDays[$dayNameEn];
                        $isHoliday = in_array($dayNameId, $adminHolidays);
                        
                        $isToday = ($dateStr === $today);
                        
                        $dayData = isset($presenceMap[$dateStr]) ? $presenceMap[$dateStr] : [
                            'tgl_presensi' => $dateStr,
                            'jam_masuk' => null,
                            'jam_pulang' => null,
                            'mesin_masuk' => null,
                            'mesin_pulang' => null,
                            'lokasi_masuk' => null,
                            'lokasi_pulang' => null,
                            'status_kehadiran' => $isHoliday ? 'Libur' : ($isToday ? 'Belum Absen' : 'Alpha'),
                            'is_koreksi' => 0
                        ];

                        // Logic for counts
                        $rs = strtolower($dayData['status_kehadiran'] ?? '');
                        $hasLog = !empty($dayData['jam_masuk']) || !empty($dayData['jam_pulang']);
                        
                        if ($hasLog || strpos($rs, 'hadir') !== false || strpos($rs, 'tepat') !== false || strpos($rs, 'terlambat') !== false) {
                            $h++;
                            $currentStatus = 'Hadir';
                        } elseif (strpos($rs, 'izin') !== false || strpos($rs, 'sakit') !== false || strpos($rs, 'cuti') !== false) {
                            $i++;
                            $currentStatus = (strpos($rs, 'cuti') !== false) ? 'Cuti' : 'Izin';
                        } elseif ($rs === 'libur') {
                            $currentStatus = 'Libur';
                        } elseif ($isToday && !$hasLog && $rs !== 'alpha') {
                            $currentStatus = 'Belum Absen';
                        } else {
                            $a++;
                            $currentStatus = 'Alpha';
                        }

                        // Skip Libur entries from table
                        if ($currentStatus === 'Libur') {
                            continue;
                        }

                        // Apply Filter Status
                        $filterS = $filter_status ?? '';
                        if ($filterS !== '' && $currentStatus !== $filterS) {
                            continue;
                        }

                        $fullHistory[] = $dayData;
                    }
                ?>
                <div style="background: #e4f1ef; padding: 6px 12px; border-radius: 6px; font-size: 0.7rem; font-weight: 600; color: #14544f;">
                    <i class="fas fa-check-circle"></i> Hadir: <strong><?= $h; ?></strong>
                </div>
                <div style="background: #e4f1ef; padding: 6px 12px; border-radius: 6px; font-size: 0.7rem; font-weight: 600; color: #0d3b38;">
                    <i class="fas fa-calendar-alt"></i> Izin / Cuti: <strong><?= $i; ?></strong>
                </div>
                <div style="background: #ffebee; padding: 6px 12px; border-radius: 6px; font-size: 0.7rem; font-weight: 600; color: #c62828;">
                    <i class="fas fa-times-circle"></i> Alpha: <strong><?= $a; ?></strong>
                </div>
            </div>
        </div>
        <div style="width: 100%; margin-top: -10px; margin-bottom: 15px;">
                <p style="font-size: 0.65rem; color: #888; font-style: italic; margin: 0;">
                    * Jika ada ketidaksesuaian data, silakan 
                    <a href="https://wa.me/6285773060881" target="_blank" style="color: #25d366; font-weight: 700; text-decoration: none;">
                        <i class="fab fa-whatsapp"></i> Hubungi Admin
                    </a>
                </p>
        </div>
        <div class="table-container">
            <table class="custom-table table-to-cards">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jam Masuk</th>
                        <th>Jam Pulang</th>
                        <th class="hide-mobile">Lokasi / Mesin</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Foto</th>
                    </tr>
                </thead>
                <tbody id="user-history-body">
                    <?php if (empty($fullHistory)): ?>
                        <tr><td colspan="6" class="text-center" style="padding: 30px; color: #888;">Belum ada data presensi pada periode ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($fullHistory as $ps): ?>
                            <tr>
                                <td style="font-weight: 600; color: var(--primary-dark);"><?= date('d M Y', strtotime($ps['tgl_presensi'])); ?></td>
                                <td data-label="Jam Masuk">
                                    <?= (!empty($ps['jam_masuk']) && $ps['jam_masuk'] !== '-- : --' && $ps['jam_masuk'] !== '-- : -- : --') ? $ps['jam_masuk'] : '-'; ?>
                                </td>
                                <td data-label="Jam Pulang">
                                    <?= (!empty($ps['jam_pulang']) && $ps['jam_pulang'] !== '-- : --' && $ps['jam_pulang'] !== '-- : -- : --') ? $ps['jam_pulang'] : '-'; ?>
                                </td>
                                <td class="hide-mobile">
                                    <div style="font-size: 0.75rem;">
                                        <div><i class="fas fa-sign-in-alt" style="color: #4caf50; width: 14px;"></i> <?= (!empty($ps['jam_masuk']) && $ps['jam_masuk'] !== '-- : --' && $ps['jam_masuk'] !== '-- : -- : --') ? format_lokasi_mesin($ps, 'masuk') : '-'; ?></div>
                                        <div style="margin-top: 3px; color: #888;"><i class="fas fa-sign-out-alt" style="color: #f44336; width: 14px;"></i> <?= (!empty($ps['jam_pulang']) && $ps['jam_pulang'] !== '-- : --' && $ps['jam_pulang'] !== '-- : -- : --') ? format_lokasi_mesin($ps, 'pulang') : '-'; ?></div>
                                    </div>
                                </td>
                                <td class="text-center" data-label="Status">
                                    <?php 
                                        $rawStatus = strtolower($ps['status_kehadiran'] ?? '');
                                        $hasLog = !empty($ps['jam_masuk']) || !empty($ps['jam_pulang']);
                                        $isItemToday = ($ps['tgl_presensi'] === $today);
                                        
                                        $displayStatus = 'Alpha'; // Fallback / Tanpa Keterangan
                                        $badgeClass = 'bg-red';

                                        if (strpos($rawStatus, 'dinas') !== false) {
                                            $displayStatus = 'Dinas Luar';
                                            $badgeClass = 'bg-blue';
                                        } elseif ($hasLog || strpos($rawStatus, 'hadir') !== false || strpos($rawStatus, 'tepat') !== false || strpos($rawStatus, 'terlambat') !== false) {
                                            $displayStatus = 'Hadir';
                                            $badgeClass = 'bg-green';
                                        } elseif (strpos($rawStatus, 'izin') !== false || strpos($rawStatus, 'sakit') !== false || strpos($rawStatus, 'cuti') !== false) {
                                            if (strpos($rawStatus, 'cuti') !== false) {
                                                $displayStatus = 'Cuti';
                                            } else {
                                                $displayStatus = 'Izin';
                                            }
                                            $badgeClass = 'bg-blue';
                                        } elseif ($rawStatus === 'libur') {
                                            $displayStatus = 'Libur';
                                            $badgeClass = 'bg-secondary';
                                        } elseif ($rawStatus === 'belum absen' || ($isItemToday && !$hasLog && $rawStatus !== 'alpha')) {
                                            $displayStatus = 'Belum Absen';
                                            $badgeClass = '';
                                        }
                                    ?>
                                    <?php if ($displayStatus === 'Belum Absen'): ?>
                                        <span class="badge" style="background: #f5f5f5; color: #757575; border: 1px solid #ddd;"><?= $displayStatus; ?></span>
                                    <?php else: ?>
                                        <span class="badge <?= $badgeClass; ?>"><?= $displayStatus; ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center" data-label="Foto">
                                    <?php 
                                        $hasPhoto = !empty($ps['foto_masuk']) || !empty($ps['foto_masuk_belakang']) || !empty($ps['foto_pulang']) || !empty($ps['foto_pulang_belakang']);
                                    ?>
                                    <?php if ($hasPhoto): ?>
                                        <button type="button" class="btn-save" style="padding: 4px 8px; font-size: 0.68rem; background: #e4f1ef; color: #0d3b38; border: 1px solid #d2e3e0; border-radius: 4px; cursor: pointer; display: inline-flex; align-items: center; gap: 4px; font-weight: 600;" 
                                            onclick="viewPresensiPhotos('<?= addslashes($ps['foto_masuk'] ?? ''); ?>', '<?= addslashes($ps['foto_masuk_belakang'] ?? ''); ?>', '<?= addslashes($ps['foto_pulang'] ?? ''); ?>', '<?= addslashes($ps['foto_pulang_belakang'] ?? ''); ?>', '<?= date('d M Y', strtotime($ps['tgl_presensi'])); ?>', 'Presensi <?= htmlspecialchars(addslashes($user_name ?? ''), ENT_QUOTES); ?>')">
                                            <i class="fas fa-camera"></i> <span class="hide-mobile">Lihat</span>
                                        </button>
                                    <?php else: ?>
                                        <span style="color: #bbb; font-size: 0.72rem;">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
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

<!-- MODAL USER PENGAJUAN IZIN -->
<div id="userIzinModal" class="modal-overlay" style="z-index: 1200; display: none;">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h4 id="userIzinTitle">Form Pengajuan Izin</h4>
            <button class="btn-close-modal" onclick="closeIzinModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div id="izin-pending-alert" style="display: <?= !empty($has_pending_izin) ? 'flex' : 'none' ?>; background: #fff3cd; color: #856404; border: 1px solid #ffeeba; padding: 12px 14px; border-radius: 8px; margin-bottom: 15px; font-size: 0.82rem; line-height: 1.4; align-items: flex-start; gap: 10px;">
                <i class="fas fa-exclamation-triangle" style="font-size: 1rem; color: #d39e00; margin-top: 2px;"></i>
                <div>
                    <strong>Perhatian:</strong> Anda masih memiliki pengajuan izin yang berstatus <strong>Pending</strong> (menunggu keputusan). Pengajuan baru dapat diajukan setelah pengajuan sebelumnya disetujui atau ditolak oleh admin.
                </div>
            </div>
            <form id="form-user-izin" onsubmit="event.preventDefault(); submitIzinForm()">
                <div class="form-group" style="margin-bottom: 15px;">
                    <label>Jenis Izin</label>
                    <select class="form-control" name="jenis_izin" required>
                        <option value="">-- Pilih Jenis Izin --</option>
                        <option value="Sakit">Sakit</option>
                        <option value="Kepentingan Lainnya">Kepentingan Lainnya</option>
                    </select>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Dari Tanggal</label>
                        <input type="date" class="form-control" name="tgl_mulai" id="izin-tgl-mulai" min="<?= date('Y-m-d'); ?>" onchange="validateIzinDates()" required>
                    </div>
                    <div class="form-group">
                        <label>Sampai Tanggal</label>
                        <input type="date" class="form-control" name="tgl_selesai" id="izin-tgl-selesai" min="<?= date('Y-m-d'); ?>" onchange="validateIzinDates()" required>
                    </div>
                </div>
                <div id="izin-date-conflict-alert" style="display: none; margin-top: 12px; padding: 10px 14px; border-radius: 8px; font-size: 0.8rem; background: #ffebee; border: 1px solid #ffcdd2; color: #c62828;"></div>
                <div class="form-group" style="margin-top: 15px;">
                    <label>Alasan / Keterangan</label>
                    <textarea class="form-control" name="keterangan" rows="3" placeholder="Jelaskan detail pengajuan Anda..." required></textarea>
                </div>
                <div class="form-group" style="margin-top: 15px;">
                    <label>Lampiran / File (Opsional)</label>
                    <input type="file" class="form-control" name="file_lampiran">
                    <small style="color: #888; font-size: 0.7rem;">Format: PDF/JPG/PNG (Maks 2MB). Contoh: Surat Keterangan Dokter.</small>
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
            <div style="display: flex; align-items: center; gap: 12px; padding-bottom: 15px; margin-bottom: 15px; border-bottom: 1px solid #eee;">
                <div id="view-izin-avatar" class="avatar-circle" style="width: 44px; height: 44px; font-size: 1rem; font-weight: bold; background: #e4f1ef; color: #14544f; display: flex; align-items: center; justify-content: center; border-radius: 50%;">??</div>
                <div style="flex: 1;">
                    <div id="view-izin-nama" style="font-weight: 700; font-size: 0.95rem; color: #333;">-</div>
                    <div id="view-izin-nip" style="font-size: 0.75rem; color: #777;">NIP: -</div>
                </div>
                <div id="view-izin-status-badge"></div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 15px;">
                <div style="background: #f8f9fa; padding: 10px 12px; border-radius: 8px; border: 1px solid #e9ecef;">
                    <small style="color: #888; font-size: 0.7rem; display: block; margin-bottom: 3px;">Jenis Izin / Pengajuan</small>
                    <span id="view-izin-jenis" style="font-weight: 600; font-size: 0.85rem; color: #14544f;">-</span>
                </div>
                <div style="background: #f8f9fa; padding: 10px 12px; border-radius: 8px; border: 1px solid #e9ecef;">
                    <small style="color: #888; font-size: 0.7rem; display: block; margin-bottom: 3px;">Durasi Hari</small>
                    <span id="view-izin-durasi-hari" style="font-weight: 600; font-size: 0.85rem; color: #14544f;">-</span>
                </div>
            </div>

            <!-- Box Perhitungan Saldo Cuti (Khusus Pengajuan Cuti) -->
            <div id="view-cuti-saldo-box" style="display: none; margin-bottom: 15px;"></div>

            <div style="margin-bottom: 15px;">
                <label style="font-size: 0.75rem; font-weight: 600; color: #555; display: block; margin-bottom: 5px;">
                    <i class="fas fa-calendar-alt" style="color: #14544f; margin-right: 4px;"></i> Rentang Tanggal
                </label>
                <div id="view-izin-rentang" style="font-size: 0.85rem; font-weight: 600; color: #333; background: #f8f9fa; padding: 8px 12px; border-radius: 6px; border: 1px solid #e9ecef;">-</div>
            </div>

            <div style="margin-bottom: 15px;">
                <label style="font-size: 0.75rem; font-weight: 600; color: #555; display: block; margin-bottom: 5px;">
                    <i class="fas fa-align-left" style="color: #14544f; margin-right: 4px;"></i> Keterangan / Alasan
                </label>
                <div id="view-izin-keterangan" style="font-size: 0.85rem; color: #444; background: #f8f9fa; padding: 10px 12px; border-radius: 6px; border: 1px solid #e9ecef; min-height: 50px; line-height: 1.4; white-space: pre-wrap;">-</div>
            </div>

            <div style="margin-bottom: 5px;">
                <label style="font-size: 0.75rem; font-weight: 600; color: #555; display: block; margin-bottom: 5px;">
                    <i class="fas fa-paperclip" style="color: #14544f; margin-right: 4px;"></i> Berkas Lampiran
                </label>
                <div id="view-izin-lampiran-container" style="background: #f8f9fa; padding: 10px 12px; border-radius: 6px; border: 1px solid #e9ecef;">
                    <!-- Diisi lewat JS -->
                </div>
            </div>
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
                        <input type="date" class="form-control" id="absen-tanggal" name="tanggal" value="<?= date('Y-m-d'); ?>" min="<?= date('Y-m-d'); ?>" max="<?= date('Y-m-d'); ?>" readonly required style="height: 39px; padding: 0 12px; border-radius: 10px; font-size: 0.82rem; border: 1.5px solid #dbe6e4; background: #f2f6f5; font-weight: 600; color: #096781; width: 100%; box-sizing: border-box; cursor: not-allowed;">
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

function openIzinModal() {
    if (window.hasPendingIzin) {
        if (typeof showAlert === 'function') {
            showAlert('Pengajuan Dibatasi', 'Anda masih memiliki permohonan izin yang berstatus Pending. Tunggu keputusan admin terlebih dahulu.', 'warning');
        } else {
            alert('Anda masih memiliki permohonan izin yang berstatus Pending.');
        }
        return;
    }
    if (typeof updateIzinFormPendingState === 'function') {
        updateIzinFormPendingState();
    }
    var modal = document.getElementById('userIzinModal');
    if (modal) {
        modal.style.display = 'flex';
        modal.style.alignItems = 'center';
        modal.style.justifyContent = 'center';
        if (typeof validateIzinDates === 'function') validateIzinDates();
    }
}

function closeIzinModal() {
    var modal = document.getElementById('userIzinModal');
    if (modal) {
        modal.style.display = 'none';
    }
}

function openCutiModal() {
    if (window.hasPendingCuti) {
        if (typeof showAlert === 'function') {
            showAlert('Pengajuan Dibatasi', 'Anda masih memiliki permohonan cuti yang berstatus Pending. Tunggu keputusan admin terlebih dahulu.', 'warning');
        } else {
            alert('Anda masih memiliki permohonan cuti yang berstatus Pending.');
        }
        return;
    }
    if (window.userSisaCuti <= 0) {
        if (typeof showAlert === 'function') {
            showAlert('Saldo Cuti Habis', 'Saldo cuti tahunan Anda telah habis (0 hari tersisa). Anda tidak dapat mengajukan permohonan cuti baru.', 'warning');
        } else {
            alert('Saldo cuti tahunan Anda telah habis (0 hari tersisa).');
        }
        return;
    }
    if (typeof updateCutiFormPendingState === 'function') {
        updateCutiFormPendingState();
    }
    var modal = document.getElementById('userCutiModal');
    if (modal) {
        modal.style.display = 'flex';
        modal.style.alignItems = 'center';
        modal.style.justifyContent = 'center';
        var infoBox = document.getElementById('cuti-duration-info');
        if (infoBox) infoBox.style.display = 'none';
        if (typeof calcCutiDays === 'function') calcCutiDays();
    }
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

    const tglInput = document.getElementById('absen-tanggal');
    if (tglInput) {
        const todayStr = new Date().toISOString().split('T')[0];
        tglInput.value = todayStr;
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
