<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_token(); ?>">
    <title><?= $judul; ?></title>
    <link rel="icon" href="/images/logo-stitma.jpg" type="image/jpeg">
    <link rel="shortcut icon" href="/images/logo-stitma.jpg" type="image/jpeg">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Leaflet JS & CSS for Map Calibration -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <link rel="stylesheet" href="<?= legacy_sdm_url('css/global-sdm.css'); ?>?v=<?= @filemtime(public_path('assets/sdm/css/global-sdm.css')) ?: '1'; ?>">
    <link rel="stylesheet" href="<?= legacy_sdm_url('css/mobile-overrides.css'); ?>?v=<?= @filemtime(public_path('assets/sdm/css/mobile-overrides.css')) ?: '1'; ?>">
    <script src="<?= legacy_sdm_url('js/global-sdm.js'); ?>?v=<?= @filemtime(public_path('assets/sdm/js/global-sdm.js')) ?: '1'; ?>"></script>
    <script>
        window.BASE_URL = "<?= legacy_sdm_url(''); ?>";
        window.USER_ROLE = "<?= htmlspecialchars($user_role ?? 'user', ENT_QUOTES, 'UTF-8'); ?>";
    </script>
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <img src="<?= legacy_sdm_url('img/logo.png'); ?>" alt="Logo">
                <div class="brand-text">
                    <span class="main-title">Sistem Informasi</span>
                    <span class="sub-title">Sumber Daya Manusia</span>
                </div>
            </div>
            <nav class="sidebar-menu">
                <div class="menu-label">Menu Utama</div>
                
                <?php if ($user_role === 'admin' || $user_role === 'superadmin' || $user_role === 'viewer'): ?>
                <div id="nav-dashboard" class="nav-item active" onclick="switchPage('dashboard', this)">
                    <i class="fas fa-chart-pie"></i> <span>Dashboard Analytic</span>
                </div>
                <?php if ($user_role !== 'viewer'): ?>
                <div id="nav-master" class="nav-item" onclick="switchPage('master', this)">
                    <i class="fas fa-users"></i> <span>Daftar SDM</span>
                </div>
                <?php endif; ?>
                
                
                <div class="menu-label">Kontrol & Validasi</div>
                <div id="nav-presensi" class="nav-item" onclick="switchPage('presensi', this)">
                    <i class="fas fa-clock"></i> <span>Kontrol Presensi</span>
                </div>
                <div id="nav-izin" class="nav-item" onclick="switchPage('izin', this)">
                    <i class="fas fa-calendar-check"></i> <span>Pengajuan Izin</span>
                    <?php $izinPendingCnt = (int) ($stats['izin_pending_only'] ?? 0); ?>
                    <span id="nav-badge-izin" data-count="<?= $izinPendingCnt; ?>" title="Ada pengajuan izin baru belum dibaca" style="<?= $izinPendingCnt > 0 ? 'display: inline-block;' : 'display: none;' ?> width: 9px; height: 9px; border-radius: 50%; background: #ff3b30; margin-left: 8px; box-shadow: 0 0 0 2px rgba(255,59,48,0.28); flex-shrink: 0;"></span>
                </div>
                <div id="nav-cuti" class="nav-item" onclick="switchPage('cuti', this)">
                    <i class="fas fa-umbrella-beach"></i> <span>Pengajuan Cuti</span>
                    <?php $cutiPendingCnt = (int) ($stats['cuti_pending_only'] ?? 0); ?>
                    <span id="nav-badge-cuti" data-count="<?= $cutiPendingCnt; ?>" title="Ada pengajuan cuti baru belum dibaca" style="<?= $cutiPendingCnt > 0 ? 'display: inline-block;' : 'display: none;' ?> width: 9px; height: 9px; border-radius: 50%; background: #ff3b30; margin-left: 8px; box-shadow: 0 0 0 2px rgba(255,59,48,0.28); flex-shrink: 0;"></span>
                </div>
                <?php if ($user_role !== 'viewer'): ?>
                <div id="nav-penilaian" class="nav-item" onclick="switchPage('penilaian', this)">
                    <i class="fas fa-star-half-stroke"></i> <span>Penilaian SDM</span>
                </div>
                <?php endif; ?>

                <div class="menu-label">Setting & Laporan</div>
                <?php if ($user_role !== 'viewer'): ?>
                <div id="nav-setting-presensi" class="nav-item" onclick="switchPage('setting-presensi', this)">
                    <i class="fas fa-gears"></i> <span>Setting Presensi</span>
                </div>
                <div id="nav-kamus" class="nav-item" onclick="switchPage('kamus', this)">
                    <i class="fas fa-book"></i> <span>Master Data</span>
                </div>
                <?php endif; ?>
                <div id="nav-laporan" class="nav-item" onclick="switchPage('laporan', this)">
                    <i class="fas fa-file-invoice"></i> <span>Laporan SDM</span>
                </div>


                <?php else: ?>
                <div id="nav-user-dashboard" class="nav-item active" onclick="switchPage('user-dashboard', this)">
                    <i class="fas fa-chart-pie"></i> <span>Dashboard</span>
                </div>
                <div class="menu-label">Aktivitas Saya</div>
                <div id="nav-user-presensi" class="nav-item" onclick="switchPage('user-presensi', this)">
                    <i class="fas fa-clock-rotate-left"></i> <span>Riwayat Presensi</span>
                </div>
                <div id="nav-user-izin" class="nav-item" onclick="switchPage('user-izin', this)">
                    <i class="fas fa-paper-plane"></i> <span>Pengajuan Izin</span>
                </div>
                <div id="nav-user-cuti" class="nav-item" onclick="switchPage('user-cuti', this)">
                    <i class="fas fa-umbrella-beach"></i> <span>Pengajuan Cuti</span>
                </div>
                <div class="menu-label">Kepegawaian</div>
                <div id="nav-user-profil" class="nav-item" onclick="switchPage('user-profil', this)">
                    <i class="fas fa-id-badge"></i> <span>Data Diri</span>
                </div>
                <?php endif; ?>
            </nav>
        </aside>

        <!-- Sidebar Overlay for Mobile -->
        <div class="sidebar-overlay" id="sidebar-overlay" onclick="toggleSidebar()"></div>

        <!-- Main Content Wrapper -->
        <div class="main-content">
            <!-- Top Header -->
            <header class="top-header">
                <div class="header-left">
                    <button class="mobile-toggle" onclick="toggleSidebar()">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div class="header-page-info">
                        <div id="current-date" class="header-date"></div>
                        <div id="digital-clock" class="header-clock"></div>
                    </div>
                </div>

                <div class="user-area" style="display: flex; align-items: center; gap: 12px; position: relative;">
                    <!-- Tombol Notifikasi -->
                    <button type="button" id="btn-notif-bell" onclick="toggleNotifPopup(event)" title="Notifikasi &amp; Pengumuman"
                        style="position: relative; width: 38px; height: 38px; border-radius: 50%; border: 1px solid #e0e0e0; background: #fff; color: #555; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; font-size: 1rem; transition: all 0.2s;">
                        <i class="fas fa-bell"></i>
                        <?php
                            $notifCount = 0;
                            if ($user_role === 'admin' || $user_role === 'superadmin' || $user_role === 'viewer') {
                                $notifCount = (int) ($stats['izin'] ?? 0);
                            } else {
                                $notifCount = 2; // Informasi & Pengumuman aktif untuk user
                            }
                        ?>
                        <?php if ($notifCount > 0): ?>
                            <span id="notif-badge" data-count="<?= $notifCount; ?>" style="position: absolute; top: -3px; right: -3px; min-width: 18px; height: 18px; padding: 0 5px; border-radius: 10px; background: #e53935; color: #fff; font-size: 0.65rem; font-weight: 700; display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 3px rgba(0,0,0,0.2);">
                                <?= $notifCount; ?>
                            </span>
                        <?php endif; ?>
                    </button>

                    <!-- Pop Up Notifikasi -->
                    <div id="notif-popup" style="display: none;">
                        <div style="padding: 12px 16px; background: #fafafa; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center;">
                            <span style="font-weight: 700; font-size: 0.85rem; color: #333; display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-bullhorn" style="color: #f57c00;"></i>
                                <?= ($user_role === 'admin' || $user_role === 'superadmin' || $user_role === 'viewer') ? 'Notifikasi Sistem' : 'Informasi & Pengumuman'; ?>
                            </span>
                            <button type="button" onclick="toggleNotifPopup(event, true)" style="background: none; border: none; color: #888; font-size: 1.1rem; cursor: pointer; line-height: 1;">&times;</button>
                        </div>
                        <div style="padding: 14px; max-height: 320px; overflow-y: auto; display: flex; flex-direction: column; gap: 10px;">
                            <?php if ($user_role === 'admin' || $user_role === 'superadmin' || $user_role === 'viewer'): ?>
                                <?php $pendingAntrean = (int) ($stats['izin'] ?? 0); ?>
                                <?php if ($pendingAntrean > 0): ?>
                                    <div onclick="toggleNotifPopup(event, true); switchPage('izin');" style="padding: 11px 12px; border-radius: 8px; background: #fff8e1; border-left: 4px solid #ffb300; cursor: pointer;">
                                        <div style="font-weight: 600; font-size: 0.82rem; color: #5d4037;">Antrean Izin / Cuti Menunggu</div>
                                        <p style="font-size: 0.74rem; margin: 4px 0 0; color: #795548;">Terdapat <strong><?= $pendingAntrean; ?></strong> pengajuan izin/cuti yang berstatus Pending.</p>
                                    </div>
                                <?php else: ?>
                                    <div style="text-align: center; padding: 18px 10px; color: #999; font-size: 0.8rem;">
                                        <i class="fas fa-check-circle" style="color: #66bb6a; font-size: 1.4rem; display: block; margin-bottom: 6px;"></i>
                                        Tidak ada notifikasi baru saat ini.
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <div style="padding: 12px; border-radius: 8px; background: #fff8e1; border-left: 4px solid #ffb300;">
                                    <div style="font-weight: 600; font-size: 0.82rem; color: #5d4037;">Persiapan Akreditasi Prodi</div>
                                    <p style="font-size: 0.74rem; margin: 5px 0 0; color: #795548;">Diharapkan seluruh dosen segera melengkapi data penelitian di sistem SDM.</p>
                                    <small style="font-size: 0.65rem; color: #a1887f; display: block; margin-top: 5px;">Diposting: 2 jam yang lalu</small>
                                </div>
                                <div style="padding: 12px; border-radius: 8px; background: #e4f1ef; border-left: 4px solid #1d7068;">
                                    <div style="font-weight: 600; font-size: 0.82rem; color: #0d3b38;">Update Fitur Presensi Mobile</div>
                                    <p style="font-size: 0.74rem; margin: 5px 0 0; color: #14544f;">Kini Anda dapat melakukan presensi melalui smartphone saat berada di area kampus.</p>
                                    <small style="font-size: 0.65rem; color: #64b5f6; display: block; margin-top: 5px;">Diposting: Kemarin</small>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="user-profile" onclick="toggleProfileMenu()">

                        <div class="user-avatar-wrapper">
                            <?php $avatarInitial = strtoupper(substr($user_name, 0, 1)); ?>
                            <?php if (isset($user_foto) && $user_foto): ?>
                                <img src="<?= legacy_sdm_url($user_foto); ?>" alt="Profile" class="user-avatar-image"
                                     onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='flex';">
                                <div class="avatar-circle" style="display:none;"><?= $avatarInitial; ?></div>
                            <?php else: ?>
                                <div class="avatar-circle"><?= $avatarInitial; ?></div>
                            <?php endif; ?>
                        </div>
                        <i class="fas fa-chevron-down" style="font-size: 0.65rem; color: #bbb; margin-left: 2px;"></i>
                    </div>

                    <!-- Profile Menu Pop Up -->
                    <div id="profile-menu">
                        <div class="profile-menu-header">
                            <div class="user-name-label"><?= $user_name; ?></div>
                            <div class="user-role-label"><?= ucfirst($user_role); ?></div>
                        </div>
                        <a href="/account" target="_blank" rel="noopener" class="menu-item">
                            <i class="fas fa-user-gear"></i> Setting Akun
                        </a>
                        <a href="/portal" class="menu-item">
                            <i class="fas fa-table-cells-large"></i> Pilih Modul
                        </a>
                        <div style="border-top: 1px solid #eee; margin: 5px 0;"></div>
                        <a href="<?= legacy_sdm_url('auth/logout'); ?>" class="menu-item logout" onclick="confirmLogout(event)">
                            <i class="fas fa-right-from-bracket"></i> Log Out
                        </a>
                    </div>
                </div>
            </header>
            
            <!-- Dynamic Content Load Area -->
            <main class="content-body" id="main-interface">
                <!-- Content will be injected via JS -->
