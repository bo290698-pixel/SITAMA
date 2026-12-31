<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= function_exists('csrf_token') ? csrf_token() : ''; ?>">
    <title><?= $judul ?? 'Keuangan — SITAMA'; ?></title>
    <link rel="icon" href="/favicon.ico" type="image/x-icon">
    <link rel="shortcut icon" href="/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="<?= legacy_keu_url('css/global-simaku.css'); ?>?v=<?= @filemtime(public_path('assets/keuangan/css/global-simaku.css')) ?: '1'; ?>">
    <link rel="stylesheet" href="/assets/sdm/css/global-sdm.css?v=<?= @filemtime(public_path('assets/sdm/css/global-sdm.css')) ?: '1'; ?>">
    <link rel="stylesheet" href="/assets/sdm/css/mobile-overrides.css?v=<?= @filemtime(public_path('assets/sdm/css/mobile-overrides.css')) ?: '1'; ?>">
    <script src="<?= legacy_keu_url('js/global-simaku.js'); ?>?v=<?= @filemtime(public_path('assets/keuangan/js/global-simaku.js')) ?: '1'; ?>"></script>
    <script>
        window.BASE_URL = "<?= legacy_keu_url(''); ?>";
        window.eHTML = window.eHTML || function(str) {
            if (!str) return '';
            return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
        };
    </script>
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <img src="/assets/sdm/img/logo.png" alt="Logo">
                <div class="brand-text">
                    <span class="main-title">Sistem Informasi</span>
                    <span class="sub-title">Keuangan STITMA</span>
                </div>
            </div>
            <nav class="sidebar-menu">
                <?php if ($user_role === 'admin'): ?>
                <div class="menu-label">Menu Utama</div>
                <div id="nav-dashboard" class="nav-item active" onclick="switchPage('dashboard', this)">
                    <i class="fas fa-chart-pie"></i> <span>Dashboard</span>
                </div>
                <div class="menu-label">Transaksi</div>
                <div id="nav-pengajuan" class="nav-item" onclick="switchPage('pengajuan', this)">
                    <i class="fas fa-file-invoice-dollar"></i> <span>Daftar Pencairan</span>
                </div>
                <div id="nav-laporan-pengaju" class="nav-item" onclick="switchPage('laporan-pengaju', this)">
                    <i class="fas fa-file-contract"></i> <span>Daftar Laporan</span>
                </div>
                
                <div class="menu-label">Laporan & Kontrol</div>
                <div id="nav-laporan" class="nav-item" onclick="switchPage('laporan', this)">
                    <i class="fas fa-print"></i> <span>Laporan Keuangan</span>
                </div>
                <div id="nav-user" class="nav-item" onclick="switchPage('user', this)">
                    <i class="fas fa-user-gear"></i> <span>Manajemen User</span>
                </div>

                <div id="nav-master" class="nav-item" onclick="switchPage('master', this)">
                    <i class="fas fa-folder-open"></i> <span>Master Data</span>
                </div>
                <div id="nav-setting" class="nav-item" onclick="switchPage('setting', this)">
                    <i class="fas fa-sliders"></i> <span>Setting</span>
                </div>

                <?php elseif ($user_role === 'approver'): ?>
                <div class="menu-label">Menu Utama</div>
                <div id="nav-dashboard" class="nav-item active" onclick="switchPage('dashboard', this)">
                    <i class="fas fa-chart-pie"></i> <span>Dashboard</span>
                </div>
                <div class="menu-label">Transaksi</div>
                <div id="nav-pengajuan" class="nav-item" onclick="switchPage('pengajuan', this)">
                    <i class="fas fa-file-invoice-dollar"></i> <span>Daftar Pencairan</span>
                </div>
                <div id="nav-laporan-pengaju" class="nav-item" onclick="switchPage('laporan-pengaju', this)">
                    <i class="fas fa-file-contract"></i> <span>Daftar Laporan</span>
                </div>
                
                <div class="menu-label">Laporan & Kontrol</div>
                <div id="nav-laporan" class="nav-item" onclick="switchPage('laporan', this)">
                    <i class="fas fa-print"></i> <span>Laporan Keuangan</span>
                </div>

                <?php else: // pengaju / dosen / staff ?>
                <div class="menu-label">Menu Utama</div>
                <div id="nav-dashboard-pengaju" class="nav-item active" onclick="switchPage('dashboard-pengaju', this)">
                    <i class="fas fa-chart-pie"></i> <span>Dashboard</span>
                </div>
                
                <div class="menu-label">Transaksi</div>
                <div id="nav-riwayat-pengajuan" class="nav-item" onclick="switchPage('riwayat-pengajuan', this)">
                    <i class="fas fa-file-invoice-dollar"></i> <span>Pencairan Dana</span>
                </div>

                <div id="nav-riwayat-laporan" class="nav-item" onclick="switchPage('riwayat-laporan', this)">
                    <i class="fas fa-file-contract"></i> <span>Laporan Dana</span>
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

                <div class="user-area">
                    <div class="user-profile" onclick="toggleProfileMenu()">
                        <div class="user-avatar-wrapper">
                            <?php if (isset($user_foto) && $user_foto): ?>
                                <img src="<?= legacy_keu_url($user_foto); ?>" alt="Profile" class="user-avatar-image">
                            <?php else: ?>
                                <div class="avatar-circle"><?= strtoupper(substr($user_name ?? 'U', 0, 1)); ?></div>
                            <?php endif; ?>
                        </div>
                        <i class="fas fa-chevron-down" style="font-size: 0.65rem; color: #bbb; margin-left: 2px;"></i>
                    </div>

                    <!-- Profile Menu Pop Up -->
                    <div id="profile-menu">
                        <div class="profile-menu-header">
                            <div class="user-name-label"><?= $user_name ?? 'User'; ?></div>
                            <div class="user-role-label"><?= ucfirst($user_role ?? 'Pengaju'); ?></div>
                        </div>
                        <a href="/account" target="_blank" rel="noopener" class="menu-item">
                            <i class="fas fa-user-gear"></i> Setting Akun
                        </a>
                        <a href="/portal" class="menu-item">
                            <i class="fas fa-table-cells-large"></i> Pilih Modul
                        </a>
                        <div style="border-top: 1px solid #eee; margin: 5px 0;"></div>
                        <a href="/portal" class="menu-item logout" onclick="confirmLogout(event)">
                            <i class="fas fa-right-from-bracket"></i> Log Out
                        </a>
                    </div>
                </div>
            </header>
            
            <!-- Dynamic Content Load Area -->
            <main class="content-body" id="main-interface">
