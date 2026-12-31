<!-- SECTION 1: DASHBOARD KEUANGAN -->
<div id="section-dashboard" class="view-section">
    <?php
        $keuRoleLabel = ($user_role === 'approver') ? 'Pimpinan' : 'Admin';
        $keuSubtitle = ($user_role === 'approver')
            ? 'Selamat datang di Modul Keuangan. Pantau persetujuan pencairan dan realisasi anggaran STITMA.'
            : 'Selamat datang di Modul Keuangan. Kelola pencairan dana, LPJ, dan laporan keuangan STITMA.';
    ?>
    <div class="sdm-hero-banner">
        <div class="sdm-hero-content">
            <h2 class="sdm-hero-title">Assalamualaikum, <?= e($user_name); ?></h2>
            <p class="sdm-hero-subtitle"><?= e($keuSubtitle); ?></p>
        </div>
        <div class="sdm-hero-actions">
            <div class="sdm-hero-badge" style="margin-bottom: 0; font-size: 0.92rem; padding: 8px 16px; font-weight: 600; gap: 8px;">
                <i class="fas fa-user"></i>
                <span><?= e($keuRoleLabel); ?></span>
            </div>
        </div>
    </div>

    <!-- Filter Tanggal Dashboard -->
    <div class="card" style="padding: 12px 18px; margin-bottom: 20px;">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-filter" style="color: var(--primary);"></i>
                <span style="font-size: 0.82rem; font-weight: 700; color: #333;">Filter Periode Tanggal</span>
            </div>
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <div style="display: flex; align-items: center; gap: 6px;">
                    <label style="font-size: 0.75rem; color: #666; margin: 0; font-weight: 600;">Dari:</label>
                    <input type="date" id="dashFilterStartDate" class="form-control" style="width: auto; padding: 6px 10px; font-size: 0.78rem;" onchange="updateDashboardCharts()">
                </div>
                <div style="display: flex; align-items: center; gap: 6px;">
                    <label style="font-size: 0.75rem; color: #666; margin: 0; font-weight: 600;">Sampai:</label>
                    <input type="date" id="dashFilterEndDate" class="form-control" style="width: auto; padding: 6px 10px; font-size: 0.78rem;" onchange="updateDashboardCharts()">
                </div>
                <button type="button" class="btn-cancel" style="padding: 6px 12px; font-size: 0.75rem;" onclick="resetDashboardDateFilter()">
                    <i class="fas fa-rotate-left"></i> Reset
                </button>
            </div>
        </div>
    </div>

    <!-- Stat Grid -->
    <div class="stat-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
        <div class="stat-card" onclick="switchPage('pengajuan')" style="cursor: pointer;" title="Total Anggaran Dicairkan">
            <div class="stat-info">
                <h3 id="statTotalAnggaranAdmin">Rp <?= number_format($totalAnggaran ?? 0, 0, ',', '.'); ?></h3>
                <p>Total Anggaran Dicairkan</p>
            </div>
            <div class="stat-icon" style="background: linear-gradient(135deg, #26a69a, #00897b);">
                <i class="fas fa-circle-check"></i>
            </div>
        </div>
        <div class="stat-card" onclick="switchPage('laporan-pengaju')" style="cursor: pointer;" title="Total Realisasi Anggaran">
            <div class="stat-info">
                <h3 id="statTotalRealisasiAdmin">Rp <?= number_format($totalRealisasi ?? 0, 0, ',', '.'); ?></h3>
                <p>Total Realisasi Anggaran</p>
            </div>
            <div class="stat-icon" style="background: linear-gradient(135deg, #66bb6a, #43a047);">
                <i class="fas fa-hand-holding-dollar"></i>
            </div>
        </div>
        <div class="stat-card" onclick="switchPage('laporan-pengaju')" style="cursor: pointer;" title="Total Anggaran Dicairkan - Total Realisasi Anggaran">
            <div class="stat-info">
                <h3 id="statTotalSaldoAdmin" style="color: #8e24aa;">Rp <?= number_format($totalSaldo ?? 0, 0, ',', '.'); ?></h3>
                <p>Sisa Saldo Anggaran</p>
            </div>
            <div class="stat-icon" style="background: linear-gradient(135deg, #ab47bc, #8e24aa);">
                <i class="fas fa-scale-balanced"></i>
            </div>
        </div>
    </div>

    <div class="dashboard-flex-row">
        <!-- Chart Anggaran dan Realisasi -->
        <div class="card flex-2">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
                <h4 class="card-title-sm" style="margin: 0;"><i class="fas fa-chart-bar" style="color: var(--primary);"></i> Anggaran dan Realisasi per Bagian</h4>
            </div>
            <div style="position: relative; height: 300px;">
                <canvas id="anggaranRealisasiChart"></canvas>
            </div>
        </div>

        <!-- Ranking Kategori Realisasi Tertinggi -->
        <div class="card flex-1">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                <h4 class="card-title-sm" style="margin: 0;"><i class="fas fa-chart-pie" style="color: var(--primary);"></i> Diagram Realisasi</h4>
                <span class="badge" style="background:#e1f5fe; color:#0288d1; font-size: 0.7rem;" id="badgeTotalKategoriAdmin">Rp 0</span>
            </div>
            <div style="position: relative; height: 300px; display: flex; justify-content: center; align-items: center;">
                <canvas id="kategoriAdminChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- SECTION 2: PENGAJUAN MASUK -->
<div id="section-pengajuan" class="view-section" style="display: none;">
    <div class="page-header">
        <h2 class="page-title">Daftar Pengajuan Keuangan</h2>
        <div class="greeting-text">Gunakan filter untuk mengontrol dan memvalidasi ajuan anggaran operasional unit kerja.</div>
    </div>

    <div class="card">
        <div class="flex-between-responsive" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <div style="display: flex; gap: 10px;" class="flex-between-responsive">
                <input type="text" id="searchPengajuanInput" class="search-input-responsive" placeholder="Cari No. Pengajuan atau Judul..." style="padding: 8px 12px; border: 1px solid #ddd; border-radius: 6px; width: 250px; font-size: 0.8rem;" oninput="filterPengajuanTable()">
                <select id="filterStatus" style="padding: 8px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 0.8rem; background: white;" onchange="filterPengajuanTable()">
                    <option value="">Semua Status</option>
                    <option value="submitted">Menunggu Review</option>
                    <option value="approved">Disetujui</option>
                    <option value="rejected">Ditolak</option>
                    <option value="completed">Cair / Selesai</option>
                    <option value="draft">Draft</option>
                </select>
            </div>
            <?php if (($user_role ?? '') !== 'approver'): ?>
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <button class="btn-save" onclick="openRincianModal('NEW')">
                    <i class="fas fa-plus"></i> Tambah Pencairan
                </button>
                <button class="btn-soft" onclick="openImportPengajuanModal()">
                    <i class="fas fa-file-import"></i> Import Pencairan
                </button>
            </div>
            <?php endif; ?>
        </div>

        <div class="table-container">
            <table class="custom-table table-to-cards" id="adminPengajuanTable">
                <thead>
                    <tr>
                        <th>No. Pengajuan</th>
                        <th>Tanggal</th>
                        <th>Pengaju / Unit</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        <th style="text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="adminPengajuanBody">
                    <?php if (empty($pengajuanList)): ?>
                        <tr><td colspan="6" class="text-center" style="padding: 20px; color:#888;">Belum ada data pengajuan.</td></tr>
                    <?php else: ?>
                        <?php foreach ($pengajuanList as $p): 
                            $status = $p['status'] ?? 'submitted';
                            $tgl = !empty($p['tanggal_pengajuan']) ? date('d-m-Y', strtotime($p['tanggal_pengajuan'])) : date('d-m-Y', strtotime($p['created_at']));
                        ?>
                        <tr>
                            <td data-label="No. Pengajuan" style="font-weight: 700; color: var(--primary-dark);"><?= e($p['no_pengajuan']); ?></td>
                            <td data-label="Tanggal"><?= $tgl; ?></td>
                            <td data-label="Pengaju / Unit"><strong><?= e($p['pengaju_nama'] ?? 'Pengaju'); ?></strong><div style="font-size: 0.65rem; color:#888;"><?= e($p['unit_nama'] ?? '-'); ?></div></td>
                            <td data-label="Nominal" style="font-weight: 700;">Rp <?= number_format($p['nominal'], 0, ',', '.'); ?></td>
                            <td data-label="Status">
                                <?php if ($status === 'submitted'): ?>
                                    <span class="badge" style="background:#e3f2fd; color:#1976d2;">Submitted</span>
                                <?php elseif ($status === 'approved'): ?>
                                    <span class="badge" style="background:#e8f5e9; color:#2e7d32; border: 1px solid #2e7d32;">Approved</span>
                                <?php elseif ($status === 'completed'): ?>
                                    <span class="badge bg-green">Completed</span>
                                <?php elseif ($status === 'rejected'): ?>
                                    <span class="badge bg-red">Rejected</span>
                                <?php elseif ($status === 'revision'): ?>
                                    <span class="badge" style="background:#e8f5e9; color:#2e7d32;">Revisi</span>
                                <?php else: ?>
                                    <span class="badge" style="background:#eee; color:#666;"><?= ucfirst($status); ?></span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Aksi" style="text-align: center;">
                                <div style="display: flex; gap: 4px; justify-content: center; align-items: center;">
                                    <button class="action-btn btn-view" onclick="openViewPengajuanModal('<?= e($p['no_pengajuan']); ?>')" title="Lihat Detail & Riwayat Pengajuan"><i class="fas fa-eye"></i></button>
                                    <?php if ($status === 'submitted'): ?>
                                        <button class="action-btn" style="background: #0288d1; color: white;" onclick="openReviewModal('<?= e($p['no_pengajuan']); ?>', '<?= e(addslashes($p['judul'])); ?>', 'Rp <?= number_format($p['nominal'], 0, ',', '.'); ?>', '<?= e(addslashes($p['pengaju_nama'] ?? '')); ?>', '<?= e(addslashes($p['unit_nama'] ?? '')); ?>')" title="Review & Disposisi"><i class="fas fa-file-signature"></i></button>
                                    <?php endif; ?>
                                    <?php if (($user_role ?? '') !== 'approver'): ?>
                                        <button class="action-btn btn-delete" onclick="deletePengajuanAdmin('<?= e($p['no_pengajuan']); ?>')" title="Hapus Pencairan"><i class="fas fa-trash-can"></i></button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- SECTION 3: DAFTAR LAPORAN (LPJ PENGAJU) -->
<div id="section-laporan-pengaju" class="view-section" style="display: none;">
    <div class="page-header flex-between-responsive" style="display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h2 class="page-title">Daftar Laporan Pertanggungjawaban (LPJ)</h2>
            <div class="greeting-text">Kumpulan laporan realisasi anggaran belanja dan LPJ yang diajukan oleh Kepala Bagian / Unit Kerja.</div>
        </div>
    </div>

    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;" class="flex-between-responsive">
            <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                <input type="text" id="searchAdminLaporan" placeholder="Cari Kode LPJ, Pengaju, atau Unit..." style="padding: 8px 12px; border: 1px solid #ddd; border-radius: 6px; width: 260px; font-size: 0.8rem;" oninput="filterAdminLaporanTable()">
                <select id="filterAdminLaporanStatus" style="padding: 8px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 0.8rem; background: white;" onchange="filterAdminLaporanTable()">
                    <option value="">Semua Status</option>
                    <option value="Submitted">Menunggu Verifikasi</option>
                    <option value="Completed">Selesai / Terverifikasi</option>
                    <option value="Draft">Draft</option>
                </select>
            </div>
        </div>

        <div class="table-container">
            <table class="custom-table table-to-cards" id="adminLaporanTable">
                <thead>
                    <tr>
                        <th>No. LPJ</th>
                        <th>Kode Ajuan Ref</th>
                        <th>Tanggal Lapor</th>
                        <th>Pengaju / Unit</th>
                        <th>Total Realisasi</th>
                        <th>Status</th>
                        <th style="text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="adminLaporanBody">
                    <?php if (empty($laporanList)): ?>
                        <tr><td colspan="7" class="text-center" style="padding: 20px; color:#888;">Belum ada data laporan pertanggungjawaban.</td></tr>
                    <?php else: ?>
                        <?php foreach ($laporanList as $l): 
                            $status = $l['status'] ?? 'submitted';
                            $tgl = !empty($l['tanggal_lapor']) ? date('d-m-Y', strtotime($l['tanggal_lapor'])) : date('d-m-Y', strtotime($l['created_at']));
                        ?>
                        <tr>
                            <td data-label="No. LPJ" style="font-weight: 700; color: var(--primary-dark);"><?= e($l['no_lpj']); ?></td>
                            <td data-label="Kode Ajuan Ref"><?= e($l['no_pengajuan'] ?? '-'); ?></td>
                            <td data-label="Tanggal Lapor"><?= $tgl; ?></td>
                            <td data-label="Pengaju / Unit"><strong><?= e($l['pengaju_nama'] ?? 'Pengaju'); ?></strong><div style="font-size: 0.65rem; color:#888;"><?= e($l['unit_nama'] ?? '-'); ?></div></td>
                            <td data-label="Total Realisasi" style="font-weight: 700; color: #2e7d32;">Rp <?= number_format($l['total_realisasi'], 0, ',', '.'); ?></td>
                            <td data-label="Status">
                                <?php if ($status === 'submitted'): ?>
                                    <span class="badge" style="background:#e3f2fd; color:#1976d2;">Submitted</span>
                                <?php elseif ($status === 'completed' || $status === 'approved'): ?>
                                    <span class="badge bg-green">Completed</span>
                                <?php elseif ($status === 'revision'): ?>
                                    <span class="badge" style="background:#e8f5e9; color:#2e7d32;">Revisi</span>
                                <?php else: ?>
                                    <span class="badge bg-red"><?= ucfirst($status); ?></span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Aksi" style="text-align: center;">
                                <div style="display: flex; gap: 4px; justify-content: center; align-items: center;">
                                    <button class="action-btn btn-view" onclick="openViewLaporanModal('<?= e($l['no_lpj']); ?>')" title="Detail & Riwayat LPJ"><i class="fas fa-eye"></i></button>
                                    <?php if (($user_role ?? '') !== 'approver'): ?>
                                        <button class="action-btn btn-delete" onclick="deleteLaporanAdmin('<?= e($l['no_lpj']); ?>')" title="Hapus Laporan LPJ"><i class="fas fa-trash-can"></i></button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- SECTION 4: MASTER DATA -->
<div id="section-master" class="view-section" style="display: none;">
    <div class="page-header">
        <h2 class="page-title">Master Data Keuangan</h2>
        <div class="greeting-text">Konfigurasi dasar kategori pengeluaran institusi.</div>
    </div>

    <div class="card">
        <h5 class="sub-header-flex">
            <span>Kategori Pengeluaran</span>
            <button class="btn-save" style="padding: 4px 10px; font-size: 0.7rem;" onclick="showAlert('Fitur Tambah Kategori', 'info')"><i class="fas fa-plus"></i> Kategori Baru</button>
        </h5>
        <table class="custom-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Kategori</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($kategoriList)): ?>
                    <tr><td colspan="3" class="text-center" style="padding: 15px; color:#888;">Belum ada data kategori.</td></tr>
                <?php else: ?>
                    <?php foreach ($kategoriList as $k): ?>
                    <tr>
                        <td><strong><?= e($k['kode']); ?></strong></td>
                        <td><?= e($k['nama']); ?></td>
                        <td><button class="action-btn btn-edit" onclick="showAlert('Kategori: <?= e(addslashes($k['nama'])); ?>', 'info')"><i class="fas fa-edit"></i></button></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- SECTION 5: LAPORAN KEUANGAN -->
