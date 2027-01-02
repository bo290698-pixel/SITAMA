
<?php
    $displayRoleLabel = match ($user_role ?? 'user') {
        'admin' => 'Admin',
        'user' => 'Pegawai',
        'viewer' => 'Pimpinan',
        'superadmin' => 'Superadmin',
        default => ucfirst((string) ($user_role ?? 'User')),
    };
    $displayName = htmlspecialchars((string) ($user_name ?? ($_SESSION['user_name'] ?? 'Pengguna')), ENT_QUOTES, 'UTF-8');
    $displaySubtitle = match ($user_role ?? 'user') {
        'admin', 'superadmin' => 'Selamat datang di Modul SDM. Pantau dan kelola operasional SDM STIT Madani.',
        'viewer' => 'Selamat datang di Modul SDM. Pantau ringkasan kehadiran dan statistik pegawai.',
        default => 'Selamat datang di Modul SDM. Akses presensi, pengajuan izin/cuti, dan layanan kepegawaian.',
    };
?>
<!-- SECTION 1: DASHBOARD ANALYTIC -->
<div id="section-dashboard" class="view-section">
    <!-- Hero Welcome Banner (Selaras Header Portal & Sidebar) -->
    <div class="sdm-hero-banner">
        <div class="sdm-hero-content">
            <h2 class="sdm-hero-title">Assalamualaikum, <?= $displayName; ?></h2>
            <p class="sdm-hero-subtitle"><?= htmlspecialchars($displaySubtitle, ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="sdm-hero-actions">
            <div class="sdm-hero-badge" style="margin-bottom: 0; font-size: 0.92rem; padding: 8px 16px; font-weight: 600; gap: 8px;">
                <i class="fas fa-user"></i>
                <span><?= htmlspecialchars($displayRoleLabel, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
        </div>
    </div>
    
    <?php if (in_array($user_role, ['admin', 'superadmin', 'viewer'])): ?>
    <!-- Top Stats -->
    <div class="stat-grid">
        <div class="stat-card sdm-kpi-card" onclick="switchPage('presensi')" style="cursor: pointer;">
            <div class="stat-info">
                <span class="sdm-kpi-label">Kehadiran Hari Ini</span>
                <h3 id="count-hadir"><?= $stats['hadir']; ?></h3>
                <span class="sdm-kpi-link">Lihat rekap presensi <i class="fas fa-arrow-right"></i></span>
            </div>
            <div class="stat-icon">
                <i class="fas fa-user-check"></i>
            </div>
        </div>
        <div class="stat-card sdm-kpi-card" onclick="switchPage('izin')" style="cursor: pointer;">
            <div class="stat-info">
                <span class="sdm-kpi-label">Antrean Izin / Cuti</span>
                <h3 id="count-izin"><?= $stats['izin']; ?></h3>
                <span class="sdm-kpi-link">Tinjau pengajuan <i class="fas fa-arrow-right"></i></span>
            </div>
            <div class="stat-icon">
                <i class="fas fa-envelope-open-text"></i>
            </div>
        </div>
        <div class="stat-card sdm-kpi-card" <?= $user_role !== 'viewer' ? 'onclick="switchPage(\'master\')" style="cursor: pointer;"' : '' ?>>
            <div class="stat-info">
                <span class="sdm-kpi-label">Total Pegawai Aktif</span>
                <h3 id="count-pegawai"><?= $stats['pegawai_aktif_sdm']; ?></h3>
                <span class="sdm-kpi-link">Kelola data SDM <i class="fas fa-arrow-right"></i></span>
            </div>
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>
        </div>
    </div>

    <div class="dashboard-flex-row">
        <!-- Grafik Kehadiran -->
        <div class="card flex-2">
            <div class="sdm-card-head">
                <h4 class="card-title-sm" style="margin:0;">Tren Kehadiran (7 Hari Terakhir)</h4>
                <span class="sdm-chip-muted">Mingguan</span>
            </div>
            <div style="position: relative; height: 260px; width: 100%;">
                <canvas id="attendanceChart"></canvas>
            </div>
        </div>

        <!-- Tabel Statistik Gender -->
        <div class="card flex-1">
            <div class="sdm-card-head">
                <h4 class="card-title-sm" style="margin:0;">Statistik Gender</h4>
                <span class="sdm-chip-muted">Komposisi</span>
            </div>
            
            <h5 class="sub-header-flex">
                <span>Dosen</span>
                <span class="badge" style="font-size: 0.65rem;">Total: <?= $stats['dosen_total']; ?></span>
            </h5>
            <?php $dosenPctL = ($stats['dosen_total'] ?? 0) > 0 ? round(($stats['dosen_l'] / $stats['dosen_total']) * 100) : 0; ?>
            <div class="sdm-mini-bar" title="Laki-laki <?= $dosenPctL; ?>%">
                <div class="sdm-mini-bar-fill" style="width: <?= $dosenPctL; ?>%;"></div>
            </div>
            <table class="custom-table" style="margin-bottom: 18px;">
                <tr onclick="openStatDetail('Detail Dosen Laki-laki', 'Dosen Tetap (L)', 'dosen_l')" style="cursor: pointer;">
                    <td><i class="fas fa-male"></i> Laki-laki</td>
                    <td class="text-right" style="font-weight: bold; color: var(--primary);"><?= $stats['dosen_l']; ?></td>
                </tr>
                <tr onclick="openStatDetail('Detail Dosen Perempuan', 'Dosen Tetap (P)', 'dosen_p')" style="cursor: pointer;">
                    <td><i class="fas fa-female"></i> Perempuan</td>
                    <td class="text-right" style="font-weight: bold; color: var(--primary);"><?= $stats['dosen_p']; ?></td>
                </tr>
            </table>

            <h5 class="sub-header-flex">
                <span>Tendik (Staff)</span>
                <span class="badge" style="font-size: 0.65rem;">Total: <?= $stats['tendik_total']; ?></span>
            </h5>
            <?php $tendikPctL = ($stats['tendik_total'] ?? 0) > 0 ? round(($stats['tendik_l'] / $stats['tendik_total']) * 100) : 0; ?>
            <div class="sdm-mini-bar" title="Laki-laki <?= $tendikPctL; ?>%">
                <div class="sdm-mini-bar-fill" style="width: <?= $tendikPctL; ?>%;"></div>
            </div>
            <table class="custom-table">
                <tr onclick="openStatDetail('Detail Staff Laki-laki', 'Tenaga Kependidikan (L)', 'tendik_l')" style="cursor: pointer;">
                    <td><i class="fas fa-male"></i> Laki-laki</td>
                    <td class="text-right" style="font-weight: bold; color: var(--primary);"><?= $stats['tendik_l']; ?></td>
                </tr>
                <tr onclick="openStatDetail('Detail Staff Perempuan', 'Tenaga Kependidikan (P)', 'tendik_p')" style="cursor: pointer;">
                    <td><i class="fas fa-female"></i> Perempuan</td>
                    <td class="text-right" style="font-weight: bold; color: var(--primary);"><?= $stats['tendik_p']; ?></td>
                </tr>
            </table>
        </div>

        <!-- Tabel Statistik Pendidikan -->
        <div class="card flex-1">
            <div class="sdm-card-head">
                <h4 class="card-title-sm" style="margin:0;">Pendidikan Terakhir</h4>
                <span class="sdm-chip-muted">Jenjang</span>
            </div>
            
            <table class="custom-table" style="margin-top: 4px;">
                <thead>
                    <tr>
                        <th style="font-size: 0.7rem;">Jenjang</th>
                        <th class="text-right" style="font-size: 0.7rem;">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    <tr onclick="openStatDetail('Pegawai Lulusan S3', 'Pendidikan: Doktoral', 'edu_s3')" style="cursor: pointer;">
                        <td style="padding: 8px 12px;"><span class="badge" style="font-size: 0.6rem; vertical-align: middle;">S3</span> &nbsp; Doktoral</td>
                        <td class="text-right" style="font-weight: bold; color: var(--primary);"><?= $stats['edu']['S3'] ?? 0; ?></td>
                    </tr>
                    <tr onclick="openStatDetail('Pegawai Lulusan S2', 'Pendidikan: Magister', 'edu_s2')" style="cursor: pointer;">
                        <td style="padding: 8px 12px;"><span class="badge" style="font-size: 0.6rem; vertical-align: middle;">S2</span> &nbsp; Magister</td>
                        <td class="text-right" style="font-weight: bold; color: var(--primary);"><?= $stats['edu']['S2'] ?? 0; ?></td>
                    </tr>
                    <tr onclick="openStatDetail('Pegawai Lulusan S1', 'Pendidikan: Sarjana', 'edu_s1')" style="cursor: pointer;">
                        <td style="padding: 8px 12px;"><span class="badge" style="font-size: 0.6rem; vertical-align: middle;">S1</span> &nbsp; Sarjana</td>
                        <td class="text-right" style="font-weight: bold; color: var(--primary);"><?= $stats['edu']['S1'] ?? 0; ?></td>
                    </tr>
                    <tr onclick="openStatDetail('Pegawai Lulusan D3', 'Pendidikan: Diploma', 'edu_d3')" style="cursor: pointer;">
                        <td style="padding: 8px 12px;"><span class="badge" style="font-size: 0.6rem; vertical-align: middle;">D3</span> &nbsp; Diploma</td>
                        <td class="text-right" style="font-weight: bold; color: var(--primary);"><?= $stats['edu']['D3'] ?? 0; ?></td>
                    </tr>
                    <tr onclick="openStatDetail('Pegawai Lulusan SMA', 'Pendidikan: Sederajat', 'edu_sma')" style="cursor: pointer;">
                        <td style="padding: 8px 12px;"><span class="badge" style="font-size: 0.6rem; vertical-align: middle;">SMA</span> &nbsp; Sederajat</td>
                        <td class="text-right" style="font-weight: bold; color: var(--primary);"><?= $stats['edu']['SMA'] ?? 0; ?></td>
                    </tr>
                </tbody>
            </table>
            
            <div style="margin-top: 15px; padding-top: 10px; border-top: 1px dashed #d8e5e2; font-size: 0.72rem; color: var(--text-muted); text-align: center;">
                Total Terdata: <strong style="color: var(--primary-dark);"><?= $stats['total_pegawai']; ?></strong> Pegawai
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- SECTION 2: DAFTAR SDM -->
<div id="section-master" class="view-section" style="display: none;">
    <h2 class="page-title">Daftar Sumber Daya Manusia</h2>
    
    <div class="card">
        <div class="flex-between-responsive" style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 20px;">
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <input type="text" id="searchPegawaiInput" class="search-input-responsive" onkeyup="filterPegawaiTable()" placeholder="Cari NIP atau Nama..." style="height: 38px; padding: 0 14px; border: 1.5px solid #dbe6e4; border-radius: 10px; width: 250px; font-size: 0.82rem; background: #fbfdfd;">
                <select id="filterKategoriPegawai" onchange="filterPegawaiTable()" aria-label="Filter Kategori" style="height: 38px; padding: 0 32px 0 12px; border: 1.5px solid #dbe6e4; border-radius: 10px; font-size: 0.82rem; background: #fbfdfd; color: #143836; cursor: pointer; font-family: inherit;">
                    <option value="">Semua Kategori</option>
                    <?php
                        $kategoriOpts = [];
                        foreach ($pegawai_list ?? [] as $pg) {
                            $kat = trim((string) ($pg['kategori_pegawai'] ?? ''));
                            if ($kat !== '' && !in_array($kat, $kategoriOpts, true)) {
                                $kategoriOpts[] = $kat;
                            }
                        }
                        sort($kategoriOpts);
                        foreach ($kategoriOpts as $kat):
                    ?>
                        <option value="<?= htmlspecialchars(strtolower($kat), ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars($kat, ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="action-group" style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <button id="btnCancelBulkDelete" type="button" onclick="exitBulkDeleteMode()" style="display: none; height: 38px; padding: 0 14px; align-items: center; gap: 6px; background: #f3f7f6; color: #5b7371; border: 1px solid #dbe6e4; border-radius: 10px; font-size: 0.82rem; cursor: pointer;">
                    Batal
                </button>
                <button id="btnBulkDeletePegawai" type="button" class="btn-delete-soft" onclick="handleBulkDeleteClick()" style="height: 38px; padding: 0 16px; display: inline-flex; align-items: center; gap: 6px; background: #faf5f5; color: #a32929; border: 1px solid #efd8d8; border-radius: 10px; font-size: 0.82rem; cursor: pointer;">
                    <i class="fas fa-trash"></i> <span id="bulkDeleteLabel">Hapus</span>
                </button>
                <button class="btn-cancel" style="height: 38px; padding: 0 16px; display: inline-flex; align-items: center; gap: 6px; background: #e4f1ef; color: #14544f; border: 1px solid #d2e3e0; border-radius: 10px; font-size: 0.82rem;" onclick="openImportModal()">
                    <i class="fas fa-file-import"></i> Import Excel
                </button>
                <button class="btn-save" style="height: 38px; padding: 0 18px; display: inline-flex; align-items: center; gap: 6px; border-radius: 10px; font-size: 0.82rem;" onclick="openDetailModal()">
                    <i class="fas fa-plus"></i> Tambah Pegawai
                </button>
            </div>
        </div>

        <div class="table-container">
            <table class="custom-table table-to-cards" id="pegawaiTable">
                <thead>
                    <tr>
                        <th class="pegawai-check-col" style="display: none; width: 38px; text-align: center;">
                            <input type="checkbox" id="checkAllPegawai" onchange="toggleSelectAllPegawai(this)" title="Pilih semua pada halaman ini" style="cursor: pointer;">
                        </th>
                        <th style="cursor: pointer; user-select: none;" onclick="sortPegawaiTable(1)">NIP <i class="fas fa-sort sort-icon" data-col="1" style="margin-left: 4px; opacity: 0.45;"></i></th>
                        <th style="cursor: pointer; user-select: none;" onclick="sortPegawaiTable(2)">Nama Lengkap <i class="fas fa-sort sort-icon" data-col="2" style="margin-left: 4px; opacity: 0.45;"></i></th>
                        <th style="cursor: pointer; user-select: none;" onclick="sortPegawaiTable(3)">Kategori <i class="fas fa-sort sort-icon" data-col="3" style="margin-left: 4px; opacity: 0.45;"></i></th>
                        <th style="cursor: pointer; user-select: none;" onclick="sortPegawaiTable(4)">Unit Utama <i class="fas fa-sort sort-icon" data-col="4" style="margin-left: 4px; opacity: 0.45;"></i></th>
                        <th style="cursor: pointer; user-select: none;" onclick="sortPegawaiTable(5)">Status <i class="fas fa-sort sort-icon" data-col="5" style="margin-left: 4px; opacity: 0.45;"></i></th>
                        <th style="width: 72px; text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="employee-list">
                    <?php if (empty($pegawai_list)): ?>
                        <tr>
                            <td colspan="7" class="text-center" style="padding: 20px; color: #888;">Belum ada data pegawai.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($pegawai_list as $p): ?>
                        <tr data-nip="<?= htmlspecialchars($p['nip'], ENT_QUOTES, 'UTF-8'); ?>" data-nama="<?= htmlspecialchars($p['nama_lengkap'], ENT_QUOTES, 'UTF-8'); ?>">
                            <td class="pegawai-check-col" style="display: none; text-align: center;">
                                <input type="checkbox" class="pegawai-row-check" value="<?= htmlspecialchars($p['nip'], ENT_QUOTES, 'UTF-8'); ?>" onchange="updateBulkDeleteState()" style="cursor: pointer;">
                            </td>
                            <td style="font-weight: 600; color: var(--primary-dark);"><?= htmlspecialchars($p['nip']); ?></td>
                            <td><?= htmlspecialchars($p['nama_lengkap']); ?></td>
                            <td><?= htmlspecialchars($p['kategori_pegawai'] ?: '-'); ?></td>
                            <td><?= htmlspecialchars($p['unit_utama'] ?: ($p['unit_list'] ?: 'Belum ada jabatan')); ?></td>
                            <td>
                                 <?php 
                                    // Hitung Kelengkapan Data Diri (Skala 9 Poin)
                                    $score = 0;
                                    if (!empty($p['nik'])) $score++;
                                    if (!empty($p['tempat_lahir'])) $score++;
                                    if (!empty($p['tgl_lahir']) && $p['tgl_lahir'] != '0000-00-00') $score++;
                                    if (!empty($p['gender'])) $score++;
                                    if (!empty($p['status_nikah'])) $score++;
                                    if (!empty($p['gol_darah']) && $p['gol_darah'] != '-') $score++;
                                    if (!empty($p['wa'])) $score++;
                                    if (!empty($p['alamat_ktp'])) $score++;
                                    if (!empty($p['email_institusi'])) $score++;
                                    
                                    $percent = ($score / 9) * 100;
                                 ?>
                                 <?php if ($p['active_job_count'] > 0): ?>
                                    <span class="badge bg-green" style="font-size: 0.6rem; padding: 2px 8px; line-height: 1;">Aktif</span>
                                <?php else: ?>
                                    <span class="badge" style="background: #ffebee; color: #ef5350; font-size: 0.6rem; padding: 2px 8px; line-height: 1;">Non-Aktif</span>
                                <?php endif; ?>
                                 
                                 <div style="margin-top: 5px;">
                                     <?php if ($percent == 100): ?>
                                         <span class="badge" style="background: #e4f1ef; color: #14544f; font-size: 0.6rem; padding: 2px 8px; border: 1px solid #d2e3e0; line-height: 1;">Lengkap</span>
                                     <?php else: ?>
                                         <span class="badge" style="background: #fff3e0; color: #e65100; font-size: 0.6rem; padding: 2px 8px; border: 1px solid #ffe0b2; line-height: 1;">Tidak Lengkap</span>
                                     <?php endif; ?>
                                 </div>
                             </td>
                            <td style="text-align: center;">
                                <button class="action-btn btn-edit" title="Edit/Detail" onclick="openDetailModal({name: '<?= htmlspecialchars($p['nama_lengkap'], ENT_QUOTES); ?>', nip: '<?= $p['nip']; ?>'})">
                                    <i class="fas fa-user-edit"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div id="pegawaiPaginationBar" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-top: 16px; padding-top: 12px; border-top: 1px solid #eef3f2; font-size: 0.8rem; color: var(--text-muted);">
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <select id="pegawaiPageSize" onchange="changePegawaiPageSize()" aria-label="Jumlah Data" style="height: 32px; padding: 0 26px 0 10px; border: 1.5px solid #dbe6e4; border-radius: 8px; font-size: 0.78rem; background: #fbfdfd; color: #143836; cursor: pointer; font-family: inherit;">
                    <option value="10" selected>10 data</option>
                    <option value="25">25 data</option>
                    <option value="50">50 data</option>
                    <option value="all">Semua</option>
                </select>
                <span id="pegawaiPageInfo">Menampilkan 0 dari 0 data</span>
            </div>
            <div id="pegawaiPageButtons" class="pagination-container" style="display: flex; align-items: center; gap: 4px;"></div>
        </div>
    </div>
</div>

<!-- MODAL DETAIL / EDIT PEGAWAI (FULL TABS) -->
<div id="sdmDetailModal" class="modal-overlay">
    <div class="modal-content" style="max-width: 900px;">
        <div class="modal-header">
            <h4 id="modalDetailTitle">Profil Detail Pegawai</h4>
            <button class="btn-close-modal" onclick="closeDetailModal()">&times;</button>
        </div>
        
        <!-- Tab Nav Inside Modal -->
        <div style="background: #f8f9fa; padding: 10px 18px 0;">
            <div class="tabs-nav" style="margin-bottom: 0;">
                <button class="tab-btn active" id="btn-tab-profil" onclick="switchTab('data-profil', this)">Data Diri</button>
                <button class="tab-btn" id="btn-tab-keluarga" onclick="switchTab('data-keluarga', this)">Keluarga (Tanggungan)</button>
                <button class="tab-btn" id="btn-tab-pendidikan" onclick="switchTab('data-pendidikan', this)">Pendidikan</button>
                <button class="tab-btn" id="btn-tab-jabatan" onclick="switchTab('data-jabatan', this)">Manajemen Jabatan</button>
                <button class="tab-btn" id="btn-tab-akun" onclick="switchTab('data-akun', this)">Manajemen Akun</button>
            </div>
        </div>

        <div class="modal-body">
            <!-- Tab: Data Diri -->
            <div id="tab-data-profil" class="tab-content">
                <form id="form-sdm-utama">
                    <input type="hidden" name="nip" id="pegawai-nip-hidden">
                    <input type="hidden" name="id_pegawai" id="pegawai-id-hidden">
                    
                    <!-- Identitas Dasar -->
                    <h5 class="section-divider-small"><i class="fas fa-id-card"></i> Identitas Utama</h5>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>NIP <span class="text-danger" id="nip-req-star" style="display:none;">*</span></label>
                            <input type="number" class="form-control" name="nip_display" id="pegawai-nip" placeholder="14 Digit NIP" required onblur="checkUniqueness('nip', this.value)" oninput="if(this.value.length > 14) this.value = this.value.slice(0, 14);">
                        </div>
                        <div class="form-group">
                            <label>NIK</label>
                            <div class="sensitive-input-wrap">
                                <input type="password" inputmode="numeric" maxlength="16" class="form-control" name="nik" id="pegawai-nik" placeholder="16 Digit NIK" required autocomplete="off" oninput="this.value = this.value.replace(/\D/g, '').slice(0, 16);">
                                <button type="button" class="btn-toggle-sensitive" onclick="toggleSensitiveField(this)" title="Lihat / Sembunyikan"><i class="fas fa-eye"></i></button>
                            </div>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 0.8fr 2fr 0.8fr; gap: 15px; margin-top: 15px;">
                        <div class="form-group">
                            <label>Gelar Depan</label>
                            <input type="text" class="form-control" name="gelar_depan" id="pegawai-gelar-depan" placeholder="Dr.">
                        </div>
                        <div class="form-group">
                            <label>Nama Lengkap (Tanpa Gelar) <span class="text-danger" id="nama-req-star" style="display:none;">*</span></label>
                            <input type="text" class="form-control" name="nama_lengkap" id="pegawai-nama" placeholder="Contoh: Ahmad Fauzi" required>
                        </div>
                        <div class="form-group">
                            <label>Gelar Belakang</label>
                            <input type="text" class="form-control" name="gelar_belakang" id="pegawai-gelar-belakang" placeholder="S.Kom.">
                        </div>
                    </div>

                    <div class="form-group" style="margin-top: 5px;">
                        <label>Link / Scan KTP (E-KTP)</label>
                        <div style="display: flex; gap: 5px;">
                            <input type="text" class="form-control" name="link_ktp" id="pegawai-link-ktp" placeholder="Link Google Drive / Cloud Storage Scan KTP">
                            <button type="button" class="btn-save" style="padding: 0 15px; background: var(--primary-dark); white-space: nowrap;" title="Buka Link KTP" onclick="const url = document.getElementById('pegawai-link-ktp').value; if(url) { if(url.startsWith('http')) window.open(url, '_blank'); else showAlert('Format link tidak valid!', 'warning'); } else showAlert('Link KTP belum diisi!', 'warning');">
                                <i class="fas fa-external-link-alt"></i> Lihat KTP
                            </button>
                        </div>
                        <p style="font-size: 0.65rem; color: #888; margin-top: 5px;">*Gunakan link berbagi yang dapat diakses oleh bagian kepegawaian.</p>
                    </div>

                    <div class="form-grid" style="grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 15px;">
                        <div class="form-group">
                            <label>Kategori Pegawai</label>
                            <select class="form-control" name="kategori_pegawai" id="pegawai-kategori">
                                <option value="Tendik">Tendik (Tenaga Kependidikan)</option>
                                <option value="Dosen">Dosen</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Kategori Jam Kerja</label>
                            <select class="form-control" name="id_jam_kerja" id="pegawai-jam-kerja">
                                <option value="">-- Pilih Jam Kerja --</option>
                                <?php foreach($jam_kerja_list as $jk): ?>
                                    <option value="<?= $jk['id'] ?>"><?= htmlspecialchars($jk['nama_kategori']) ?> (<?= substr($jk['jam_masuk'], 0, 5) ?> - <?= substr($jk['jam_pulang'], 0, 5) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Data Sosial & Fisik -->
                    <h5 class="section-divider-small"><i class="fas fa-user-tag"></i> Data Sosial & Fisik</h5>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Tempat Lahir</label>
                            <input type="text" class="form-control" name="tempat_lahir" id="pegawai-tempat-lahir" placeholder="Kota Kelahiran" required>
                        </div>
                        <div class="form-group">
                            <label>Tanggal Lahir</label>
                            <input type="date" class="form-control" name="tgl_lahir" id="pegawai-tgl-lahir" placeholder="yyyy-mm-dd" required>
                        </div>
                        <div class="form-group">
                            <label>Jenis Kelamin</label>
                            <select class="form-control" name="gender" id="pegawai-gender" required>
                                <option value="">-- Pilih --</option>
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Status Pernikahan</label>
                            <select class="form-control" name="status_nikah" id="pegawai-status-nikah" required>
                                <option value="">-- Pilih --</option>
                                <option value="Belum Kawin">Belum Kawin</option>
                                <option value="Kawin">Kawin</option>
                                <option value="Cerai Hidup">Cerai Hidup</option>
                                <option value="Cerai Mati">Cerai Mati</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Golongan Darah</label>
                            <select class="form-control" name="gol_darah" id="pegawai-gol-darah" required>
                                <option value="">-- Pilih --</option>
                                <option value="-">-</option>
                                <option value="A">A</option>
                                <option value="B">B</option>
                                <option value="AB">AB</option>
                                <option value="O">O</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Nomor WhatsApp</label>
                            <div style="display: flex; gap: 5px;">
                                <span style="background: #eee; display: flex; align-items: center; padding: 0 10px; border-radius: 6px; font-size: 0.7rem;">+62</span>
                                <input type="number" class="form-control" name="wa" id="pegawai-wa" placeholder="812xxxx" oninput="if(this.value.length > 13) this.value = this.value.slice(0, 13);">
                            </div>
                        </div>
                    </div>

                    <!-- Alamat -->
                    <h5 class="section-divider-small"><i class="fas fa-map-location-dot"></i> Alamat & Domisili</h5>
                    <div class="form-grid">
                        <div class="form-group" style="grid-column: span 2;">
                            <label>Alamat sesuai KTP</label>
                            <textarea class="form-control" name="alamat_ktp" id="pegawai-alamat-ktp" rows="2" placeholder="Jalan, RT/RW, Kelurahan, Kecamatan..." required></textarea>
                        </div>
                        <div class="form-group" style="grid-column: span 2;">
                            <label>Alamat Domisili (Sekarang)</label>
                            <textarea class="form-control" name="alamat_domisili" id="pegawai-alamat-domisili" rows="2" placeholder="Isi jika berbeda dengan KTP"></textarea>
                        </div>
                    </div>

                    <!-- Data Keuangan & Jaminan -->
                    <h5 class="section-divider-small" style="color: var(--primary-dark);"><i class="fas fa-wallet" style="color: var(--primary);"></i> Data Keuangan &amp; Jaminan</h5>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>NPWP</label>
                            <div class="sensitive-input-wrap">
                                <input type="password" inputmode="numeric" maxlength="16" class="form-control" name="npwp" id="pegawai-npwp" placeholder="16 Digit NPWP" autocomplete="off" oninput="this.value = this.value.replace(/\D/g, '').slice(0, 16);">
                                <button type="button" class="btn-toggle-sensitive" onclick="toggleSensitiveField(this)" title="Lihat / Sembunyikan"><i class="fas fa-eye"></i></button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Nomor Rekening</label>
                            <div style="display: flex; gap: 5px;">
                                <select class="form-control" name="bank_name" id="pegawai-bank" style="width: 100px;">
                                    <option value="BSI">BSI</option>
                                    <option value="Mandiri">Mandiri</option>
                                    <option value="BCA">BCA</option>
                                    <option value="BRI">BRI</option>
                                </select>
                                <div class="sensitive-input-wrap">
                                    <input type="password" inputmode="numeric" maxlength="15" class="form-control" name="no_rekening" id="pegawai-rekening" placeholder="Max 15 Digit" autocomplete="off" oninput="this.value = this.value.replace(/\D/g, '').slice(0, 15);">
                                    <button type="button" class="btn-toggle-sensitive" onclick="toggleSensitiveField(this)" title="Lihat / Sembunyikan"><i class="fas fa-eye"></i></button>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>BPJS Ketenagakerjaan</label>
                            <div class="sensitive-input-wrap">
                                <input type="password" inputmode="numeric" maxlength="13" class="form-control" name="bpjs_tk" id="pegawai-bpjs-tk" placeholder="13 Digit BPJS TK" autocomplete="off" oninput="this.value = this.value.replace(/\D/g, '').slice(0, 13);">
                                <button type="button" class="btn-toggle-sensitive" onclick="toggleSensitiveField(this)" title="Lihat / Sembunyikan"><i class="fas fa-eye"></i></button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>BPJS Kesehatan</label>
                            <div class="sensitive-input-wrap">
                                <input type="password" inputmode="numeric" maxlength="13" class="form-control" name="bpjs_kes" id="pegawai-bpjs-kes" placeholder="13 Digit BPJS Kes" autocomplete="off" oninput="this.value = this.value.replace(/\D/g, '').slice(0, 13);">
                                <button type="button" class="btn-toggle-sensitive" onclick="toggleSensitiveField(this)" title="Lihat / Sembunyikan"><i class="fas fa-eye"></i></button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Tab: Akun & Keamanan (Local Authentication) -->
            <div id="tab-data-akun" class="tab-content" style="display: none;">
                <form id="form-sdm-akun">
                    <input type="hidden" name="id_pegawai" id="acc-id-pegawai">
                    <div style="display: grid; grid-template-columns: 1fr 1.5fr; gap: 30px; padding: 10px;">
                        <!-- Column 1: Identitas Akun -->
                        <div style="background: #f8fafc; padding: 25px; border-radius: 12px; border: 1px solid #e2e8f0; text-align: center;">
                            <h5 style="margin-top: 0; margin-bottom: 20px; font-size: 0.9rem; color: #475569; display: flex; align-items: center; justify-content: center; gap: 8px;">
                                <i class="fas fa-id-badge"></i> Identitas Digital
                            </h5>
                            
                            <div style="position: relative; width: 120px; height: 120px; margin: 0 auto 15px;">
                                <div style="width: 100%; height: 100%; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; overflow: hidden; border: 4px solid var(--primary-light); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);">
                                    <img id="preview-foto" src="" style="width: 100%; height: 100%; object-fit: cover; display: none;">
                                    <i class="fas fa-user fa-4x" id="default-foto-icon" style="color: #cbd5e1;"></i>
                                </div>
                                <input type="file" id="upload-foto" name="foto_profil" accept="image/jpeg, image/png, image/jpg" style="display: none;" onchange="previewFoto(this, 'preview-foto', 'default-foto-icon')">
                                <button type="button" onclick="document.getElementById('upload-foto').click();" 
                                        style="position: absolute; bottom: 0; right: 0; background: var(--primary); color: white; border: none; width: 35px; height: 35px; border-radius: 50%; cursor: pointer; box-shadow: 0 2px 4px rgba(0,0,0,0.2); display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-camera" style="font-size: 0.9rem;"></i>
                                </button>
                            </div>
                            
                            <div class="form-group" style="margin-top: 25px;">
                                <label style="font-size: 0.75rem; color: #64748b; font-weight: 600; text-transform: uppercase;">Status Kepegawaian</label>
                                <select class="form-control" id="acc-status" style="font-weight: 700; text-align: center; border: none; background: transparent; pointer-events: none;" disabled>
                                    <option value="1" style="color: #22c55e;">Ã¢â€”Â AKTIF (Sistem)</option>
                                    <option value="0" style="color: #ef4444;">Ã¢â€”Â NON-AKTIF</option>
                                </select>
                            </div>
                            
                            <div style="margin-top: 20px; padding: 12px; background: white; border-radius: 8px; border: 1px dashed #cbd5e1;">
                                <p style="font-size: 0.7rem; color: #64748b; margin: 0; line-height: 1.4;">
                                    <i class="fas fa-info-circle"></i> Status akun sinkron otomatis berdasarkan riwayat jabatan yang aktif.
                                </p>
                            </div>
                        </div>

                        <!-- Column 2: Kredensial & Keamanan -->
                        <div style="padding: 10px;">
                            <h5 style="margin-top: 0; margin-bottom: 25px; font-size: 0.9rem; color: #475569; display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-shield-halved"></i> Login & Keamanan
                            </h5>

                            <div class="form-group" style="margin-bottom: 20px;">
                                <label>Email Institusi <span class="text-danger" id="email-req-star" style="display:none;">*</span></label>
                                <div style="position: relative;">
                                    <i class="fas fa-envelope" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8;"></i>
                                    <input type="email" class="form-control" name="email_institusi" id="acc-email" 
                                           placeholder="email@stitmadani.ac.id" required style="padding-left: 40px; border-radius: 8px;" onblur="checkUniqueness('email', this.value)">
                                </div>
                                <small style="font-size: 0.65rem; color: #64748b; display: block; margin-top: 5px;">Email ini digunakan sebagai username login.</small>
                            </div>

                            <div class="form-group" style="margin-bottom: 20px;">
                                <label>Peran / Hak Akses <span class="text-danger">*</span></label>
                                <input type="hidden" name="role" id="acc-role" value="user">
                                <div id="module-akses-box" style="background:#f6faf9; border:1px solid #e2ebe9; border-radius:12px; padding:12px 14px;">
                                    <p style="font-size:0.72rem; color:#5b7371; margin:0 0 10px;">
                                        Pilih satu atau lebih peran untuk akun ini.
                                    </p>
                                    <?php
                                    $sdm_peran = [
                                        'admin'  => ['Admin', 'fa-user-gear'],
                                        'user'   => ['Pegawai', 'fa-user'],
                                        'viewer' => ['Pimpinan', 'fa-eye'],
                                    ];
                                    ?>
                                    <div style="display:flex; flex-wrap:wrap; gap:8px;">
                                        <?php foreach ($sdm_peran as $pkey => $prow): ?>
                                        <label style="display:inline-flex; align-items:center; gap:6px; border:1.5px solid #dbe6e4; border-radius:999px; padding:6px 14px; font-size:0.76rem; cursor:pointer; transition:all .15s; background:#fff; color:#143836;" class="chip-peran">
                                            <input type="checkbox" name="akses[sdm][]" value="<?= $pkey ?>" style="accent-color:#14544f; margin:0;">
                                            <i class="fas <?= $prow[1] ?>" style="font-size:0.72rem; color:#5b7371;"></i> <?= $prow[0] ?>
                                        </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <small style="font-size: 0.65rem; color: #64748b; display: block; margin-top: 5px;">Peran menentukan menu & aksi yang tersedia di tiap modul.</small>
                            </div>

                            <div class="form-group" style="margin-bottom: 20px;">
                                <label style="color: #14544f; font-weight: 700;">PIN ID Mesin (Fingerspot) <span class="text-danger">*</span> <i class="fas fa-fingerprint"></i></label>
                                <div style="position: relative;">
                                    <i class="fas fa-hashtag" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #14544f;"></i>
                                    <input type="text" class="form-control" name="pin_fingerspot" id="acc-pin-fingerspot" 
                                           placeholder="Contoh: 1, 102, 50" style="padding-left: 40px; border-radius: 8px; border: 1px solid #81c784; background: #f1f8e9;" 
                                           required onblur="checkUniqueness('pin_fingerspot', this.value)">
                                </div>
                                <small style="font-size: 0.65rem; color: #388e3c; display: block; margin-top: 5px;">Wajib diisi dan unik untuk menghubungkan absen otomatis dari mesin Fingerspot.</small>
                            </div>

                            <div class="form-group" style="margin-bottom: 10px;">
                                <label>Perbarui Password <span class="text-danger" id="pass-req-star" style="display:none;">*</span></label>
                                <div style="position: relative;">
                                    <i class="fas fa-key" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8;"></i>
                                    <input type="password" class="form-control" name="new_password" id="acc-password" 
                                           placeholder="Isi hanya jika ingin mengganti" 
                                           style="padding-left: 40px; padding-right: 40px; border-radius: 8px;"
                                           onkeyup="validatePassword(this.value)">
                                    <button type="button" onclick="togglePasswordVisibility()" 
                                            style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #94a3b8; cursor: pointer;">
                                        <i class="fas fa-eye" id="togglePasswordIcon"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Password Strength Indicator -->
                            <div id="password-validation-msg" style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; background: #f8fafc; padding: 12px; border-radius: 8px;">
                                <div id="rule-length" style="font-size: 0.65rem; color: #94a3b8; display: flex; align-items: center; gap: 6px;">
                                    <i class="fas fa-circle-info" style="color: #cbd5e1;"></i> 8+ Karakter
                                </div>
                                <div id="rule-upper" style="font-size: 0.65rem; color: #94a3b8; display: flex; align-items: center; gap: 6px;">
                                    <i class="fas fa-circle-info" style="color: #cbd5e1;"></i> Besar & Kecil
                                </div>
                                <div id="rule-number" style="font-size: 0.65rem; color: #94a3b8; display: flex; align-items: center; gap: 6px;">
                                    <i class="fas fa-circle-info" style="color: #cbd5e1;"></i> Angka
                                </div>
                                <div id="rule-symbol" style="font-size: 0.65rem; color: #94a3b8; display: flex; align-items: center; gap: 6px;">
                                    <i class="fas fa-circle-info" style="color: #cbd5e1;"></i> Simbol (@#$)
                                </div>
                            </div>
                            
                            <div style="background: #fff9db; padding: 12px; border-radius: 8px; border-left: 4px solid #fcc419; margin-top: 25px;">
                                <p style="font-size: 0.7rem; color: #856404; margin: 0; line-height: 1.4;">
                                    <strong>Catatan Keamanan:</strong> Gunakan kombinasi password yang kuat dan unik. Jangan pernah membagikan kredensial login Anda kepada siapapun.
                                </p>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Tab: Riwayat Pendidikan (CRUD) -->
            <div id="tab-data-pendidikan" class="tab-content" style="display: none;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <div class="section-divider" style="margin: 0;"><i class="fas fa-graduation-cap"></i> Riwayat Pendidikan Formal</div>
                    <button type="button" class="btn-save" style="font-size: 0.7rem; padding: 5px 12px; background: var(--primary-dark);" onclick="openEduActionModal('add')">
                        <i class="fas fa-plus-circle"></i> Tambah Pendidikan
                    </button>
                </div>
                
                <div class="table-container">
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th style="width: 15%;">Jenjang</th>
                                <th style="width: 40%;">Institusi & Jurusan</th>
                                <th style="width: 15%;">Tahun Lulus</th>
                                <th style="width: 18%;">Lampiran</th>
                                <th style="width: 12%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="list-pegawai-pendidikan">
                            <!-- Data injected via JS -->
                        </tbody>
                    </table>
                </div>
            </div>


            <!-- Tab: Manajemen Jabatan (Advanced Management) -->
            <div id="tab-data-jabatan" class="tab-content" style="display: none;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <div class="section-divider" style="margin: 0;"><i class="fas fa-id-card-clip"></i> Daftar Jabatan Aktif</div>
                    <button type="button" class="btn-save" style="font-size: 0.7rem; padding: 5px 12px; background: var(--primary-dark);" onclick="openJobActionModal('add')">
                        <i class="fas fa-plus-circle"></i> Tambah Jabatan Baru
                    </button>
                </div>
                
                <div class="table-container" style="margin-bottom: 30px;">
                    <table class="custom-table" style="border: 1px solid #eee;">
                        <thead>
                            <tr>
                                <th style="width: 25%;">Jabatan</th>
                                <th style="width: 30%;">Unit Kerja</th>
                                <th style="width: 15%;">Tgl Mulai</th>
                                <th style="width: 18%;">Lampiran</th>
                                <th style="width: 12%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="list-jabatan-aktif">
                            <!-- Data injected via JS -->
                        </tbody>
                    </table>
                </div>

                <div class="section-divider" style="margin-bottom: 15px;"><i class="fas fa-history"></i> Riwayat Jabatan</div>
                <div class="table-container">
                    <table class="custom-table" style="border: 1px solid #eee;">
                        <thead>
                            <tr>
                                <th style="width: 25%;">Jabatan</th>
                                <th style="width: 35%;">Unit Kerja</th>
                                <th style="width: 25%;">Masa Tugas</th>
                                <th style="width: 15%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="list-jabatan-riwayat">
                            <!-- Data injected via JS -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab: Keluarga (Tanggungan) -->
            <div id="tab-data-keluarga" class="tab-content" style="display: none;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <div class="section-divider" style="margin: 0;"><i class="fas fa-users-viewfinder"></i> Data Keluarga & Tanggungan</div>
                    <button type="button" class="btn-save" style="font-size: 0.7rem; padding: 5px 12px; background: var(--primary-dark);" onclick="openFamilyActionModal('add')">
                        <i class="fas fa-plus-circle"></i> Tambah Anggota Keluarga
                    </button>
                </div>
                
                <div class="table-container">
                    <table class="custom-table" style="border: 1px solid #eee;">
                        <thead>
                            <tr>
                                <th style="width: 40%;">Nama Anggota</th>
                                <th style="width: 40%;">Hubungan</th>
                                <th style="width: 20%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="list-pegawai-keluarga">
                            <tr>
                                <td colspan="5" class="text-center">Memuat data keluarga...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <div style="margin-top: 15px; padding: 12px; background: #fffde7; border-radius: 8px; border: 1px solid #fff59d; display: flex; gap: 12px; align-items: flex-start;">
                    <i class="fas fa-circle-info" style="color: #fbc02d; margin-top: 2px;"></i>
                    <p style="font-size: 0.75rem; color: #827717; margin: 0; line-height: 1.4;">
                        <strong>Informasi:</strong> Data keluarga digunakan untuk keperluan administrasi kepegawaian, asuransi (BPJS), dan tunjangan keluarga (jika berlaku). Pastikan NIK yang dimasukkan valid.
                    </p>
                </div>
            </div>
        </div>

        <div class="modal-footer">
            <button class="btn-cancel" onclick="closeDetailModal()">Batal / Tutup</button>
            <button class="btn-save" id="btn-main-save" onclick="savePegawaiChanges()">Simpan Perubahan Data</button>
        </div>
    </div>
</div>

<!-- MODAL SUB-ACTION: TAMBAH / BERHENTIKAN JABATAN -->
<div id="jobActionModal" class="modal-overlay" style="z-index: 1100;">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header" id="jobActionHeader">
            <h4 id="jobActionTitle">Tambah Jabatan Baru</h4>
            <button class="btn-close-modal" onclick="closeJobActionModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="form-job-action">
                <input type="hidden" name="id_pegawai" id="job-pegawai-id">
                <input type="hidden" name="id_riwayat" id="job-id">
                <input type="hidden" name="action_type" id="job-action-type">
                
                <div id="fields-tambah-jabatan">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Jabatan (Master)</label>
                            <select class="form-control" name="id_jabatan" id="job-id-jabatan" required>
                                <option value="">-- Pilih Jabatan --</option>
                                <?php foreach ($jabatan_list as $jab): ?>
                                    <option value="<?= $jab['id_jabatan']; ?>"><?= $jab['nama_jabatan']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Unit Penempatan</label>
                            <select class="form-control" name="id_unit" id="job-id-unit" required>
                                <option value="">-- Pilih Unit --</option>
                                <?php foreach ($unit_list as $unit): ?>
                                    <option value="<?= $unit['id_unit']; ?>"><?= $unit['nama_unit']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Homebase / Utama?</label>
                            <select class="form-control" name="is_utama" id="job-is-utama">
                                <option value="1">Ya (Utama)</option>
                                <option value="0">Tidak (Sampingan)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Tanggal Mulai</label>
                            <input type="date" class="form-control" name="tgl_mulai" id="job-start-date" required>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label>Link / Scan SK (PDF/Img)</label>
                            <input type="text" class="form-control" name="link_sk" id="job-link-sk" placeholder="https://drive.google.com/...">
                        </div>
                        <div class="form-group">
                            <label>Link Job Deskripsi</label>
                            <input type="text" class="form-control" name="link_jobdesk" id="job-link-jobdesk" placeholder="Link uraian tugas">
                        </div>
                    </div>
                </div>

                <div id="fields-berhenti-jabatan" style="display: none;">
                    <div style="background: #fff3e0; padding: 10px; border-radius: 8px; margin-bottom: 15px; border-left: 4px solid #fb8c00;">
                        <p style="font-size: 0.75rem; color: #e65100; margin: 0;">Anda akan memberhentikan jabatan: <strong id="stop-job-name">...</strong></p>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Tanggal Selesai / Berhenti</label>
                            <input type="date" class="form-control" name="tgl_selesai" id="job-end-date" required>
                        </div>
                        <div class="form-group">
                            <label>Alasan Berhenti</label>
                            <input type="text" class="form-control" name="alasan_berhenti" id="job-reason" placeholder="Resign / Masa tugas habis" required>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn-cancel" onclick="closeJobActionModal()">Batal</button>
            <button class="btn-save" id="btnSaveJobAction" onclick="saveJobChanges()">Simpan Jabatan</button>
        </div>
    </div>
</div>

<!-- MODAL VIEW: DETAIL RIWAYAT JABATAN -->
<div id="jobViewModal" class="modal-overlay" style="z-index: 1200;">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header" style="background: linear-gradient(135deg, #42a5f5 0%, #1d7068 100%);">
            <h4><i class="fas fa-eye" style="margin-right: 8px;"></i>Detail Riwayat Jabatan</h4>
            <button class="btn-close-modal" onclick="closeJobViewModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="form-job-view">
                <div class="form-group">
                    <label>Unit Kerja</label>
                    <input type="text" class="form-control" id="view-job-unit" readonly style="background: #f8f9fa;">
                </div>
                <div class="form-group">
                    <label>Jabatan</label>
                    <input type="text" class="form-control" id="view-job-name" readonly style="background: #f8f9fa;">
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Tanggal Mulai</label>
                        <input type="text" class="form-control" id="view-job-start" readonly style="background: #f8f9fa;">
                    </div>
                    <div class="form-group">
                        <label>Tanggal Selesai</label>
                        <input type="text" class="form-control" id="view-job-end" readonly style="background: #f8f9fa;">
                    </div>
                </div>
                <div class="form-group">
                    <label>Alasan Berhenti</label>
                    <input type="text" class="form-control" id="view-job-reason" readonly style="background: #f8f9fa;">
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Nomor SK</label>
                        <input type="text" class="form-control" id="view-job-sk" readonly style="background: #f8f9fa;">
                    </div>
                    <div class="form-group">
                        <label>Lampiran SK</label>
                        <div style="display: flex; gap: 5px; height: 38px;">
                            <input type="text" class="form-control" id="view-job-link" readonly style="background: #e4f1ef; font-weight: 600; color: #1d7068; height: 38px;">
                            <button type="button" class="btn-save" style="padding: 0 15px; background: #1d7068; height: 38px; white-space: nowrap;" title="Buka SK" onclick="const url = document.getElementById('view-job-link').value; if(url) window.open(url, '_blank'); else showAlert('Link SK tidak tersedia!', 'warning');">
                                <i class="fas fa-file-contract"></i> View SK
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn-cancel" onclick="closeJobViewModal()">Tutup</button>
        </div>
    </div>
</div>

<!-- MODAL SUB-ACTION: TAMBAH / EDIT PENDIDIKAN -->
<div id="eduActionModal" class="modal-overlay" style="z-index: 1100;">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h4 id="eduActionTitle">Tambah Riwayat Pendidikan</h4>
            <button class="btn-close-modal" onclick="closeEduActionModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="form-edu-action">
                <input type="hidden" name="id_pegawai" id="edu-pegawai-id">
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
            <button class="btn-cancel" onclick="closeEduActionModal()">Batal</button>
            <button class="btn-save" onclick="saveEduChanges()">Simpan Data</button>
        </div>
    </div>
</div>

<!-- MODAL SUB-ACTION: TAMBAH / EDIT KELUARGA -->
<div id="familyActionModal" class="modal-overlay" style="z-index: 1200; display: none;">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h4 id="familyActionTitle">Tambah Anggota Keluarga</h4>
            <button class="btn-close-modal" onclick="closeFamilyActionModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="form-family-action">
                <input type="hidden" name="id_pegawai" id="fam-pegawai-id">
                <input type="hidden" name="id_keluarga" id="fam-id">
                <div class="form-group">
                    <label>Nama Anggota Keluarga</label>
                    <input type="text" class="form-control" name="nama" id="fam-nama" placeholder="Nama Lengkap">
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Hubungan</label>
                        <select class="form-control" name="hubungan" id="fam-hubungan">
                            <option value="Pasangan">Pasangan</option>
                            <option value="Saudara">Saudara</option>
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

<!-- SECTION 3: IZIN & CUTI -->
<div id="section-izin" class="view-section" style="display: none;">
    <h2 class="page-title">Validasi Pengajuan Izin & Cuti</h2>

    <div class="card">
        <div class="izin-filter-bar" style="margin-bottom: 18px; padding-bottom: 14px; border-bottom: 1px solid #eef3f2;">
            <div class="izin-filter-inputs" style="width: 100%; display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <div class="izin-filter-date-group">
                    <label>Periode:</label>
                    <input type="date" id="filter-izin-start" onchange="loadIzinList()">
                    <span>s/d</span>
                    <input type="date" id="filter-izin-end" onchange="loadIzinList()">
                </div>
                <select id="filter-izin-jenis" onchange="loadIzinList()">
                    <option value="">Semua Jenis</option>
                    <option value="Izin">Izin</option>
                    <option value="Cuti">Cuti</option>
                </select>
                <select id="filter-izin-status" onchange="loadIzinList()">
                    <option value="">Semua Status</option>
                    <option value="Pending">Pending</option>
                    <option value="Approved">Disetujui</option>
                    <option value="Rejected">Ditolak</option>
                </select>
                <input type="text" id="filter-izin-search" placeholder="Cari nama pegawai..." onkeyup="loadIzinList()" style="flex: 1; min-width: 200px;">
            </div>
        </div>
        <div class="table-container">
            <table class="custom-table table-to-cards" id="table-izin-admin">
                <thead>
                    <tr>
                        <th>Pegawai</th>
                        <th class="text-center">Jenis Pengajuan</th>
                        <th>Durasi</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tbody-izin-admin">
                    <!-- Data ditarik via AJAX dynamic-sdm.js -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- SECTION 3B: VALIDASI PENGAJUAN CUTI -->
<div id="section-cuti" class="view-section" style="display: none;">
    <h2 class="page-title">Validasi Pengajuan Cuti</h2>

    <div class="card">
        <div class="izin-filter-bar" style="margin-bottom: 18px; padding-bottom: 14px; border-bottom: 1px solid #eef3f2;">
            <div class="izin-filter-inputs" style="width: 100%; display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <div class="izin-filter-date-group">
                    <label>Periode:</label>
                    <input type="date" id="filter-cuti-start" onchange="loadAdminCutiList()">
                    <span>s/d</span>
                    <input type="date" id="filter-cuti-end" onchange="loadAdminCutiList()">
                </div>
                <select id="filter-cuti-status" onchange="loadAdminCutiList()">
                    <option value="">Semua Status</option>
                    <option value="Pending">Pending</option>
                    <option value="Approved">Disetujui</option>
                    <option value="Rejected">Ditolak</option>
                </select>
                <input type="text" id="filter-cuti-search" placeholder="Cari nama pegawai..." onkeyup="loadAdminCutiList()" style="flex: 1; min-width: 200px;">
            </div>
        </div>
        <div class="table-container">
            <table class="custom-table table-to-cards" id="table-cuti-admin">
                <thead>
                    <tr>
                        <th>Pegawai</th>
                        <th>Durasi Cuti</th>
                        <th class="text-center">Sisa Saldo</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tbody-cuti-admin">
                    <!-- Data ditarik via AJAX -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL VIEW DETAIL & VALIDASI IZIN -->
<div id="izinViewModal" class="modal-overlay" style="z-index: 1200; display: none;">
    <div class="modal-content" style="max-width: 520px; border-radius: 12px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
        <div class="modal-header" style="background: linear-gradient(135deg, #14544f 0%, #0d3b38 100%); color: #fff; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center;">
            <h4 style="margin: 0; font-size: 1.05rem; font-weight: 600; color: #fff; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-file-signature"></i> Detail Validasi Pengajuan Izin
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
                    <small style="color: #888; font-size: 0.7rem; display: block; margin-bottom: 3px;">Jenis Izin</small>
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
        <div class="modal-footer" style="padding: 12px 20px; background: #fafafa; border-top: 1px solid #eee; display: flex; justify-content: space-between; align-items: center; gap: 10px;">
            <button type="button" class="btn-cancel" onclick="closeIzinDetailModal()" style="padding: 7px 16px; font-size: 0.8rem; border-radius: 6px;">Tutup</button>
            <div id="view-izin-action-buttons" style="display: flex; gap: 8px;">
                <!-- Tombol Setujui / Tolak dirender di sini via JS -->
            </div>
        </div>
    </div>
</div>

<!-- MODAL EDIT PENGAJUAN IZIN & CUTI (ADMIN) -->
<div id="adminEditIzinModal" class="modal-overlay" style="z-index: 1250; display: none;">
    <div class="modal-content" style="max-width: 520px; border-radius: 12px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
        <div class="modal-header" style="background: linear-gradient(135deg, #14544f, #0d3b38); color: white; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center;">
            <h4 id="adminEditIzinTitle" style="margin: 0; font-size: 1.05rem; font-weight: 600; color: #fff; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-edit"></i> Edit Pengajuan Izin / Cuti Pegawai
            </h4>
            <button class="btn-close-modal" onclick="closeAdminEditIzinModal()" style="color: white; font-size: 1.4rem; background: none; border: none; cursor: pointer;">&times;</button>
        </div>
        <form id="form-admin-edit-izin" onsubmit="event.preventDefault(); submitAdminEditIzin()">
            <div class="modal-body" style="padding: 20px;">
                <input type="hidden" name="id_izin" id="admin-edit-id-izin">

                <!-- Info Pegawai -->
                <div style="background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px; padding: 10px 14px; margin-bottom: 15px; display: flex; align-items: center; gap: 12px;">
                    <div id="admin-edit-avatar" class="avatar-circle" style="width: 40px; height: 40px; font-size: 0.9rem; background: #e4f1ef; color: #14544f; font-weight: bold; display: flex; align-items: center; justify-content: center; border-radius: 50%;">??</div>
                    <div style="flex: 1;">
                        <div id="admin-edit-nama" style="font-weight: 700; font-size: 0.9rem; color: #333;">-</div>
                        <div id="admin-edit-nip" style="font-size: 0.75rem; color: #777;">NIP: -</div>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 14px;">
                    <label style="font-size: 0.78rem; font-weight: 600; color: #444; display: block; margin-bottom: 5px;">Jenis Izin / Pengajuan</label>
                    <select class="form-control" name="jenis_izin" id="admin-edit-jenis-izin" required>
                        <option value="Sakit">Sakit</option>
                        <option value="Kepentingan Lainnya">Kepentingan Lainnya</option>
                        <option value="Cuti">Cuti</option>
                        <option value="Dinas Luar">Dinas Luar</option>
                    </select>
                </div>

                <div class="form-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                    <div class="form-group">
                        <label style="font-size: 0.78rem; font-weight: 600; color: #444; display: block; margin-bottom: 5px;">Dari Tanggal</label>
                        <input type="date" class="form-control" name="tgl_mulai" id="admin-edit-tgl-mulai" required>
                    </div>
                    <div class="form-group">
                        <label style="font-size: 0.78rem; font-weight: 600; color: #444; display: block; margin-bottom: 5px;">Sampai Tanggal</label>
                        <input type="date" class="form-control" name="tgl_selesai" id="admin-edit-tgl-selesai" required>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 14px;">
                    <label style="font-size: 0.78rem; font-weight: 600; color: #444; display: block; margin-bottom: 5px;">Status Keputusan</label>
                    <select class="form-control" name="status" id="admin-edit-status" required>
                        <option value="Pending">Pending (Menunggu Keputusan)</option>
                        <option value="Approved">Approved (Disetujui)</option>
                        <option value="Rejected">Rejected (Ditolak)</option>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 14px;">
                    <label style="font-size: 0.78rem; font-weight: 600; color: #444; display: block; margin-bottom: 5px;">Alasan / Keterangan</label>
                    <textarea class="form-control" name="keterangan" id="admin-edit-keterangan" rows="3" placeholder="Alasan izin atau catatan..." required></textarea>
                </div>

                <div class="form-group" style="margin-bottom: 5px;">
                    <label style="font-size: 0.78rem; font-weight: 600; color: #444; display: block; margin-bottom: 5px;">Ganti Berkas Lampiran (Opsional)</label>
                    <input type="file" class="form-control" name="file_lampiran">
                    <div id="admin-edit-current-file" style="margin-top: 6px; font-size: 0.75rem; color: #666;"></div>
                </div>
            </div>
            <div class="modal-footer" style="padding: 12px 20px; background: #fafafa; border-top: 1px solid #eee; display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn-cancel" onclick="closeAdminEditIzinModal()" style="padding: 7px 16px; font-size: 0.8rem; border-radius: 6px;">Batal</button>
                <button type="submit" class="btn-save" id="btn-admin-save-edit-izin" style="padding: 7px 18px; font-size: 0.8rem; border-radius: 6px; background: #14544f; color: #fff; border: none; cursor: pointer; display: flex; align-items: center; gap: 6px;">
                    <i class="fas fa-save"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>


<!-- SECTION 4: KONTROL PRESENSI -->
<div id="section-presensi" class="view-section" style="display: none;">
    <h2 class="page-title">Kontrol Presensi Harian</h2>

    <div class="card">
        <div class="flex-between-responsive" style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 18px; padding-bottom: 16px; border-bottom: 1px solid #eef3f2;">
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <input type="text" id="searchPresenceInput" class="search-input-responsive" placeholder="Cari nama pegawai..." style="height: 38px; padding: 0 14px; border: 1.5px solid #dbe6e4; border-radius: 10px; width: 230px; font-size: 0.82rem; background: #fbfdfd;" onkeyup="filterPresenceTable()">
                <input type="date" id="presenceDateFilter" value="<?= $filter_date; ?>" class="form-control" style="height: 38px; width: 150px; font-size: 0.82rem; margin: 0; border-radius: 10px;" onchange="changePresenceDate(this.value)">
                <select id="filter-presence-status" onchange="filterPresenceTable()" style="height: 38px; padding: 0 28px 0 12px; border: 1.5px solid #dbe6e4; border-radius: 10px; font-size: 0.82rem; background: #fbfdfd; color: #143836; outline: none; cursor: pointer;">
                    <option value="">Semua Status</option>
                    <option value="Hadir">Hadir</option>
                    <option value="Dinas Luar">Dinas Luar</option>
                    <option value="Izin">Izin</option>
                    <option value="Cuti">Cuti</option>
                    <option value="Alpha">Alpha</option>
                    <option value="Belum Absen">Belum Absen</option>
                </select>
            </div>
            <div class="action-group" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                <span style="height: 38px; display: inline-flex; align-items: center; gap: 6px; font-size: 0.78rem; color: #5b7371; background: #f3f7f6; padding: 0 12px; border: 1px solid #dbe6e4; border-radius: 10px; white-space: nowrap;">
                    <i class="fas fa-users"></i> Total: <?= count($presensi_all); ?>
                </span>
                <?php if ($user_role !== 'viewer'): ?>
                <button onclick="syncFingerspot()" class="btn-save" style="height: 38px; padding: 0 16px; border: none; border-radius: 10px; font-size: 0.82rem; display: inline-flex; align-items: center; gap: 7px; white-space: nowrap;">
                    <i class="fas fa-sync-alt" id="sync-icon"></i> <span>Tarik Data API</span>
                </button>
                <?php endif; ?>
                <button onclick="exportExcelHarian()" class="btn-cancel" style="height: 38px; padding: 0 16px; background: #e4f1ef; color: #14544f; border: 1px solid #d2e3e0; border-radius: 10px; font-size: 0.82rem; display: inline-flex; align-items: center; gap: 7px; white-space: nowrap;">
                    <i class="fas fa-file-excel"></i> <span>Export Excel</span>
                </button>
            </div>
        </div>
        
        <!-- Unified Presence Table -->
        <div id="tab-presensi-all" class="tab-content">
            <div class="table-container">
                <table class="custom-table table-to-cards">
                    <thead>
                        <tr>
                            <th>Pegawai</th>
                            <th>Jam Masuk</th>
                            <th>Jam Pulang</th>
                            <th class="hide-mobile">Mesin / Lokasi</th>
                            <th class="text-center hide-mobile">Status</th>
                            <th class="text-center"><?= $user_role === 'viewer' ? 'Bukti Foto' : 'Aksi (Koreksi)'; ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($presensi_all)): ?>
                            <tr><td colspan="6" class="text-center">Belum ada data pegawai untuk tanggal ini.</td></tr>
                        <?php else: ?>
                            <?php foreach ($presensi_all as $ps): ?>
                                <?php 
                                    $is_absen = isset($ps['is_absen']) ? $ps['is_absen'] : true; 
                                    $rowStyle = !$is_absen ? 'opacity: 0.7; background: #fafafa;' : '';
                                ?>
                                <tr style="<?= $rowStyle ?>">
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <div class="avatar-circle" style="width: 30px; height: 30px; font-size: 0.7rem; background: <?= $is_absen ? '#e4f1ef' : '#f5f5f5' ?>; color: <?= $is_absen ? '#14544f' : '#999' ?>;">
                                                <?= strtoupper(substr($ps['nama_lengkap'], 0, 2)); ?>
                                            </div>
                                            <div style="line-height: 1.2;">
                                                <div style="font-weight: 600; font-size: 0.8rem;"><?= htmlspecialchars($ps['nama_lengkap']); ?></div>
                                                <div style="font-size: 0.65rem; color: #888;"><?= htmlspecialchars(($ps['kategori_jam_kantor'] ?? $ps['nama_jam_kerja'] ?? 'Jam Reguler') . ' - ' . ($ps['unit_utama'] ?: 'Tendik')); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <?php
                                        $sch_in = !empty($ps['sch_masuk']) ? substr($ps['sch_masuk'], 0, 5) : (isset($working_hours['jam_masuk']) ? substr($working_hours['jam_masuk'], 0, 5) : '08:00');
                                        $sch_out = !empty($ps['sch_pulang']) ? substr($ps['sch_pulang'], 0, 5) : (isset($working_hours['jam_pulang']) ? substr($working_hours['jam_pulang'], 0, 5) : '16:00');
                                    ?>
                                    <td data-label="Jam Masuk" style="<?= !$is_absen ? 'color: #ccc;' : '' ?>">
                                        <?= (!empty($ps['jam_masuk']) && $ps['jam_masuk'] !== '-' && $ps['jam_masuk'] !== '-- : --') ? $ps['jam_masuk'] : '-'; ?><br><small style="color: #888;">Sch: <?= $sch_in; ?></small>
                                    </td>
                                    <td data-label="Jam Pulang" style="<?= !$is_absen ? 'color: #ccc;' : '' ?>">
                                        <?= (!empty($ps['jam_pulang']) && $ps['jam_pulang'] !== '-' && $ps['jam_pulang'] !== '-- : --' && $ps['jam_pulang'] !== '-- : -- : --') ? $ps['jam_pulang'] : '-'; ?><br><small style="color: #888;">Sch: <?= $sch_out; ?></small>
                                    </td>
                                    <td class="hide-mobile">
                                        <?php if ($is_absen): ?>
                                            <div style="font-size: 0.75rem;">
                                                <div><i class="fas fa-sign-in-alt" style="color: #4caf50; width: 14px;"></i> <?= (!empty($ps['jam_masuk']) && $ps['jam_masuk'] !== '-' && $ps['jam_masuk'] !== '-- : --') ? format_lokasi_mesin($ps, 'masuk') : '-'; ?></div>
                                                <div style="margin-top: 3px; color: #888;"><i class="fas fa-sign-out-alt" style="color: #f44336; width: 14px;"></i> <?= (!empty($ps['jam_pulang']) && $ps['jam_pulang'] !== '-' && $ps['jam_pulang'] !== '-- : --' && $ps['jam_pulang'] !== '-- : -- : --') ? format_lokasi_mesin($ps, 'pulang') : '-'; ?></div>
                                            </div>
                                        <?php else: ?>
                                            <span style="color: #bbb; font-size: 0.75rem;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center hide-mobile" data-label="Status">
                                        <?php 
                                            $status = $ps['status_kehadiran'];
                                            if (strpos(strtolower($status), 'terlambat') !== false) $status = 'Hadir';
                                            
                                            $badgeClass = 'bg-green';
                                            if (strpos(strtolower($status), 'alpha') !== false) $badgeClass = 'bg-red';
                                            if (strpos(strtolower($status), 'dinas') !== false) $badgeClass = 'bg-blue';
                                            if (strpos(strtolower($status), 'izin') !== false) $badgeClass = 'bg-yellow';
                                            if (strpos(strtolower($status), 'cuti') !== false) $badgeClass = 'bg-yellow';
                                            if (!$is_absen) $badgeClass = 'bg-gray';
                                            
                                            $bgGrayStyle = 'background: #f5f5f5; color: #999;';
                                        ?>
                                        <span class="badge <?= $badgeClass; ?>" style="<?= $badgeClass == 'bg-gray' ? $bgGrayStyle : '' ?>"><?= $status; ?></span>
                                        <?php if (!empty($ps['catatan_admin'])): ?>
                                            <div style="font-size: 0.65rem; color: #555; margin-top: 3px; max-width: 150px; margin-left: auto; margin-right: auto; line-height: 1.2;" title="<?= htmlspecialchars($ps['catatan_admin']); ?>">
                                                <i class="fas fa-sticky-note" style="color: #14544f;"></i> <?= htmlspecialchars(mb_strimwidth($ps['catatan_admin'], 0, 32, '...')); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center" data-label="Aksi Koreksi">
                                        <div style="display: flex; gap: 5px; justify-content: center;">
                                            <?php 
                                                $hasAdminPhoto = !empty($ps['foto_masuk']) || !empty($ps['foto_masuk_belakang']) || !empty($ps['foto_pulang']) || !empty($ps['foto_pulang_belakang']);
                                            ?>
                                            <?php if ($hasAdminPhoto): ?>
                                                <button type="button" class="action-btn" style="background: #e4f1ef; color: #0d3b38;" title="Lihat Foto Presensi GPS" 
                                                    onclick="viewPresensiPhotos('<?= addslashes($ps['foto_masuk'] ?? ''); ?>', '<?= addslashes($ps['foto_masuk_belakang'] ?? ''); ?>', '<?= addslashes($ps['foto_pulang'] ?? ''); ?>', '<?= addslashes($ps['foto_pulang_belakang'] ?? ''); ?>', '<?= date('d M Y', strtotime($ps['tgl_presensi'] ?? $filter_date)); ?>', 'Pegawai: <?= htmlspecialchars(addslashes($ps['nama_lengkap']), ENT_QUOTES); ?>')">
                                                    <i class="fas fa-camera"></i>
                                                </button>
                                            <?php endif; ?>
                                            <?php if ($user_role !== 'viewer'): ?>
                                                <?php if ($is_absen): ?>
                                                    <button class="action-btn btn-edit" title="Koreksi Manual" onclick="openPresenceModal(<?= htmlspecialchars(json_encode($ps), ENT_QUOTES); ?>)"><i class="fas fa-pencil-square"></i></button>
                                                    <button class="action-btn btn-delete" style="background: #ffebee; color: #ef5350;" title="Hapus Kehadiran" onclick="deletePresence(<?= $ps['id_presensi']; ?>, '<?= htmlspecialchars($ps['nama_lengkap'], ENT_QUOTES); ?>')">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button class="action-btn btn-save" style="background: #e4f1ef; color: #14544f;" title="Input Manual" onclick="openPresenceModal(<?= htmlspecialchars(json_encode($ps), ENT_QUOTES); ?>)"><i class="fas fa-plus"></i></button>
                                                    <button class="action-btn" style="background: #e4f1ef; color: #14544f;" title="Kirim WA Pengingat" onclick="sendWANudge('<?= htmlspecialchars($ps['nama_lengkap']); ?>', '<?= $ps['unit_utama'] ?: 'Tendik'; ?>', '<?= $ps['wa']; ?>')"><i class="fab fa-whatsapp"></i></button>
                                                <?php endif; ?>
                                            <?php elseif (!$hasAdminPhoto): ?>
                                                <span style="color: #bbb; font-size: 0.75rem;">-</span>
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
</div>

<!-- SECTION 5: MASTER DATA (KAMUS) -->
<div id="section-kamus" class="view-section" style="display: none;">
    <h2 class="page-title">Master Data & Kamus Sistem</h2>
    
    <div class="card">
        <div class="tabs-nav">
            <button class="tab-btn active" onclick="switchKamusTab('kamus-jabatan', this)">
                <i class="fas fa-id-badge"></i> Data Jabatan
            </button>
            <button class="tab-btn" onclick="switchKamusTab('kamus-unit', this)">
                <i class="fas fa-sitemap"></i> Unit Kerja
            </button>
        </div>

        <!-- Tab: Kamus Jabatan -->
        <div id="kamus-jabatan" class="kamus-tab-content" style="display: block;">
            <div class="kamus-filter-bar" style="margin-bottom: 20px;">
                <div class="kamus-filter-inputs">
                    <input type="text" id="filter-jabatan-search" onkeyup="filterJabatanTable()" placeholder="Cari Nama Jabatan...">
                    <select id="filter-jabatan-level" onchange="filterJabatanTable()">
                        <option value="">Semua Level</option>
                        <option value="Level 1">Level 1</option>
                        <option value="Level 2">Level 2</option>
                        <option value="Level 3">Level 3</option>
                        <option value="Level 4">Level 4</option>
                    </select>
                </div>
                <button class="btn-save btn-add-responsive" onclick="openJabatanModal()">
                    <i class="fas fa-plus"></i> Tambah Jabatan
                </button>
            </div>
            <div class="table-container">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th style="width: 50px;" class="text-center">No</th>
                            <th>Nama Jabatan</th>
                            <th class="text-center" style="width: 100px;">Level</th>
                            <th class="text-center" style="width: 100px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="kamus-jabatan-body">
                        <?php if (empty($jabatan_list)): ?>
                            <tr><td colspan="3" class="text-center">Belum ada data jabatan.</td></tr>
                        <?php else: ?>
                            <?php $i = 1; foreach ($jabatan_list as $j): ?>
                            <tr>
                                <td class="text-center" style="color: #000000ff; font-size: 0.8rem;"><?= $i++; ?></td>
                                <td><strong><?= htmlspecialchars($j['nama_jabatan']); ?></strong></td>
                                <td class="text-center"><span class="badge bg-blue" style="font-size: 0.65rem;">Level <?= $j['level_hirarki'] ?></span></td>
                                <td class="text-center">
                                    <div style="display: flex; gap: 5px; justify-content: center;">
                                        <button class="action-btn btn-edit" onclick="openJabatanModal(<?= htmlspecialchars(json_encode($j), ENT_QUOTES); ?>)" title="Edit"><i class="fas fa-edit"></i></button>
                                        <button class="action-btn btn-delete" onclick="confirmDeleteJabatan(<?= $j['id_jabatan'] ?>, '<?= htmlspecialchars($j['nama_jabatan']) ?>')" title="Hapus"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="kamus-unit" class="kamus-tab-content" style="display: none;">
            <div class="kamus-filter-bar" style="margin-bottom: 20px;">
                <div class="kamus-filter-inputs">
                    <input type="text" id="filter-unit-search" onkeyup="filterUnitTable()" placeholder="Cari Kode atau Nama Unit...">
                    <select id="filter-unit-parent" onchange="filterUnitTable()">
                        <option value="">Semua Parent</option>
                        <option value="Pusat">Pusat (Top Level)</option>
                        <?php 
                            // Dapatkan semua ID unit yang menjadi parent
                            $parentIds = array_unique(array_filter(array_column($unit_list, 'parent_id')));
                            foreach($unit_list as $pl): 
                                // Jika unit ini adalah parent (muncul di daftar parentIds) atau dia adalah unit utama (Institusi/Rumpun)
                                if (in_array($pl['id_unit'], $parentIds) || in_array($pl['level_unit'], ['Institusi', 'Rumpun'])):
                        ?>
                            <option value="<?= htmlspecialchars($pl['nama_unit']) ?>"><?= htmlspecialchars($pl['nama_unit']) ?></option>
                        <?php 
                                endif;
                            endforeach; 
                        ?>
                    </select>
                    <button class="btn-cancel btn-tree-responsive" style="background: white; border: 1px solid #ddd; height: auto;" title="Lihat Visual Tree" onclick="showAlert('Visual Tree sedang disiapkan!', 'info')">
                        <i class="fas fa-sitemap"></i> Visual Tree
                    </button>
                </div>
                <button class="btn-save btn-add-responsive" onclick="openUnitModal()">
                    <i class="fas fa-plus"></i> Tambah Unit Kerja
                </button>
            </div>
            <div class="table-container">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>Kode Unit</th>
                            <th>Nama Unit Kerja</th>
                            <th>Parent (Induk)</th>
                            <th>Kategori Unit</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="kamus-unit-body">
                        <?php if (empty($unit_list)): ?>
                            <tr><td colspan="6" class="text-center">Belum ada data unit kerja.</td></tr>
                        <?php else: ?>
                            <?php foreach ($unit_list as $u): ?>
                            <tr>
                                <td><?= htmlspecialchars($u['kode_unit']); ?></td>
                                <td>
                                    <?php 
                                        $depth = isset($u['path']) ? substr_count($u['path'], '.') : 0;
                                        $padding = $depth * 20;
                                    ?>
                                    <div style="padding-left: <?= $padding ?>px; display: flex; align-items: center;">
                                        <?php if ($u['parent_id']): ?>
                                            <i class="fas fa-turn-up fa-rotate-90" style="font-size: 0.6rem; color: #ccc; margin-right: 8px;"></i>
                                        <?php endif; ?>
                                        <strong><?= htmlspecialchars($u['nama_unit']); ?></strong>
                                    </div>
                                </td>
                                <td>
                                    <?php 
                                        $parent = array_filter($unit_list, function($p) use ($u) { return $p['id_unit'] == $u['parent_id']; });
                                        $parentName = count($parent) ? array_values($parent)[0]['nama_unit'] : 'Pusat';
                                        echo '<span class="badge bg-blue" style="font-size: 0.65rem;">' . htmlspecialchars($parentName) . '</span>';
                                    ?>
                                </td>
                                <td><span style="font-size: 0.75rem; color: #666;"><?= htmlspecialchars($u['level_unit']); ?></span></td>
                                <td><span class="badge bg-green">Aktif</span></td>
                                <td>
                                    <div style="display: flex; gap: 5px;">
                                        <button class="action-btn btn-edit" onclick="openUnitModal(<?= htmlspecialchars(json_encode($u), ENT_QUOTES); ?>)"><i class="fas fa-edit"></i></button>
                                        <button class="action-btn btn-delete" onclick="deleteUnit(<?= $u['id_unit'] ?>, '<?= addslashes($u['nama_unit']) ?>')"><i class="fas fa-trash"></i></button>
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
</div>

<!-- SECTION 6: SETTING PRESENSI -->
<div id="section-setting-presensi" class="view-section" style="display: none;">
    <h2 class="page-title">Pengaturan Parameter Presensi</h2>
    
    <div style="display: flex; gap: 20px; flex-wrap: wrap;">
        <!-- Card Kategori Jam Kerja -->
        <div class="card" style="flex: 1.2; min-width: 450px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <div class="section-divider" style="margin: 0;">
                    <i class="fas fa-clock"></i> Kategori Jam Kerja
                </div>
                <button class="btn-save" style="padding: 6px 12px; font-size: 0.75rem;" onclick="openJamKerjaModal()">
                    <i class="fas fa-plus"></i> Tambah Kategori
                </button>
            </div>
            <p style="font-size: 0.75rem; color: #888; margin-bottom: 15px;">Kelola kategori jam kerja (Shift) yang tersedia untuk pegawai.</p>
            
            <div class="table-container">
                <table class="custom-table" style="font-size: 0.75rem;">
                    <thead>
                        <tr>
                            <th>Nama Kategori</th>
                            <th class="text-center">Shift</th>
                            <th class="text-center">Istirahat</th>
                            <th class="text-center" style="width: 80px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($jam_kerja_list)): ?>
                            <tr><td colspan="5" class="text-center">Belum ada kategori jam kerja.</td></tr>
                        <?php else: ?>
                            <?php foreach($jam_kerja_list as $jk): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($jk['nama_kategori']) ?></strong>
                                    <?php if($jk['is_default']): ?>
                                        <span class="badge bg-green" style="font-size: 0.6rem; padding: 2px 5px; margin-left: 5px;">Default</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span style="font-weight: 600; color: #0d3b38;"><?= substr($jk['jam_masuk'], 0, 5) ?></span> - 
                                    <span style="font-weight: 600; color: #d32f2f;"><?= substr($jk['jam_pulang'], 0, 5) ?></span>
                                </td>
                                <td class="text-center">
                                    <?= substr($jk['istirahat_mulai'], 0, 5) ?> - <?= substr($jk['istirahat_selesai'], 0, 5) ?>
                                </td>
                                <td class="text-center">
                                    <div style="display: flex; gap: 5px; justify-content: center;">
                                        <button class="action-btn btn-edit" title="Edit" onclick='openJamKerjaModal(<?= json_encode($jk) ?>)'><i class="fas fa-edit"></i></button>
                                        <button class="action-btn btn-delete" title="Hapus" onclick="confirmDeleteJamKerja(<?= $jk['id'] ?>, '<?= htmlspecialchars($jk['nama_kategori']) ?>')"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Card Mesin Finger (Multiple Machines) -->
        <div class="card" style="flex: 1.5; min-width: 450px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <div class="section-divider" style="margin: 0;">
                    <i class="fas fa-microchip"></i> Daftar Mesin Fingerspot
                </div>
                <div style="display: flex; gap: 8px;">
                    <button type="button" class="btn-save" style="font-size: 0.7rem; padding: 5px 12px; background: #14544f;" onclick="exportFingerspotUsers()">
                        <i class="fas fa-file-excel"></i> Export User Mesin
                    </button>
                    <button type="button" class="btn-save" style="font-size: 0.7rem; padding: 5px 12px; background: #e67e22;" onclick="syncFingerspotUsers()">
                        <i class="fas fa-sync-alt"></i> Tarik Data User
                    </button>
                    <button type="button" class="btn-save" style="font-size: 0.7rem; padding: 5px 12px; background: #5c6bc0;" onclick="openMesinModal()">
                        <i class="fas fa-plus"></i> Tambah Mesin
                    </button>
                </div>
            </div>
            <p style="font-size: 0.75rem; color: #888; margin-bottom: 15px;">Kelola daftar mesin absensi Fingerspot Cloud yang terhubung dengan sistem.</p>

            <div class="table-container">
                <table class="custom-table" style="font-size: 0.75rem;">
                    <thead>
                        <tr>
                            <th>Nama Mesin</th>
                            <th>Cloud ID</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($mesin_list)): ?>
                            <tr><td colspan="3" class="text-center">Belum ada mesin yang terdaftar.</td></tr>
                        <?php else: ?>
                            <?php foreach($mesin_list as $m): ?>
                            <tr>
                                <td><strong><?= $m['nama_mesin'] ?></strong></td>
                                <td style="color: #666; font-family: monospace;"><?= $m['cloud_id'] ?></td>
                                <td>
                                    <div style="display: flex; gap: 5px; justify-content: flex-start;">
                                        <button class="action-btn btn-edit" title="Edit Mesin" onclick="openMesinModal({id: '<?= $m['id'] ?>', nama: '<?= $m['nama_mesin'] ?>', cloud: '<?= $m['cloud_id'] ?>'})"><i class="fas fa-edit"></i></button>
                                        <button class="action-btn btn-delete" title="Hapus Mesin" onclick="confirmDeleteMesin(<?= $m['id'] ?>, '<?= $m['nama_mesin'] ?>')"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Card Titik Lokasi Presensi (Geolokasi) -->
        <div class="card" style="flex: 1 1 100%; min-width: 450px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
                <div class="section-divider" style="margin: 0;">
                    <i class="fas fa-map-location-dot"></i> Titik Lokasi Presensi (Geolokasi)
                </div>
                <div style="display: flex; gap: 8px;">
                    <button type="button" class="btn-save" style="font-size: 0.75rem; padding: 6px 14px; background: #0d3b38; display: flex; align-items: center; gap: 6px;" onclick="openLocationModal()">
                        <i class="fas fa-plus"></i> Tambah Lokasi
                    </button>
                </div>
            </div>
            <p style="font-size: 0.75rem; color: #888; margin-bottom: 12px;">
                Atur koordinat GPS (Latitude & Longitude) serta radius batas presensi pegawai (Geofencing) untuk presensi berbasis lokasi.
            </p>
            <div style="margin-bottom: 15px; padding: 10px 14px; border-radius: 8px; font-size: 0.73rem; background: #e4f1ef; border: 1px solid #d2e3e0; color: #0a2e2c; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-circle-info" style="font-size: 0.95rem; color: #0d3b38;"></i>
                <div>
                    <strong>Penting:</strong> Hanya titik kawasan berstatus <b>Aktif</b> yang akan muncul dan dapat dideteksi oleh perangkat pegawai pada halaman presensi user. Klik tombol status untuk mengaktifkan/menonaktifkan kawasan dengan cepat.
                </div>
            </div>

            <div class="table-container">
                <table class="custom-table" style="font-size: 0.75rem;">
                    <thead>
                        <tr>
                            <th>Nama Titik Lokasi</th>
                            <th class="text-center">Latitude</th>
                            <th class="text-center">Longitude</th>
                            <th class="text-center">Radius Toleransi</th>
                            <th class="text-center">Status</th>
                            <th class="text-center" style="width: 130px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-lokasi-presensi">
                        <?php if (empty($lokasi_list)): ?>
                        <tr>
                            <td colspan="6" class="text-center" style="padding: 20px; color: #888;">Belum ada titik lokasi presensi yang terdaftar.</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($lokasi_list as $loc): ?>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <div style="width: 28px; height: 28px; border-radius: 6px; background: #e4f1ef; color: #0d3b38; display: flex; align-items: center; justify-content: center; font-size: 0.8rem;">
                                        <i class="fas fa-school"></i>
                                    </div>
                                    <div>
                                        <strong><?= htmlspecialchars($loc['nama_lokasi']); ?></strong>
                                        <div style="font-size: 0.65rem; color: #888;"><?= htmlspecialchars($loc['alamat'] ?? 'STIT Madani Yogyakarta'); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center" style="font-family: monospace; color: #333;"><?= $loc['latitude']; ?></td>
                            <td class="text-center" style="font-family: monospace; color: #333;"><?= $loc['longitude']; ?></td>
                            <td class="text-center">
                                <span class="badge" style="background: #e4f1ef; color: #14544f; border: 1px solid #c8e6c9; font-weight: 600;">
                                    <i class="fas fa-circle-dot"></i> <?= (int)$loc['radius_meter']; ?> Meter
                                </span>
                            </td>
                            <td class="text-center">
                                <button type="button" onclick="toggleLokasiStatus(<?= (int)$loc['id_lokasi']; ?>, '<?= addslashes(htmlspecialchars($loc['nama_lokasi'])); ?>', <?= !empty($loc['is_aktif']) ? 1 : 0; ?>)" 
                                    class="badge <?= !empty($loc['is_aktif']) ? 'bg-green' : ''; ?>" 
                                    style="font-size: 0.65rem; padding: 4px 9px; cursor: pointer; border: 1px solid <?= !empty($loc['is_aktif']) ? '#81c784' : '#ddd' ?>; background: <?= !empty($loc['is_aktif']) ? '#e4f1ef' : '#f5f5f5' ?>; color: <?= !empty($loc['is_aktif']) ? '#14544f' : '#777' ?>; display: inline-flex; align-items: center; gap: 4px; border-radius: 5px; transition: all 0.2s;"
                                    title="Klik untuk ubah status (Aktif / Nonaktif)">
                                    <i class="fas <?= !empty($loc['is_aktif']) ? 'fa-circle-check' : 'fa-circle-pause'; ?>"></i> <?= !empty($loc['is_aktif']) ? 'Aktif' : 'Nonaktif'; ?>
                                </button>
                            </td>
                            <td class="text-center">
                                <div style="display: flex; gap: 5px; justify-content: center;">
                                    <a href="https://www.google.com/maps?q=<?= $loc['latitude']; ?>,<?= $loc['longitude']; ?>" target="_blank" class="action-btn" title="Buka di Maps" style="background: #e4f1ef; color: #14544f; border: 1px solid #bbdefb; display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border-radius: 6px; text-decoration: none;">
                                        <i class="fas fa-map-marked-alt"></i>
                                    </a>
                                    <button class="action-btn btn-edit" title="Edit Lokasi" onclick='openLocationModal(<?= json_encode([
                                        "id" => $loc["id_lokasi"],
                                        "name" => $loc["nama_lokasi"],
                                        "alamat" => $loc["alamat"] ?? "",
                                        "lat" => (string)$loc["latitude"],
                                        "long" => (string)$loc["longitude"],
                                        "rad" => (int)$loc["radius_meter"],
                                        "is_aktif" => (int)($loc["is_aktif"] ?? 1)
                                    ], JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="action-btn btn-delete" title="Hapus Lokasi" onclick="deleteLocation(<?= (int)$loc['id_lokasi']; ?>, '<?= addslashes(htmlspecialchars($loc['nama_lokasi'])); ?>')">
                                        <i class="fas fa-trash"></i>
                                    </button>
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

    <!-- Card Pengaturan Ketua Unit / Penandatangan Surat Izin & Cuti -->
    <div class="card" style="margin-top: 25px;">
        <div class="section-divider">
            <i class="fas fa-file-signature"></i> Pengaturan Pejabat / Ketua Unit pada Surat Izin &amp; Cuti
        </div>
        <p style="font-size: 0.75rem; color: #888; margin-bottom: 15px;">
            Nama, jabatan, dan NIP di bawah ini akan ditampilkan otomatis pada bagian tanda tangan saat pegawai atau admin melakukan Generate Surat Izin / Cuti.
        </p>
        <form id="form-surat-setting" onsubmit="event.preventDefault(); saveSuratSettings();">
            <div class="form-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 15px;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label>Jabatan Ketua Unit / Penandatangan</label>
                    <input type="text" class="form-control" name="surat_ketua_unit_jabatan" value="<?= htmlspecialchars($surat_settings['surat_ketua_unit_jabatan'] ?? 'Ketua Unit Kepegawaian'); ?>" placeholder="Contoh: Ketua Unit Kepegawaian" required>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label>Nama Lengkap &amp; Gelar Ketua Unit</label>
                    <input type="text" class="form-control" name="surat_ketua_unit_nama" value="<?= htmlspecialchars($surat_settings['surat_ketua_unit_nama'] ?? ''); ?>" placeholder="Contoh: Dr. H. Ahmad Fulan, M.Pd." required>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label>NIP / NIY Ketua Unit (Opsional)</label>
                    <input type="text" class="form-control" name="surat_ketua_unit_nip" value="<?= htmlspecialchars($surat_settings['surat_ketua_unit_nip'] ?? ''); ?>" placeholder="Contoh: 198501012010011001">
                </div>
            </div>
            <div style="margin-top: 15px; display: flex; justify-content: flex-end;">
                <button type="submit" class="btn-save" style="padding: 8px 18px; font-size: 0.8rem;">
                    <i class="fas fa-save"></i> Simpan Pengaturan Surat
                </button>
            </div>
        </form>
    </div>
</div>

<!-- SECTION 7: MONITORING SDM -->
<div id="section-monitoring" class="view-section" style="display: none;">
    <h2 class="page-title">Monitoring</h2>

    <div class="card" style="padding: 18px 20px;">
        <div style="display: flex; justify-content: flex-end; margin-bottom: 16px;">
            <button type="button" class="btn-save" onclick="openMonitoringModal()" style="border-radius: 10px; padding: 9px 16px;">
                <i class="fas fa-plus"></i> Buat Sesi Monitoring
            </button>
        </div>

        <div class="table-container">
            <table class="custom-table table-to-cards" id="table-monitoring">
                <thead>
                    <tr>
                        <th>Judul Monitoring</th>
                        <th>Tanggal &amp; Waktu</th>
                        <th>Petugas</th>
                        <th class="text-center">Sudah Terscan</th>
                        <th class="text-center">Belum Terscan</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="monitoringTableBody">
                    <tr>
                        <td colspan="6" class="text-center" style="padding: 28px 14px; color: #889998;">Belum ada sesi monitoring.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL 1: BUAT SESI MONITORING -->
<div id="modalBuatMonitoring" class="modal-overlay" style="display: none; z-index: 2100;">
    <div class="modal-content" style="max-width: 460px; width: 94%;">
        <div class="modal-header">
            <h4 style="margin: 0; font-size: 0.95rem;"><i class="fas fa-calendar-plus"></i> Buat Sesi Monitoring</h4>
            <button type="button" class="btn-close-modal" onclick="closeMonitoringModal()">&times;</button>
        </div>
        <div class="modal-body" style="padding: 16px 20px;">
            <input type="hidden" id="monTanggal">
            <input type="hidden" id="monWaktu">
            <input type="hidden" id="monLat">
            <input type="hidden" id="monLng">

            <div class="form-group">
                <label>Tanggal &amp; Waktu</label>
                <input type="text" class="form-control" id="monTanggalWaktu" readonly style="background: #f8fafc; color: #475569; cursor: default;">
            </div>
            <div class="form-group">
                <label>Judul Monitoring</label>
                <input type="text" class="form-control" id="monJudul" value="Monitoring Harian">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label>Titik Koordinat (Maks. 500m)</label>
                <input type="text" class="form-control" id="monKoordinat" readonly placeholder="Mendeteksi lokasi..." style="background: #f8fafc; color: #475569; cursor: default;">
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-cancel" onclick="closeMonitoringModal()">Batal</button>
            <button type="button" class="btn-save" onclick="saveMonitoringSession()"><i class="fas fa-save"></i> Simpan Sesi</button>
        </div>
    </div>
</div>

<!-- MODAL 2: SDM SCAN & DAFTAR PEGAWAI (2 TABULASI) -->
<style>
    #modalScanMonitoring .mon-sheet-handle,
    #modalScanMonitoring .mon-scan-intro,
    #modalScanMonitoring .mon-mobile-only {
        display: none;
    }
    @media (max-width: 767px) {
        body.mon-scan-open {
            overflow: hidden !important;
            touch-action: none;
        }
        #modalScanMonitoring {
            background: rgba(0, 0, 0, 0.5) !important;
            align-items: flex-end !important;
            justify-content: center !important;
            padding: 0 !important;
        }
        #modalScanMonitoring .mon-scan-dialog {
            position: fixed !important;
            bottom: 0 !important;
            left: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
            height: auto !important;
            max-height: 90dvh !important;
            margin: 0 !important;
            border-radius: 24px 24px 0 0 !important;
            background: #FFFFFF !important;
            box-shadow: 0 -12px 36px rgba(3, 20, 24, 0.22) !important;
            overflow: hidden !important;
            animation: monSheetSlideUp 250ms cubic-bezier(0.16, 1, 0.3, 1) both;
        }
        @keyframes monSheetSlideUp {
            from { transform: translateY(100%); opacity: 0.92; }
            to { transform: translateY(0); opacity: 1; }
        }
        #modalScanMonitoring .mon-sheet-handle {
            display: block;
            width: 38px;
            height: 4px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.45);
            margin: 0 auto 10px;
            flex-shrink: 0;
        }
        #modalScanMonitoring .mon-scan-header {
            background: linear-gradient(135deg, #008F72 0%, #08758A 100%) !important;
            color: #FFFFFF !important;
            border-bottom: none !important;
            padding: 10px 16px 14px !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: stretch !important;
            flex-shrink: 0;
        }
        #modalScanMonitoring .mon-scan-header-row {
            display: flex !important;
            align-items: flex-start !important;
            justify-content: space-between !important;
            gap: 12px !important;
            width: 100%;
        }
        #modalScanMonitoring #monScanModalTitle {
            font-size: 18px !important;
            font-weight: 700 !important;
            line-height: 1.3 !important;
            color: #FFFFFF !important;
            white-space: normal !important;
            word-break: break-word !important;
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }
        #modalScanMonitoring #monScanModalTitle i {
            color: #FFFFFF !important;
            margin-top: 3px;
            flex-shrink: 0;
        }
        #modalScanMonitoring #monScanModalMeta {
            font-size: 13px !important;
            color: rgba(255, 255, 255, 0.86) !important;
            margin-top: 3px !important;
            padding-left: 24px;
        }
        #modalScanMonitoring .mon-scan-header .btn-close-modal {
            width: 36px !important;
            height: 36px !important;
            min-width: 36px !important;
            border-radius: 50% !important;
            background: rgba(255, 255, 255, 0.18) !important;
            color: #FFFFFF !important;
            font-size: 20px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            padding: 0 !important;
            line-height: 1 !important;
            flex-shrink: 0;
        }
        #modalScanMonitoring .mon-scan-body {
            padding: 14px 16px 12px !important;
            overflow-y: auto !important;
            overflow-x: hidden !important;
            touch-action: pan-y;
            flex: 1 1 auto;
        }
        #modalScanMonitoring .mon-scan-tabs {
            display: flex !important;
            gap: 4px !important;
            background: #F1F5F4 !important;
            padding: 4px !important;
            border-radius: 12px !important;
            margin-bottom: 14px !important;
        }
        #modalScanMonitoring .mon-scan-tab-btn {
            width: 50% !important;
            flex: 1 1 50% !important;
            height: 44px !important;
            padding: 0 10px !important;
            border-radius: 12px !important;
            font-size: 14px !important;
            font-weight: 600 !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 7px !important;
            white-space: nowrap;
        }
        #modalScanMonitoring .mon-scan-tab-btn i {
            font-size: 18px !important;
        }
        #modalScanMonitoring #monMainPanelScan {
            padding: 6px 0 4px !important;
            text-align: center !important;
        }
        #modalScanMonitoring .mon-scan-intro {
            display: block !important;
            text-align: center;
            margin-bottom: 16px;
        }
        #modalScanMonitoring .mon-scan-icon-circle {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: #E6F4F1;
            color: #008F72;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-size: 32px;
        }
        #modalScanMonitoring .mon-scan-intro-title {
            font-size: 18px;
            font-weight: 700;
            color: #153B37;
            margin: 0 0 4px;
            line-height: 1.3;
        }
        #modalScanMonitoring .mon-scan-intro-desc {
            font-size: 14px;
            color: #64748B;
            margin: 0;
            line-height: 1.45;
        }
        #modalScanMonitoring .mon-scan-actions {
            flex-direction: column !important;
            gap: 10px !important;
            width: 100%;
        }
        #modalScanMonitoring #btnToggleMonQr {
            width: 100% !important;
            height: 48px !important;
            padding: 0 16px !important;
            border-radius: 12px !important;
            font-size: 15px !important;
            font-weight: 600 !important;
            background: linear-gradient(135deg, #008F72 0%, #08758A 100%) !important;
            color: #FFFFFF !important;
            justify-content: center !important;
            box-shadow: 0 6px 16px rgba(0, 143, 114, 0.22) !important;
        }
        #modalScanMonitoring #btnToggleMonQr i {
            font-size: 20px !important;
        }
        #modalScanMonitoring .mon-btn-qr-sesi {
            width: 100% !important;
            height: 48px !important;
            padding: 0 16px !important;
            border-radius: 12px !important;
            font-size: 15px !important;
            font-weight: 600 !important;
            background: #FFFFFF !important;
            color: #008F72 !important;
            border: 1.5px solid #008F72 !important;
            justify-content: center !important;
        }
        #modalScanMonitoring .mon-desktop-only {
            display: none !important;
        }
        #modalScanMonitoring .mon-mobile-only {
            display: inline !important;
        }
        #modalScanMonitoring .mon-pegawai-toolbar {
            gap: 8px !important;
            margin-bottom: 10px !important;
        }
        #modalScanMonitoring #monPegawaiFilter {
            min-width: 126px !important;
            height: 38px;
            font-size: 13px !important;
        }
        #modalScanMonitoring .mon-pegawai-scroll {
            max-height: 44dvh !important;
            border-radius: 12px !important;
            border: 1px solid #E5EEEC !important;
            background: #F8FAFC !important;
            padding: 8px !important;
            touch-action: pan-y;
        }
        #modalScanMonitoring #monPegawaiTable,
        #modalScanMonitoring #monPegawaiTable tbody {
            display: block !important;
            width: 100% !important;
            background: transparent !important;
        }
        #modalScanMonitoring #monPegawaiTable thead {
            display: none !important;
        }
        #modalScanMonitoring #monPegawaiTable tbody tr {
            display: grid !important;
            grid-template-columns: 1fr auto !important;
            grid-template-areas:
                "nama status"
                "meta waktu" !important;
            gap: 6px 12px !important;
            padding: 12px 14px !important;
            border: 1px solid #E5EEEC !important;
            background: #FFFFFF !important;
            margin: 0 0 8px 0 !important;
            border-radius: 12px !important;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04) !important;
        }
        #modalScanMonitoring #monPegawaiTable tbody tr:last-child {
            margin-bottom: 0 !important;
        }
        #modalScanMonitoring #monPegawaiTable tbody td,
        #modalScanMonitoring #monPegawaiTable tbody td[data-card-head="1"] {
            border: none !important;
            background: transparent !important;
            padding: 0 !important;
            margin: 0 !important;
            display: block !important;
            text-align: left !important;
            font-size: 13px !important;
            min-width: 0 !important;
            box-shadow: none !important;
        }
        #modalScanMonitoring #monPegawaiTable tbody td::before {
            display: none !important;
            content: none !important;
        }
        #modalScanMonitoring #monPegawaiTable tbody td[data-label="Nama Pegawai"] {
            grid-area: nama;
            font-size: 14px;
            color: #153B37;
            overflow-wrap: break-word;
        }
        #modalScanMonitoring #monPegawaiTable tbody td[data-label="NIP"] {
            grid-area: meta;
            font-size: 12px;
            color: #64748B;
        }
        #modalScanMonitoring #monPegawaiTable tbody td[data-label="Waktu"] {
            grid-area: waktu;
            font-size: 12px;
            color: #64748B;
            text-align: right !important;
        }
        #modalScanMonitoring #monPegawaiTable tbody td[data-label="Status"] {
            grid-area: status;
            text-align: right !important;
            align-self: center;
        }
        #modalScanMonitoring #monPegawaiTable tbody td[data-label="Status"] .badge {
            font-size: 12px !important;
            padding: 4px 10px !important;
            border-radius: 999px !important;
            display: inline-block;
        }
        #modalScanMonitoring .mon-scan-footer {
            background: #FFFFFF !important;
            border-top: 1px solid #EEF3F2 !important;
            padding: 10px 16px calc(12px + env(safe-area-inset-bottom, 0px)) !important;
            flex-shrink: 0;
        }
        #modalScanMonitoring .mon-scan-close-btn {
            width: 100% !important;
            height: 44px !important;
            background: #F1F5F4 !important;
            color: #475569 !important;
            border: none !important;
            border-radius: 12px !important;
            font-size: 14px !important;
            font-weight: 600 !important;
            box-shadow: none !important;
        }
    }
