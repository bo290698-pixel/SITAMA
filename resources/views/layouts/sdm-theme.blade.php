{{-- Layout tema SDM untuk modul-modul Laravel baru (Sarpras, Kontroling, dst.) --}}
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'STITMA') — Sistem Informasi STITMA</title>
<link rel="shortcut icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/sdm/css/global-sdm.css?v={{ @filemtime(public_path('assets/sdm/css/global-sdm.css')) ?: '1' }}">
<link rel="stylesheet" href="/assets/sdm/css/modul-app.css?v={{ @filemtime(public_path('assets/sdm/css/modul-app.css')) ?: '1' }}">
<link rel="stylesheet" href="/assets/sdm/css/mobile-overrides.css?v={{ @filemtime(public_path('assets/sdm/css/mobile-overrides.css')) ?: '1' }}">
@stack('scripts_head')
<style>
    .page-content { padding: 20px 30px 30px; }
    @media (max-width: 992px) { .page-content { padding: 15px; } }
    .page-title { font-size: 1.15rem; font-weight: 600; color: var(--primary-dark); margin-bottom: 4px; }
    .page-subtitle { font-size: .75rem; color: #889998; margin: 0 0 16px; }
</style>
@stack('styles')
</head>
<body>
<div class="app-container">
    <aside class="sidebar">
        <div class="sidebar-header">
            <img src="{{ asset('images/logo-stitma.jpg') }}" alt="Logo">
            <div class="brand-text">
                <span class="main-title">Sistem Informasi</span>
                <span class="sub-title">{{ $judul ?? 'Madani One' }}</span>
            </div>
        </div>
        <nav class="sidebar-menu">
            @yield('sidebar')
        </nav>
    </aside>
    <div class="sidebar-overlay" id="sidebar-overlay" onclick="toggleSidebar()"></div>

    <div class="main-content">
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
            <div class="user-area" style="display:flex; align-items:center; gap:12px; position:relative;">
                <!-- Tombol Notifikasi -->
                <button type="button" id="btn-notif-bell" onclick="toggleNotifPopup(event)" title="Notifikasi &amp; Pengumuman"
                        style="position:relative; width:38px; height:38px; border-radius:50%; border:1px solid #e0e0e0; background:#fff; color:#555; display:inline-flex; align-items:center; justify-content:center; cursor:pointer; font-size:1rem; transition:all 0.2s;">
                    <i class="fas fa-bell"></i>
                </button>
                <div id="notif-popup" style="display:none;">
                    <div style="padding:12px 16px; background:#fafafa; border-bottom:1px solid #eee; display:flex; justify-content:space-between; align-items:center;">
                        <span style="font-weight:700; font-size:0.85rem; color:#143836; display:flex; align-items:center; gap:8px;">
                            <i class="fas fa-bullhorn" style="color:var(--primary);"></i> Notifikasi Sistem
                        </span>
                        <button type="button" onclick="toggleNotifPopup(event, true)" style="background:none; border:none; color:#888; font-size:1.1rem; cursor:pointer; line-height:1;">&times;</button>
                    </div>
                    <div style="text-align:center; padding:18px 14px; color:#889998; font-size:0.8rem;">
                        <i class="fas fa-check-circle" style="color:var(--primary); font-size:1.4rem; display:block; margin-bottom:6px;"></i>
                        Tidak ada notifikasi baru saat ini.
                    </div>
                </div>

                <div class="user-profile" onclick="toggleProfileMenu()">
                    <div class="user-avatar-wrapper">
                        <div class="avatar-circle">{{ mb_substr(auth()->user()->name, 0, 1) }}</div>
                    </div>
                    <i class="fas fa-chevron-down" style="font-size:0.65rem; color:#bbb; margin-left:2px;"></i>
                </div>
                <div id="profile-menu">
                    <div class="profile-menu-header">
                        <div class="user-name-label">{{ auth()->user()->name }}</div>
                        <div class="user-role-label">Admin</div>
                    </div>
                    <a href="{{ route('account.edit') }}" target="_blank" rel="noopener" class="menu-item"><i class="fas fa-user-gear"></i> Setting Akun</a>
                    <a href="/portal" class="menu-item"><i class="fas fa-table-cells-large"></i> Pilih Modul</a>
                    <div style="border-top:1px solid #eee; margin:5px 0;"></div>
                    <form method="POST" action="{{ route('logout') }}"
                          data-confirm="Apakah Anda yakin ingin keluar dari sistem?"
                          data-confirm-title="Konfirmasi Keluar"
                          data-confirm-ok="Ya, Lanjutkan"
                          data-confirm-danger="1">
                        @csrf
                        <button type="submit" class="menu-item logout" style="width:100%; border:none; background:none; text-align:left; cursor:pointer; font-family:inherit;">
                            <i class="fas fa-right-from-bracket"></i> Log Out
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main class="content-body">
            @yield('content')
        </main>
        <footer class="sdm-footer">
            <span>&copy; 2026 <strong>IT Support STITMA</strong></span>
            <span class="sdm-footer-dot">&middot;</span>
            <span>Developed by <strong>Nopal</strong></span>
        </footer>
    </div>
</div>
<script>
    (function () {
        const dateEl = document.getElementById('current-date');
        const clockEl = document.getElementById('digital-clock');
        const dateOptions = { weekday: 'long', year: 'numeric', month: 'short', day: 'numeric', timeZone: 'Asia/Jakarta' };
        const hijriMonths = [
            'Muharram', 'Safar', 'Rabiul Awal', 'Rabiul Akhir',
            'Jumadil Awal', 'Jumadil Akhir', 'Rajab', "Sya'ban",
            'Ramadan', 'Syawal', "Dzulqa'dah", 'Dzulhijjah'
        ];

        function updateDate() {
            if (!dateEl) return;
            const now = new Date();
            const masehi = now.toLocaleDateString('id-ID', dateOptions);
            let hijri = '';
            try {
                const parts = new Intl.DateTimeFormat('en-u-ca-islamic-umalqura', {
                    day: 'numeric', month: 'numeric', year: 'numeric', timeZone: 'Asia/Jakarta'
                }).formatToParts(now);
                const d = parts.find(p => p.type === 'day')?.value || '';
                const mNum = parseInt(parts.find(p => p.type === 'month')?.value || '', 10);
                const y = (parts.find(p => p.type === 'year')?.value || '').replace(/\D/g, '');
                const mName = hijriMonths[mNum - 1] || '';
                if (d && mName && y) hijri = `${d} ${mName} ${y} H`;
            } catch (_) {}
            dateEl.innerText = hijri ? `${masehi}  \u00B7  ${hijri}` : masehi;
        }

        function updateClock() {
            if (!clockEl) return;
            const now = new Date();
            clockEl.innerText = now.toLocaleTimeString('id-ID', {
                hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false, timeZone: 'Asia/Jakarta'
            }).replace(/\./g, ':');
        }

        window.toggleSidebar = function () {
            document.querySelector('.sidebar')?.classList.toggle('active');
            document.getElementById('sidebar-overlay')?.classList.toggle('active');
        };
        window.toggleProfileMenu = function () {
            const notif = document.getElementById('notif-popup');
            if (notif) notif.style.display = 'none';
            document.getElementById('profile-menu')?.classList.toggle('show');
        };
        window.toggleNotifPopup = function (e, forceClose) {
            if (e) e.stopPropagation();
            const popup = document.getElementById('notif-popup');
            if (!popup) return;
            document.getElementById('profile-menu')?.classList.remove('show');
            popup.style.display = forceClose ? 'none' : (popup.style.display === 'block' ? 'none' : 'block');
        };

        document.addEventListener('click', function (e) {
            if (!e.target.closest('.user-area')) {
                document.getElementById('profile-menu')?.classList.remove('show');
                const notif = document.getElementById('notif-popup');
                if (notif) notif.style.display = 'none';
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                document.querySelector('.sidebar')?.classList.remove('active');
                document.getElementById('sidebar-overlay')?.classList.remove('active');
            }
        });

        window.applyTableCardLabels = function (table) {
            if (!table) return;
            const headers = Array.from(table.querySelectorAll('thead th')).map(th =>
                (th.textContent || '').replace(/\s+/g, ' ').trim()
            );
            table.querySelectorAll('tbody tr').forEach(tr => {
                const cells = Array.from(tr.children).filter(el => el.tagName === 'TD');
                if (cells.length === 1 && cells[0].hasAttribute('colspan')) return;
                let headMarked = false;
                cells.forEach((td, idx) => {
                    td.removeAttribute('data-card-head');
                    td.removeAttribute('data-card-actions');
                    if (td.classList.contains('m-check-col') || td.querySelector('input[type="checkbox"][name="ids[]"]')) {
                        td.classList.add('m-check-col');
                        return;
                    }
                    if (!headMarked) {
                        td.setAttribute('data-card-head', '1');
                        headMarked = true;
                    }
                    if (!td.getAttribute('data-label') && headers[idx]) {
                        td.setAttribute('data-label', headers[idx]);
                    }
                });
                const last = cells[cells.length - 1];
                if (last && !last.classList.contains('m-check-col') && (last.querySelector('button, a.action-btn, a.aksi-btn') || (headers[cells.length - 1] || '').toLowerCase() === 'aksi')) {
                    last.setAttribute('data-card-actions', '1');
                }
            });
        };

        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('table.table-to-cards').forEach(function (tbl) {
                window.applyTableCardLabels(tbl);
                const tbody = tbl.querySelector('tbody');
                if (tbody && typeof MutationObserver !== 'undefined') {
                    new MutationObserver(() => window.applyTableCardLabels(tbl))
                        .observe(tbody, { childList: true });
                }
            });
        });

        updateDate();
        updateClock();
        setInterval(updateClock, 1000);

        let lastScrollY = window.scrollY || 0;
        window.addEventListener('scroll', function () {
            const topbar = document.querySelector('.top-header');
            if (!topbar || window.innerWidth > 768) {
                topbar?.classList.remove('topbar-hidden');
                return;
            }
            const curY = window.scrollY || 0;
            const sidebarOpen = document.querySelector('.sidebar')?.classList.contains('active');
            const profileOpen = document.getElementById('profile-menu')?.classList.contains('show');
            const notifOpen = document.getElementById('notif-popup')?.style.display === 'block';
            if (sidebarOpen || profileOpen || notifOpen || curY <= 60) {
                topbar.classList.remove('topbar-hidden');
            } else if (curY > lastScrollY + 6) {
                topbar.classList.add('topbar-hidden');
            } else if (curY < lastScrollY - 6) {
                topbar.classList.remove('topbar-hidden');
            }
            lastScrollY = Math.max(0, curY);
        }, { passive: true });
    })();

    // Auto-logout jika tidak ada aktivitas selama 15 menit
    (function () {
        const IDLE_LIMIT_MS = 15 * 60 * 1000;
        let lastActivityAt = Date.now();
        let isLoggingOut = false;

        const resetIdle = () => {
            if (!isLoggingOut) lastActivityAt = Date.now();
        };

        ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'].forEach((evt) => {
            window.addEventListener(evt, resetIdle, { passive: true });
        });

        setInterval(() => {
            if (isLoggingOut) return;
            if (Date.now() - lastActivityAt >= IDLE_LIMIT_MS) {
                isLoggingOut = true;
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                fetch(@json(route('logout')), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                }).finally(() => {
                    window.location.href = @json(route('login'));
                });
            }
        }, 15000);
    })();
</script>
@stack('scripts')
@include('partials.loading-screen')
</body>
</html>