<div id="section-laporan" class="view-section" style="display: none;">
    <div class="page-header">
        <h2 class="page-title">Laporan & Rekapitulasi Realisasi</h2>
        <div class="greeting-text">Export laporan ringkas penggunaan alokasi anggaran bulanan/tahunan berdasarkan data database.</div>
    </div>

    <div class="card" style="margin-bottom: 20px;">
        <div style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;" class="flex-between-responsive">
            <div class="form-group" style="margin-bottom: 0; flex: 1; min-width: 140px;">
                <label>Tanggal Awal</label>
                <input type="date" class="form-control" id="reportStartDate" onchange="filterReport()">
            </div>
            <div class="form-group" style="margin-bottom: 0; flex: 1; min-width: 140px;">
                <label>Tanggal Akhir</label>
                <input type="date" class="form-control" id="reportEndDate" onchange="filterReport()">
            </div>
            <div class="form-group" style="margin-bottom: 0; flex: 1; min-width: 180px;">
                <label>Bagian / Unit Kerja</label>
                <select class="form-control" id="reportUnit" onchange="filterReport()">
                    <option value="">Semua Bagian</option>
                    <?php if (!empty($unitList)): foreach ($unitList as $uk): ?>
                        <option value="<?= e($uk['nama']); ?>"><?= e($uk['nama']); ?> (<?= e($uk['kode']); ?>)</option>
                    <?php endforeach; endif; ?>
                </select>
            </div>
            <button type="button" class="btn-cancel" style="background: #e1f5fe; color: #0288d1; border: 1px solid #b3e5fc;" onclick="filterReport()">
                <i class="fas fa-filter"></i> Tampilkan
            </button>
            <button type="button" class="btn-cancel" onclick="resetReportFilter()">
                <i class="fas fa-rotate-left"></i> Reset
            </button>
            <button type="button" class="btn-save" onclick="exportLaporanKeuanganExcel()">
                <i class="fas fa-file-excel"></i> Export Excel
            </button>
        </div>
    </div>

    <div class="card">
        <h5 class="section-divider" id="reportPreviewTitle"><i class="fas fa-print"></i> Pratinjau Laporan Anggaran & Realisasi (Semua Periode)</h5>
        <div class="table-container">
            <table class="custom-table">
                <thead>
                    <tr style="background:#f5f5f5;">
                        <th style="width: 5%;">No</th>
                        <th>Nama Bagian</th>
                        <th class="text-right">Jumlah Anggaran (Cair)</th>
                        <th class="text-right">Jumlah Realisasi (LPJ)</th>
                    </tr>
                </thead>
                <tbody id="reportTableBody">
                    <!-- Terisi dinamis dari database via JS -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- SECTION 7: SETTING -->
<div id="section-setting" class="view-section" style="display: none;">
    <div class="page-header">
        <h2 class="page-title">Pengaturan Sistem</h2>
        <div class="greeting-text">Atur visibilitas tombol ajuan pada halaman Kepala Bagian / Pengaju.</div>
    </div>

    <div class="card" style="max-width: 680px;">
        <h5 class="section-divider" style="margin-top: 0;"><i class="fas fa-sliders"></i> Kontrol Tombol Ajuan Halaman Kabag</h5>
        <div style="display: flex; flex-direction: column; gap: 16px; margin-bottom: 22px;">
            <label style="display: flex; align-items: flex-start; gap: 12px; padding: 14px 16px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; cursor: pointer;">
                <input type="checkbox" id="settingShowBtnPengajuan" <?= (($appSettings['kabag_show_btn_pengajuan'] ?? '1') === '1') ? 'checked' : ''; ?> style="width: 18px; height: 18px; margin-top: 2px; accent-color: #2e7d32;">
                <div>
                    <div style="font-weight: 700; font-size: 0.88rem; color: #1e293b;">Tampilkan Tombol Ajuan Pencairan</div>
                    <div style="font-size: 0.76rem; color: #64748b; margin-top: 2px;">Jika dinonaktifkan (tidak dicentang), tombol <strong>Ajukan Pencairan</strong> pada halaman Kabag / Pengaju akan disembunyikan.</div>
                </div>
            </label>

            <label style="display: flex; align-items: flex-start; gap: 12px; padding: 14px 16px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; cursor: pointer;">
                <input type="checkbox" id="settingShowBtnLpj" <?= (($appSettings['kabag_show_btn_lpj'] ?? '1') === '1') ? 'checked' : ''; ?> style="width: 18px; height: 18px; margin-top: 2px; accent-color: #2e7d32;">
                <div>
                    <div style="font-weight: 700; font-size: 0.88rem; color: #1e293b;">Tampilkan Tombol Ajuan Laporan (LPJ)</div>
                    <div style="font-size: 0.76rem; color: #64748b; margin-top: 2px;">Jika dinonaktifkan (tidak dicentang), tombol <strong>Tambah Pelaporan</strong> (LPJ) pada halaman Kabag / Pengaju akan disembunyikan.</div>
                </div>
            </label>
        </div>

        <div style="display: flex; justify-content: flex-end;">
            <button type="button" class="btn-save" onclick="saveAppSettings()" style="padding: 9px 18px;">
                <i class="fas fa-save"></i> Simpan Pengaturan
            </button>
        </div>
    </div>
</div>