</style>
<div id="modalScanMonitoring" class="modal-overlay" style="display: none; z-index: 2110;">
    <div class="modal-content mon-scan-dialog" style="max-width: 720px; width: 95%; max-height: 90vh; display: flex; flex-direction: column;">
        <div class="modal-header mon-scan-header">
            <div class="mon-sheet-handle" aria-hidden="true"></div>
            <div class="mon-scan-header-row">
                <div style="min-width: 0; flex: 1;">
                    <h4 id="monScanModalTitle" style="margin: 0; font-size: 0.95rem;"><i class="fas fa-qrcode"></i> Monitoring SDM</h4>
                    <div id="monScanModalMeta" style="font-size: 0.74rem; color: rgba(255,255,255,0.82); margin-top: 2px;"></div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeMonitoringScanModal()" aria-label="Tutup">&times;</button>
            </div>
        </div>
        <div class="modal-body mon-scan-body" style="overflow-y: auto; padding: 16px 20px;">
            <div class="mon-scan-tabs" style="display: flex; gap: 6px; background: #f1f5f4; padding: 4px; border-radius: 10px; margin-bottom: 16px;">
                <button type="button" id="btnMonMainTabScan" class="mon-scan-tab-btn" onclick="switchMonitoringMainTab('scan')" style="flex: 1; padding: 8px 12px; border: none; border-radius: 8px; font-size: 0.82rem; font-weight: 600; cursor: pointer; background: #008F72; color: #fff;">
                    <i class="fas fa-qrcode"></i> Scan
                </button>
                <button type="button" id="btnMonMainTabPegawai" class="mon-scan-tab-btn" onclick="switchMonitoringMainTab('pegawai')" style="flex: 1; padding: 8px 12px; border: none; border-radius: 8px; font-size: 0.82rem; font-weight: 600; cursor: pointer; background: transparent; color: #334e4c;">
                    <i class="fas fa-users"></i> Daftar Pegawai
                </button>
            </div>

            <!-- TAB 1: SCAN (BUKA KAMERA) -->
            <div id="monMainPanelScan" style="text-align: center; padding: 28px 10px;">
                <div class="mon-scan-intro">
                    <div class="mon-scan-icon-circle"><i class="fas fa-qrcode"></i></div>
                    <h5 class="mon-scan-intro-title">Scan Kehadiran</h5>
                    <p class="mon-scan-intro-desc">Pindai QR pegawai dengan kamera atau tampilkan QR sesi untuk dipindai.</p>
                </div>
                <div class="mon-scan-actions" style="display: flex; justify-content: center; gap: 10px; flex-wrap: wrap;">
                    <button type="button" class="btn-save" id="btnToggleMonQr" style="padding: 12px 24px; font-size: 0.86rem; border-radius: 10px; display: inline-flex; align-items: center; gap: 8px;" onclick="openMonitoringCameraModal()">
                        <i class="fas fa-camera"></i> Buka Kamera
                    </button>
                    <button type="button" class="btn-cancel mon-btn-qr-sesi" style="padding: 12px 20px; font-size: 0.86rem; border-radius: 10px; display: inline-flex; align-items: center; gap: 8px;" onclick="openMonitoringSessionQrTab()">
                        <i class="fas fa-qrcode"></i>
                        <span class="mon-desktop-only">QR Sesi</span>
                        <span class="mon-mobile-only">Tampilkan QR Sesi</span>
                    </button>
                </div>
            </div>

            <!-- TAB 2: DAFTAR PEGAWAI -->
            <div id="monMainPanelPegawai" style="display: none;">
                <div class="mon-pegawai-toolbar" style="display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 10px;">
                    <div style="display: flex; align-items: center; gap: 10px; font-size: 0.78rem; color: #475569; font-weight: 600;">
                        <span>Sudah Scan: <strong id="monCountSudah" style="color: #008B5E;">0</strong></span>
                        <span>&middot;</span>
                        <span>Belum Scan: <strong id="monCountBelum" style="color: #64748b;">0</strong></span>
                    </div>
                    <select id="monPegawaiFilter" class="form-control" onchange="renderMonitoringPegawaiList()" style="width: auto; min-width: 150px; padding: 6px 10px; font-size: 0.8rem;">
                        <option value="semua">Semua</option>
                        <option value="sudah" selected>Sudah Scan</option>
                        <option value="belum">Belum Scan</option>
                    </select>
                </div>
                <div class="table-container mon-pegawai-scroll" style="border: 1px solid #e2e8f0; border-radius: 12px; max-height: 310px; overflow-y: auto;">
                    <table class="custom-table table-to-cards" id="monPegawaiTable" style="margin: 0;">
                        <thead>
                            <tr>
                                <th>Nama Pegawai</th>
                                <th>NIP</th>
                                <th class="text-center">Waktu</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody id="monPegawaiListBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="modal-footer mon-scan-footer">
            <button type="button" class="btn-save mon-scan-close-btn" onclick="closeMonitoringScanModal()">
                <span class="mon-desktop-only">Selesai</span>
                <span class="mon-mobile-only">Tutup Monitoring</span>
            </button>
        </div>
    </div>
</div>

<!-- MODAL 3: POP UP CAMERA VIEW TERSENDIRI (FULL SCREEN MOBILE) -->
<style>
    .mon-cam-dialog {
        width: 94%;
        max-width: 520px;
        border-radius: 16px;
        overflow: hidden;
        background: #0b1615;
        display: flex;
        flex-direction: column;
        box-shadow: 0 24px 56px rgba(0, 0, 0, 0.45);
    }
    .mon-cam-viewport {
        position: relative;
        width: 100%;
        height: 380px;
        background: #000;
        overflow: hidden;
    }
    #monQrReader {
        width: 100%;
        height: 100%;
    }
    #monQrReader video {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    @media (max-width: 768px) {
        #modalMonitoringCamera {
            padding: 0 !important;
        }
        #modalMonitoringCamera .mon-cam-dialog {
            width: 100vw !important;
            max-width: 100vw !important;
            height: 100dvh !important;
            max-height: 100dvh !important;
            border-radius: 0 !important;
            margin: 0 !important;
        }
        #modalMonitoringCamera .mon-cam-viewport {
            flex: 1 1 auto !important;
            height: auto !important;
        }
    }
</style>
<div id="modalMonitoringCamera" class="modal-overlay" style="display: none; z-index: 2200; background: rgba(0, 0, 0, 0.85);">
    <div class="mon-cam-dialog">
        <div class="modal-header" style="background: #0d3b38; color: #fff; padding: 12px 16px; display: flex; justify-content: space-between; align-items: center; gap: 8px;">
            <h4 style="margin: 0; font-size: 0.92rem; color: #fff; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-qrcode"></i> Scan QR Pegawai
            </h4>
            <div style="display: flex; align-items: center; gap: 8px;">
                <button type="button" id="btnSwitchMonCam" onclick="switchMonitoringCamera()" style="display: none; align-items: center; gap: 5px; padding: 6px 10px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.28); background: rgba(255,255,255,0.14); color: #fff; font-size: 0.74rem; cursor: pointer;">
                    <i class="fas fa-sync-alt"></i> Ganti
                </button>
                <button type="button" class="btn-close-modal" onclick="closeMonitoringCameraModal()" style="color: #fff; background: transparent; border: none; font-size: 1.4rem; line-height: 1; cursor: pointer;">&times;</button>
            </div>
        </div>
        <div class="mon-cam-viewport">
            <div id="monQrReader"></div>
            <div style="pointer-events: none; position: absolute; inset: 0; display: flex; align-items: center; justify-content: center;">
                <div style="width: 66%; max-width: 260px; aspect-ratio: 1 / 1; border: 2px solid rgba(0, 230, 140, 0.9); border-radius: 14px; box-shadow: 0 0 0 9999px rgba(0, 0, 0, 0.32);"></div>
            </div>
            <div id="monQrStatus" style="position: absolute; bottom: 18px; left: 50%; transform: translateX(-50%); width: calc(100% - 32px); max-width: 340px; text-align: center; font-size: 0.78rem; color: #fff; background: rgba(11, 22, 21, 0.82); border: 1px solid rgba(255,255,255,0.16); border-radius: 10px; padding: 8px 12px; font-weight: 600;">Membuka kamera...</div>
        </div>
    </div>