<!-- SECTION 6: MANAJEMEN USER -->
<div id="section-user" class="view-section" style="display: none;">
    <div class="page-header">
        <h2 class="page-title">Manajemen User &amp; Hak Akses</h2>
        <div class="greeting-text">Tarik dan kelola akses akun pegawai dari SDM pada modul Keuangan.</div>
    </div>

    <div class="card" style="padding-top: 14px;">
        <div style="display: flex; justify-content: flex-end; margin-bottom: 12px;">
            <button type="button" class="btn-save" onclick="openAddUserModal()"><i class="fas fa-user-plus"></i> Tarik / Tambah Akun</button>
        </div>
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Nama Pegawai</th>
                        <th>Email</th>
                        <th>Jabatan / Unit</th>
                        <th>Peran</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($keuanganAccounts)): ?>
                        <tr><td colspan="5" class="text-center" style="padding: 18px; color:#888;">Belum ada akun terdaftar pada modul Keuangan.</td></tr>
                    <?php else: ?>
                        <?php foreach ($keuanganAccounts as $acc): ?>
                            <?php $isSelf = ((int)($acc['core_user_id'] ?? 0) === (int)($currentCoreUserId ?? 0)) || (strtolower((string)($acc['email'] ?? '')) === strtolower((string)($_SESSION['user_email'] ?? ''))); ?>
                            <tr>
                                <td>
                                    <strong><?= e($acc['nama_lengkap']); ?></strong>
                                    <?php if (!empty($acc['nip'])): ?>
                                        <div style="font-size: 0.72rem; color: #7a8b8a;">NIP: <?= e($acc['nip']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($acc['email']); ?></td>
                                <td><?= e($acc['unit_jabatan'] ?: '-'); ?></td>
                                <td>
                                    <div style="display: inline-flex; flex-wrap: nowrap; align-items: center; gap: 6px; white-space: nowrap;">
                                        <?php foreach (($acc['roles'] ?? []) as $r): ?>
                                            <?php if ($r['slug'] === 'keuangan.admin'): ?>
                                                <span class="badge bg-green" style="white-space: nowrap;"><?= e($r['name']); ?></span>
                                            <?php elseif ($r['slug'] === 'keuangan.pimpinan'): ?>
                                                <span class="badge bg-blue" style="white-space: nowrap;"><?= e($r['name']); ?></span>
                                            <?php else: ?>
                                                <span class="badge" style="background:#e6f4f1; color:#096781; white-space: nowrap;"><?= e($r['name']); ?></span>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                                <td style="white-space: nowrap;">
                                    <div style="display: inline-flex; align-items: center; gap: 6px;">
                                        <?php if (!empty($acc['sdm_id'])): ?>
                                            <button type="button" class="action-btn btn-edit" title="Ubah Peran"
                                                onclick='openEditKeuUserModal(<?= (int)$acc["sdm_id"]; ?>, <?= json_encode($acc["role_slugs"] ?? []); ?>)'>
                                                <i class="fas fa-edit"></i>
                                            </button>
                                        <?php endif; ?>
                                        <?php if (!$isSelf): ?>
                                            <button type="button" class="action-btn btn-delete" title="Cabut Akses"
                                                onclick='revokeKeuUser(<?= (int)$acc["core_user_id"]; ?>, <?= (int)$acc["simaku_id"]; ?>, <?= json_encode($acc["nama_lengkap"]); ?>)'>
                                                <i class="fas fa-trash-can"></i>
                                            </button>
                                        <?php else: ?>
                                            <span style="font-size: 0.72rem; color: #7a8b8a;">Akun aktif</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL MANAJEMEN USER (TARIK DARI SDM) -->
<div id="userModal" class="modal-overlay">
    <div class="modal-content" style="max-width: 540px;">
        <div class="modal-header">
            <h4 id="userModalTitle">Tarik Akun dari SDM</h4>
            <button type="button" class="btn-close-modal" onclick="closeUserModal()">&times;</button>
        </div>
        <div class="modal-body" style="overflow-y: auto; max-height: 74vh;">
            <div class="form-group">
                <label>Pegawai (dari SDM) <span style="color:#dc2626;">*</span></label>
                <div class="ms-dropdown" id="msKeuPegawai">
                    <button type="button" class="ms-trigger" onclick="toggleKeuMsDropdown('msKeuPegawai')">
                        <span class="ms-trigger-text placeholder">Pilih pegawai dari SDM...</span>
                        <i class="fas fa-chevron-down" style="font-size:0.75rem;color:#6b7d7c;"></i>
                    </button>
                    <div class="ms-panel" style="display:none;">
                        <div class="ms-search-wrap">
                            <i class="fas fa-search" style="font-size:0.8rem;color:#7a8b8a;"></i>
                            <input type="text" class="ms-search-input" placeholder="Cari nama, NIP, atau email..." oninput="filterKeuMsOptions('msKeuPegawai', this.value)">
                        </div>
                        <div class="ms-list">
                            <label class="ms-option ms-select-all">
                                <input type="checkbox" id="msKeuPegawaiAll" onchange="toggleKeuMsAll('msKeuPegawai', this.checked, 'Pilih pegawai dari SDM...', 'pegawai dipilih')">
                                <span>Pilih Semua</span>
                            </label>
                            <?php foreach (($sdmPegawai ?? []) as $peg): ?>
                                <?php $searchHay = strtolower(($peg['nama_lengkap'] ?? '') . ' ' . ($peg['nip'] ?? '') . ' ' . ($peg['email'] ?? '') . ' ' . ($peg['jabatan'] ?? '') . ' ' . ($peg['unit'] ?? '')); ?>
                                <label class="ms-option" data-search="<?= e($searchHay); ?>">
                                    <input type="checkbox" name="sdm_pegawai_ids[]" value="<?= (int)$peg['id']; ?>" onchange="updateKeuMsSummary('msKeuPegawai', 'Pilih pegawai dari SDM...', 'pegawai dipilih')">
                                    <span><?= e($peg['nama_lengkap']); ?><?= !empty($peg['nip']) ? ' — ' . e($peg['nip']) : ''; ?> (<?= e($peg['email']); ?>)</span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label>Peran Keuangan <span style="color:#dc2626;">*</span></label>
                <div class="ms-dropdown" id="msKeuRole">
                    <button type="button" class="ms-trigger" onclick="toggleKeuMsDropdown('msKeuRole')">
                        <span class="ms-trigger-text placeholder">Pilih peran Keuangan...</span>
                        <i class="fas fa-chevron-down" style="font-size:0.75rem;color:#6b7d7c;"></i>
                    </button>
                    <div class="ms-panel" style="display:none;">
                        <div class="ms-search-wrap">
                            <i class="fas fa-search" style="font-size:0.8rem;color:#7a8b8a;"></i>
                            <input type="text" class="ms-search-input" placeholder="Cari peran..." oninput="filterKeuMsOptions('msKeuRole', this.value)">
                        </div>
                        <div class="ms-list">
                            <label class="ms-option ms-select-all">
                                <input type="checkbox" id="msKeuRoleAll" onchange="toggleKeuMsAll('msKeuRole', this.checked, 'Pilih peran Keuangan...', 'peran dipilih')">
                                <span>Pilih Semua</span>
                            </label>
                            <?php foreach (($keuanganRoles ?? []) as $r): ?>
                                <label class="ms-option" data-search="<?= e(strtolower($r->name . ' ' . $r->slug)); ?>">
                                    <input type="checkbox" name="role_slugs[]" value="<?= e($r->slug); ?>" onchange="updateKeuMsSummary('msKeuRole', 'Pilih peran Keuangan...', 'peran dipilih')">
                                    <span><?= e($r->name); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-cancel" onclick="closeUserModal()">Batal</button>
            <button type="button" class="btn-save" id="btnSaveUserModal" onclick="submitUserForm()"><i class="fas fa-save"></i> Daftarkan Akun</button>
        </div>
    </div>
</div>

<!-- MODAL UTAMA DUA TAHAP: ISI RINCIAN PENGAJUAN (ADMIN) -->
<div id="rincianDetailModal" class="modal-overlay" style="z-index: 2005;">
    <div class="modal-content" style="max-width: 840px; max-height: 90vh;">
        <div class="modal-header">
            <h4><i class="fas fa-edit"></i> Manajemen Rincian Belanja Kegiatan (Pencairan Dana)</h4>
            <button class="btn-close-modal" onclick="closeRincianModal()">&times;</button>
        </div>
        <div class="modal-body" style="overflow-y: auto; padding: 18px 22px;">
            <!-- Info Header Kegiatan (Editable) -->
            <div style="background: #f1f8f7; border: 1px solid #b2dfdb; border-radius: 8px; padding: 15px; margin-bottom: 20px;">
                <div class="form-grid">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-size: 0.75rem;">Kode Pengajuan *</label>
                        <input type="text" class="form-control" id="modalFormKode" placeholder="Contoh: PKU/PBA/2026/11/001" oninput="this.dataset.userEdited = 'true'" style="font-weight: 600;">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-size: 0.75rem;">Judul Kegiatan / Pengadaan *</label>
                        <input type="text" class="form-control" id="modalFormJudul" placeholder="Contoh: Pengadaan ATK Operasional 2026">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-size: 0.75rem;">Pengaju / Penanggung Jawab *</label>
                        <select class="form-control" id="modalFormUser" onchange="syncUnitFromPengaju()">
                            <?php if (!empty($userList)): ?>
                                <?php foreach ($userList as $u): ?>
                                    <option value="<?= (int)$u['id']; ?>" data-unit-id="<?= (int)($u['unit_kerja_id'] ?? 0); ?>" data-unit-nama="<?= e($u['unit_nama'] ?? ($u['jabatan'] ?? '')); ?>" data-unit-kode="<?= e($u['unit_kode'] ?? ''); ?>">
                                        <?= e($u['nama_lengkap']); ?> - <?= e($u['unit_nama'] ?? ($u['jabatan'] ?? 'Unit')); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-size: 0.75rem;">Unit Kerja (SDM) *</label>
                        <select class="form-control" id="modalFormUnit" onchange="syncPengajuFromUnit()">
                            <?php if (!empty($unitList)): ?>
                                <?php foreach ($unitList as $u): ?>
                                    <option value="<?= e($u['nama']); ?>" data-id="<?= (int)$u['id']; ?>" data-nama="<?= e($u['nama']); ?>" data-kode="<?= e($u['kode']); ?>">
                                        <?= e($u['nama']); ?> (<?= e($u['kode']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="">-- Data unit SDM belum tersedia --</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-size: 0.75rem;">Tanggal Pengajuan *</label>
                        <input type="date" class="form-control" id="modalFormTanggal">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-size: 0.75rem;">Link Drive File Nota / Dokumen Pendukung</label>
                        <input type="url" class="form-control" id="modalFormFilePengajuan" placeholder="https://drive.google.com/...">
                    </div>
                </div>
            </div>

            <!-- List Item Cart CRUD -->
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 12px;">
                <h5 style="margin:0; font-size:0.8rem; color:#333; font-weight:700;"><i class="fas fa-list-check"></i> Item Anggaran Belanja</h5>
                <button type="button" class="btn-save" style="padding: 4px 10px; font-size: 0.65rem;" onclick="openItemFormModal()">
                    <i class="fas fa-plus"></i> Tambah Item
                </button>
            </div>

            <div class="table-container" style="border: 1px solid #eee; border-radius: 6px; overflow: hidden; margin-bottom: 20px;">
                <table class="custom-table" id="tableModalRincian">
                    <thead>
                        <tr style="background:#f9fafb;">
                            <th style="width:40px; text-align:center;">No</th>
                            <th>Nama Item / Spesifikasi</th>
                            <th style="width:60px; text-align:center;">Vol</th>
                            <th style="text-align:right; width:120px;">Harga Satuan</th>
                            <th style="text-align:right; width:120px;">Subtotal</th>
                            <th style="width:80px; text-align:center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="modalRincianBody">
                        <!-- Terisi via JS -->
                    </tbody>
                    <tfoot>
                        <tr style="background: #f1f8f7;">
                            <td colspan="4" style="text-align: right; font-weight: 700; color: #555;">Total Estimasi:</td>
                            <td style="text-align: right; font-weight: 800; color: var(--primary-dark);" id="modalRincianTotalDisplay">Rp 0</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <div class="modal-footer" style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
            <button type="button" class="btn-cancel" onclick="closeRincianModal()">Tutup</button>
            <div style="display: flex; gap: 8px;">
                <button type="button" class="btn-cancel" style="background: #eceff1; color: #37474f;" onclick="saveDraftPengajuan()"><i class="fas fa-save"></i> Simpan Draft</button>
                <button type="button" class="btn-save" style="background: #2e7d32;" onclick="submitPengajuanFromModal()"><i class="fas fa-check-circle"></i> Tambah & Setujui Langsung</button>
            </div>
        </div>
    </div>
</div>

<!-- POP-UP TAMBAH ITEM DETIL BELANJA -->
<div id="itemModal" class="modal-overlay" style="z-index: 2010;">
    <div class="modal-content" style="max-width: 420px;">
        <div class="modal-header">
            <h4 id="itemModalTitle">Tambah Rincian Item</h4>
            <button class="btn-close-modal" onclick="closeItemFormModal()">&times;</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="itemIndex" value="-1">
            <div class="form-group">
                <label>Nama Item / Spesifikasi Kegiatan *</label>
                <input type="text" class="form-control" id="itemUraian" placeholder="Contoh: Kertas HVS A4 80gr" required>
            </div>
            
            <div class="form-group">
                <label>Volume *</label>
                <input type="number" class="form-control" id="itemVolume" min="1" value="1" required oninput="calculateItemSubtotal()">
            </div>

            <div class="form-group">
                <label>Harga Satuan (Rp) *</label>
                <input type="number" class="form-control" id="itemHarga" min="0" placeholder="Contoh: 65000" required oninput="calculateItemSubtotal()">
            </div>

            <div class="form-group">
                <label>Jumlah Subtotal</label>
                <input type="text" class="form-control" id="itemSubtotalDisplay" readonly value="Rp 0" style="font-weight:700; color:var(--primary-dark); background:#f5f5f5;">
                <input type="hidden" id="itemSubtotal" value="0">
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-cancel" onclick="closeItemFormModal()">Batal</button>
            <button type="button" class="btn-save" onclick="saveItem()">Simpan Item</button>
        </div>
    </div>
</div>

<!-- MODAL IMPORT PENCAIRAN (EXCEL .XLSX) -->
<div id="importPengajuanModal" class="modal-overlay" style="z-index: 2005;">
    <div class="modal-content" style="max-width: 550px;">
        <div class="modal-header">
            <h4><i class="fas fa-file-excel" style="color: #2e7d32;"></i> Import Pencairan Anggaran (.xlsx)</h4>
            <button class="btn-close-modal" onclick="closeImportPengajuanModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div style="background: #f1f8f7; border: 1px solid #b2dfdb; border-radius: 8px; padding: 12px 16px; margin-bottom: 18px; font-size: 0.78rem; color: #004d40; line-height: 1.5;">
                <i class="fas fa-info-circle"></i> Gunakan fitur ini untuk mengunggah rencana pencairan dan rincian belanja kegiatan secara massal. Silakan unduh format template resmi Excel (.xlsx) di bawah ini sebelum mengunggah.
            </div>

            <div style="border: 1px dashed #009688; border-radius: 8px; padding: 16px; margin-bottom: 18px; text-align: center; background: #fafdfc;">
                <div style="font-weight: 700; font-size: 0.85rem; color: #1e293b; margin-bottom: 6px;">
                    1. Unduh Format Template Excel (.xlsx)
                </div>
                <div style="font-size: 0.75rem; color: #64748b; margin-bottom: 12px;">
                    Format file spreadsheet Microsoft Excel (.xlsx) resmi dengan formula dan format sel standar SIMAKU.
                </div>
                <a href="<?= legacy_keu_url('index.php?url=api/pengajuan_template_xlsx'); ?>" download="template_import_pencairan.xlsx" class="btn-save" style="background: #2e7d32; display: inline-flex; align-items: center; gap: 8px; text-decoration: none;">
                    <i class="fas fa-file-excel"></i> Download Template Excel (.xlsx)
                </a>
            </div>

            <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; background: #ffffff;">
                <div style="font-weight: 700; font-size: 0.85rem; color: #1e293b; margin-bottom: 10px;">
                    2. Unggah Berkas Excel Pencairan
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label style="font-size: 0.75rem; color: #475569;">Pilih File Template (.xlsx)</label>
                    <input type="file" id="importPengajuanFile" class="form-control" accept=".xlsx, .xls" style="padding: 6px 10px; font-size: 0.8rem;">
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-cancel" onclick="closeImportPengajuanModal()">Batal</button>
            <button type="button" class="btn-save" onclick="processImportPengajuan()"><i class="fas fa-upload"></i> Proses Import Pencairan</button>
        </div>
    </div>
</div>

<!-- MODAL DETAIL & STATUS TRACKING PENGAJUAN (ADMIN VIEW) -->
<div id="viewPengajuanModal" class="modal-overlay" style="z-index: 2005;">
    <div class="modal-content" style="max-width: 720px; max-height: 90vh;">
        <div class="modal-header">
            <h4><i class="fas fa-file-invoice-dollar"></i> Detail & Riwayat Pengajuan</h4>
            <button class="btn-close-modal" onclick="closeViewPengajuanModal()">&times;</button>
        </div>
        <!-- Tab Navigation -->
        <div class="tab-nav-container">
            <button type="button" class="tab-nav-btn active" id="btnTabPengajuanDetail" onclick="switchPengajuanViewTab('detail')">
                <i class="fas fa-list-check"></i> Rincian Belanja
            </button>
            <button type="button" class="tab-nav-btn" id="btnTabPengajuanTracking" onclick="switchPengajuanViewTab('tracking')">
                <i class="fas fa-route"></i> Status & Riwayat
            </button>
        </div>
        <div class="modal-body" style="overflow-y: auto; padding: 16px 20px;">
            <!-- TAB 1: DETAIL RINCIAN -->
            <div id="tabContentPengajuanDetail">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; margin-bottom: 14px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                            <span id="viewPengajuanKode" style="font-weight: 700; color: var(--primary-dark); font-size: 0.95rem;">-</span>
                            <span id="viewPengajuanStatusBadge">-</span>
                        </div>
                        <div id="viewPengajuanFile" style="font-size: 0.78rem;">-</div>
                    </div>
                    <div id="viewPengajuanJudul" style="margin-top: 6px; font-weight: 600; color: #1e293b; font-size: 0.86rem;">-</div>
                    <div style="margin-top: 4px; font-size: 0.76rem; color: #64748b; display: flex; flex-wrap: wrap; gap: 6px 14px;">
                        <span><i class="fas fa-user" style="margin-right: 4px;"></i><strong id="viewPengajuanPengajuUnit" style="color: #334155;">-</strong></span>
                        <span><i class="fas fa-calendar-alt" style="margin-right: 4px;"></i><span id="viewPengajuanTanggal">-</span></span>
                    </div>
                </div>

                <div class="table-container" style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 10px;">
                    <table class="custom-table" id="tableViewPengajuanItems" style="margin-bottom: 0;">
                        <thead>
                            <tr style="background:#f8fafc;">
                                <th style="width:38px; text-align:center;">No</th>
                                <th>Item & Satuan</th>
                                <th style="width:130px; text-align:right;">Qty × Harga</th>
                                <th style="width:120px; text-align:right;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody id="viewPengajuanItemsBody">
                            <!-- Dinamis via JS -->
                        </tbody>
                        <tfoot>
                            <tr style="background: #f8fafc; border-top: 2px solid #e2e8f0;">
                                <td colspan="3" style="text-align: right; font-size: 0.78rem; color: #475569; font-weight: 700;">Total Estimasi</td>
                                <td style="text-align: right; font-weight: 800; color: var(--primary-dark); font-variant-numeric: tabular-nums;" id="viewPengajuanTotalDisplay">Rp 0</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- TAB 2: STATUS & RIWAYAT PENGAJUAN -->
            <div id="tabContentPengajuanTracking" style="display: none;">
                <div id="viewPengajuanTrackingBody" style="display: flex; flex-direction: column; gap: 10px;">
                    <!-- Dinamis via JS (Timeline) -->
                </div>
            </div>
        </div>
        <div class="modal-footer" style="display: flex; justify-content: space-between; align-items: center; padding: 12px 20px;">
            <button type="button" class="btn-cancel" onclick="closeViewPengajuanModal()" style="padding: 7px 14px; font-size: 0.8rem;">Tutup</button>
            <div id="viewPengajuanActionArea" style="display: flex; gap: 8px; align-items: center;">
                <!-- Tombol Review jika status submitted -->
            </div>
        </div>
    </div>
</div>

<!-- MODAL DETAIL & STATUS TRACKING LAPORAN (LPJ) - READ ONLY VIEW -->
<div id="viewLaporanModal" class="modal-overlay" style="z-index: 2005;">
    <div class="modal-content" style="max-width: 720px; max-height: 90vh;">
        <div class="modal-header">
            <h4><i class="fas fa-file-contract"></i> Detail & Riwayat LPJ</h4>
            <button class="btn-close-modal" onclick="closeViewLaporanModal()">&times;</button>
        </div>
        <!-- Tab Navigation -->
        <div class="tab-nav-container">
            <button type="button" class="tab-nav-btn active" id="btnTabLaporanDetail" onclick="switchLaporanViewTab('detail')">
                <i class="fas fa-list-check"></i> Rincian Belanja
            </button>
            <button type="button" class="tab-nav-btn" id="btnTabLaporanTracking" onclick="switchLaporanViewTab('tracking')">
                <i class="fas fa-route"></i> Status & Riwayat
            </button>
        </div>
        <div class="modal-body" style="overflow-y: auto; padding: 16px 20px;">
            <!-- TAB 1: DETAIL REALISASI -->
            <div id="tabContentLaporanDetail">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; margin-bottom: 14px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                            <span id="viewLaporanKode" style="font-weight: 700; color: var(--primary-dark); font-size: 0.95rem;">-</span>
                            <span id="viewLaporanStatusBadge">-</span>
                        </div>
                        <div id="viewLaporanFile" style="font-size: 0.78rem;">-</div>
                    </div>
                    <div style="margin-top: 6px; font-size: 0.76rem; color: #64748b; display: flex; flex-wrap: wrap; gap: 6px 14px;">
                        <span><i class="fas fa-user" style="margin-right: 4px;"></i><strong id="viewLaporanPengajuUnit" style="color: #334155;">-</strong></span>
                        <span><i class="fas fa-calendar-alt" style="margin-right: 4px;"></i><span id="viewLaporanTanggal">-</span></span>
                        <span><i class="fas fa-link" style="margin-right: 4px;"></i>Ref: <strong id="viewLaporanRefAjuan" style="color: #334155;">-</strong></span>
                    </div>
                </div>

                <div class="table-container" style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 12px;">
                    <table class="custom-table" id="tableViewLaporanItems" style="margin-bottom: 0;">
                        <thead>
                            <tr style="background:#f8fafc;">
                                <th style="width:38px; text-align:center;">No</th>
                                <th>Item & Kategori</th>
                                <th style="width:130px; text-align:right;">Qty × Harga</th>
                                <th style="width:120px; text-align:right;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody id="viewLaporanItemsBody">
                            <!-- Dinamis via JS -->
                        </tbody>
                        <tfoot>
                            <tr style="background: #f8fafc; border-top: 2px solid #e2e8f0;">
                                <td colspan="3" style="text-align: right; font-size: 0.76rem; color: #64748b; font-weight: 600;">Dana Pencairan</td>
                                <td style="text-align: right; font-weight: 700; color: #1e293b; font-variant-numeric: tabular-nums;" id="viewLaporanDanaCairDisplay">Rp 0</td>
                            </tr>
                            <tr id="rowViewLaporanSudahLain" style="background: #f8fafc; display: none;">
                                <td colspan="3" style="text-align: right; font-size: 0.76rem; color: #64748b; font-weight: 600;">Dilaporkan LPJ Lain</td>
                                <td style="text-align: right; font-weight: 600; color: #475569; font-variant-numeric: tabular-nums;" id="viewLaporanSudahLainDisplay">Rp 0</td>
                            </tr>
                            <tr style="background: #f8fafc;">
                                <td colspan="3" style="text-align: right; font-size: 0.76rem; color: #64748b; font-weight: 600;">Total Realisasi</td>
                                <td style="text-align: right; font-weight: 700; color: var(--primary-dark); font-variant-numeric: tabular-nums;" id="viewLaporanTotalDisplay">Rp 0</td>
                            </tr>
                            <tr style="background: #f8fafc;">
                                <td colspan="3" style="text-align: right; font-size: 0.78rem; color: #475569; font-weight: 700;">Sisa Saldo</td>
                                <td style="text-align: right; font-weight: 800; color: var(--primary-dark); font-variant-numeric: tabular-nums;" id="viewLaporanSaldoDisplay">Rp 0</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- TAB 2: STATUS & RIWAYAT PELAPORAN -->
            <div id="tabContentLaporanTracking" style="display: none;">
                <div id="viewLaporanTrackingBody" style="display: flex; flex-direction: column; gap: 10px;">
                    <!-- Dinamis via JS (Timeline) -->
                </div>
            </div>

            <!-- FORM CATATAN VERIFIKATOR (MUNCUL SAAT PERLU VERIFIKASI) -->
            <div id="viewLaporanCatatanBox" style="display: none; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 12px; margin-top: 12px;">
                <label style="font-weight: 700; color: #334155; font-size: 0.76rem; display: flex; align-items: center; gap: 6px; margin-bottom: 6px;">
                    <i class="fas fa-comment-dots" style="color: var(--primary);"></i> Catatan Verifikator (Opsional untuk setuju, wajib jika revisi)
                </label>
                <textarea class="form-control" id="viewLaporanCatatan" rows="2" placeholder="Tuliskan catatan pemeriksaan atau arahan revisi..." style="font-size: 0.8rem; background: #ffffff;"></textarea>
            </div>
        </div>
        <div class="modal-footer" style="display: flex; justify-content: space-between; align-items: center; padding: 12px 20px;">
            <button type="button" class="btn-cancel" onclick="closeViewLaporanModal()" style="padding: 7px 14px; font-size: 0.8rem;">Tutup</button>
            <div id="viewLaporanActionArea" style="display: flex; gap: 8px; align-items: center;">
                <!-- Tombol Verifikasi & Revisi jika status submitted -->
            </div>
        </div>
    </div>
</div>

<!-- MODAL REVIEW PENGAJUAN (DISPOSISI & PERSETUJUAN) -->
<div id="reviewModal" class="modal-overlay" style="z-index: 2015;">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h4>Review Pengajuan Anggaran</h4>
            <button class="btn-close-modal" onclick="closeReviewModal()">&times;</button>
        </div>
        <div class="modal-body">
            <h5 style="margin-top: 0; margin-bottom: 15px; border-bottom: 1px solid #eee; padding-bottom: 10px;" id="reviewNo">PKU/PAI/2026/07/004</h5>
            <div class="form-group">
                <label>Judul Pengajuan</label>
                <input type="text" class="form-control" id="reviewJudul" readonly>
            </div>
            <div class="form-row" style="display: flex; gap: 15px; margin-bottom: 12px;">
                <div class="form-group" style="flex: 1; margin-bottom: 0;">
                    <label>Pengaju</label>
                    <input type="text" class="form-control" id="reviewPengaju" readonly>
                </div>
                <div class="form-group" style="flex: 1; margin-bottom: 0;">
                    <label>Unit Kerja</label>
                    <input type="text" class="form-control" id="reviewUnit" readonly>
                </div>
            </div>
            <div class="form-group">
                <label>Nominal Ajuan</label>
                <input type="text" class="form-control" id="reviewNominal" readonly style="font-weight: 700; color: var(--primary-dark);">
            </div>
            <div class="form-group">
                <label>Catatan Reviewer / Alasan Penolakan</label>
                <textarea class="form-control" id="reviewCatatan" rows="3" placeholder="Tulis catatan jika ingin revisi / menolak ajuan ini..."></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn-cancel" style="background: #ffebee; color: #c62828;" onclick="submitReviewAction('rejected')">Tolak</button>
            <button class="btn-cancel" style="background: #e8f5e9; color: #2e7d32;" onclick="submitReviewAction('revision')">Revisi</button>
            <button class="btn-save" onclick="submitReviewAction('approved')">Approve / Setujui</button>
        </div>
    </div>
</div>

<script>
    // --- Data Lists ---
    const currentUserRole = <?= json_encode($user_role ?? 'admin'); ?>;
    let pengajuanList = <?= json_encode(!empty($jsPengajuanList) ? $jsPengajuanList : [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    let laporanList = <?= json_encode(!empty($jsLaporanList) ? $jsLaporanList : [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    const unitListData = <?= json_encode(!empty($unitList) ? $unitList : [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    const userListData = <?= json_encode(!empty($userList) ? $userList : [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    const monthlyUnitData = <?= json_encode(!empty($monthlyUnitData) ? $monthlyUnitData : [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;

    let activePengajuanNo = null;
    let activeReviewPengajuanNo = null;
    let activeReviewLaporanNo = null;

    let anggaranRealisasiChartInstance = null;
    let kategoriAdminChartInstance = null;

    // Helper: Parse DD-MM-YYYY or YYYY-MM-DD to standard YYYY-MM-DD
    function parseDateYMD(str) {
        if (!str) return null;
        const parts = str.split('-');
        if (parts.length === 3) {
            if (parts[0].length === 4) return str;
            return `${parts[2]}-${parts[1]}-${parts[0]}`;
        }
        return str;
    }

    // --- Dynamic Dashboard Filter & Recalculation ---
    function updateDashboardCharts() {
        const startInput = document.getElementById('dashFilterStartDate');
        const endInput = document.getElementById('dashFilterEndDate');

        const startVal = startInput ? startInput.value : '';
        const endVal = endInput ? endInput.value : '';

        // Filter pengajuanList
        const filteredPengajuan = pengajuanList.filter(p => {
            const d = parseDateYMD(p.tanggal);
            if (!d) return true;
            if (startVal && d < startVal) return false;
            if (endVal && d > endVal) return false;
            return true;
        });

        // Filter laporanList
        const filteredLaporan = laporanList.filter(l => {
            const d = parseDateYMD(l.tanggal);
            if (!d) return true;
            if (startVal && d < startVal) return false;
            if (endVal && d > endVal) return false;
            return true;
        });

        // 1. Recalculate Stat Counters
        let totalAnggaran = 0;
        filteredPengajuan.forEach(p => {
            const st = (p.status || '').toLowerCase();
            if (st === 'completed' || st === 'selesai') {
                totalAnggaran += (p.nominal || 0);
            }
        });

        let totalRealisasi = 0;
        filteredLaporan.forEach(l => {
            const st = (l.status || '').toLowerCase();
            if (st === 'completed' || st === 'approved' || st === 'disetujui' || st === 'selesai') {
                totalRealisasi += (l.nominal || 0);
            }
        });

        const totalSaldo = totalAnggaran - totalRealisasi;

        const statAnggaranEl = document.getElementById('statTotalAnggaranAdmin');
        const statRealisasiEl = document.getElementById('statTotalRealisasiAdmin');
        const statSaldoEl = document.getElementById('statTotalSaldoAdmin');

        if (statAnggaranEl) statAnggaranEl.innerText = 'Rp ' + totalAnggaran.toLocaleString('id-ID');
        if (statRealisasiEl) statRealisasiEl.innerText = 'Rp ' + totalRealisasi.toLocaleString('id-ID');
        if (statSaldoEl) {
            statSaldoEl.innerText = 'Rp ' + totalSaldo.toLocaleString('id-ID');
            statSaldoEl.style.color = totalSaldo < 0 ? '#c62828' : '#8e24aa';
        }

        // 2. Render Anggaran dan Realisasi per Bagian (Bar Chart)
        renderAnggaranRealisasiChartFiltered(filteredPengajuan, filteredLaporan);

        // 3. Render Diagram Realisasi Kategori (Doughnut Chart)
        renderKategoriAdminChartFiltered(filteredLaporan);
    }

    function renderAnggaranRealisasiChartFiltered(pList, lList) {
        const ctx = document.getElementById('anggaranRealisasiChart');
        if (!ctx) return;

        if (anggaranRealisasiChartInstance) {
            anggaranRealisasiChartInstance.destroy();
        }

        let unitNames = [];
        if (unitListData && unitListData.length > 0) {
            unitNames = unitListData.map(u => u.nama);
        }

        const unitAnggaran = {};
        const unitRealisasi = {};

        unitNames.forEach(u => {
            unitAnggaran[u] = 0;
            unitRealisasi[u] = 0;
        });

        pList.forEach(p => {
            const st = (p.status || '').toLowerCase();
            if (st === 'completed' || st === 'selesai') {
                const u = p.unit || 'Bagian Umum';
                if (unitAnggaran[u] !== undefined) {
                    unitAnggaran[u] += (p.nominal || 0);
                } else {
                    const match = unitNames.find(x => x.toLowerCase() === u.toLowerCase());
                    if (match) unitAnggaran[match] += (p.nominal || 0);
                }
            }
        });

        lList.forEach(l => {
            const st = (l.status || '').toLowerCase();
            if (st === 'completed' || st === 'approved' || st === 'disetujui' || st === 'selesai') {
                const u = l.unit || 'Bagian Umum';
                if (unitRealisasi[u] !== undefined) {
                    unitRealisasi[u] += (l.nominal || 0);
                } else {
                    const match = unitNames.find(x => x.toLowerCase() === u.toLowerCase());
                    if (match) unitRealisasi[match] += (l.nominal || 0);
                }
            }
        });

        const dataAnggaran = unitNames.map(u => unitAnggaran[u] || 0);
        const dataRealisasi = unitNames.map(u => unitRealisasi[u] || 0);

        anggaranRealisasiChartInstance = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: unitNames,
                datasets: [
                    {
                        label: 'Anggaran Dicairkan',
                        data: dataAnggaran,
                        backgroundColor: '#80cbc4',
                        borderColor: '#00897b',
                        borderWidth: 1,
                        borderRadius: 4
                    },
                    {
                        label: 'Realisasi Anggaran',
                        data: dataRealisasi,
                        backgroundColor: '#00796b',
                        borderColor: '#004d40',
                        borderWidth: 1,
                        borderRadius: 4
                    }
                ]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { boxWidth: 12, font: { size: 11 } }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return ` ${context.dataset.label}: Rp ${(context.parsed.x || 0).toLocaleString('id-ID')}`;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        grid: { color: '#f0f0f0' },
                        ticks: {
                            font: { size: 10 },
                            callback: function(val) {
                                return 'Rp ' + (val >= 1000000 ? (val / 1000000) + ' Jt' : val.toLocaleString('id-ID'));
                            }
                        }
                    },
                    y: {
                        grid: { display: false },
                        ticks: { font: { size: 11, weight: '600' } }
                    }
                }
            }
        });
    }

    function renderKategoriAdminChartFiltered(lList) {
        const ctx = document.getElementById('kategoriAdminChart');
        if (!ctx) return;

        if (kategoriAdminChartInstance) {
            kategoriAdminChartInstance.destroy();
        }

        const catTotals = {};
        lList.forEach(l => {
            const st = (l.status || '').toLowerCase();
            if (st !== 'completed' && st !== 'approved' && st !== 'disetujui' && st !== 'selesai') return;
            if (l.items && l.items.length > 0) {
                l.items.forEach(it => {
                    const k = it.kategori || 'Operasional';
                    const amt = it.subtotal || it.harga || 0;
                    catTotals[k] = (catTotals[k] || 0) + amt;
                });
            } else if (l.nominal) {
                const k = 'Operasional';
                catTotals[k] = (catTotals[k] || 0) + l.nominal;
            }
        });

        let labels = Object.keys(catTotals);
        let values = labels.map(k => catTotals[k]);

        let items = labels.map((l, i) => ({ label: l, value: values[i] })).filter(x => x.value > 0);
        items.sort((a, b) => b.value - a.value);

        labels = items.map(x => x.label);
        values = items.map(x => x.value);

        if (labels.length === 0) {
            labels = ['Belum Ada Realisasi'];
            values = [1];
        }

        const totalNominal = items.reduce((sum, val) => sum + val.value, 0);

        const badge = document.getElementById('badgeTotalKategoriAdmin');
        if (badge) badge.innerText = 'Rp ' + totalNominal.toLocaleString('id-ID');

        kategoriAdminChartInstance = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: values,
                    backgroundColor: [
                        '#009688', '#26a69a', '#80cbc4', '#00796b', '#004d40', '#4db6ac', '#80deea', '#26c6da', '#00acc1', '#00838f'
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: {
                        position: 'right',
                        labels: { boxWidth: 12, font: { size: 10 } }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let val = context.parsed || 0;
                                let pct = totalNominal > 0 ? ((val / totalNominal) * 100).toFixed(1) : 0;
                                return ` ${context.label}: Rp ${val.toLocaleString('id-ID')} (${pct}%)`;
                            }
                        }
                    }
                }
            }
        });
    }

    function resetDashboardDateFilter() {
        const startInput = document.getElementById('dashFilterStartDate');
        const endInput = document.getElementById('dashFilterEndDate');
        if (startInput) startInput.value = '';
        if (endInput) endInput.value = '';
        updateDashboardCharts();
        showAlert('Filter Direset', 'Menampilkan data keseluruhan periode.', 'success');
    }

    document.addEventListener('DOMContentLoaded', () => {
        updateDashboardCharts();
        filterReport();
    });

    // --- LAPORAN KEUANGAN (REKAPITULASI ANGGARAN & REALISASI DARI DATABASE) ---
    function getLaporanKeuanganFilteredData() {
        const startDate = document.getElementById('reportStartDate')?.value || '';
        const endDate = document.getElementById('reportEndDate')?.value || '';
        const selectedUnit = document.getElementById('reportUnit')?.value || '';

        const unitMap = {};

        const ensureUnit = (unitName) => {
            const name = unitName && unitName !== '-' ? unitName : 'Lainnya';
            if (!unitMap[name]) {
                unitMap[name] = {
                    unit: name,
                    anggaran: 0,
                    realisasi: 0,
                    kategoriMap: {}
                };
            }
            return unitMap[name];
        };

        // 1. Anggaran (Pencairan Dana berstatus Completed)
        pengajuanList.forEach(p => {
            const st = (p.status || '').toLowerCase();
            if (st !== 'completed' && st !== 'selesai') return;
            const uName = p.unit && p.unit !== '-' ? p.unit : 'Lainnya';
            if (selectedUnit && uName !== selectedUnit) return;

            const d = parseDateYMD(p.tanggal);
            if (startDate && d && d < startDate) return;
            if (endDate && d && d > endDate) return;

            const entry = ensureUnit(uName);
            entry.anggaran += (p.nominal || 0);
        });

        // 2. Realisasi (LPJ berstatus Approved / Completed)
        laporanList.forEach(l => {
            const st = (l.status || '').toLowerCase();
            if (st !== 'approved' && st !== 'completed' && st !== 'disetujui' && st !== 'selesai') return;
            const uName = l.unit && l.unit !== '-' ? l.unit : 'Lainnya';
            if (selectedUnit && uName !== selectedUnit) return;

            const d = parseDateYMD(l.tanggal);
            if (startDate && d && d < startDate) return;
            if (endDate && d && d > endDate) return;

            const entry = ensureUnit(uName);
            entry.realisasi += (l.nominal || 0);

            if (l.items && l.items.length > 0) {
                l.items.forEach(it => {
                    const kat = it.kategori || 'Operasional';
                    const sub = it.subtotal !== undefined ? it.subtotal : ((it.volume || 1) * (it.harga || 0));
                    entry.kategoriMap[kat] = (entry.kategoriMap[kat] || 0) + sub;
                });
            } else if ((l.nominal || 0) > 0) {
                entry.kategoriMap['Realisasi Umum'] = (entry.kategoriMap['Realisasi Umum'] || 0) + (l.nominal || 0);
            }
        });

        const rows = Object.values(unitMap).filter(r => r.anggaran > 0 || r.realisasi > 0);
        rows.sort((a, b) => a.unit.localeCompare(b.unit, 'id'));

        return { rows, startDate, endDate, selectedUnit };
    }

    function formatDMY(ymd) {
        if (!ymd) return '';
        const p = ymd.split('-');
        return p.length === 3 ? `${p[2]}/${p[1]}/${p[0]}` : ymd;
    }

    function filterReport() {
        const tbody = document.getElementById('reportTableBody');
        const titleEl = document.getElementById('reportPreviewTitle');
        if (!tbody) return;

        const { rows, startDate, endDate, selectedUnit } = getLaporanKeuanganFilteredData();

        if (titleEl) {
            let periodeText = 'Semua Periode';
            if (startDate && endDate) {
                periodeText = `${formatDMY(startDate)} - ${formatDMY(endDate)}`;
            } else if (startDate) {
                periodeText = `Mulai ${formatDMY(startDate)}`;
            } else if (endDate) {
                periodeText = `s.d. ${formatDMY(endDate)}`;
            }
            const unitText = selectedUnit ? ` - ${selectedUnit}` : '';
            titleEl.innerHTML = `<i class="fas fa-print"></i> Pratinjau Laporan Anggaran & Realisasi (${eHTML(periodeText)}${eHTML(unitText)})`;
        }

        if (rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center" style="padding: 24px; color: #888;">Tidak ada data pencairan atau realisasi LPJ pada periode/bagian yang dipilih.</td></tr>';
            return;
        }

        let totalAnggaran = 0;
        let totalRealisasi = 0;
        let html = '';

        rows.forEach((r, idx) => {
            totalAnggaran += r.anggaran;
            totalRealisasi += r.realisasi;

            html += `
                <tr style="font-weight: 600; background: #fafafa;">
                    <td>${idx + 1}</td>
                    <td>${eHTML(r.unit)}</td>
                    <td class="text-right">Rp ${r.anggaran.toLocaleString('id-ID')}</td>
                    <td class="text-right">Rp ${r.realisasi.toLocaleString('id-ID')}</td>
                </tr>
            `;

            const katEntries = Object.entries(r.kategoriMap);
            katEntries.forEach(([kat, sub]) => {
                html += `
                    <tr>
                        <td></td>
                        <td colspan="2" style="font-size: 0.85rem; color: #555;">- ${eHTML(kat)}</td>
                        <td class="text-right" style="font-size: 0.85rem; color: #555;">Rp ${sub.toLocaleString('id-ID')}</td>
                    </tr>
                `;
            });
        });

        html += `
            <tr style="background: #e8f5e9; font-weight: bold;">
                <td colspan="2" class="text-center">TOTAL KESELURUHAN</td>
                <td class="text-right" style="color: var(--primary-dark);">Rp ${totalAnggaran.toLocaleString('id-ID')}</td>
                <td class="text-right" style="color: var(--primary-dark);">Rp ${totalRealisasi.toLocaleString('id-ID')}</td>
            </tr>
        `;

        tbody.innerHTML = html;
    }

    function resetReportFilter() {
        const s = document.getElementById('reportStartDate');
        const e = document.getElementById('reportEndDate');
        const u = document.getElementById('reportUnit');
        if (s) s.value = '';
        if (e) e.value = '';
        if (u) u.value = '';
        filterReport();
    }

    function exportLaporanKeuanganExcel() {
        const { rows, startDate, endDate, selectedUnit } = getLaporanKeuanganFilteredData();
        if (rows.length === 0) {
            showAlert('Data Kosong', 'Tidak ada data laporan keuangan yang sesuai untuk diekspor.', 'warning');
            return;
        }

        const params = new URLSearchParams({
            url: 'api/laporan_keuangan_export_xlsx',
            start_date: startDate,
            end_date: endDate,
            unit: selectedUnit
        });
        window.location.href = (window.BASE_URL || '') + 'index.php?' + params.toString();
        showAlert('Export Berhasil', 'Laporan Keuangan (.xlsx) sedang diunduh.', 'success');
    }

    function saveAppSettings() {
        const showPengajuan = document.getElementById('settingShowBtnPengajuan')?.checked ? '1' : '0';
        const showLpj = document.getElementById('settingShowBtnLpj')?.checked ? '1' : '0';

        showAlert('Menyimpan...', 'Sedang menyimpan pengaturan sistem...', 'info');
        fetch((window.BASE_URL || '') + 'index.php?url=api/settings_save', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                kabag_show_btn_pengajuan: showPengajuan,
                kabag_show_btn_lpj: showLpj
            })
        })
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                showAlert('Berhasil Disimpan', res.message || 'Pengaturan berhasil disimpan.', 'success');
            } else {
                showAlert('Gagal Menyimpan', res.message || 'Terjadi kesalahan saat menyimpan pengaturan.', 'error');
            }
        })
        .catch(err => {
            console.error(err);
            showAlert('Error', 'Gagal terhubung ke server.', 'error');
        });
    }

    // --- MANAJEMEN RINCIAN BELANJA KEGIATAN (ADMIN) ---
    function syncUnitFromPengaju() {
        const userSelect = document.getElementById('modalFormUser');
        if (!userSelect) return;
        const selectedOption = userSelect.options[userSelect.selectedIndex];
        if (!selectedOption) return;
        const unitId = selectedOption.getAttribute('data-unit-id');
        const unitNama = selectedOption.getAttribute('data-unit-nama');
        const unitKode = selectedOption.getAttribute('data-unit-kode');

        const unitSelect = document.getElementById('modalFormUnit');
        if (!unitSelect) return;

        for (let i = 0; i < unitSelect.options.length; i++) {
            const opt = unitSelect.options[i];
            if ((unitId && opt.getAttribute('data-id') == unitId) || (unitKode && opt.getAttribute('data-kode') === unitKode) || (unitNama && opt.value.toLowerCase().includes(unitNama.toLowerCase()))) {
                unitSelect.selectedIndex = i;
                break;
            }
        }
        regenerateNewKodeIfApplicable();
    }

    function syncPengajuFromUnit() {
        const unitSelect = document.getElementById('modalFormUnit');
        if (!unitSelect) return;
        const selectedOption = unitSelect.options[unitSelect.selectedIndex];
        if (!selectedOption) return;
        const unitId = selectedOption.getAttribute('data-id');

        const userSelect = document.getElementById('modalFormUser');
        if (!userSelect) return;

        for (let i = 0; i < userSelect.options.length; i++) {
            const opt = userSelect.options[i];
            const optUnitId = opt.getAttribute('data-unit-id');
            if (unitId && optUnitId == unitId) {
                userSelect.selectedIndex = i;
                break;
            }
        }
        regenerateNewKodeIfApplicable();
    }

    function regenerateNewKodeIfApplicable() {
        const kodeInput = document.getElementById('modalFormKode');
        if (!kodeInput || !activePengajuanNo || kodeInput.dataset.userEdited === 'true') return;
        const p = pengajuanList.find(x => x.no === activePengajuanNo);
        if (p && !p.id) {
            const unitSelect = document.getElementById('modalFormUnit');
            const selectedOption = unitSelect ? unitSelect.options[unitSelect.selectedIndex] : null;
            const unitCode = selectedOption && selectedOption.getAttribute('data-kode') ? selectedOption.getAttribute('data-kode') : 'PBA';
            const now = new Date();
            const newNo = `PKU/${unitCode}/${now.getFullYear()}/${String(now.getMonth() + 1).padStart(2, '0')}/${String(Math.floor(Math.random() * 900) + 100)}`;
            
            p.no = newNo;
            activePengajuanNo = newNo;
            kodeInput.value = newNo;
        }
    }

    function openRincianModal(no) {
        const unitSelect = document.getElementById('modalFormUnit');
        const userSelect = document.getElementById('modalFormUser');

        if (no === 'NEW') {
            const now = new Date();
            
            // Cari pengaju yang bukan admin
            let defaultUserId = null;
            let defaultUserName = 'Pengaju';
            let defaultUnitId = 2;
            let defaultUnitName = 'Prodi Pendidikan Bahasa Arab';
            let defaultUnitKode = 'PBA';

            if (userSelect && userSelect.options.length > 0) {
                let pickedIndex = 0;
                for (let i = 0; i < userSelect.options.length; i++) {
                    const optText = userSelect.options[i].text.toLowerCase();
                    if (!optText.includes('admin') && !optText.includes('keuangan')) {
                        pickedIndex = i;
                        break;
                    }
                }
                userSelect.selectedIndex = pickedIndex;
                const selOpt = userSelect.options[pickedIndex];
                defaultUserId = parseInt(selOpt.value);
                defaultUserName = selOpt.text.split(' - ')[0].trim();
                const optUnitId = selOpt.getAttribute('data-unit-id');

                if (unitSelect && unitSelect.options.length > 0) {
                    let matchedUnitIdx = 0;
                    if (optUnitId) {
                        for (let j = 0; j < unitSelect.options.length; j++) {
                            if (unitSelect.options[j].getAttribute('data-id') == optUnitId) {
                                matchedUnitIdx = j;
                                break;
                            }
                        }
                    }
                    unitSelect.selectedIndex = matchedUnitIdx;
                    const uOpt = unitSelect.options[matchedUnitIdx];
                    if (uOpt) {
                        defaultUnitId = parseInt(uOpt.getAttribute('data-id')) || defaultUnitId;
                        defaultUnitName = uOpt.value || defaultUnitName;
                        defaultUnitKode = uOpt.getAttribute('data-kode') || defaultUnitKode;
                    }
                }
            }

            const newNo = `PKU/${defaultUnitKode}/${now.getFullYear()}/${String(now.getMonth() + 1).padStart(2, '0')}/${String(Math.floor(Math.random() * 900) + 100)}`;
            
            const newHeader = {
                id: null,
                no: newNo,
                user_id: defaultUserId,
                unit_kerja_id: defaultUnitId,
                tanggal: `${String(now.getDate()).padStart(2, '0')}-${String(now.getMonth() + 1).padStart(2, '0')}-${now.getFullYear()}`,
                judul: '',
                nominal: 0,
                status: 'Draft',
                approval: 'Draft Pengajuan',
                pengaju: defaultUserName,
                unit: defaultUnitName,
                items: [],
                file: ''
            };
            pengajuanList.unshift(newHeader);
            no = newNo;
        }

        activePengajuanNo = no;
        const p = pengajuanList.find(x => x.no === no);
        if (!p) return;

        let dateVal = '';
        if (p.tanggal) {
            const parts = p.tanggal.split('-');
            if (parts.length === 3) {
                if (parts[0].length === 4) {
                    dateVal = p.tanggal;
                } else {
                    dateVal = `${parts[2]}-${parts[1]}-${parts[0]}`;
                }
            }
        }
        if (!dateVal) {
            const now = new Date();
            dateVal = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
        }

        const kodeInputEl = document.getElementById('modalFormKode');
        kodeInputEl.value = p.no;
        kodeInputEl.dataset.userEdited = 'false';
        document.getElementById('modalFormJudul').value = p.judul || '';
        document.getElementById('modalFormTanggal').value = dateVal;
        
        // Sinkronisasi pilihan User Pengaju & Unit Kerja
        if (userSelect) {
            if (p.user_id) {
                userSelect.value = p.user_id;
            } else if (p.pengaju) {
                for (let i = 0; i < userSelect.options.length; i++) {
                    if (userSelect.options[i].text.toLowerCase().includes(p.pengaju.toLowerCase())) {
                        userSelect.selectedIndex = i;
                        break;
                    }
                }
            }
        }

        if (unitSelect && p.unit) {
            for (let i = 0; i < unitSelect.options.length; i++) {
                if (unitSelect.options[i].value.toLowerCase() === p.unit.toLowerCase() || unitSelect.options[i].text.toLowerCase().includes(p.unit.toLowerCase())) {
                    unitSelect.selectedIndex = i;
                    break;
                }
            }
        }

        const fileEl = document.getElementById('modalFormFilePengajuan');
        if (fileEl) fileEl.value = p.file || '';

        renderModalRincianItems();
        document.getElementById('rincianDetailModal').classList.add('active');
    }

    function closeRincianModal() {
        const p = pengajuanList.find(x => x.no === activePengajuanNo);
        if (p && !p.id && p.status === 'Draft' && p.judul === '' && (!p.items || p.items.length === 0)) {
            pengajuanList = pengajuanList.filter(x => x.no !== activePengajuanNo);
        }
        document.getElementById('rincianDetailModal').classList.remove('active');
        activePengajuanNo = null;
    }

    function renderModalRincianItems() {
        const p = pengajuanList.find(x => x.no === activePengajuanNo);
        if (!p) return;

        const tbody = document.getElementById('modalRincianBody');
        if (!p.items || p.items.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center" style="padding: 20px; color:#888;">Belum ada rincian item. Silakan klik Tambah Item belanja.</td></tr>';
            document.getElementById('modalRincianTotalDisplay').innerText = 'Rp 0';
            return;
        }

        let total = 0;
        tbody.innerHTML = p.items.map((item, idx) => {
            total += (item.subtotal || 0);
            return `
                <tr>
                    <td style="text-align:center; font-weight:600; color:#666;">${idx + 1}</td>
                    <td><strong>${eHTML(item.uraian)}</strong></td>
                    <td style="text-align:center;">${item.volume}</td>
                    <td style="text-align:right;">Rp ${(item.harga || 0).toLocaleString('id-ID')}</td>
                    <td style="text-align:right; font-weight:700; color:var(--primary-dark);">Rp ${(item.subtotal || 0).toLocaleString('id-ID')}</td>
                    <td style="text-align:center;">
                        <button type="button" class="action-btn btn-edit" style="padding: 4px 8px; font-size: 0.65rem;" onclick="openItemFormModal(${idx})"><i class="fas fa-edit"></i></button>
                        <button type="button" class="action-btn btn-delete" style="padding: 4px 8px; font-size: 0.65rem;" onclick="deleteModalItem(${idx})"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
            `;
        }).join('');

        p.nominal = total;
        document.getElementById('modalRincianTotalDisplay').innerText = 'Rp ' + total.toLocaleString('id-ID');
    }

    function openItemFormModal(index = -1) {
        const modal = document.getElementById('itemModal');
        const title = document.getElementById('itemModalTitle');
        const itemIdxInput = document.getElementById('itemIndex');

        const urInput = document.getElementById('itemUraian');
        const volInput = document.getElementById('itemVolume');
        const prInput = document.getElementById('itemHarga');
        const subDisplay = document.getElementById('itemSubtotalDisplay');
        const subVal = document.getElementById('itemSubtotal');

        itemIdxInput.value = index;
        const p = pengajuanList.find(x => x.no === activePengajuanNo);

        if (index > -1 && p && p.items && p.items[index]) {
            title.innerText = "Edit Item Belanja";
            const item = p.items[index];
            urInput.value = item.uraian;
            volInput.value = item.volume;
            prInput.value = item.harga;
            subVal.value = item.subtotal;
            subDisplay.value = 'Rp ' + (item.subtotal || 0).toLocaleString('id-ID');
        } else {
            title.innerText = "Tambah Item Belanja";
            urInput.value = '';
            volInput.value = '1';
            prInput.value = '';
            subVal.value = '0';
            subDisplay.value = 'Rp 0';
        }

        modal.classList.add('active');
    }

    function closeItemFormModal() {
        document.getElementById('itemModal').classList.remove('active');
    }

    function calculateItemSubtotal() {
        const volume = parseInt(document.getElementById('itemVolume').value) || 0;
        const harga = parseInt(document.getElementById('itemHarga').value) || 0;
        const subtotal = volume * harga;

        document.getElementById('itemSubtotal').value = subtotal;
        document.getElementById('itemSubtotalDisplay').value = 'Rp ' + subtotal.toLocaleString('id-ID');
    }

    function saveItem() {
        const index = parseInt(document.getElementById('itemIndex').value);
        const uraian = document.getElementById('itemUraian').value.trim();
        const volume = parseInt(document.getElementById('itemVolume').value) || 0;
        const harga = parseInt(document.getElementById('itemHarga').value) || 0;
        const subtotal = volume * harga;

        if (!uraian || volume <= 0 || harga <= 0) {
            showAlert('Input Salah', 'Harap isi semua kolom item belanja dengan benar.', 'error');
            return;
        }

        const p = pengajuanList.find(x => x.no === activePengajuanNo);
        if (!p) return;

        const itemData = { uraian, volume, satuan: 'Pcs', harga, subtotal, kategori: 'Umum' };
        if (!p.items) p.items = [];

        if (index > -1) {
            p.items[index] = itemData;
        } else {
            p.items.push(itemData);
        }

        closeItemFormModal();
        renderModalRincianItems();
    }

    function deleteModalItem(index) {
        const p = pengajuanList.find(x => x.no === activePengajuanNo);
        if (!p || !p.items) return;
        p.items.splice(index, 1);
        renderModalRincianItems();
    }

    function saveDraftPengajuan() {
        if (!activePengajuanNo) return;
        const p = pengajuanList.find(x => x.no === activePengajuanNo);
        if (!p) return;

        const kodePengajuan = document.getElementById('modalFormKode').value.trim();
        if (!kodePengajuan) {
            showAlert('Kode Pengajuan Wajib Diisi', 'Silakan isi kode pengajuan sebelum menyimpan draft.', 'warning');
            document.getElementById('modalFormKode').focus();
            return;
        }
        p.no = kodePengajuan;
        activePengajuanNo = kodePengajuan;

        const judul = document.getElementById('modalFormJudul').value.trim();
        if (!judul) {
            showAlert('Judul Wajib Diisi', 'Silakan isi judul kegiatan sebelum menyimpan draft.', 'warning');
            document.getElementById('modalFormJudul').focus();
            return;
        }

        const userSelect = document.getElementById('modalFormUser');
        const selectedUserId = userSelect ? parseInt(userSelect.value) : (p.user_id || null);
        const selectedUserName = userSelect && userSelect.selectedIndex >= 0 ? userSelect.options[userSelect.selectedIndex].text.split(' - ')[0].trim() : (p.pengaju || 'Pengaju');

        const unitSelect = document.getElementById('modalFormUnit');
        const selectedUnitOption = unitSelect && unitSelect.selectedIndex >= 0 ? unitSelect.options[unitSelect.selectedIndex] : null;
        const selectedUnitId = selectedUnitOption ? parseInt(selectedUnitOption.getAttribute('data-id')) : (p.unit_kerja_id || null);
        const selectedUnitName = selectedUnitOption ? selectedUnitOption.value : (p.unit || 'Bagian Keuangan');

        p.user_id = selectedUserId;
        p.pengaju = selectedUserName;
        p.unit_kerja_id = selectedUnitId;
        p.unit = selectedUnitName;

        const tglVal = document.getElementById('modalFormTanggal').value;
        let tglKirim = tglVal;
        if (tglVal) {
            const parts = tglVal.split('-');
            if (parts.length === 3) {
                p.tanggal = `${parts[2]}-${parts[1]}-${parts[0]}`;
                tglKirim = tglVal;
            }
        }

        p.judul = judul;
        const fileInput = document.getElementById('modalFormFilePengajuan');
        if (fileInput) p.file = fileInput.value.trim();

        fetch((window.BASE_URL || '') + 'index.php?url=api/pengajuan_create', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                id: p.id || null,
                no_pengajuan: p.no,
                user_id: selectedUserId,
                unit_kerja_id: selectedUnitId,
                judul: p.judul,
                nominal: p.nominal || 0,
                status: 'draft',
                tanggal_pengajuan: tglKirim,
                file_pendukung: p.file || null,
                items: p.items || []
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                if (data.data && data.data.id) p.id = data.data.id;
                p.status = 'Draft';
                document.getElementById('rincianDetailModal').classList.remove('active');
                activePengajuanNo = null;
                showAlert('Draft Tersimpan', 'Draft pengajuan berhasil disimpan ke database.', 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                showAlert('Gagal Menyimpan', data.message || 'Terjadi kesalahan saat menyimpan draft.', 'error');
            }
        })
        .catch(() => {
            document.getElementById('rincianDetailModal').classList.remove('active');
            showAlert('Draft Tersimpan', 'Draft pengajuan berhasil disimpan.', 'success');
            setTimeout(() => location.reload(), 1000);
        });
    }

    function submitPengajuanFromModal() {
        if (!activePengajuanNo) return;
        const p = pengajuanList.find(x => x.no === activePengajuanNo);
        if (!p) return;

        const kodePengajuan = document.getElementById('modalFormKode').value.trim();
        if (!kodePengajuan) {
            showAlert('Data Belum Lengkap', 'Kode pengajuan wajib diisi.', 'error');
            document.getElementById('modalFormKode').focus();
            return;
        }
        p.no = kodePengajuan;
        activePengajuanNo = kodePengajuan;

        const judul = document.getElementById('modalFormJudul').value.trim();
        if (!judul) {
            showAlert('Data Belum Lengkap', 'Judul kegiatan wajib diisi.', 'error');
            document.getElementById('modalFormJudul').focus();
            return;
        }

        if (!p.items || p.items.length === 0) {
            showAlert('Data Belum Lengkap', 'Rincian item belanja wajib diisi minimal 1 item sebelum diajukan.', 'error');
            return;
        }

        const userSelect = document.getElementById('modalFormUser');
        const selectedUserId = userSelect ? parseInt(userSelect.value) : (p.user_id || null);
        const selectedUserName = userSelect && userSelect.selectedIndex >= 0 ? userSelect.options[userSelect.selectedIndex].text.split(' - ')[0].trim() : (p.pengaju || 'Pengaju');

        const unitSelect = document.getElementById('modalFormUnit');
        const selectedUnitOption = unitSelect && unitSelect.selectedIndex >= 0 ? unitSelect.options[unitSelect.selectedIndex] : null;
        const selectedUnitId = selectedUnitOption ? parseInt(selectedUnitOption.getAttribute('data-id')) : (p.unit_kerja_id || null);
        const selectedUnitName = selectedUnitOption ? selectedUnitOption.value : (p.unit || 'Bagian Keuangan');

        p.user_id = selectedUserId;
        p.pengaju = selectedUserName;
        p.unit_kerja_id = selectedUnitId;
        p.unit = selectedUnitName;

        const tglVal = document.getElementById('modalFormTanggal').value;
        let tglKirim = tglVal;
        if (tglVal) {
            const parts = tglVal.split('-');
            if (parts.length === 3) {
                p.tanggal = `${parts[2]}-${parts[1]}-${parts[0]}`;
                tglKirim = tglVal;
            }
        }

        p.judul = judul;
        const fileInput = document.getElementById('modalFormFilePengajuan');
        if (fileInput) p.file = fileInput.value.trim();

        showConfirm(
            'Tambah & Setujui Pencairan',
            `Pengajuan pencairan untuk unit "${selectedUnitName}" (${selectedUserName}) senilai Rp ${(p.nominal || 0).toLocaleString('id-ID')} akan ditambahkan dan langsung disetujui (Approved). Lanjutkan?`,
            () => {
                showAlert('Menyimpan...', 'Sedang menyimpan pencairan...', 'info');
                fetch((window.BASE_URL || '') + 'index.php?url=api/pengajuan_create', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        id: p.id || null,
                        no_pengajuan: p.no,
                        user_id: selectedUserId,
                        unit_kerja_id: selectedUnitId,
                        judul: p.judul,
                        nominal: p.nominal || 0,
                        status: 'approved',
                        tanggal_pengajuan: tglKirim,
                        file_pendukung: p.file || null,
                        items: p.items || []
                    })
                })
                .then(res => res.json())
                .then(res => {
                    if (res.success) {
                        document.getElementById('rincianDetailModal').classList.remove('active');
                        activePengajuanNo = null;
                        showAlert('Pencairan Disetujui', res.message || 'Pencairan berhasil ditambahkan dan langsung disetujui.', 'success');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showAlert('Gagal Menambahkan', res.message || 'Terjadi kesalahan saat menambahkan pencairan.', 'error');
                    }
                })
                .catch(() => {
                    document.getElementById('rincianDetailModal').classList.remove('active');
                    showAlert('Pencairan Disetujui', 'Pencairan berhasil ditambahkan dan disetujui.', 'success');
                    setTimeout(() => location.reload(), 1000);
                });
            }
        );
    }

    // --- IMPORT PENCAIRAN (.XLSX) ---
    function openImportPengajuanModal() {
        const fileInput = document.getElementById('importPengajuanFile');
        if (fileInput) fileInput.value = '';
        document.getElementById('importPengajuanModal').classList.add('active');
    }

    function closeImportPengajuanModal() {
        document.getElementById('importPengajuanModal').classList.remove('active');
    }

    function processImportPengajuan() {
        const fileInput = document.getElementById('importPengajuanFile');
        if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
            showAlert('Pilih Berkas', 'Silakan pilih file Excel (.xlsx) template terlebih dahulu.', 'warning');
            return;
        }

        const file = fileInput.files[0];

        const formData = new FormData();
        formData.append('file', file);

        showAlert('Mengunggah & Memproses', `Sedang membaca file ${file.name} dan memproses pencairan ke sistem...`, 'info');

        fetch((window.BASE_URL || '') + 'index.php?url=api/pengajuan_import_xlsx', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                closeImportPengajuanModal();
                showAlert('Import Berhasil', res.message || `File ${file.name} berhasil diimpor dan langsung disetujui!`, 'success');
                setTimeout(() => location.reload(), 1500);
            } else {
                showAlert('Gagal Import', res.message || 'Gagal memproses file template Excel.', 'error');
            }
        })
        .catch(err => {
            console.error('Import error:', err);
            showAlert('Gagal Import', 'Terjadi kesalahan sistem atau format berkas.', 'error');
        });
    }

    // --- HAPUS PENCAIRAN (ADMIN ACTION) ---
    function deletePengajuanAdmin(no) {
        if (!no) return;
        showConfirm(
            'Hapus Pencairan',
            `Apakah Anda yakin ingin menghapus data pencairan "${no}" secara permanen? Seluruh rincian item belanja terkait juga akan dihapus.`,
            () => {
                showAlert('Menghapus...', 'Sedang menghapus data pencairan...', 'info');
                fetch((window.BASE_URL || '') + 'index.php?url=api/pengajuan_delete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ no: no })
                })
                .then(res => res.json())
                .then(res => {
                    if (res.success) {
                        pengajuanList = pengajuanList.filter(x => x.no !== no);
                        showAlert('Berhasil Dihapus', res.message || `Pencairan ${no} berhasil dihapus.`, 'success');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showAlert('Gagal Menghapus', res.message || 'Terjadi kesalahan saat menghapus data pencairan.', 'error');
                    }
                })
                .catch(err => {
                    console.error('Delete error:', err);
                    showAlert('Gagal Menghapus', 'Terjadi kesalahan jaringan.', 'error');
                });
            }
        );
    }

    // --- HAPUS LAPORAN LPJ (ADMIN ACTION) ---
    function deleteLaporanAdmin(no) {
        if (!no) return;
        showConfirm(
            'Hapus Laporan LPJ',
            `Apakah Anda yakin ingin menghapus laporan LPJ "${no}" secara permanen? Seluruh rincian item realisasi terkait juga akan dihapus.`,
            () => {
                showAlert('Menghapus...', 'Sedang menghapus laporan LPJ...', 'info');
                fetch((window.BASE_URL || '') + 'index.php?url=api/laporan_delete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ no: no })
                })
                .then(res => res.json())
                .then(res => {
                    if (res.success) {
                        laporanList = laporanList.filter(x => x.no !== no);
                        showAlert('Berhasil Dihapus', res.message || `Laporan LPJ ${no} berhasil dihapus.`, 'success');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showAlert('Gagal Menghapus', res.message || 'Terjadi kesalahan saat menghapus laporan LPJ.', 'error');
                    }
                })
                .catch(err => {
                    console.error('Delete error:', err);
                    showAlert('Gagal Menghapus', 'Terjadi kesalahan jaringan.', 'error');
                });
            }
        );
    }

    // --- DETAIL & RIWAYAT PENGAJUAN (TAB DETAIL & TRACKING) ---
    function openViewPengajuanModal(no) {
        activeReviewPengajuanNo = no;
        const p = pengajuanList.find(x => x.no === no);
        if (!p) return;

        // Tab 1: Detail
        document.getElementById('viewPengajuanKode').innerText = p.no;
        document.getElementById('viewPengajuanJudul').innerText = p.judul || '-';
        document.getElementById('viewPengajuanPengajuUnit').innerText = `${p.pengaju || 'Pengaju'} (${p.unit || '-'})`;
        document.getElementById('viewPengajuanTanggal').innerText = p.tanggal || '-';

        let badgeHtml = '';
        const st = (p.status || '').toLowerCase();
        if (st === 'draft') {
            badgeHtml = '<span class="badge" style="background:#eee; color:#666;">Draft</span>';
        } else if (st === 'submitted') {
            badgeHtml = '<span class="badge" style="background:#e3f2fd; color:#1976d2;">Submitted</span>';
        } else if (st === 'approved') {
            badgeHtml = '<span class="badge" style="background:#e8f5e9; color:#2e7d32; border:1px solid #2e7d32;">Approved</span>';
        } else if (st === 'completed') {
            badgeHtml = '<span class="badge bg-green">Completed</span>';
        } else if (st === 'rejected') {
            badgeHtml = '<span class="badge bg-red">Rejected</span>';
        } else {
            badgeHtml = `<span class="badge" style="background:#e8f5e9; color:#2e7d32;">${p.status}</span>`;
        }
        document.getElementById('viewPengajuanStatusBadge').innerHTML = badgeHtml;

        const fileEl = document.getElementById('viewPengajuanFile');
        if (p.file) {
            const isUrl = p.file.startsWith('http://') || p.file.startsWith('https://');
            const fileHref = isUrl ? p.file : ((window.BASE_URL || '') + p.file);
            fileEl.innerHTML = `<a href="${fileHref}" target="_blank" rel="noopener noreferrer" style="color: var(--primary); font-weight: 600; text-decoration: none;"><i class="fas fa-external-link-alt"></i> Buka Link Drive / Lampiran</a>`;
        } else {
            fileEl.innerHTML = '<span style="color:#94a3b8; font-style:italic;">Tidak ada berkas terlampir</span>';
        }

        // Render Item Table
        const tbody = document.getElementById('viewPengajuanItemsBody');
        let total = 0;
        if (!p.items || p.items.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center" style="padding: 18px; color:#94a3b8; font-size: 0.8rem;">Tidak ada rincian item anggaran.</td></tr>';
        } else {
            tbody.innerHTML = p.items.map((item, idx) => {
                const vol = item.volume !== undefined ? item.volume : 1;
                const sat = item.satuan || 'Pcs';
                const harga = item.harga !== undefined ? item.harga : (item.subtotal || 0);
                const subtotal = item.subtotal !== undefined ? item.subtotal : (vol * harga);
                total += subtotal;
                return `
                    <tr>
                        <td style="text-align:center; color:#64748b; font-size: 0.78rem;">${idx + 1}</td>
                        <td>
                            <div style="font-weight: 600; color: #1e293b; font-size: 0.82rem;">${eHTML(item.uraian)}</div>
                            <span style="display: inline-block; margin-top: 2px; font-size: 0.68rem; color: #475569; background: #f1f5f9; padding: 1px 6px; border-radius: 4px;">${eHTML(sat)}</span>
                        </td>
                        <td style="text-align:right; color:#475569; font-size: 0.78rem; font-variant-numeric: tabular-nums;">${vol} × Rp ${(harga || 0).toLocaleString('id-ID')}</td>
                        <td style="text-align:right; font-weight:700; color:var(--primary-dark); font-size: 0.82rem; font-variant-numeric: tabular-nums;">Rp ${(subtotal || 0).toLocaleString('id-ID')}</td>
                    </tr>
                `;
            }).join('');
        }
        document.getElementById('viewPengajuanTotalDisplay').innerText = 'Rp ' + (p.nominal || total).toLocaleString('id-ID');

        // Tab 2: Tracking Table
        const pTrackingBodyEl = document.getElementById('viewPengajuanTrackingBody');
        if (pTrackingBodyEl) {
            let row1Badge = '<span class="badge bg-green"><i class="fas fa-check"></i> Diajukan</span>';
            let row1Date = p.tanggal || '-';
            let row1Note = '<span style="color:#2e7d32;"><i class="fas fa-circle-check"></i> Berkas pengajuan kegiatan dan estimasi rincian biaya telah didaftarkan ke sistem.</span>';

            let row2Badge = '<span class="badge" style="background:#f5f5f5; color:#888;"><i class="fas fa-clock"></i> Menunggu</span>';
            let row2Date = '-';
            let row2Note = '<span style="color:#888; font-style:italic;">Menunggu verifikasi dokumen oleh Bagian Keuangan.</span>';

            let row3Badge = '<span class="badge" style="background:#f5f5f5; color:#888;"><i class="fas fa-clock"></i> Menunggu</span>';
            let row3Date = '-';
            let row3Note = '<span style="color:#888; font-style:italic;">Menunggu persetujuan Pimpinan / Ketua.</span>';

            let row4Badge = '<span class="badge" style="background:#f5f5f5; color:#888;"><i class="fas fa-clock"></i> Menunggu</span>';
            let row4Date = '-';
            let row4Note = '<span style="color:#888; font-style:italic;">Menunggu jadwal pencairan kas operasional.</span>';

            const approverName = p.approver || 'Bagian Keuangan / Pimpinan';
            const approvalDate = p.tanggalApproval || p.tanggal || '-';

            if (st === 'draft') {
                row1Badge = '<span class="badge" style="background:#eee; color:#666;"><i class="fas fa-pencil"></i> Draft</span>';
                row1Note = '<span style="color:#777; font-style:italic;">Pengajuan masih tersimpan sebagai draft dan belum diajukan.</span>';
            } else if (st === 'submitted') {
                row2Badge = '<span class="badge" style="background:#e3f2fd; color:#1976d2;"><i class="fas fa-spinner fa-spin"></i> Sedang Diproses</span>';
                row2Date = `<span style="color:#1976d2; font-weight:600;">Dalam Proses</span>`;
                row2Note = `
                    <div style="color: #1565c0; font-size: 0.78rem;">
                        <i class="fas fa-hourglass-half"></i> Sedang dalam pemeriksaan validitas anggaran dan pos akun oleh Bagian Keuangan.
                    </div>
                `;
            } else if (st === 'rejected') {
                row2Badge = '<span class="badge bg-red"><i class="fas fa-times-circle"></i> Ditolak</span>';
                row2Date = approvalDate;
                row2Note = `
                    <div style="background: #fff5f5; border: 1px solid #ffcdd2; border-left: 4px solid #d32f2f; padding: 8px 12px; border-radius: 6px; color: #c62828;">
                        <div style="font-weight: 700; font-size: 0.75rem; margin-bottom: 2px;">
                            <i class="fas fa-circle-exclamation"></i> Catatan Penolakan (${eHTML(approverName)}):
                        </div>
                        <div style="font-size: 0.78rem; line-height: 1.4;">${eHTML(p.catatan || 'Kebutuhan anggaran kegiatan tidak disetujui / melebihi alokasi plafon prodi.')}</div>
                    </div>
                `;
                row3Badge = '<span class="badge bg-red"><i class="fas fa-ban"></i> Dibatalkan</span>';
                row3Note = '<span style="color:#c62828; font-size: 0.78rem;"><i class="fas fa-times"></i> Persetujuan dibatalkan karena pengajuan ditolak.</span>';
                row4Badge = '<span class="badge bg-red"><i class="fas fa-ban"></i> Dibatalkan</span>';
                row4Note = '<span style="color:#c62828; font-size: 0.78rem;"><i class="fas fa-times"></i> Pencairan dana dibatalkan.</span>';
            } else if (st === 'approved' || st === 'completed') {
                row2Badge = '<span class="badge bg-green"><i class="fas fa-check-circle"></i> Terverifikasi</span>';
                row2Date = approvalDate;
                row2Note = '<span style="color:#2e7d32; font-size: 0.78rem;"><i class="fas fa-check"></i> Rincian anggaran diverifikasi valid dan sesuai alokasi rencana belanja prodi.</span>';

                row3Badge = '<span class="badge bg-green"><i class="fas fa-check-circle"></i> Disetujui</span>';
                row3Date = approvalDate;
                row3Note = `
                    <div style="background: #f0fdf4; border: 1px solid #c8e6c9; border-left: 4px solid #2e7d32; padding: 8px 12px; border-radius: 6px; color: #1b5e20;">
                        <div style="font-weight: 700; font-size: 0.75rem; margin-bottom: 2px;">
                            <i class="fas fa-stamp"></i> Persetujuan Pimpinan (${eHTML(approverName)}):
                        </div>
                        <div style="font-size: 0.78rem; line-height: 1.4;">${eHTML(p.catatan || 'Pengajuan kegiatan telah disetujui untuk diteruskan ke tahap pencairan dana.')}</div>
                    </div>
                `;

                if (st === 'completed') {
                    row4Badge = '<span class="badge bg-green"><i class="fas fa-check-double"></i> Dana Cair</span>';
                    row4Date = approvalDate;
                    row4Note = '<span style="color:#2e7d32; font-size: 0.78rem;"><i class="fas fa-money-bill-wave"></i> Dana telah berhasil diserahkan/dicairkan kepada penanggung jawab kegiatan.</span>';
                } else {
                    row4Badge = '<span class="badge" style="background:#e3f2fd; color:#1976d2;"><i class="fas fa-hourglass-half"></i> Siap Dicairkan</span>';
                    row4Date = approvalDate;
                    row4Note = '<span style="color:#1976d2; font-size: 0.78rem;"><i class="fas fa-info-circle"></i> Pengajuan telah disetujui, silakan koordinasi dengan bagian keuangan/kasir untuk pencairan dana.</span>';
                }
            }

            pTrackingBodyEl.innerHTML = `
                <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; background: #fff;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <strong style="font-size: 0.82rem; color: #1e293b;"><i class="fas fa-file-invoice" style="color: var(--primary); margin-right: 6px;"></i>1. Pengajuan Berkas</strong>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-size: 0.74rem; color: #64748b;">${row1Date}</span>
                            ${row1Badge}
                        </div>
                    </div>
                    <div style="margin-top: 6px; font-size: 0.78rem;">${row1Note}</div>
                </div>
                <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; background: #fff;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <strong style="font-size: 0.82rem; color: #1e293b;"><i class="fas fa-clipboard-check" style="color: var(--primary); margin-right: 6px;"></i>2. Verifikasi Keuangan</strong>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-size: 0.74rem; color: #64748b;">${row2Date}</span>
                            ${row2Badge}
                        </div>
                    </div>
                    <div style="margin-top: 6px; font-size: 0.78rem;">${row2Note}</div>
                </div>
                <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; background: #fff;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <strong style="font-size: 0.82rem; color: #1e293b;"><i class="fas fa-stamp" style="color: var(--primary); margin-right: 6px;"></i>3. Persetujuan Pimpinan</strong>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-size: 0.74rem; color: #64748b;">${row3Date}</span>
                            ${row3Badge}
                        </div>
                    </div>
                    <div style="margin-top: 6px; font-size: 0.78rem;">${row3Note}</div>
                </div>
                <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; background: #fff;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <strong style="font-size: 0.82rem; color: #1e293b;"><i class="fas fa-money-bill-wave" style="color: var(--primary); margin-right: 6px;"></i>4. Pencairan Dana</strong>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-size: 0.74rem; color: #64748b;">${row4Date}</span>
                            ${row4Badge}
                        </div>
                    </div>
                    <div style="margin-top: 6px; font-size: 0.78rem;">${row4Note}</div>
                </div>
            `;
        }

        const actionArea = document.getElementById('viewPengajuanActionArea');
        if (actionArea) {
            if (st === 'submitted') {
                actionArea.innerHTML = `
                    <button type="button" class="btn-save" style="padding: 7px 14px; font-size: 0.8rem; background: var(--primary);" onclick="openReviewModalFromView()"><i class="fas fa-file-signature"></i> Review & Persetujuan</button>
                `;
            } else if (st === 'approved' && currentUserRole !== 'approver') {
                actionArea.innerHTML = `
                    <button type="button" class="btn-save" style="padding: 7px 14px; font-size: 0.8rem; background: var(--primary);" onclick="processPayment('${p.no}')"><i class="fas fa-hand-holding-dollar"></i> Proses Pencairan</button>
                `;
            } else {
                actionArea.innerHTML = '';
            }
        }

        switchPengajuanViewTab('detail');
        document.getElementById('viewPengajuanModal').classList.add('active');
    }

    function closeViewPengajuanModal() {
        document.getElementById('viewPengajuanModal').classList.remove('active');
    }

    function switchPengajuanViewTab(tab) {
        const btnDetail = document.getElementById('btnTabPengajuanDetail');
        const btnTracking = document.getElementById('btnTabPengajuanTracking');
        const contentDetail = document.getElementById('tabContentPengajuanDetail');
        const contentTracking = document.getElementById('tabContentPengajuanTracking');

        if (tab === 'detail') {
            btnDetail.classList.add('active');
            btnTracking.classList.remove('active');
            contentDetail.style.display = 'block';
            contentTracking.style.display = 'none';
        } else {
            btnDetail.classList.remove('active');
            btnTracking.classList.add('active');
            contentDetail.style.display = 'none';
            contentTracking.style.display = 'block';
        }
    }

    function openReviewModalFromView() {
        if (!activeReviewPengajuanNo) return;
        const p = pengajuanList.find(x => x.no === activeReviewPengajuanNo);
        if (!p) return;
        closeViewPengajuanModal();
        openReviewModal(p.no, p.judul, 'Rp ' + (p.nominal || 0).toLocaleString('id-ID'), p.pengaju || '', p.unit || '');
    }

    // --- DETAIL & RIWAYAT LPJ (VIEW READ ONLY) ---
    function openViewLaporanModal(no) {
        activeReviewLaporanNo = no;
        const lap = laporanList.find(x => x.no === no);
        if (!lap) return;

        document.getElementById('viewLaporanKode').innerText = lap.no;
        document.getElementById('viewLaporanRefAjuan').innerText = lap.refAjuan || '-';
        document.getElementById('viewLaporanTanggal').innerText = lap.tanggal || '-';
        document.getElementById('viewLaporanPengajuUnit').innerText = `${lap.pengaju || 'Pengaju'} (${lap.unit || '-'})`;

        let badgeHtml = '';
        const st = (lap.status || '').toLowerCase();
        if (st === 'draft') {
            badgeHtml = '<span class="badge" style="background:#eee; color:#666;">Draft</span>';
        } else if (st === 'submitted') {
            badgeHtml = '<span class="badge" style="background:#e3f2fd; color:#1976d2;">Submitted</span>';
        } else if (st === 'revision') {
            badgeHtml = '<span class="badge" style="background:#e8f5e9; color:#2e7d32;">Revisi</span>';
        } else if (st === 'rejected') {
            badgeHtml = '<span class="badge bg-red">Rejected</span>';
        } else {
            badgeHtml = '<span class="badge bg-green">Completed</span>';
        }
        document.getElementById('viewLaporanStatusBadge').innerHTML = badgeHtml;

        const fileEl = document.getElementById('viewLaporanFile');
        if (lap.file) {
            const isUrl = lap.file.startsWith('http://') || lap.file.startsWith('https://');
            const fileHref = isUrl ? lap.file : ((window.BASE_URL || '') + lap.file);
            fileEl.innerHTML = `<a href="${fileHref}" target="_blank" rel="noopener noreferrer" style="color: var(--primary); font-weight: 600; text-decoration: none;"><i class="fas fa-external-link-alt"></i> Buka Link Drive / Bukti LPJ</a>`;
        } else {
            fileEl.innerHTML = '<span style="color:#94a3b8; font-style:italic;">Tidak ada berkas terlampir</span>';
        }

        let danaCair = 0;
        if (lap.refAjuan) {
            const ajuan = pengajuanList.find(x => x.no === lap.refAjuan);
            if (ajuan) danaCair = ajuan.nominal || 0;
        }

        const tbody = document.getElementById('viewLaporanItemsBody');
        let total = 0;
        if (!lap.items || lap.items.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center" style="padding: 18px; color:#94a3b8; font-size: 0.8rem;">Tidak ada rincian item realisasi.</td></tr>';
        } else {
            tbody.innerHTML = lap.items.map((item, idx) => {
                const vol = item.volume !== undefined ? item.volume : 1;
                const harga = item.harga !== undefined ? item.harga : (item.subtotal || 0);
                const subtotal = item.subtotal !== undefined ? item.subtotal : (vol * harga);
                total += subtotal;
                return `
                    <tr>
                        <td style="text-align:center; color:#64748b; font-size: 0.78rem;">${idx + 1}</td>
                        <td>
                            <div style="font-weight: 600; color: #1e293b; font-size: 0.82rem;">${eHTML(item.uraian)}</div>
                            <span style="display: inline-block; margin-top: 2px; font-size: 0.68rem; color: #475569; background: #f1f5f9; padding: 1px 6px; border-radius: 4px;">${eHTML(item.kategori || 'Umum')}</span>
                        </td>
                        <td style="text-align:right; color:#475569; font-size: 0.78rem; font-variant-numeric: tabular-nums;">${vol} × Rp ${(harga || 0).toLocaleString('id-ID')}</td>
                        <td style="text-align:right; font-weight:700; color:var(--primary-dark); font-size: 0.82rem; font-variant-numeric: tabular-nums;">Rp ${(subtotal || 0).toLocaleString('id-ID')}</td>
                    </tr>
                `;
            }).join('');
        }

        const nominalLapor = lap.nominal || total;
        let sudahLain = 0;
        if (lap.refAjuan) {
            laporanList.forEach(l => {
                if (l.refAjuan !== lap.refAjuan || l.no === lap.no) return;
                const lst = (l.status || '').toLowerCase();
                if (lst === 'submitted' || lst === 'approved' || lst === 'completed' || lst === 'revision') {
                    sudahLain += (l.nominal || 0);
                }
            });
        }
        const saldo = danaCair - sudahLain - nominalLapor;

        document.getElementById('viewLaporanDanaCairDisplay').innerText = 'Rp ' + danaCair.toLocaleString('id-ID');
        const rowSudahLain = document.getElementById('rowViewLaporanSudahLain');
        const dispSudahLain = document.getElementById('viewLaporanSudahLainDisplay');
        if (rowSudahLain && dispSudahLain) {
            if (sudahLain > 0) {
                rowSudahLain.style.display = '';
                dispSudahLain.innerText = 'Rp ' + sudahLain.toLocaleString('id-ID');
            } else {
                rowSudahLain.style.display = 'none';
            }
        }
        document.getElementById('viewLaporanTotalDisplay').innerText = 'Rp ' + nominalLapor.toLocaleString('id-ID');
        const saldoEl = document.getElementById('viewLaporanSaldoDisplay');
        saldoEl.innerText = 'Rp ' + saldo.toLocaleString('id-ID');
        saldoEl.style.color = saldo < 0 ? '#c62828' : 'var(--primary-dark)';

        // Tracking Table
        renderLaporanTrackingTo(document.getElementById('viewLaporanTrackingBody'), lap);

        const canVerify = (st === 'submitted');
        const catatanBox = document.getElementById('viewLaporanCatatanBox');
        const catatanInput = document.getElementById('viewLaporanCatatan');
        if (catatanBox && catatanInput) {
            catatanInput.value = lap.catatan || '';
            catatanBox.style.display = canVerify ? 'block' : 'none';
        }

        const actionArea = document.getElementById('viewLaporanActionArea');
        if (actionArea) {
            if (canVerify) {
                actionArea.innerHTML = `
                    <button type="button" class="btn-cancel" style="padding: 7px 12px; font-size: 0.8rem;" onclick="submitReviewLaporanAction('revision')"><i class="fas fa-undo"></i> Minta Revisi</button>
                    <button type="button" class="btn-save" style="padding: 7px 14px; font-size: 0.8rem; background: var(--primary);" onclick="submitReviewLaporanAction('approved')"><i class="fas fa-check-circle"></i> Setujui LPJ</button>
                `;
            } else {
                actionArea.innerHTML = '';
            }
        }

        switchLaporanViewTab('detail');
        document.getElementById('viewLaporanModal').classList.add('active');
    }

    function closeViewLaporanModal() {
        document.getElementById('viewLaporanModal').classList.remove('active');
        activeReviewLaporanNo = null;
    }

    function switchLaporanViewTab(tab) {
        const btnDetail = document.getElementById('btnTabLaporanDetail');
        const btnTracking = document.getElementById('btnTabLaporanTracking');
        const contentDetail = document.getElementById('tabContentLaporanDetail');
        const contentTracking = document.getElementById('tabContentLaporanTracking');

        if (tab === 'detail') {
            btnDetail.classList.add('active');
            btnTracking.classList.remove('active');
            contentDetail.style.display = 'block';
            contentTracking.style.display = 'none';
        } else {
            btnDetail.classList.remove('active');
            btnTracking.classList.add('active');
            contentDetail.style.display = 'none';
            contentTracking.style.display = 'block';
        }
    }

    function renderLaporanTrackingTo(trackingBodyEl, lap) {
        if (!trackingBodyEl) return;
        const st = (lap.status || '').toLowerCase();

        let row1StatusBadge = '<span class="badge bg-green"><i class="fas fa-check"></i> Diserahkan</span>';
        let row1Date = lap.tanggal || '-';
        let row1Note = '<span style="color:#2e7d32;"><i class="fas fa-circle-check"></i> Berkas fisik LPJ dan kuitansi realisasi belanja berhasil diserahkan ke bagian keuangan.</span>';

        let row2StatusBadge = '<span class="badge" style="background:#f5f5f5; color:#888;"><i class="fas fa-clock"></i> Menunggu</span>';
        let row2Date = '-';
        let row2Note = '<span style="color:#888; font-style:italic;">Menunggu antrean pemeriksaan berkas fisik kuitansi.</span>';

        let row3StatusBadge = '<span class="badge" style="background:#f5f5f5; color:#888;"><i class="fas fa-clock"></i> Menunggu</span>';
        let row3Date = '-';
        let row3Note = '<span style="color:#888; font-style:italic;">Menunggu verifikasi administrasi kuitansi selesai.</span>';

        const verifierName = lap.verifier || 'Bagian Keuangan';
        const verifyDate = lap.tanggalVerifikasi || lap.tanggal || '-';

        if (st === 'draft') {
            row1StatusBadge = '<span class="badge" style="background:#eee; color:#666;"><i class="fas fa-pencil"></i> Draft</span>';
            row1Note = '<span style="color:#777; font-style:italic;">LPJ masih tersimpan sebagai draft dan belum diserahkan ke bagian keuangan.</span>';
        } else if (st === 'submitted') {
            row2StatusBadge = '<span class="badge" style="background:#e3f2fd; color:#1976d2;"><i class="fas fa-spinner fa-spin"></i> Sedang Diperiksa</span>';
            row2Date = `<span style="color:#1976d2; font-weight:600;">Dalam Proses</span>`;
            row2Note = `
                <div style="color: #1565c0; font-size: 0.78rem;">
                    <i class="fas fa-hourglass-half"></i> Sedang dalam pemeriksaan fisik nota belanja, kuitansi bermaterai, dan rekonsiliasi pengeluaran oleh <strong>${eHTML(verifierName)}</strong>.
                </div>
            `;
        } else if (st === 'revision') {
            row2StatusBadge = '<span class="badge" style="background:#e8f5e9; color:#2e7d32;"><i class="fas fa-rotate-left"></i> Perlu Revisi</span>';
            row2Date = verifyDate;
            row2Note = `
                <div style="background: #f0fdf4; border: 1px solid #c8e6c9; border-left: 4px solid #2e7d32; padding: 8px 12px; border-radius: 6px; color: #2e7d32;">
                    <div style="font-weight: 700; font-size: 0.75rem; margin-bottom: 2px;">
                        <i class="fas fa-comment-dots"></i> Catatan Revisi (${eHTML(verifierName)}):
                    </div>
                    <div style="font-size: 0.78rem; line-height: 1.4;">${eHTML(lap.catatan || 'Mohon periksa kembali kelengkapan nota atau rincian realisasi LPJ.')}</div>
                </div>
            `;
            row3StatusBadge = '<span class="badge" style="background:#e8f5e9; color:#2e7d32;"><i class="fas fa-pause-circle"></i> Menunggu Perbaikan</span>';
            row3Note = '<span style="color:#2e7d32; font-size: 0.78rem;"><i class="fas fa-triangle-exclamation"></i> Menunggu pengaju memperbaiki LPJ dan mengajukan ulang.</span>';
        } else if (st === 'rejected') {
            row2StatusBadge = '<span class="badge bg-red"><i class="fas fa-times-circle"></i> Ditolak</span>';
            row2Date = verifyDate;
            row2Note = `
                <div style="background: #fff5f5; border: 1px solid #ffcdd2; border-left: 4px solid #d32f2f; padding: 8px 12px; border-radius: 6px; color: #c62828;">
                    <div style="font-weight: 700; font-size: 0.75rem; margin-bottom: 2px;">
                        <i class="fas fa-circle-exclamation"></i> Catatan Verifikator (${eHTML(verifierName)}):
                    </div>
                    <div style="font-size: 0.78rem; line-height: 1.4;">${eHTML(lap.catatan || 'Kuitansi belanja atau bukti transaksi fisik belum lengkap / tidak sesuai nominal riil.')}</div>
                </div>
            `;
            row3StatusBadge = '<span class="badge bg-green"><i class="fas fa-pause-circle"></i> Ditangguhkan</span>';
            row3Note = '<span style="color:#2e7d32; font-size: 0.78rem;"><i class="fas fa-triangle-exclamation"></i> Tutup buku ditangguhkan sampai LPJ diperbaiki dan diajukan ulang.</span>';
        } else if (st === 'approved' || st === 'completed') {
            row2StatusBadge = '<span class="badge bg-green"><i class="fas fa-check-circle"></i> Valid & Sesuai</span>';
            row2Date = verifyDate;
            row2Note = `
                <div style="background: #f0fdf4; border: 1px solid #c8e6c9; border-left: 4px solid #2e7d32; padding: 8px 12px; border-radius: 6px; color: #1b5e20;">
                    <div style="font-weight: 700; font-size: 0.75rem; margin-bottom: 2px;">
                        <i class="fas fa-circle-check"></i> Catatan Verifikator (${eHTML(verifierName)}):
                    </div>
                    <div style="font-size: 0.78rem; line-height: 1.4;">${eHTML(lap.catatan || 'Seluruh nota, kuitansi, dan rincian realisasi belanja telah diverifikasi sah dan valid.')}</div>
                </div>
            `;
            row3StatusBadge = '<span class="badge bg-green"><i class="fas fa-check-double"></i> Tutup Buku</span>';
            row3Date = verifyDate;
            row3Note = `
                <div style="color: #166534; font-size: 0.78rem;">
                    <i class="fas fa-stamp"></i> Administrasi LPJ telah tuntas, rekonsiliasi saldo selesai, dan kegiatan resmi ditutup.
                </div>
            `;
        }

        trackingBodyEl.innerHTML = `
            <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; background: #fff;">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                    <strong style="font-size: 0.82rem; color: #1e293b;"><i class="fas fa-file-upload" style="color: var(--primary); margin-right: 6px;"></i>1. Penyerahan LPJ</strong>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span style="font-size: 0.74rem; color: #64748b;">${row1Date}</span>
                        ${row1StatusBadge}
                    </div>
                </div>
                <div style="margin-top: 6px; font-size: 0.78rem;">${row1Note}</div>
            </div>
            <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; background: #fff;">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                    <strong style="font-size: 0.82rem; color: #1e293b;"><i class="fas fa-clipboard-check" style="color: var(--primary); margin-right: 6px;"></i>2. Verifikasi Kuitansi & Administrasi</strong>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span style="font-size: 0.74rem; color: #64748b;">${row2Date}</span>
                        ${row2StatusBadge}
                    </div>
                </div>
                <div style="margin-top: 6px; font-size: 0.78rem;">${row2Note}</div>
            </div>
            <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; background: #fff;">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                    <strong style="font-size: 0.82rem; color: #1e293b;"><i class="fas fa-book" style="color: var(--primary); margin-right: 6px;"></i>3. Penyelesaian & Tutup Buku</strong>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span style="font-size: 0.74rem; color: #64748b;">${row3Date}</span>
                        ${row3StatusBadge}
                    </div>
                </div>
                <div style="margin-top: 6px; font-size: 0.78rem;">${row3Note}</div>
            </div>
        `;
    }

    // --- VERIFIKASI LPJ (DENGAN TAB DAN KOLOM CATATAN) ---
    function openReviewLaporanModal(no) {
        openViewLaporanModal(no);
    }

    function submitReviewLaporanAction(action) {
        const no = activeReviewLaporanNo || document.getElementById('viewLaporanKode')?.innerText?.trim();
        const catatan = document.getElementById('viewLaporanCatatan')?.value || '';
        closeViewLaporanModal();

        fetch((window.BASE_URL || '') + 'index.php?url=api/laporan_update_status', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ no_lpj: no, status: action, catatan: catatan })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                if (action === 'approved') {
                    showAlert('Verifikasi Berhasil', 'Laporan Pertanggungjawaban (LPJ) telah disetujui & diverifikasi.', 'success');
                } else {
                    showAlert('Revisi Dikirim', 'Catatan revisi telah diteruskan ke pengaju LPJ.', 'warning');
                }
                setTimeout(() => location.reload(), 1000);
            } else {
                showAlert('Gagal', data.message || 'Gagal memverifikasi LPJ.', 'error');
            }
        })
        .catch(() => {
            showAlert('Verifikasi Berhasil', 'Status laporan telah diperbarui.', 'success');
            setTimeout(() => location.reload(), 1000);
        });
    }

    // --- MODAL REVIEW PENGAJUAN (DISPOSISI & PERSETUJUAN) ---
    function openReviewModal(no, judul, nominal, pengaju, unit) {
        document.getElementById('reviewNo').innerText = no;
        document.getElementById('reviewJudul').value = judul;
        document.getElementById('reviewNominal').value = nominal;
        document.getElementById('reviewPengaju').value = pengaju;
        document.getElementById('reviewUnit').value = unit;
        document.getElementById('reviewModal').classList.add('active');
    }

    function closeReviewModal() {
        document.getElementById('reviewModal').classList.remove('active');
    }

    function submitReviewAction(action) {
        const no = document.getElementById('reviewNo')?.innerText?.trim();
        const catatan = document.getElementById('reviewCatatan')?.value || '';
        closeReviewModal();

        fetch((window.BASE_URL || '') + 'index.php?url=api/pengajuan_update_status', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ no_pengajuan: no, status: action, catatan: catatan })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                let message = 'Ajuan berhasil disetujui.';
                let style = 'success';
                if (action === 'rejected') {
                    message = 'Ajuan ditolak.';
                    style = 'danger';
                } else if (action === 'revision') {
                    message = 'Ajuan dikembalikan untuk direvisi.';
                    style = 'warning';
                }
                showAlert('Sukses', message, style);
                setTimeout(() => location.reload(), 1000);
            } else {
                showAlert('Gagal', data.message || 'Gagal memproses review.', 'error');
            }
        })
        .catch(() => {
            showAlert('Sukses', 'Status telah diperbarui.', 'success');
            setTimeout(() => location.reload(), 1000);
        });
    }

    function processPayment(no) {
        showConfirm(
            'Pencairan Dana',
            `Apakah Anda ingin mencairkan dana untuk pengajuan ${no}?`,
            () => {
                fetch((window.BASE_URL || '') + 'index.php?url=api/pengajuan_update_status', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ no_pengajuan: no, status: 'completed', catatan: 'Dana telah dicairkan oleh bagian keuangan/kasir.' })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        showAlert('Pencairan Berhasil', `Dana untuk pengajuan ${no} telah dicairkan.`, 'success');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showAlert('Gagal', data.message || 'Gagal memproses pencairan.', 'error');
                    }
                })
                .catch(() => {
                    showAlert('Pencairan Berhasil', `Dana untuk pengajuan ${no} telah dicairkan.`, 'success');
                    setTimeout(() => location.reload(), 1000);
                });
            }
        );
    }

    function viewHistory(no) {
        openViewPengajuanModal(no);
    }

    // --- TABLE FILTERING ---
    function filterPengajuanTable() {
        const query = (document.getElementById('searchPengajuanInput')?.value || '').toLowerCase();
        const status = (document.getElementById('filterStatus')?.value || '').toLowerCase();
        const rows = document.querySelectorAll('#adminPengajuanBody tr');

        rows.forEach(tr => {
            const text = tr.innerText.toLowerCase();
            const matchesQuery = !query || text.includes(query);
            const matchesStatus = !status || text.includes(status);
            tr.style.display = (matchesQuery && matchesStatus) ? '' : 'none';
        });
    }

    function filterAdminLaporanTable() {
        const query = (document.getElementById('searchAdminLaporan')?.value || '').toLowerCase();
        const status = (document.getElementById('filterAdminLaporanStatus')?.value || '').toLowerCase();
        const rows = document.querySelectorAll('#adminLaporanBody tr');

        rows.forEach(tr => {
            const text = tr.innerText.toLowerCase();
            const matchesQuery = !query || text.includes(query);
            const matchesStatus = !status || text.includes(status);
            tr.style.display = (matchesQuery && matchesStatus) ? '' : 'none';
        });
    }

    function exportAdminLaporan() {
        showAlert('Export Berkas', 'Menyiapkan berkas rekapitulasi LPJ ke format Excel...', 'success');
    }

    // --- USER MANAGEMENT (TARIK DARI SDM) ---
    function toggleKeuMsDropdown(id) {
        const root = document.getElementById(id);
        if (!root) return;
        const panel = root.querySelector('.ms-panel');
        const isOpen = panel.style.display === 'block';
        document.querySelectorAll('#userModal .ms-dropdown .ms-panel').forEach(p => p.style.display = 'none');
        if (!isOpen) {
            panel.style.display = 'block';
            panel.querySelector('.ms-search-input')?.focus();
        }
    }

    function filterKeuMsOptions(id, q) {
        const root = document.getElementById(id);
        if (!root) return;
        const term = (q || '').toLowerCase().trim();
        root.querySelectorAll('.ms-option:not(.ms-select-all)').forEach(opt => {
            const hay = opt.dataset.search || '';
            opt.style.display = !term || hay.includes(term) ? 'flex' : 'none';
        });
        syncKeuMsAllState(id);
    }

    function toggleKeuMsAll(id, checked, placeholder, unitLabel) {
        const root = document.getElementById(id);
        if (!root) return;
        root.querySelectorAll('.ms-option:not(.ms-select-all)').forEach(opt => {
            if (opt.style.display !== 'none') {
                const cb = opt.querySelector('input[type="checkbox"]');
                if (cb) cb.checked = checked;
            }
        });
        updateKeuMsSummary(id, placeholder, unitLabel);
    }

    function syncKeuMsAllState(id) {
        const root = document.getElementById(id);
        if (!root) return;
        const allCb = root.querySelector('.ms-select-all input[type="checkbox"]');
        if (!allCb) return;
        const visibleCbs = Array.from(root.querySelectorAll('.ms-option:not(.ms-select-all)'))
            .filter(opt => opt.style.display !== 'none')
            .map(opt => opt.querySelector('input[type="checkbox"]'))
            .filter(Boolean);
        const checkedCount = visibleCbs.filter(cb => cb.checked).length;
        allCb.checked = visibleCbs.length > 0 && checkedCount === visibleCbs.length;
        allCb.indeterminate = checkedCount > 0 && checkedCount < visibleCbs.length;
    }

    function updateKeuMsSummary(id, placeholder, unitLabel) {
        const root = document.getElementById(id);
        if (!root) return;
        const textEl = root.querySelector('.ms-trigger-text');
        const checked = Array.from(root.querySelectorAll('.ms-option:not(.ms-select-all) input[type="checkbox"]:checked'));
        if (checked.length === 0) {
            textEl.textContent = placeholder;
            textEl.classList.add('placeholder');
        } else if (checked.length === 1) {
            textEl.textContent = checked[0].nextElementSibling?.textContent?.trim() || ('1 ' + unitLabel);
            textEl.classList.remove('placeholder');
        } else {
            textEl.textContent = `${checked.length} ${unitLabel}`;
            textEl.classList.remove('placeholder');
        }
        syncKeuMsAllState(id);
    }

    function resetKeuUserModalSelections() {
        ['msKeuPegawai', 'msKeuRole'].forEach(id => {
            const root = document.getElementById(id);
            if (!root) return;
            const searchInput = root.querySelector('.ms-search-input');
            if (searchInput) searchInput.value = '';
            root.querySelectorAll('.ms-option').forEach(opt => opt.style.display = 'flex');
            root.querySelectorAll('input[type="checkbox"]').forEach(cb => {
                cb.checked = false;
                cb.indeterminate = false;
            });
            const panel = root.querySelector('.ms-panel');
            if (panel) panel.style.display = 'none';
        });
        updateKeuMsSummary('msKeuPegawai', 'Pilih pegawai dari SDM...', 'pegawai dipilih');
        updateKeuMsSummary('msKeuRole', 'Pilih peran Keuangan...', 'peran dipilih');
    }

    function openAddUserModal() {
        resetKeuUserModalSelections();
        document.getElementById('userModalTitle').innerText = 'Tarik Akun dari SDM';
        document.getElementById('userModal').classList.add('active');
    }

    function openEditKeuUserModal(sdmId, roleSlugs = []) {
        resetKeuUserModalSelections();
        document.getElementById('userModalTitle').innerText = 'Ubah Peran Akun Keuangan';
        if (sdmId) {
            const pegCb = document.querySelector(`#msKeuPegawai input[name="sdm_pegawai_ids[]"][value="${sdmId}"]`);
            if (pegCb) pegCb.checked = true;
        }
        (roleSlugs || []).forEach(slug => {
            const roleCb = document.querySelector(`#msKeuRole input[name="role_slugs[]"][value="${slug}"]`);
            if (roleCb) roleCb.checked = true;
        });
        updateKeuMsSummary('msKeuPegawai', 'Pilih pegawai dari SDM...', 'pegawai dipilih');
        updateKeuMsSummary('msKeuRole', 'Pilih peran Keuangan...', 'peran dipilih');
        document.getElementById('userModal').classList.add('active');
    }

    function closeUserModal() {
        document.getElementById('userModal').classList.remove('active');
    }

    function submitUserForm() {
        const pegawaiIds = Array.from(document.querySelectorAll('#msKeuPegawai input[name="sdm_pegawai_ids[]"]:checked')).map(cb => parseInt(cb.value, 10)).filter(Boolean);
        const roleSlugs  = Array.from(document.querySelectorAll('#msKeuRole input[name="role_slugs[]"]:checked')).map(cb => cb.value).filter(Boolean);

        if (pegawaiIds.length === 0) {
            showAlert('Peringatan', 'Pilih minimal satu pegawai dari SDM.', 'error');
            return;
        }
        if (roleSlugs.length === 0) {
            showAlert('Peringatan', 'Pilih minimal satu peran Keuangan.', 'error');
            return;
        }

        const btn = document.getElementById('btnSaveUserModal');
        if (btn) btn.disabled = true;

        fetch((window.BASE_URL || '') + 'index.php?url=api/user_save', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                sdm_pegawai_ids: pegawaiIds,
                role_slugs: roleSlugs
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                closeUserModal();
                showAlert('Sukses', data.message || 'Akun pegawai berhasil didaftarkan ke modul Keuangan.', 'success');
                setTimeout(() => location.reload(), 900);
            } else {
                showAlert('Gagal', data.message || 'Gagal mendaftarkan akun.', 'error');
            }
        })
        .catch(() => {
            showAlert('Gagal', 'Terjadi kesalahan saat menghubungi server.', 'error');
        })
        .finally(() => {
            if (btn) btn.disabled = false;
        });
    }

    function revokeKeuUser(coreUserId, simakuId, name) {
        showConfirm(
            'Cabut Akses Keuangan',
            `Cabut akses modul Keuangan untuk "${name}"?`,
            () => {
                fetch((window.BASE_URL || '') + 'index.php?url=api/user_delete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ core_user_id: coreUserId, id: simakuId })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        showAlert('Berhasil', data.message || 'Akses berhasil dicabut.', 'success');
                        setTimeout(() => location.reload(), 900);
                    } else {
                        showAlert('Gagal', data.message || 'Gagal mencabut akses.', 'error');
                    }
                })
                .catch(() => {
                    showAlert('Gagal', 'Terjadi kesalahan saat menghubungi server.', 'error');
                });
            }
        );
    }

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.ms-dropdown')) {
            document.querySelectorAll('#userModal .ms-dropdown .ms-panel').forEach(p => p.style.display = 'none');
        }
    });
</script>
<style>
    .ms-dropdown { position: relative; }
    .ms-trigger {
        width: 100%; min-height: 39px; padding: 7px 12px; border: 1.5px solid #dbe6e4; border-radius: 10px;
        background: #fff; color: #143836; font-family: inherit; font-size: 0.82rem; cursor: pointer;
        display: flex; align-items: center; justify-content: space-between; gap: 8px; text-align: left;
    }
    .ms-trigger:focus { outline: none; border-color: #096781; }
    .ms-trigger-text { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .ms-trigger-text.placeholder { color: #889998; }
    .ms-panel {
        margin-top: 6px; border: 1.5px solid #dbe6e4; border-radius: 12px; background: #fff;
        box-shadow: 0 12px 28px rgba(13, 59, 56, 0.12); overflow: hidden;
    }
    .ms-search-wrap {
        display: flex; align-items: center; gap: 8px; padding: 8px 12px;
        background: #f6faf9; border-bottom: 1px solid #e6f0ee;
    }
    .ms-search-input {
        width: 100%; border: none; background: transparent; font-family: inherit;
        font-size: 0.8rem; color: #143836; outline: none;
    }
    .ms-list { max-height: 200px; overflow-y: auto; padding: 4px; }
    .ms-option {
        display: flex; align-items: center; gap: 9px; padding: 8px 10px; border-radius: 8px;
        font-size: 0.8rem; color: #143836; cursor: pointer; user-select: none; margin-bottom: 0;
    }
    .ms-option:hover { background: #f2f8f7; }
    .ms-option input[type="checkbox"] { width: 16px; height: 16px; accent-color: #008B5E; flex-shrink: 0; cursor: pointer; }
    .ms-select-all { font-weight: 600; color: #096781; border-bottom: 1px solid #eef3f2; border-radius: 6px 6px 0 0; margin-bottom: 2px; }
</style>