</div>

<script src="<?= legacy_sdm_url('js/jsqr.min.js'); ?>?v=<?= @filemtime(public_path('assets/sdm/js/jsqr.min.js')) ?: '1'; ?>"></script>
<script>
const monAllPegawai = <?= json_encode(array_values(array_map(function ($p) {
    return [
        'id_pegawai' => (int) ($p['id_pegawai'] ?? 0),
        'nip'        => (string) ($p['nip'] ?? '-'),
        'nama'       => (string) ($p['nama_lengkap'] ?? '-'),
    ];
}, $pegawai_list ?? [])), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;

const MON_CSRF_TOKEN = <?= json_encode($_SESSION['csrf_token'] ?? (function_exists('csrf_token') ? csrf_token() : '')); ?>;
let monitoringSessions = [];
let activeMonFormIdx = null;
let activeMonScanIdx = null;
let monQrScanner = null;
let lastMonScannedQrKey = '';
let lastMonScannedAt = 0;

function getMonCsrf() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || MON_CSRF_TOKEN || '';
}

async function loadMonitoringSessions() {
    try {
        const res = await fetch(getBaseUrl() + 'index.php?url=dashboard/monitoring_sessions', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        if (data && data.success && Array.isArray(data.sessions)) {
            monitoringSessions = data.sessions;
            renderMonitoringTable();
            if (activeMonScanIdx !== null) {
                renderMonitoringPegawaiList();
            }
        }
    } catch (e) {}
}

function formatMonTanggalDisplay(ymd, hm) {
    if (!ymd) return hm || '-';
    const p = String(ymd).split('-');
    const tgl = p.length === 3 ? `${p[2]}/${p[1]}/${p[0]}` : ymd;
    return hm ? `${tgl} · ${hm}` : tgl;
}

function detectMonitoringCoords() {
    const coordEl = document.getElementById('monKoordinat');
    const latEl = document.getElementById('monLat');
    const lngEl = document.getElementById('monLng');
    if (!coordEl || !latEl || !lngEl) return;

    latEl.value = '';
    lngEl.value = '';
    coordEl.value = 'Mendeteksi lokasi...';

    if (!navigator.geolocation) {
        coordEl.value = 'GPS tidak didukung';
        return;
    }

    navigator.geolocation.getCurrentPosition(
        (pos) => {
            const acc = Number(pos.coords.accuracy || 0);
            if (acc > 500) {
                coordEl.value = `Akurasi ${Math.round(acc)}m (>500m)`;
                return;
            }
            const lat = Number(pos.coords.latitude).toFixed(6);
            const lng = Number(pos.coords.longitude).toFixed(6);
            latEl.value = lat;
            lngEl.value = lng;
            coordEl.value = `${lat}, ${lng}`;
        },
        () => {
            coordEl.value = 'Lokasi tidak terdeteksi';
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
    );
}

function openMonitoringModal(sessionIdx = null) {
    activeMonFormIdx = sessionIdx;
    const now = new Date();
    const pad = (n) => String(n).padStart(2, '0');

    if (sessionIdx !== null && monitoringSessions[sessionIdx]) {
        const s = monitoringSessions[sessionIdx];
        document.getElementById('monTanggal').value = s.tanggal;
        document.getElementById('monWaktu').value = s.waktu;
        document.getElementById('monTanggalWaktu').value = formatMonTanggalDisplay(s.tanggal, s.waktu);
        document.getElementById('monJudul').value = s.judul;
        if (s.latitude && s.longitude) {
            document.getElementById('monLat').value = s.latitude;
            document.getElementById('monLng').value = s.longitude;
            document.getElementById('monKoordinat').value = `${s.latitude}, ${s.longitude}`;
        } else {
            detectMonitoringCoords();
        }
    } else {
        const tgl = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
        const wkt = `${pad(now.getHours())}:${pad(now.getMinutes())}`;
        document.getElementById('monTanggal').value = tgl;
        document.getElementById('monWaktu').value = wkt;
        document.getElementById('monTanggalWaktu').value = formatMonTanggalDisplay(tgl, wkt);
        document.getElementById('monJudul').value = 'Monitoring Harian';
        detectMonitoringCoords();
    }

    document.getElementById('modalBuatMonitoring').style.display = 'flex';
}

function closeMonitoringModal() {
    document.getElementById('modalBuatMonitoring').style.display = 'none';
}

async function saveMonitoringSession() {
    const tanggal = document.getElementById('monTanggal').value;
    const judul = document.getElementById('monJudul').value.trim() || 'Monitoring Harian';
    const waktu = document.getElementById('monWaktu').value;
    const lat = document.getElementById('monLat').value;
    const lng = document.getElementById('monLng').value;
    const existing = activeMonFormIdx !== null ? monitoringSessions[activeMonFormIdx] : null;

    const fd = new FormData();
    fd.append('csrf_token', getMonCsrf());
    if (existing && existing.id_sesi) fd.append('id_sesi', existing.id_sesi);
    fd.append('tanggal', tanggal);
    fd.append('judul', judul);
    fd.append('waktu', waktu);
    if (lat && lng) {
        fd.append('latitude', lat);
        fd.append('longitude', lng);
    }

    try {
        const res = await fetch(getBaseUrl() + 'index.php?url=dashboard/monitoring_save', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': getMonCsrf() },
            body: fd
        });
        const data = await res.json();
        if (data && data.success) {
            monitoringSessions = data.sessions || [];
            closeMonitoringModal();
            renderMonitoringTable();
            if (typeof showAlert === 'function') showAlert('Berhasil', data.message || 'Sesi monitoring tersimpan.', 'success');
        } else {
            if (typeof showAlert === 'function') showAlert('Gagal', data?.message || 'Gagal menyimpan sesi.', 'error');
        }
    } catch (e) {
        if (typeof showAlert === 'function') showAlert('Gagal', 'Terjadi kesalahan saat menyimpan sesi.', 'error');
    }
}

function openMonitoringScanModal(sessionIdx) {
    const s = monitoringSessions[sessionIdx];
    if (!s) return;
    activeMonScanIdx = sessionIdx;
    if (!Array.isArray(s.scannedIds)) s.scannedIds = [];

    document.getElementById('monScanModalTitle').innerHTML = `<i class="fas fa-qrcode"></i> ${s.judul}`;
    document.getElementById('monScanModalMeta').textContent = `${s.tanggal || '-'} · ${s.waktu || '-'}`;
    const filterEl = document.getElementById('monPegawaiFilter');
    if (filterEl) filterEl.value = 'sudah';
    const statusEl = document.getElementById('monQrStatus');
    if (statusEl) statusEl.textContent = 'Tekan tombol Buka Kamera untuk memindai QR Pegawai.';
    renderMonitoringPegawaiList();
    switchMonitoringMainTab('scan');
    document.getElementById('modalScanMonitoring').style.display = 'flex';
    document.body.classList.add('mon-scan-open');
}

function closeMonitoringScanModal() {
    stopMonitoringQrScanner();
    activeMonScanIdx = null;
    document.getElementById('modalScanMonitoring').style.display = 'none';
    document.body.classList.remove('mon-scan-open');
    renderMonitoringTable();
}

function switchMonitoringMainTab(tab) {
    const panelScan = document.getElementById('monMainPanelScan');
    const panelPegawai = document.getElementById('monMainPanelPegawai');
    const btnScan = document.getElementById('btnMonMainTabScan');
    const btnPegawai = document.getElementById('btnMonMainTabPegawai');

    if (tab === 'pegawai') {
        stopMonitoringQrScanner();
        panelScan.style.display = 'none';
        panelPegawai.style.display = 'block';
        btnPegawai.style.background = '#008F72'; btnPegawai.style.color = '#fff';
        btnScan.style.background = 'transparent'; btnScan.style.color = '#334e4c';
        renderMonitoringPegawaiList();
    } else {
        panelScan.style.display = 'block';
        panelPegawai.style.display = 'none';
        btnScan.style.background = '#008F72'; btnScan.style.color = '#fff';
        btnPegawai.style.background = 'transparent'; btnPegawai.style.color = '#334e4c';
    }
}

function renderMonitoringPegawaiList() {
    const s = activeMonScanIdx !== null ? monitoringSessions[activeMonScanIdx] : null;
    const scannedIdsArr = Array.isArray(s?.scannedIds) ? s.scannedIds : [];
    const scannedTimes = (s && s.scannedTimes && typeof s.scannedTimes === 'object') ? s.scannedTimes : {};
    const scannedSet = new Set(scannedIdsArr);
    const scannedOrder = new Map(scannedIdsArr.map((id, i) => [id, i]));

    const sudahList = monAllPegawai
        .filter(p => scannedSet.has(p.id_pegawai))
        .sort((a, b) => (scannedOrder.get(a.id_pegawai) ?? 9999) - (scannedOrder.get(b.id_pegawai) ?? 9999));
    const belumList = monAllPegawai.filter(p => !scannedSet.has(p.id_pegawai));

    const countSudahEl = document.getElementById('monCountSudah');
    const countBelumEl = document.getElementById('monCountBelum');
    if (countSudahEl) countSudahEl.textContent = sudahList.length;
    if (countBelumEl) countBelumEl.textContent = belumList.length;

    const filterVal = document.getElementById('monPegawaiFilter')?.value || 'sudah';
    const list = filterVal === 'sudah' ? sudahList : (filterVal === 'belum' ? belumList : [...sudahList, ...belumList]);

    const tbody = document.getElementById('monPegawaiListBody');
    if (!tbody) return;
    if (list.length === 0) {
        tbody.innerHTML = `<tr><td colspan="4" class="text-center" style="padding: 16px; color: #888;">Tidak ada pegawai pada filter ini.</td></tr>`;
        return;
    }

    tbody.innerHTML = list.map(p => {
        const isSudah = scannedSet.has(p.id_pegawai);
        const waktuScan = isSudah ? (scannedTimes[String(p.id_pegawai)] || '-') : '-';
        const badge = isSudah
            ? `<span class="badge bg-green" style="cursor:pointer;" onclick="toggleManualScan(${p.id_pegawai})">Terscan</span>`
            : `<span class="badge" style="background:#f1f5f9; color:#64748b; cursor:pointer;" onclick="toggleManualScan(${p.id_pegawai})">Belum Scan</span>`;
        return `<tr>
            <td data-card-head="1" data-label="Nama Pegawai"><strong>${p.nama}</strong></td>
            <td data-label="NIP">${p.nip}</td>
            <td data-label="Waktu" class="text-center">${waktuScan}</td>
            <td data-label="Status" class="text-center">${badge}</td>
        </tr>`;
    }).join('');
}

async function toggleManualScan(idPegawai) {
    if (activeMonScanIdx === null || !monitoringSessions[activeMonScanIdx]) return;
    const s = monitoringSessions[activeMonScanIdx];
    const fd = new FormData();
    fd.append('csrf_token', getMonCsrf());
    fd.append('id_sesi', s.id_sesi);
    fd.append('id_pegawai', idPegawai);
    fd.append('manual', '1');

    try {
        const res = await fetch(getBaseUrl() + 'index.php?url=dashboard/monitoring_scan', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': getMonCsrf() },
            body: fd
        });
        const data = await res.json();
        if (data && data.success && Array.isArray(data.sessions)) {
            monitoringSessions = data.sessions;
            renderMonitoringPegawaiList();
            renderMonitoringTable();
        }
    } catch (e) {}
}

function openMonitoringCameraModal() {
    const camModal = document.getElementById('modalMonitoringCamera');
    if (!camModal) return;
    camModal.style.display = 'flex';
    startMonitoringQrScanner();
}

function closeMonitoringCameraModal() {
    stopMonitoringQrScanner();
}

function openMonitoringSessionQrTab() {
    if (activeMonScanIdx === null || !monitoringSessions[activeMonScanIdx]) return;
    const s = monitoringSessions[activeMonScanIdx];
    window.open(getBaseUrl() + 'index.php?url=dashboard/monitoring_qr/' + s.id_sesi, '_blank', 'noopener');
}

let monQrStream = null;
let monQrRafId = null;
let monQrVideoEl = null;
let monQrCanvasEl = null;
let monQrDetector = null;
let monQrBusy = false;
let monQrDevices = [];
let monQrDeviceIdx = 0;
let monQrTickCount = 0;

async function handleMonDecodedText(decodedText) {
    const statusEl = document.getElementById('monQrStatus');
    const nowMs = Date.now();
    if (!decodedText || (decodedText === lastMonScannedQrKey && (nowMs - lastMonScannedAt) < 2500)) {
        return;
    }
    if (activeMonScanIdx === null || !monitoringSessions[activeMonScanIdx]) return;
    const s = monitoringSessions[activeMonScanIdx];

    try {
        const parsed = JSON.parse(decodedText);
        if (!parsed || parsed.type !== 'sitama_pegawai') {
            if (statusEl) statusEl.innerHTML = '<span style="color:#dc2626;">QR bukan identitas pegawai SITAMA.</span>';
            return;
        }
    } catch (e) {
        if (statusEl) statusEl.innerHTML = '<span style="color:#dc2626;">Format QR tidak valid.</span>';
        return;
    }

    lastMonScannedQrKey = decodedText;
    lastMonScannedAt = nowMs;
    if (statusEl) statusEl.textContent = 'Memvalidasi QR...';

    const fd = new FormData();
    fd.append('csrf_token', getMonCsrf());
    fd.append('id_sesi', s.id_sesi);
    fd.append('qr_raw', decodedText);

    try {
        const res = await fetch(getBaseUrl() + 'index.php?url=dashboard/monitoring_scan', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': getMonCsrf() },
            body: fd
        });
        const data = await res.json();
        if (data && data.success) {
            if (Array.isArray(data.sessions)) {
                monitoringSessions = data.sessions;
            }
            stopMonitoringQrScanner();
            renderMonitoringTable();
            if (statusEl) statusEl.textContent = 'Tekan Buka Kamera untuk memindai QR Pegawai.';
            switchMonitoringMainTab('pegawai');
            if (typeof showAlert === 'function') {
                showAlert('Scan Berhasil', data.message || 'Pegawai berhasil terscan.', 'success');
            }
        } else {
            lastMonScannedQrKey = '';
            if (statusEl) statusEl.innerHTML = `<span style="color:#dc2626;font-weight:600;">${data?.message || 'QR ditolak.'}</span>`;
        }
    } catch (e) {
        lastMonScannedQrKey = '';
        if (statusEl) statusEl.innerHTML = '<span style="color:#dc2626;">Gagal memvalidasi QR ke server.</span>';
    }
}

async function decodeQrFromCanvas(canvas, attemptFlipped = false) {
    if (monQrDetector) {
        try {
            const codes = await monQrDetector.detect(canvas);
            if (codes && codes.length > 0 && codes[0].rawValue) {
                return codes[0].rawValue;
            }
        } catch (e) {}
    }
    if (typeof jsQR === 'function') {
        const cw = canvas.width;
        const ch = canvas.height;
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        const imgData = ctx.getImageData(0, 0, cw, ch);
        const res = jsQR(imgData.data, cw, ch, { inversionAttempts: 'attemptBoth' });
        if (res && res.data) return res.data;

        // Pass kontras tinggi (membantu foto/kamera layar HP yang terlalu terang/silau)
        const d = imgData.data;
        const hiData = new Uint8ClampedArray(d.length);
        let sum = 0;
        for (let i = 0; i < d.length; i += 4) {
            sum += (d[i] * 0.299 + d[i + 1] * 0.587 + d[i + 2] * 0.114);
        }
        const avg = sum / (d.length / 4);
        const thresh = Math.min(210, Math.max(95, avg * 0.92));
        for (let i = 0; i < d.length; i += 4) {
            const lum = d[i] * 0.299 + d[i + 1] * 0.587 + d[i + 2] * 0.114;
            const v = lum > thresh ? 255 : 0;
            hiData[i] = v; hiData[i + 1] = v; hiData[i + 2] = v; hiData[i + 3] = 255;
        }
        const hres = jsQR(hiData, cw, ch, { inversionAttempts: 'dontInvert' });
        if (hres && hres.data) return hres.data;

        if (attemptFlipped) {
            const flipCanvas = document.createElement('canvas');
            flipCanvas.width = cw;
            flipCanvas.height = ch;
            const fctx = flipCanvas.getContext('2d', { willReadFrequently: true });
            fctx.translate(cw, 0);
            fctx.scale(-1, 1);
            fctx.drawImage(canvas, 0, 0);
            const fData = fctx.getImageData(0, 0, cw, ch);
            const fres = jsQR(fData.data, cw, ch, { inversionAttempts: 'attemptBoth' });
            if (fres && fres.data) return fres.data;
        }
    }
    return '';
}

async function switchMonitoringCamera() {
    if (monQrDevices.length < 2) return;
    monQrDeviceIdx = (monQrDeviceIdx + 1) % monQrDevices.length;
    stopMonitoringQrStreamsOnly();
    const camModal = document.getElementById('modalMonitoringCamera');
    if (camModal && camModal.style.display === 'flex') {
        startMonitoringQrScanner(monQrDevices[monQrDeviceIdx].deviceId);
    }
}

async function startMonitoringQrScanner(forcedDeviceId = null) {
    const statusEl = document.getElementById('monQrStatus');
    const btnToggle = document.getElementById('btnToggleMonQr');
    const btnSwitch = document.getElementById('btnSwitchMonCam');
    const readerEl = document.getElementById('monQrReader');
    if (monQrStream || !readerEl) return;

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        if (statusEl) statusEl.innerHTML = '<span style="color:#dc2626;">Browser tidak mendukung akses kamera (pastikan memakai HTTPS).</span>';
        return;
    }

    if (btnToggle) btnToggle.innerHTML = '<i class="fas fa-stop"></i> Tutup Kamera';
    if (statusEl) statusEl.textContent = 'Membuka kamera...';

    try {
        if (forcedDeviceId) {
            monQrStream = await navigator.mediaDevices.getUserMedia({
                video: { deviceId: { exact: forcedDeviceId }, width: { ideal: 1920 }, height: { ideal: 1080 } },
                audio: false
            });
        } else {
            try {
                monQrStream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } },
                    audio: false
                });
            } catch (envErr) {
                monQrStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
            }
        }

        const track = monQrStream.getVideoTracks()[0];
        if (track && typeof track.applyConstraints === 'function') {
            const caps = track.getCapabilities ? track.getCapabilities() : {};
            if (caps.focusMode && Array.isArray(caps.focusMode) && caps.focusMode.includes('continuous')) {
                track.applyConstraints({ advanced: [{ focusMode: 'continuous' }] }).catch(() => {});
            }
        }

        try {
            const allDevs = await navigator.mediaDevices.enumerateDevices();
            monQrDevices = allDevs.filter(d => d.kind === 'videoinput');
            if (btnSwitch) btnSwitch.style.display = monQrDevices.length > 1 ? 'inline-flex' : 'none';
        } catch (e) {}

        readerEl.innerHTML = '';
        monQrVideoEl = document.createElement('video');
        monQrVideoEl.setAttribute('playsinline', 'true');
        monQrVideoEl.muted = true;
        monQrVideoEl.autoplay = true;
        monQrVideoEl.style.width = '100%';
        monQrVideoEl.style.display = 'block';
        monQrVideoEl.srcObject = monQrStream;
        readerEl.appendChild(monQrVideoEl);
        await monQrVideoEl.play();

        if (!monQrCanvasEl) {
            monQrCanvasEl = document.createElement('canvas');
        }
        if ('BarcodeDetector' in window && !monQrDetector) {
            try {
                monQrDetector = new BarcodeDetector({ formats: ['qr_code'] });
            } catch (e) {
                monQrDetector = null;
            }
        }

        const vwInit = monQrVideoEl.videoWidth || 0;
        const vhInit = monQrVideoEl.videoHeight || 0;
        if (statusEl) statusEl.innerHTML = `<span style="color:#008B5E;">● Memindai${vwInit ? ` (${vwInit}×${vhInit})` : ''}</span> &middot; Posisikan QR di dalam kotak hijau`;

        const tickScan = async () => {
            if (!monQrStream || !monQrVideoEl) return;
            if (!monQrBusy && monQrVideoEl.readyState >= 2 && monQrVideoEl.videoWidth > 0) {
                monQrBusy = true;
                monQrTickCount++;
                try {
                    let decoded = '';
                    if (monQrDetector) {
                        try {
                            const codes = await monQrDetector.detect(monQrVideoEl);
                            if (codes && codes.length > 0 && codes[0].rawValue) {
                                decoded = codes[0].rawValue;
                            }
                        } catch (e) {}
                    }

                    const vw = monQrVideoEl.videoWidth;
                    const vh = monQrVideoEl.videoHeight;

                    // 1. Center crop (68%) pada resolusi asli
                    if (!decoded && typeof jsQR === 'function') {
                        const cropSize = Math.floor(Math.min(vw, vh) * 0.68);
                        const sx = Math.floor((vw - cropSize) / 2);
                        const sy = Math.floor((vh - cropSize) / 2);
                        const targetSize = Math.min(720, cropSize);
                        monQrCanvasEl.width = targetSize;
                        monQrCanvasEl.height = targetSize;
                        const ctx = monQrCanvasEl.getContext('2d', { willReadFrequently: true });
                        ctx.drawImage(monQrVideoEl, sx, sy, cropSize, cropSize, 0, 0, targetSize, targetSize);
                        decoded = await decodeQrFromCanvas(monQrCanvasEl, (monQrTickCount % 3 === 0));
                    }

                    // 2. Tight crop (45%) untuk QR kecil/agak jauh
                    if (!decoded && typeof jsQR === 'function' && (monQrTickCount % 2 === 1)) {
                        const cropSize = Math.floor(Math.min(vw, vh) * 0.45);
                        const sx = Math.floor((vw - cropSize) / 2);
                        const sy = Math.floor((vh - cropSize) / 2);
                        monQrCanvasEl.width = cropSize;
                        monQrCanvasEl.height = cropSize;
                        const ctx = monQrCanvasEl.getContext('2d', { willReadFrequently: true });
                        ctx.drawImage(monQrVideoEl, sx, sy, cropSize, cropSize, 0, 0, cropSize, cropSize);
                        decoded = await decodeQrFromCanvas(monQrCanvasEl, false);
                    }

                    // 3. Full frame jika QR di luar area tengah
                    if (!decoded && typeof jsQR === 'function' && (monQrTickCount % 2 === 0)) {
                        const scale = Math.min(1, 960 / Math.max(vw, vh));
                        const cw = Math.max(1, Math.floor(vw * scale));
                        const ch = Math.max(1, Math.floor(vh * scale));
                        monQrCanvasEl.width = cw;
                        monQrCanvasEl.height = ch;
                        const ctx = monQrCanvasEl.getContext('2d', { willReadFrequently: true });
                        ctx.drawImage(monQrVideoEl, 0, 0, cw, ch);
                        decoded = await decodeQrFromCanvas(monQrCanvasEl, false);
                    }

                    if (decoded) {
                        await handleMonDecodedText(decoded);
                    }
                } finally {
                    monQrBusy = false;
                }
            }
            if (monQrStream) {
                monQrRafId = setTimeout(() => requestAnimationFrame(tickScan), 100);
            }
        };

        requestAnimationFrame(tickScan);
    } catch (err) {
        stopMonitoringQrStreamsOnly();
        if (statusEl) statusEl.innerHTML = `<span style="color:#fca5a5;">Kamera tidak dapat diakses: ${err?.message || err}</span>`;
    }
}

function stopMonitoringQrStreamsOnly() {
    const btnSwitch = document.getElementById('btnSwitchMonCam');
    const readerEl = document.getElementById('monQrReader');
    if (btnSwitch) btnSwitch.style.display = 'none';
    if (monQrRafId) {
        clearTimeout(monQrRafId);
        monQrRafId = null;
    }
    if (monQrStream) {
        monQrStream.getTracks().forEach(t => t.stop());
        monQrStream = null;
    }
    if (monQrVideoEl) {
        monQrVideoEl.srcObject = null;
        monQrVideoEl = null;
    }
    if (readerEl) readerEl.innerHTML = '';
    monQrBusy = false;
}

function stopMonitoringQrScanner() {
    stopMonitoringQrStreamsOnly();
    const camModal = document.getElementById('modalMonitoringCamera');
    if (camModal) camModal.style.display = 'none';
}

function deleteMonitoringSession(idx) {
    const s = monitoringSessions[idx];
    if (!s) return;
    const doDel = async () => {
        const fd = new FormData();
        fd.append('csrf_token', getMonCsrf());
        fd.append('id_sesi', s.id_sesi);
        try {
            const res = await fetch(getBaseUrl() + 'index.php?url=dashboard/monitoring_delete', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': getMonCsrf() },
                body: fd
            });
            const data = await res.json();
            if (data && data.success) {
                monitoringSessions = data.sessions || [];
                renderMonitoringTable();
                if (typeof showAlert === 'function') showAlert('Berhasil', data.message || 'Sesi monitoring dihapus.', 'success');
            }
        } catch (e) {}
    };
    if (typeof showConfirm === 'function') {
        showConfirm('Hapus Sesi Monitoring', `Hapus sesi "${s.judul}"?`, doDel, 'danger');
    } else {
        doDel();
    }
}

function renderMonitoringTable() {
    const tbody = document.getElementById('monitoringTableBody');
    if (!tbody) return;
    if (monitoringSessions.length === 0) {
        tbody.innerHTML = `<tr><td colspan="6" class="text-center" style="padding: 28px 14px; color: #889998;">Belum ada sesi monitoring.</td></tr>`;
        return;
    }
    const total = monAllPegawai.length;
    tbody.innerHTML = monitoringSessions.map((s, idx) => {
        const sudah = Array.isArray(s.scannedIds) ? s.scannedIds.length : 0;
        const belum = Math.max(0, total - sudah);
        const tglWaktu = [s.tanggal || '-', s.waktu || ''].filter(Boolean).join(' · ');
        const petugas = s.petugas_nama || 'Admin';
        return `
            <tr>
                <td data-card-head="1" data-label="Judul Monitoring"><strong>${s.judul}</strong></td>
                <td data-label="Tanggal & Waktu">${tglWaktu}</td>
                <td data-label="Petugas">${petugas}</td>
                <td data-label="Sudah Terscan" class="text-center"><span class="badge bg-green">${sudah}</span></td>
                <td data-label="Belum Terscan" class="text-center"><span class="badge" style="background:#f1f5f9; color:#64748b;">${belum}</span></td>
                <td data-card-actions="1" class="text-center">
                    <button type="button" class="action-btn btn-save" title="Scan SDM" onclick="openMonitoringScanModal(${idx})"><i class="fas fa-qrcode"></i></button>
                    <button type="button" class="action-btn btn-edit" title="Edit Sesi" onclick="openMonitoringModal(${idx})"><i class="fas fa-edit"></i></button>
                    <button type="button" class="action-btn btn-delete" title="Hapus" onclick="deleteMonitoringSession(${idx})"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
        `;
    }).join('');
}

document.addEventListener('DOMContentLoaded', loadMonitoringSessions);
</script>

<!-- SECTION 8: LAPORAN & REKAPITULASI -->
<div id="section-laporan" class="view-section" style="display: none;">
    <h2 class="page-title">Laporan & Rekapitulasi SDM</h2>

    <!-- Tabs Navigation -->
    <div class="tabs-nav" style="margin-bottom: 25px;">
        <button class="tab-btn active" onclick="switchLaporanTab('kehadiran', this)">
            <i class="fas fa-clock"></i> Rekap Kehadiran Bulanan
        </button>
        <button class="tab-btn" onclick="switchLaporanTab('penilaian', this)">
            <i class="fas fa-chart-line"></i> Rekap Penilaian Kinerja
        </button>
    </div>

    <!-- Filters Card -->
    <div class="card" style="margin-bottom: 25px;">
        <div class="form-grid" style="grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); align-items: flex-end; gap: 15px;">
            <div class="form-group" style="margin-bottom: 0;">
                <label>Bulan</label>
                <select class="form-control" id="filter-laporan-bulan">
                    <?php
                    $months = [
                        '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
                        '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
                        '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
                    ];
                    $currentMonth = date('m');
                    foreach ($months as $val => $name): ?>
                        <option value="<?= $val ?>" <?= $val == $currentMonth ? 'selected' : '' ?>><?= $name ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label>Tahun</label>
                <select class="form-control" id="filter-laporan-tahun">
                    <?php 
                    $currentYear = date('Y');
                    for ($y = 2024; $y <= $currentYear + 1; $y++): ?>
                        <option value="<?= $y ?>" <?= $y == $currentYear ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label>Unit Kerja</label>
                <select class="form-control" id="filter-laporan-unit">
                    <option value="">Semua Unit</option>
                    <?php foreach ($unit_list as $unit): ?>
                        <option value="<?= $unit['id_unit'] ?>"><?= $unit['nama_unit'] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label>Cari Pegawai</label>
                <input type="text" class="form-control" id="filter-laporan-search" placeholder="Nama atau NIP...">
            </div>
            <div style="display: flex; gap: 8px;">
                <button class="btn-save" style="flex: 1; padding: 10px;" onclick="fetchReportData()">
                    <i class="fas fa-filter"></i> Tampilkan
                </button>
                <button class="btn-save" style="flex: 1; background: #14544f; padding: 10px;" onclick="exportExcel()">
                    <i class="fas fa-file-excel"></i> Export Excel
                </button>
            </div>
        </div>
    </div>

    <!-- Tab Content: Kehadiran -->
    <div id="laporan-tab-kehadiran" class="laporan-tab-content">
        <div class="card" style="border: 1px solid #eee; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
            <div class="section-divider" style="margin: 0 0 15px 0;"><i class="fas fa-calendar-check"></i> Rekapitulasi Presensi: Februari 2025</div>
            <div class="table-container">
                <table class="custom-table" style="font-size: 0.75rem;">
                    <thead>
                        <tr>
                            <th rowspan="2" style="vertical-align: middle;">Nama Pegawai</th>
                            <th rowspan="2" class="text-center" style="vertical-align: middle;">Unit</th>
                            <th colspan="4" class="text-center" style="background: #e4f1ef; border-left: 2px solid #fff;">Jumlah Hari</th>
                            <th rowspan="2" class="text-center" style="vertical-align: middle;">% Kehadiran</th>
                        </tr>
                        <tr>
                            <th class="text-center" style="background: #f1f8e9; border-left: 1px solid #fff;">Hadir</th>
                            <th class="text-center" style="background: #e4f1ef; border-left: 1px solid #fff;">Izin</th>
                            <th class="text-center" style="background: #fff3e0; border-left: 1px solid #fff;">Cuti</th>
                            <th class="text-center" style="background: #ffebee; border-left: 1px solid #fff;">Alpha</th>
                        </tr>
                    </thead>
                    <tbody id="laporan-presence-body">
                        <tr><td colspan="7" class="text-center" style="padding: 30px; color: #888;"><i class="fas fa-filter"></i> Silakan filter data dan klik "Tampilkan"</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Tab Content: Penilaian -->
    <div id="laporan-tab-penilaian" class="laporan-tab-content" style="display: none;">
        <div class="card" style="border: 1px solid #eee; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
            <div class="section-divider" style="margin: 0 0 15px 0;"><i class="fas fa-star"></i> Rekapitulasi Penilaian Kinerja (Semester 2 - 2024)</div>
            <div class="table-container">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>Nama Pegawai</th>
                            <th class="text-center">Unit</th>
                            <th class="text-center">Kedisiplinan</th>
                            <th class="text-center">Kompetensi</th>
                            <th class="text-center">Loyalitas</th>
                            <th class="text-center">Nilai Akhir</th>
                            <th class="text-center">Predikat</th>
                        </tr>
                    </thead>
                    <tbody id="laporan-evaluation-body">
                        <tr><td colspan="7" class="text-center" style="padding: 30px; color: #888;"><i class="fas fa-filter"></i> Silakan filter data dan klik "Tampilkan"</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: TAMBAH / EDIT LOKASI PRESENSI (GEOLOKASI) -->
<div id="locationModal" class="modal-overlay" style="z-index: 1300; background: rgba(0,0,0,0.4); backdrop-filter: blur(4px);">
    <div class="modal-content" style="max-width: 680px; width: 95%; border-radius: 14px; overflow: hidden; box-shadow: 0 20px 45px rgba(0,0,0,0.25);">
        <div class="modal-header" style="background: linear-gradient(135deg, #0d3b38, #0a2e2c); color: white; padding: 14px 22px; border-bottom: none;">
            <h4 id="locModalTitle" style="color: white; margin: 0; font-size: 0.95rem; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-map-location-dot"></i> Tambah Lokasi Presensi
            </h4>
            <button class="btn-close-modal" onclick="closeLocationModal()" style="color: white; font-size: 1.2rem; cursor: pointer; background: none; border: none;">&times;</button>
        </div>
        <form id="form-location" onsubmit="event.preventDefault(); saveLocationChanges();" style="background: white; margin: 0; display: flex; flex-direction: column;">
            <input type="hidden" id="loc-id" name="id_lokasi">
            <div class="modal-body" style="padding: 18px 22px; max-height: 75vh; overflow-y: auto;">
                <div class="form-group" style="margin-bottom: 12px;">
                    <label style="display: block; margin-bottom: 4px; font-weight: 700; font-size: 0.75rem; color: #555;">NAMA TITIK LOKASI</label>
                    <input type="text" class="form-control" id="loc-name" name="nama_lokasi" placeholder="Contoh: Kampus Utama STIT Madani" required style="padding: 8px 12px; border-radius: 6px; font-size: 0.85rem; border: 1px solid #ddd; width: 100%;">
                </div>

                <div class="form-group" style="margin-bottom: 12px;">
                    <label style="display: block; margin-bottom: 4px; font-weight: 700; font-size: 0.75rem; color: #555;">ALAMAT / KETERANGAN</label>
                    <input type="text" class="form-control" id="loc-alamat" name="alamat" placeholder="Contoh: Gedung Rektorat & Akademik" style="padding: 8px 12px; border-radius: 6px; font-size: 0.85rem; border: 1px solid #ddd; width: 100%;">
                </div>

                <!-- Live Map Calibration Section -->
                <div style="margin-bottom: 14px; border: 1px solid #c8e6c9; border-radius: 10px; overflow: hidden; background: #fafdfa;">
                    <div style="padding: 10px 14px; background: #e4f1ef; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #c8e6c9; flex-wrap: wrap; gap: 8px;">
                        <span style="font-size: 0.75rem; font-weight: 700; color: #1b5e20; display: flex; align-items: center; gap: 6px;">
                            <i class="fas fa-map-pin"></i> Peta Kalibrasi Titik Presensi
                        </span>
                        <div style="display: flex; gap: 6px; align-items: center;">
                            <button type="button" onclick="getCurrentGpsCoordinates()" class="btn-save" style="font-size: 0.68rem; padding: 4px 10px; background: #14544f; border: none; border-radius: 4px; display: inline-flex; align-items: center; gap: 5px; cursor: pointer;">
                                <i class="fas fa-crosshairs"></i> Deteksi Lokasi Sekarang
                            </button>
                        </div>
                    </div>
                    
                    <!-- Map element -->
                    <div id="calibration-map" style="width: 100%; height: 250px; background: #e0e0e0; position: relative;"></div>
                    
                    <div style="padding: 8px 12px; font-size: 0.68rem; color: #555; background: #f1f8e9; display: flex; align-items: center; gap: 6px;">
                        <i class="fas fa-hand-pointer" style="color: #14544f;"></i>
                        <span><strong>Petunjuk:</strong> Klik pada peta atau seret (drag) pin untuk mengkalibrasi titik pusat presensi. Lingkaran hijau menandai radius batas presensi.</span>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                    <div class="form-group">
                        <label style="display: block; margin-bottom: 4px; font-weight: 700; font-size: 0.72rem; color: #0d3b38;">LATITUDE</label>
                        <input type="text" class="form-control" id="loc-lat" name="latitude" placeholder="-7.801194" required oninput="updateMapFromInputs()" style="padding: 8px 12px; border-radius: 6px; font-size: 0.85rem; border: 1px solid #ddd; font-family: monospace; width: 100%;">
                    </div>
                    <div class="form-group">
                        <label style="display: block; margin-bottom: 4px; font-weight: 700; font-size: 0.72rem; color: #0d3b38;">LONGITUDE</label>
                        <input type="text" class="form-control" id="loc-long" name="longitude" placeholder="110.364917" required oninput="updateMapFromInputs()" style="padding: 8px 12px; border-radius: 6px; font-size: 0.85rem; border: 1px solid #ddd; font-family: monospace; width: 100%;">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 10px;">
                    <div class="form-group">
                        <label style="display: block; margin-bottom: 4px; font-weight: 700; font-size: 0.72rem; color: #555;">RADIUS TOLERANSI (METER)</label>
                        <input type="number" class="form-control" id="loc-rad" name="radius_meter" value="100" min="10" max="5000" step="10" required oninput="updateMapFromInputs()" style="padding: 8px 12px; border-radius: 6px; font-size: 0.85rem; border: 1px solid #ddd; width: 100%;">
                    </div>
                    <div class="form-group">
                        <label style="display: block; margin-bottom: 4px; font-weight: 700; font-size: 0.72rem; color: #555;">STATUS TITIK LOKASI</label>
                        <select class="form-control" id="loc-status" name="is_aktif" style="padding: 8px 12px; border-radius: 6px; font-size: 0.85rem; border: 1px solid #ddd; width: 100%;">
                            <option value="1">Aktif (Dapat digunakan presensi pegawai)</option>
                            <option value="0">Nonaktif (Sembunyikan dari pegawai)</option>
                        </select>
                        <small style="color: #666; font-size: 0.65rem; display: block; margin-top: 3px;">Hanya lokasi 'Aktif' yang akan muncul di peta presensi user.</small>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="padding: 12px 22px; background: #f8f9fa; display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #eee;">
                <button type="button" class="btn-cancel" onclick="closeLocationModal()" style="padding: 7px 15px; border-radius: 6px; font-size: 0.8rem; border: 1px solid #ddd; background: white; cursor: pointer;">Batal</button>
                <button type="button" class="btn-save" style="background: #0d3b38; padding: 7px 16px; border-radius: 6px; font-size: 0.8rem;" onclick="saveLocationChanges()">Simpan Lokasi</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: TAMBAH / EDIT MESIN FINGERSPOT -->
<div id="mesinModal" class="modal-overlay" style="z-index: 1300;">
    <div class="modal-content" style="max-width: 450px;">
        <div class="modal-header" style="background: #3949ab;">
            <h4 id="mesinModalTitle" style="color: white; margin: 0;">Tambah Mesin Fingerspot</h4>
            <button class="btn-close-modal" onclick="closeMesinModal()" style="color: white;">&times;</button>
        </div>
        <div class="modal-body" style="padding: 20px;">
            <input type="hidden" id="mesin-id">
            <input type="hidden" id="mesin-nama"> <!-- Will be filled by API -->
            <div class="form-group">
                <label style="font-weight: 600; font-size: 0.8rem;">Silakan Masukkan Cloud ID Mesin</label>
                <div style="font-size: 0.7rem; color: #888; margin-bottom: 8px;">Dapatkan Cloud ID dari aplikasi Fingerspot Cloud Anda. Nama mesin akan terisi otomatis.</div>
                <input type="text" class="form-control" id="mesin-cloud" placeholder="C2697842932F1D25" style="padding: 10px; font-family: monospace; font-size: 0.9rem;">
            </div>
        </div>
        <div class="modal-footer" style="padding: 15px 20px; background: #f8f9fa;">
            <button class="btn-cancel" onclick="closeMesinModal()">Batal</button>
            <button class="btn-save" style="background: #3949ab;" onclick="saveMesinChanges()">Simpan Data Mesin</button>
        </div>
    </div>
</div>

<!-- Modal: Kategori Jam Kerja -->
<div id="jamKerjaModal" class="modal-overlay" style="z-index: 1300; background: rgba(0,0,0,0.3); backdrop-filter: blur(3px);">
    <div class="modal-content" style="max-width: 380px; border-radius: 10px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.15);">
        <div class="modal-header" style="background: linear-gradient(135deg, #0d3b38, #0a2e2c); color: white; padding: 12px 18px; border-bottom: none;">
            <h5 id="jamKerjaModalTitle" style="margin: 0; font-size: 0.95rem; font-weight: 600;"><i class="fas fa-business-time"></i> Kategori Jam Kerja</h5>
            <button class="btn-close-modal" onclick="closeJamKerjaModal()" style="color: white; font-size: 1.2rem;">&times;</button>
        </div>
        <form id="form-jam-kerja" style="background: white;">
            <input type="hidden" name="id_jam_kerja" id="jk-id">
            <div class="modal-body" style="padding: 15px 20px;">
                <div class="form-group" style="margin-bottom: 12px;">
                    <label style="display: block; margin-bottom: 4px; font-weight: 700; font-size: 0.7rem; color: #666;">NAMA KATEGORI</label>
                    <input type="text" name="nama_kategori" id="jk-nama" class="form-control" placeholder="Contoh: Shift Pagi..." required 
                           style="border-radius: 6px; padding: 8px 12px; font-size: 0.85rem;">
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                    <div class="form-group">
                        <label style="display: block; margin-bottom: 4px; font-weight: 700; font-size: 0.7rem; color: #0d3b38;">JAM MASUK</label>
                        <input type="time" name="jam_masuk" id="jk-masuk" class="form-control" required style="padding: 6px 10px; font-size: 0.85rem; border-radius: 6px;">
                    </div>
                    <div class="form-group">
                        <label style="display: block; margin-bottom: 4px; font-weight: 700; font-size: 0.7rem; color: #d32f2f;">JAM PULANG</label>
                        <input type="time" name="jam_pulang" id="jk-pulang" class="form-control" required style="padding: 6px 10px; font-size: 0.85rem; border-radius: 6px;">
                    </div>
                    <div class="form-group">
                        <label style="display: block; margin-bottom: 4px; font-weight: 700; font-size: 0.7rem; color: #888;">IST. MULAI</label>
                        <input type="time" name="istirahat_mulai" id="jk-istirahat-mulai" class="form-control" style="padding: 6px 10px; font-size: 0.85rem; border-radius: 6px;">
                    </div>
                    <div class="form-group">
                        <label style="display: block; margin-bottom: 4px; font-weight: 700; font-size: 0.7rem; color: #888;">IST. SELESAI</label>
                        <input type="time" name="istirahat_selesai" id="jk-istirahat-selesai" class="form-control" style="padding: 6px 10px; font-size: 0.85rem; border-radius: 6px;">
                    </div>
                </div>
                
                <div class="form-group" style="margin-bottom: 12px;">
                    <label style="display: block; margin-bottom: 6px; font-weight: 700; font-size: 0.7rem; color: #666;">HARI LIBUR (OPSIONAL)</label>
                    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 5px;">
                        <?php 
                            $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
                            foreach($days as $day):
                        ?>
                            <label style="display: flex; align-items: center; gap: 4px; font-size: 0.7rem; color: #555; cursor: pointer;">
                                <input type="checkbox" name="hari_libur[]" value="<?= $day ?>" class="jk-hari-libur"> <?= $day ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="form-group" style="background: #f8fcfb; padding: 10px 12px; border-radius: 6px; border: 1px dashed #0d3b38; display: flex; align-items: center; justify-content: space-between;">
                    <span style="font-size: 0.75rem; font-weight: 600; color: #0d3b38;">Set as Default</span>
                    <label class="switch-new" style="position: relative; display: inline-block; width: 36px; height: 18px; cursor: pointer; margin: 0;">
                        <input type="checkbox" name="is_default" id="jk-default" style="opacity: 0; width: 0; height: 0;">
                        <span class="slider-new" style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #ccc; transition: .4s; border-radius: 34px;"></span>
                    </label>
                </div>
                <style>
                    #jk-default:checked + .slider-new { background-color: #0d3b38; }
                    .slider-new:before {
                        position: absolute; content: ""; height: 12px; width: 12px; left: 3px; bottom: 3px;
                        background-color: white; transition: .4s; border-radius: 50%;
                    }
                    #jk-default:checked + .slider-new:before { transform: translateX(18px); }
                </style>
            </div>
            <div class="modal-footer" style="padding: 12px 20px; background: #fafafa; border-top: 1px solid #eee; display: flex; justify-content: flex-end; gap: 8px;">
                <button type="button" class="btn-save" style="background: #eee; color: #555; padding: 6px 15px; font-size: 0.8rem; border: 1px solid #ddd; box-shadow: none;" onclick="closeJamKerjaModal()">Batal</button>
                <button type="submit" class="btn-save" style="background: #0d3b38; padding: 6px 20px; font-size: 0.8rem;">Simpan Kategori</button>
            </div>
        </form>
    </div>
</div>

<script>
function openJamKerjaModal(data = null) {
    const modal = document.getElementById('jamKerjaModal');
    const title = document.getElementById('jamKerjaModalTitle');
    const form = document.getElementById('form-jam-kerja');
    
    form.reset();
    document.getElementById('jk-id').value = '';
    
    if (data) {
        title.innerHTML = '<i class="fas fa-edit"></i> Edit Kategori Jam Kerja';
        document.getElementById('jk-id').value = data.id;
        document.getElementById('jk-nama').value = data.nama_kategori;
        document.getElementById('jk-masuk').value = data.jam_masuk.substring(0, 5);
        document.getElementById('jk-pulang').value = data.jam_pulang.substring(0, 5);
        document.getElementById('jk-istirahat-mulai').value = data.istirahat_mulai ? data.istirahat_mulai.substring(0, 5) : '';
        document.getElementById('jk-istirahat-selesai').value = data.istirahat_selesai ? data.istirahat_selesai.substring(0, 5) : '';
        document.getElementById('jk-default').checked = (data.is_default == 1);

        // Reset and Set Holiday Checkboxes
        const holidays = data.hari_libur ? data.hari_libur.split(',') : [];
        document.querySelectorAll('.jk-hari-libur').forEach(cb => {
            cb.checked = holidays.includes(cb.value);
        });
    } else {
        title.innerHTML = '<i class="fas fa-plus"></i> Tambah Kategori Jam Kerja';
        document.querySelectorAll('.jk-hari-libur').forEach(cb => cb.checked = false);
    }
    
    modal.style.display = 'flex';
    modal.style.alignItems = 'center';
    modal.style.justifyContent = 'center';
}

function closeJamKerjaModal() {
    document.getElementById('jamKerjaModal').style.display = 'none';
}

document.getElementById('form-jam-kerja').onsubmit = function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    
    fetch('index.php?url=dashboard/save_jam_kerja', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(res => {
        if (res.success) {
            showAlert('Berhasil', res.message, 'success');
            setTimeout(() => window.location.reload(), 1000);
        } else {
            showAlert('Gagal', res.message, 'error');
        }
    })
    .catch(err => showAlert('Error', 'Terjadi kesalahan sistem.', 'error'));
};

function confirmDeleteJamKerja(id, name) {
    showConfirm('Hapus Kategori', `Apakah Anda yakin ingin menghapus kategori jam kerja "${name}"?`, function() {
        fetch(`index.php?url=dashboard/delete_jam_kerja/${id}`)
        .then(response => response.json())
        .then(res => {
            if (res.success) {
                showAlert('Terhapus', res.message, 'success');
                setTimeout(() => window.location.reload(), 1000);
            } else {
                showAlert('Gagal', res.message, 'error');
            }
        });
    });
}

/**
 * MASTER UNIT SECTION
 */
// openUnitModal & closeUnitModal ada di public/js/global-sdm.js

function handleUnitSubmit(e) {
    e.preventDefault();
    const form = document.getElementById('form-unit');
    const formData = new FormData(form);
    
    fetch(getBaseUrl() + 'index.php?url=dashboard/save_unit', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            closeUnitModal();
            // Ensure we stay on kamus page and unit tab
            sessionStorage.setItem('activePage', 'kamus');
            sessionStorage.setItem('activeKamusTab', 'kamus-unit');
            
            showAlert('Berhasil', res.message, 'success');
            setTimeout(() => window.location.reload(), 1000);
        } else {
            showAlert('Gagal', res.message, 'error');
        }
    })
    .catch(err => {
        console.error(err);
        showAlert('Error', 'Gagal memproses data unit.', 'error');
    });
    return false;
}

function filterUnitTable() {
    const searchVal = document.getElementById('filter-unit-search').value.toLowerCase();
    const parentVal = document.getElementById('filter-unit-parent').value.toLowerCase();
    const rows = document.querySelectorAll('#kamus-unit-body tr');
    
    rows.forEach(row => {
        const text = row.innerText.toLowerCase();
        // Kolom Parent (Induk) ada di index 2
        const parentCell = row.cells[2] ? row.cells[2].innerText.toLowerCase() : '';
        
        const matchesSearch = text.includes(searchVal);
        const matchesParent = parentVal === '' || parentCell.includes(parentVal);
        
        if (matchesSearch && matchesParent) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function filterJabatanTable() {
    const searchVal = document.getElementById('filter-jabatan-search').value.toLowerCase();
    const levelVal = document.getElementById('filter-jabatan-level').value;
    const rows = document.querySelectorAll('#kamus-jabatan-body tr');
    
    rows.forEach(row => {
        const text = row.innerText.toLowerCase();
        // Level hirarki ada di kolom ke-3 (index 2)
        const levelCell = row.cells[2] ? row.cells[2].innerText : '';
        
        const matchesSearch = text.includes(searchVal);
        const matchesLevel = levelVal === '' || levelCell.includes(levelVal);
        
        if (matchesSearch && matchesLevel) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function deleteUnit(id, name) {
    showConfirm('Hapus Unit', `Yakin ingin menghapus unit "${name}"?`, function() {
        fetch(getBaseUrl() + 'index.php?url=dashboard/delete_unit/' + id, { method: 'POST' })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                showAlert('Berhasil', res.message, 'success');
                setTimeout(() => window.location.reload(), 1000);
            } else {
                showAlert('Gagal', res.message, 'error');
            }
        });
    });
}

/**
 * MASTER JABATAN SECTION
 */
// openJabatanModal & closeJabatanModal ada di public/js/global-sdm.js

function handleJabatanSubmit(e) {
    e.preventDefault();
    const form = document.getElementById('form-jabatan');
    const formData = new FormData(form);
    
    // Debug: log what's being sent
    console.log('Jabatan form submit - id_jabatan:', formData.get('id_jabatan'));
    console.log('Jabatan form submit - nama_jabatan:', formData.get('nama_jabatan'));
    console.log('Jabatan form submit - level_hirarki:', formData.get('level_hirarki'));
    
    const url = getBaseUrl() + 'index.php?url=dashboard/save_jabatan';
    console.log('Posting to:', url);
    
    fetch(url, {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(text => {
        console.log('Server response raw:', text);
        const res = JSON.parse(text);
        if (res.success) {
            closeJabatanModal();
            // Ensure we stay on kamus page and jabatan tab
            sessionStorage.setItem('activePage', 'kamus');
            sessionStorage.setItem('activeKamusTab', 'kamus-jabatan');
            
            showAlert('Berhasil', res.message, 'success');
            setTimeout(() => window.location.reload(), 1000);
        } else {
            showAlert('Gagal', res.message, 'error');
        }
    })
    .catch(err => {
        console.error('Jabatan save error:', err);
        showAlert('Error', 'Terjadi kesalahan koneksi ke server.', 'error');
    });
    return false;
}

function confirmDeleteJabatan(id, name) {
    showConfirm('Hapus Jabatan', `Apakah Anda yakin ingin menghapus jabatan atau kategori "${name}"?`, function() {
        fetch(`index.php?url=dashboard/delete_jabatan/${id}`, { method: 'POST' })
        .then(response => response.json())
        .then(res => {
            if (res.success) {
                showAlert('Terhapus', res.message, 'success');
                setTimeout(() => window.location.reload(), 1000);
            } else {
                showAlert('Gagal', res.message, 'error');
            }
        });
    });
}
</script>

<!-- MODAL IMPORT EXCEL PEGAWAI -->
<div id="importExcelModal" class="modal-overlay">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header" style="background: linear-gradient(135deg, #14544f, #1b5e20);">
            <h4><i class="fas fa-file-excel" style="margin-right: 8px;"></i> Import Data Pegawai</h4>
            <button class="btn-close-modal" onclick="closeImportModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div style="text-align: center; margin-bottom: 20px; padding: 15px; background: #f1f8e9; border-radius: 10px; border: 1px dashed #81c784;">
                <p style="font-size: 0.75rem; color: #388e3c; margin-bottom: 15px;">Gunakan template standar agar data terbaca dengan benar oleh sistem.</p>
                <a href="index.php?url=dashboard/downloadTemplateExcel" target="_blank" class="btn-cancel" style="display: inline-flex; align-items: center; gap: 8px; background: white; color: #14544f; border: 1px solid #81c784; text-decoration: none; padding: 8px 15px;">
                    <i class="fas fa-file-excel"></i> Download Template Excel
                </a>
            </div>

            <div class="form-group">
                <label>Pilih File Excel (.xlsx / .xls)</label>
                <div style="border: 2px dashed #ddd; padding: 30px; border-radius: 10px; text-align: center; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.borderColor='var(--primary)'" onmouseout="this.style.borderColor='#ddd'" onclick="document.getElementById('importFile').click()">
                    <i class="fas fa-file-excel fa-3x" style="color: #ccc; margin-bottom: 10px;"></i>
                    <p id="fileNameDisplay" style="font-size: 0.8rem; color: #666; margin: 0;">Klik untuk pilih file atau seret ke sini</p>
                    <input type="file" id="importFile" style="display: none;" accept=".xlsx,.xls,.csv" onchange="handleFileSelect(this)">
                </div>
            </div>
            
            <div id="importProgress" style="display: none; margin-top: 20px;">
                <div style="height: 10px; background: #eee; border-radius: 5px; overflow: hidden; margin-bottom: 5px;">
                    <div id="progressBar" style="width: 0%; height: 100%; background: #14544f; transition: width 0.3s;"></div>
                </div>
                <p id="progressStatus" style="font-size: 0.65rem; color: #888; text-align: center;">Menyiapkan data...</p>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn-cancel" onclick="closeImportModal()">Batal</button>
            <button class="btn-save" id="btnImportAction" style="background: #14544f;" onclick="processImport()" disabled>
                <i class="fas fa-upload"></i> Proses Import Data
            </button>
        </div>
    </div>
</div>

<!-- MODAL SUMMARY IMPORT -->
<div id="importSummaryModal" class="modal-overlay" style="z-index: 2000; display: none;">
    <div class="modal-content" style="max-width: 600px; border-radius: 15px; overflow: hidden;">
        <div class="modal-header" id="summaryHeader" style="background: #4caf50; color: white; padding: 20px;">
            <div style="display: flex; align-items: center; gap: 15px;">
                <div id="summaryIcon" style="font-size: 2.5rem;"><i class="fas fa-check-circle"></i></div>
                <div>
                    <h3 style="margin: 0; font-size: 1.2rem;">Hasil Import Data</h3>
                    <p id="summarySubtitle" style="margin: 0; font-size: 0.8rem; opacity: 0.9;">Proses selesai dilaksanakan</p>
                </div>
            </div>
            <button class="btn-close-modal" onclick="closeImportSummary()" style="color: white; opacity: 0.8;">&times;</button>
        </div>
        <div class="modal-body" style="padding: 25px; background: white;">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 25px;">
                <div style="background: #e4f1ef; padding: 15px; border-radius: 10px; text-align: center; border: 1px solid #c8e6c9;">
                    <div style="font-size: 1.5rem; font-weight: 800; color: #14544f;" id="summarySuccessCount">0</div>
                    <div style="font-size: 0.7rem; font-weight: 600; color: #4caf50; text-transform: uppercase;">Berhasil</div>
                </div>
                <div style="background: #ffebee; padding: 15px; border-radius: 10px; text-align: center; border: 1px solid #ffcdd2;">
                    <div style="font-size: 1.5rem; font-weight: 800; color: #c62828;" id="summaryFailCount">0</div>
                    <div style="font-size: 0.7rem; font-weight: 600; color: #e53935; text-transform: uppercase;">Gagal</div>
                </div>
            </div>

            <div id="summaryDetailsList" style="display: none;">
                <h5 style="font-size: 0.85rem; margin-bottom: 10px; color: #444;"><i class="fas fa-exclamation-triangle" style="color: #fbc02d;"></i> Catatan Kegagalan:</h5>
                <div id="errorContainer" style="max-height: 200px; overflow-y: auto; background: #fafafa; border: 1px solid #eee; border-radius: 8px; padding: 10px;">
                    <!-- Error list here -->
                </div>
            </div>
        </div>
        <div class="modal-footer" style="padding: 20px; background: #f8f9fa; border-top: 1px solid #eee; display: flex; justify-content: flex-end;">
            <button class="btn-save" style="background: #333; padding: 10px 30px; border-radius: 8px; font-weight: 600;" onclick="closeImportSummary(true)">Selesai & Muat Ulang</button>
        </div>
    </div>
</div>
<!-- MODAL MASTER UNIT KERJA -->
<div id="unitModal" class="modal-overlay" style="z-index: 1300; background: rgba(0,0,0,0.3); backdrop-filter: blur(3px);">
    <div class="modal-content" style="max-width: 550px; border-radius: 12px; overflow: hidden; box-shadow: 0 15px 35px rgba(0,0,0,0.2);">
        <div class="modal-header" style="background: linear-gradient(135deg, #1a237e, #0d47a1); color: white; padding: 15px 20px;">
            <h4 style="margin: 0; font-size: 1rem; font-weight: 600;"><i class="fas fa-sitemap"></i> Form Master Unit Kerja</h4>
            <button class="btn-close-modal" onclick="closeUnitModal()" style="color: white; font-size: 1.2rem;">&times;</button>
        </div>
        <form id="form-unit" method="post" onsubmit="handleUnitSubmit(event)" action="#">
            <input type="hidden" name="id_unit" id="unit-id">
            <div class="modal-body" style="padding: 20px;">
                <div class="section-divider" style="margin-top: 0;">
                    <i class="fas fa-info-circle"></i> Identitas Unit
                </div>
                <div class="form-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label style="font-weight: 700; font-size: 0.7rem; color: #555;">KODE UNIT</label>
                        <input type="text" name="kode_unit" id="unit-kode" class="form-control" placeholder="Contoh: PRODI-PAI" style="padding: 10px; border-radius: 8px;">
                    </div>
                    <div class="form-group">
                        <label style="font-weight: 700; font-size: 0.7rem; color: #555;">KATEGORI UNIT</label>
                        <select name="level_unit" id="unit-lv" class="form-control" style="padding: 10px; border-radius: 8px;">
                            <option value="Institusi">Institusi (Pusat)</option>
                            <option value="Rumpun">Wakil Ketua (Rumpun)</option>
                            <option value="Unit Kerja" selected>Unit Kerja / Prodi / Lembaga</option>
                            <option value="UPT">Unit Pelaksana Teknis</option>
                        </select>
                    </div>
                </div>
                <div class="form-group" style="margin-top: 15px;">
                    <label style="font-weight: 700; font-size: 0.7rem; color: #555;">NAMA UNIT KERJA</label>
                    <input type="text" name="nama_unit" id="unit-nama" class="form-control" placeholder="Nama Lengkap Unit" required style="padding: 10px; border-radius: 8px;">
                </div>

                <div class="section-divider" style="margin-top: 25px;">
                    <i class="fas fa-link"></i> Relasi Hirarki (Parenting)
                </div>
                <div class="form-group">
                    <label style="font-weight: 700; font-size: 0.7rem; color: #555;">PARENT UNIT (INDUK ORGANISASI)</label>
                    <select name="parent_id" id="unit-parent" class="form-control" style="padding: 10px; border-radius: 8px; border: 1.5px solid #e4f1ef;">
                        <option value="">-- Tanpa Induk (Top Level) --</option>
                        <?php foreach($unit_list as $pl): ?>
                            <option value="<?= $pl['id_unit'] ?>"><?= htmlspecialchars($pl['nama_unit']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p style="font-size: 0.65rem; color: #888; margin-top: 5px; line-height: 1.4;">
                        <i class="fas fa-lightbulb" style="color: #ffc107;"></i> Menentukan alur koordinasi di dalam struktur STITMA.
                    </p>
                </div>
            </div>
            <div class="modal-footer" style="padding: 15px 20px; border-top: 1px solid #eee; display: flex; justify-content: flex-end; gap: 10px; background: #fafafa;">
                <button type="button" class="btn-cancel" onclick="closeUnitModal()" style="border-radius: 6px; padding: 8px 15px;">Batal</button>
                <button type="submit" class="btn-save" style="border-radius: 6px; padding: 8px 25px; background: #1a237e;">Simpan Unit</button>
            </div>
        </form>
    </div>
</div>
<!-- MODAL MASTER JABATAN -->
<div id="jabatanModal" class="modal-overlay" style="z-index: 1300; background: rgba(0,0,0,0.3); backdrop-filter: blur(3px);">
    <div class="modal-content" style="max-width: 400px; border-radius: 12px; overflow: hidden; box-shadow: 0 15px 35px rgba(0,0,0,0.2);">
        <div class="modal-header" style="background: linear-gradient(135deg, #444, #222); color: white; padding: 15px 20px;">
            <h4 id="jabatanModalTitle" style="margin: 0; font-size: 1rem; font-weight: 600;"><i class="fas fa-id-card-clip"></i> Tambah Kategori Jabatan</h4>
            <button class="btn-close-modal" onclick="closeJabatanModal()" style="color: white; font-size: 1.2rem;">&times;</button>
        </div>
        <form id="form-jabatan" method="post" onsubmit="handleJabatanSubmit(event)" action="#">
            <input type="hidden" name="id_jabatan" id="jab-id">
            <div class="modal-body" style="padding: 20px;">
                <div class="form-group" style="margin-bottom: 15px;">
                    <label style="font-weight: 700; font-size: 0.75rem; color: #555; text-transform: uppercase;">Nama Jabatan</label>
                    <input type="text" name="nama_jabatan" class="form-control" id="jab-name" placeholder="Contoh: Koordinator Akademik" required style="padding: 10px; border-radius: 8px;">
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="font-weight: 700; font-size: 0.75rem; color: #555; text-transform: uppercase;">Level Hirarki</label>
                    <select name="level_hirarki" id="jab-lv" class="form-control" style="padding: 10px; border-radius: 8px;">
                        <option value="1">Level 1 (Top Management)</option>
                        <option value="2">Level 2 (Middle Management I)</option>
                        <option value="3">Level 3 (Middle Management II)</option>
                        <option value="4" selected>Level 4 (Staff)</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label style="font-weight: 700; font-size: 0.75rem; color: #555; text-transform: uppercase;">Jobdesk / Tupoksi Utama</label>
                    <textarea name="tupoksi_template" id="jab-tupoksi" class="form-control" rows="4" placeholder="Tuliskan butir-butir tugas standar untuk jabatan ini..." style="border-radius: 8px; font-size: 0.85rem; padding: 10px;"></textarea>
                    <p style="font-size: 0.65rem; color: #999; margin-top: 8px; line-height: 1.4;">
                        <i class="fas fa-circle-info"></i> Teks ini menjadi acuan dasar bagi setiap pegawai yang memegang jabatan ini.
                    </p>
                </div>
            </div>
            <div class="modal-footer" style="background: #fcfcfc; padding: 15px 20px; border-top: 1px solid #eee; display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn-cancel" onclick="closeJabatanModal()" style="padding: 8px 15px; border-radius: 6px;">Batal</button>
                <button type="submit" class="btn-save" style="background: #333; padding: 8px 25px; border-radius: 6px; font-weight: 600;">Simpan Jabatan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL ACTION: KOREKSI PRESENSI -->
<div id="presenceModal" class="modal-overlay">
    <div class="modal-content" style="max-width: 450px;">
        <div class="modal-header">
            <h4><i class="fas fa-user-clock"></i> Koreksi Presensi</h4>
            <button class="btn-close-modal" onclick="closePresenceModal()">&times;</button>
        </div>
        <form id="form-koreksi-presensi">
            <div class="modal-body">
                <input type="hidden" name="id_pegawai" id="pres-id-pegawai">
                <input type="hidden" name="tgl_presensi" id="pres-tgl">
                
                <p style="font-size: 0.75rem; color: #888; margin-bottom: 15px;">Koreksi manual untuk pegawai: <strong id="presence-pegawai-name" style="color: #333;">-</strong></p>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Jam Masuk</label>
                        <input type="time" name="jam_masuk" id="pres-masuk" class="form-control" value="08:00">
                    </div>
                    <div class="form-group">
                        <label>Jam Pulang</label>
                        <input type="time" name="jam_pulang" id="pres-pulang" class="form-control" value="16:00">
                    </div>
                </div>
                <div class="form-group">
                    <label>Status Kehadiran</label>
                    <select name="status_kehadiran" id="pres-status" class="form-control" onchange="handlePresenceStatusChange(this.value)">
                        <option value="Hadir">Hadir</option>
                        <option value="Dinas Luar">Dinas Luar</option>
                        <option value="Izin">Izin</option>
                        <option value="Cuti">Cuti</option>
                        <option value="Alpha">Alpha</option>
                    </select>
                    <small id="pres-status-hint" style="display: none; font-size: 0.72rem; color: #0d3b38; margin-top: 5px; line-height: 1.3;"></small>
                </div>
                <div class="form-group">
                    <label>Alasan Koreksi</label>
                    <select name="alasan" id="pres-alasan" class="form-control">
                        <option value="Lupa Absen">Lupa Absen</option>
                        <option value="Kendala Perangkat / Sistem">Kendala Perangkat / Sistem</option>
                        <option value="Tugas Luar">Tugas Luar</option>
                        <option value="WFH / Penugasan Khusus">WFH / Penugasan Khusus</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Catatan Admin</label>
                    <textarea name="catatan_admin" id="pres-catatan" class="form-control" rows="2" placeholder="Tulis catatan tambahan jika perlu..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closePresenceModal()">Batal</button>
                <button type="submit" class="btn-save">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: DETAIL KONTROL SESI PENILAIAN -->
<div id="evaluationDetailModal" class="modal-overlay" style="z-index: 1400;">
    <div class="modal-content" style="max-width: 900px;">
        <div class="modal-header" style="background: linear-gradient(135deg, var(--primary-dark), #0a2e2c);">
            <h4 style="color: white; margin: 0;"><i class="fas fa-sliders-h" style="margin-right: 10px;"></i> Detail Kontrol Sesi: <span id="detail-session-name">Sesi Penilaian</span></h4>
            <button class="btn-close-modal" onclick="closeEvaluationDetailModal()" style="color: white;">&times;</button>
        </div>
        <div class="tabs-navigation" style="padding: 0 20px; background: #f8f9fa; border-bottom: 1px solid #eee; display: flex; gap: 20px;">
            <div class="tab-item active" onclick="switchEvalModalTab('unit-akses', this)" style="cursor: pointer; padding: 12px 5px; font-size: 0.8rem; font-weight: 600; color: var(--primary); border-bottom: 3px solid var(--primary);">
                <i class="fas fa-building-circle-check"></i> Unit & Akses
            </div>
            <div class="tab-item" onclick="switchEvalModalTab('instrumen-soal', this)" style="cursor: pointer; padding: 12px 5px; font-size: 0.8rem; font-weight: 600; color: #888;">
                <i class="fas fa-list-check"></i> Instrumen Soal (Pertanyaan)
            </div>
        </div>

        <div class="modal-body" style="padding-top: 20px;">
            <!-- Tab 1: Unit & Akses -->
            <div id="eval-tab-unit-akses" class="eval-modal-tab-content">
                <div style="background: #fdfae6; border: 1px solid #f9eb8e; padding: 15px; border-radius: 8px; margin-bottom: 20px; display: flex; align-items: center; gap: 15px;">
                    <i class="fas fa-circle-exclamation fa-2x" style="color: #fbc02d;"></i>
                    <div style="font-size: 0.8rem; color: #7b6500;">
                        <strong>Pusat Kendali:</strong> Di sini Anda dapat membuka atau menutup akses pengisian penilaian untuk masing-masing unit secara spesifik.
                    </div>
                </div>

                <div class="table-container" style="max-height: 400px; overflow-y: auto;">
                    <table class="custom-table" style="font-size: 0.8rem;">
                        <thead>
                            <tr>
                                <th>Unit Kerja</th>
                                <th class="text-center">Target SDM</th>
                                <th class="text-center">Progress</th>
                                <th class="text-center">Status Akses</th>
                                <th class="text-center">Aksi Kendali</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Program Studi PAI</strong></td>
                                <td class="text-center">12 Orang</td>
                                <td class="text-center">8 / 12 (66%)</td>
                                <td class="text-center"><span class="badge bg-green">Terbuka</span></td>
                                <td class="text-center">
                                    <button class="btn-cancel" style="padding: 5px 10px; font-size: 0.7rem; background: #ffebee; color: #ef5350;" onclick="showAlert('Akses Ditutup', 'Akses penilaian ditutup.', 'warning')">
                                        <i class="fas fa-lock"></i> Tutup Penilaian
                                    </button>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Bagian Administrasi Akademik</strong></td>
                                <td class="text-center">5 Orang</td>
                                <td class="text-center">5 / 5 (100%)</td>
                                <td class="text-center"><span class="badge" style="background: #eee; color: #888;">Ditutup</span></td>
                                <td class="text-center">
                                    <button class="btn-save" style="padding: 5px 10px; font-size: 0.7rem; background: #e4f1ef; color: #14544f;" onclick="showAlert('Akses Dibuka', 'Akses penilaian dibuka.', 'success')">
                                        <i class="fas fa-lock-open"></i> Buka Penilaian
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab 2: Instrumen Soal -->
            <div id="eval-tab-instrumen-soal" class="eval-modal-tab-content" style="display: none;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <div class="section-divider" style="margin: 0;"><i class="fas fa-list-check"></i> Daftar Instrumen Penilaian Sesi Ini</div>
                    <button class="btn-save" style="font-size: 0.75rem;" onclick="showAlert('Tambah Soal', 'Membuka library soal untuk ditambahkan ke sesi ini...', 'info')">
                        <i class="fas fa-plus"></i> Tambah Soal dari Library
                    </button>
                </div>

                <div style="display: flex; flex-direction: column; gap: 10px; max-height: 450px; overflow-y: auto; padding-right: 5px;">
                    <!-- Library Question Item -->
                    <div style="padding: 12px; border: 1px solid #eee; border-radius: 8px; display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <div style="font-weight: 600; font-size: 0.8rem;">1. Kedisiplinan: Tingkat kehadiran dalam rapat unit.</div>
                            <div style="font-size: 0.7rem; color: #888;">Bobot: 25% | Skala: 1-5</div>
                        </div>
                        <div style="display: flex; gap: 5px;">
                            <button class="action-btn" title="Edit Bobot" onclick="showAlert('Konfigurasi Bobot', 'Membuka pengaturan bobot nilai untuk soal ini...', 'info')"><i class="fas fa-weight-hanging"></i></button>
                            <button class="action-btn" style="color: #ef5350;" title="Hapus dari Sesi" onclick="showConfirm('Hapus Soal', 'Keluarkan soal ini dari sesi penilaian?', () => showAlert('Soal dihapus dari sesi', 'success'), 'danger')"><i class="fas fa-minus-circle"></i></button>
                        </div>
                    </div>

                    <div style="padding: 12px; border: 1px solid #eee; border-radius: 8px; display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <div style="font-weight: 600; font-size: 0.8rem;">2. Kedisiplinan: Kepatuhan deadline laporan mingguan.</div>
                            <div style="font-size: 0.7rem; color: #888;">Bobot: 25% | Skala: 1-5</div>
                        </div>
                        <div style="display: flex; gap: 5px;">
                            <button class="action-btn" onclick="showAlert('Konfigurasi Bobot', 'Membuka pengaturan bobot nilai...', 'info')"><i class="fas fa-weight-hanging"></i></button>
                            <button class="action-btn" style="color: #ef5350;" onclick="showConfirm('Hapus Soal', 'Keluarkan soal dari sesi?', () => showAlert('Soal dihapus', 'success'), 'danger')"><i class="fas fa-minus-circle"></i></button>
                        </div>
                    </div>

                    <div style="padding: 12px; border: 1px solid #eee; border-radius: 8px; display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <div style="font-weight: 600; font-size: 0.8rem;">3. Kompetensi: Kualitas hasil pekerjaan teknis.</div>
                            <div style="font-size: 0.7rem; color: #888;">Bobot: 50% | Skala: 1-5</div>
                        </div>
                        <div style="display: flex; gap: 5px;">
                            <button class="action-btn" onclick="showAlert('Konfigurasi Bobot', 'Membuka pengaturan bobot nilai...', 'info')"><i class="fas fa-weight-hanging"></i></button>
                            <button class="action-btn" style="color: #ef5350;" onclick="showConfirm('Hapus Soal', 'Keluarkan soal dari sesi?', () => showAlert('Soal dihapus', 'success'), 'danger')"><i class="fas fa-minus-circle"></i></button>
                        </div>
                    </div>
                </div>

                <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #eee; text-align: right;">
                    <span style="font-size: 0.8rem; font-weight: 700; color: var(--primary-dark);">Total Bobot: 100%</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: FORM PEMBUKAAN SESI PENILAIAN -->
<div id="sessionFormModal" class="modal-overlay" style="z-index: 1500;">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header" style="background: linear-gradient(135deg, var(--primary), var(--primary-dark));">
            <h4 id="sessionModalTitle" style="color: white; margin: 0;"><i class="fas fa-calendar-plus"></i> Buka Sesi Penilaian Baru</h4>
            <button class="btn-close-modal" onclick="closeSessionFormModal()" style="color: white;">&times;</button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label>Nama Sesi / Pembukaan</label>
                <input type="text" class="form-control" placeholder="Contoh: Penilaian Kinerja Ganjil 2026">
            </div>
            <div class="form-grid" style="grid-template-columns: 1fr 1fr; margin-top: 15px;">
                <div class="form-group">
                    <label>Kategori</label>
                    <select class="form-control">
                        <option>Reguler (Berkala)</option>
                        <option>Insidental</option>
                        <option>Khusus</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Periode</label>
                    <input type="text" class="form-control" placeholder="Mar - Jun 2026">
                </div>
            </div>
            <div class="form-grid" style="grid-template-columns: 1fr 1fr; margin-top: 15px;">
                <div class="form-group">
                    <label>Tgl. Mulai</label>
                    <input type="date" class="form-control">
                </div>
                <div class="form-group">
                    <label>Tgl. Selesai</label>
                    <input type="date" class="form-control">
                </div>
            </div>
            <div class="form-group" style="margin-top: 15px;">
                <label style="display: flex; justify-content: space-between; align-items: center;">
                    Target Unit
                    <label style="font-size: 0.65rem; color: var(--primary); font-weight: 600; margin: 0; cursor: pointer;">
                        <input type="checkbox" id="selectAllUnits" style="vertical-align: middle; margin-right: 4px;" onclick="toggleAllUnits(this)"> Pilih Semua
                    </label>
                </label>
                <div style="max-height: 150px; overflow-y: auto; border: 1px solid #ddd; border-radius: 6px; padding: 10px; background: #fafafa;">
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <?php foreach ($unit_list as $unit): ?>
                            <label style="font-size: 0.75rem; font-weight: 500; display: flex; align-items: center; gap: 8px; cursor: pointer; color: #555;">
                                <input type="checkbox" name="unit[]" class="unit-checkbox" value="<?= $unit['id_unit']; ?>"> <?= $unit['nama_unit']; ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <small style="color: #888; font-size: 0.7rem; margin-top: 5px; display: block;">Centang unit yang akan diikutkan dalam sesi penilaian ini.</small>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn-cancel" onclick="closeSessionFormModal()">Batal</button>
            <button class="btn-save" onclick="showAlert('Sesi Berhasil Disimpan', 'Sesi penilaian baru telah dibuat dan siap dikonfigurasi.', 'success'); closeSessionFormModal()">Simpan Sesi</button>
        </div>
    </div>
</div>

<script>
    console.log("Debug: section-kamus exists?", !!document.getElementById("section-kamus"));

    /**
     * LAPORAN & REKAPITULASI LOGIC
     */
    let currentLaporanTab = 'kehadiran';

    function switchLaporanTab(tab, btn) {
        currentLaporanTab = tab;
        document.querySelectorAll('.laporan-tab-content').forEach(c => c.style.display = 'none');
        document.getElementById('laporan-tab-' + tab).style.display = 'block';
        
        const nav = btn.parentElement;
        nav.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');

        // Reset table bodies if needed or auto-fetch
    }

    function fetchReportData() {
        const month = document.getElementById('filter-laporan-bulan').value;
        const year = document.getElementById('filter-laporan-tahun').value;
        const unit = document.getElementById('filter-laporan-unit').value;
        const search = document.getElementById('filter-laporan-search').value;

        showLoading();
        const baseUrl = typeof getBaseUrl === 'function' ? getBaseUrl() : '';
        fetch(`${baseUrl}index.php?url=dashboard/get_report_data&tab=${encodeURIComponent(currentLaporanTab)}&month=${encodeURIComponent(month)}&year=${encodeURIComponent(year)}&unit=${encodeURIComponent(unit)}&search=${encodeURIComponent(search)}`)
            .then(async (res) => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(res => {
                hideLoading();
                if (res.success) {
                    if (currentLaporanTab === 'kehadiran') {
                        renderPresenceReport(res.data, res.days_in_month || 30);
                    } else {
                        renderEvaluationReport(res.data);
                    }
                } else {
                    showAlert('Gagal', res.message || 'Gagal memuat data laporan.', 'error');
                }
            })
            .catch(err => {
                hideLoading();
                console.error('Report error:', err);
                showAlert('Error', 'Terjadi kesalahan sistem.', 'error');
            });
    }

    function renderPresenceReport(data, daysInMonth) {
        const tbody = document.getElementById('laporan-presence-body');
        const monthSelect = document.getElementById('filter-laporan-bulan');
        const monthText = monthSelect.options[monthSelect.selectedIndex].text;
        const year = document.getElementById('filter-laporan-tahun').value;
        
        // Update Section Title
        document.querySelector('#laporan-tab-kehadiran .section-divider').innerHTML = 
            `<i class="fas fa-calendar-check"></i> Rekapitulasi Presensi: ${monthText} ${year}`;

        if (data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center">Data tidak ditemukan.</td></tr>';
            return;
        }

        let tHadir = 0, tIzin = 0, tCuti = 0, tAlpha = 0;
        
        tbody.innerHTML = data.map(row => {
            const h = parseInt(row.count_hadir || 0);
            const i = parseInt(row.count_izin || 0);
            const c = parseInt(row.count_cuti || 0);
            const a = parseInt(row.count_alpha || 0);
            
            tHadir += h; tIzin += i; tCuti += c; tAlpha += a;

            const totalTarget = daysInMonth;
            const percent = totalTarget > 0 ? Math.round((h / totalTarget) * 100) : 0;
            const badgeClass = percent >= 90 ? 'bg-green' : (percent >= 75 ? 'bg-blue' : 'bg-red');

            return `
                <tr>
                    <td><strong>${row.nama_lengkap}</strong><div style="font-size: 0.65rem; color: #888;">${row.nip}</div></td>
                    <td class="text-center">${row.nama_unit || '-'}</td>
                    <td class="text-center" style="color: #14544f; font-weight: 700;">${h}</td>
                    <td class="text-center">${i}</td>
                    <td class="text-center">${c}</td>
                    <td class="text-center">${a}</td>
                    <td class="text-center"><span class="badge ${badgeClass}">${percent}%</span></td>
                </tr>
            `;
        }).join('');

        // Append Total Row
        tbody.innerHTML += `
            <tr style="background: #f8f9fa; font-weight: bold; border-top: 2px solid #eee;">
                <td colspan="2" class="text-center" style="letter-spacing: 1px;">TOTAL KESELURUHAN</td>
                <td class="text-center" style="color: #14544f;">${tHadir} Hari</td>
                <td class="text-center">${tIzin} Hari</td>
                <td class="text-center">${tCuti} Hari</td>
                <td class="text-center" style="color: #c62828;">${tAlpha} Hari</td>
                <td class="text-center">-</td>
            </tr>
        `;
    }

    function renderEvaluationReport(data) {
        const tbody = document.getElementById('laporan-evaluation-body');
        if (data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center">Data tidak ditemukan atau belum ada sesi penilaian.</td></tr>';
            return;
        }
        tbody.innerHTML = data.map(row => {
            const score = parseFloat(row.final_score).toFixed(2);
            let predikat = 'Kurang';
            let badgeStyle = 'background: #ffebee; color: #c62828;';

            if (score >= 90) { predikat = 'Istimewa'; badgeStyle = 'background: #e4f1ef; color: #14544f; border: 1px solid #14544f;'; }
            else if (score >= 80) { predikat = 'Sangat Baik'; badgeStyle = 'background: #e4f1ef; color: #14544f;'; }
            else if (score >= 70) { predikat = 'Baik'; badgeStyle = 'background: #e4f1ef; color: #14544f;'; }
            else if (score >= 60) { predikat = 'Cukup'; badgeStyle = 'background: #fff3e0; color: #ef6c00;'; }

            return `
                <tr>
                    <td><strong>${row.nama_lengkap}</strong></td>
                    <td class="text-center">${row.nama_unit || '-'}</td>
                    <td class="text-center">${parseFloat(row.avg_kedisiplinan || 0).toFixed(1)}</td>
                    <td class="text-center">${parseFloat(row.avg_kompetensi || 0).toFixed(1)}</td>
                    <td class="text-center">${parseFloat(row.avg_loyalitas || 0).toFixed(1)}</td>
                    <td class="text-center" style="font-size: 0.9rem; color: var(--primary-dark);"><strong>${score}</strong></td>
                    <td class="text-center"><span class="badge" style="${badgeStyle}">${predikat}</span></td>
                </tr>
            `;
        }).join('');
    }

    function exportExcel() {
        const month = document.getElementById('filter-laporan-bulan').value;
        const year = document.getElementById('filter-laporan-tahun').value;
        const unit = document.getElementById('filter-laporan-unit').value;
        const search = document.getElementById('filter-laporan-search').value;

        showAlert('Export Excel', 'Dokumen sedang diproduksi, mohon tunggu sebentar...', 'success');
        
        // Redirect to export URL
        window.location.href = `index.php?url=dashboard/export_excel&tab=${currentLaporanTab}&month=${month}&year=${year}&unit=${unit}&search=${search}`;
    }

    function exportExcelHarian() {
        const date = document.getElementById('presenceDateFilter').value;
        const status = document.getElementById('filter-presence-status').value;
        const search = document.getElementById('searchPresenceInput').value;

        showAlert('Export Excel', 'Dokumen sedang diproduksi, mohon tunggu sebentar...', 'success');
        
        // Redirect to export URL
        window.location.href = `index.php?url=dashboard/export_excel_harian&date=${date}&status=${encodeURIComponent(status)}&search=${encodeURIComponent(search)}`;
    }

    function exportFingerspotUsers() {
        showAlert('Export Excel', 'Mengambil data pengguna dari semua mesin, mohon tunggu...', 'success');
        window.location.href = `index.php?url=dashboard/export_fingerspot_users`;
    }

    function syncFingerspotUsers() {
        showAlert('Mengirim Perintah', 'Menghubungi API Fingerspot, mohon tunggu...', 'success');
        fetch('index.php?url=dashboard/sync_fingerspot_users')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('Sukses', data.message, 'success');
                } else {
                    showAlert('Gagal', data.message || 'Gagal mengirim perintah sinkronisasi.', 'danger');
                }
            })
            .catch(error => {
                showAlert('Error', 'Terjadi kesalahan jaringan.', 'danger');
            });
    }

    function filterPresenceByStatus() {
        const statusFilter = document.getElementById('filter-presence-status').value.toLowerCase();
        const rows = document.querySelectorAll('#tab-presensi-all tbody tr');

        rows.forEach(row => {
            if (row.cells.length < 5) return; // Skip empty/no-data rows
            
            const statusCell = row.querySelector('.badge');
            const statusText = statusCell ? statusCell.innerText.toLowerCase() : '';

            if (statusFilter === '' || statusText.includes(statusFilter)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }
</script>
