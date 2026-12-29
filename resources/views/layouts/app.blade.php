<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'STITMA') — Sistem Informasi STITMA</title>
    <link rel="shortcut icon" href="{{ asset('images/logo-stitma.jpg') }}" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/stitma-theme.css') }}?v={{ filemtime(public_path('css/stitma-theme.css')) }}">
    <style>
        @media (max-width: 768px) {
            .top-header {
                position: fixed !important; top: 0; left: 0; right: 0; z-index: 150 !important;
                box-shadow: 0 2px 12px rgba(13,59,56,.08); transition: transform .25s ease !important;
            }
            .top-header.topbar-hidden { transform: translateY(-100%) !important; }
            .main-content { padding-top: 60px !important; }
            .sidebar { z-index: 210 !important; }
            .sidebar-overlay { z-index: 200 !important; }
            .table-to-cards, .table-to-cards thead, .table-to-cards tbody, .table-to-cards tr, .table-to-cards td {
                display: block !important; width: 100% !important; box-sizing: border-box !important;
            }
            .table-to-cards thead { display: none !important; }
            .table-to-cards tr {
                margin-bottom: 12px; border: 1px solid #dfece9; border-radius: 12px;
                padding: 12px 14px; background: #fff; box-shadow: 0 3px 10px rgba(13,59,56,.05);
            }
            .table-to-cards td { border: none !important; padding: 4px 0 !important; text-align: left !important; }
            .table-to-cards td::before {
                content: attr(data-label); display: block; font-size: .65rem; font-weight: 700;
                text-transform: uppercase; letter-spacing: .5px; color: #7b9390; margin-bottom: 1px;
            }
            .table-to-cards td[data-card-head="1"] {
                margin: -12px -14px 8px -14px !important; padding: 10px 14px !important; width: calc(100% + 28px) !important;
                background: #f5faf9; border-bottom: 1px solid #e6f0ee !important; border-radius: 12px 12px 0 0;
            }
            .table-to-cards td[data-card-head="1"]::before,
            .table-to-cards td[data-card-actions="1"]::before,
            .table-to-cards td[colspan]::before { display: none !important; }
            .table-to-cards td[data-card-actions="1"] {
                margin-top: 8px; padding-top: 8px !important; border-top: 1px dashed #e2ecea !important;
                display: flex !important; justify-content: flex-end; gap: 6px;
            }
        }
    </style>
    @stack('styles')
</head>
<body>
<div class="app-container">
    {{-- Sidebar — gaya sama dengan aplikasi SDM --}}
    <aside class="sidebar" id="appSidebar">
        <div class="sidebar-header">
            <img src="{{ asset('images/logo-stitma.jpg') }}" alt="Logo STITMA">
            <div class="brand-text">
                <span class="main-title">Sistem Informasi</span>
                <span class="sub-title">STITMA Terintegrasi</span>
            </div>
        </div>
        <nav class="sidebar-menu">
            <div class="menu-label">Menu Utama</div>

            @php($accessible = \App\Core\Support\Modules::accessibleFor(auth()->user()))
            @forelse ($accessible as $slug => $module)
                <a href="{{ $module['entry'] }}"
                   class="nav-item {{ request()->is(trim($module['entry'], '/')) || request()->is(trim($module['entry'], '/')) . '/*' ? 'active' : '' }}">
                    <i class="bi {{ $module['icon'] ?? 'bi-grid' }}"></i> <span>{{ $module['name'] }}</span>
                </a>
            @empty
                <div class="nav-item disabled"><i class="bi bi-slash-circle"></i> <span>Belum ada modul</span></div>
            @endforelse

            @canany(['users.manage'])
                <div class="menu-label">Administrasi</div>
                <a href="{{ route('admin.users.index') }}" class="nav-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                    <i class="bi bi-people"></i> <span>Pengguna</span>
                </a>
                <a href="{{ route('admin.roles.index') }}" class="nav-item {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}">
                    <i class="bi bi-shield-lock"></i> <span>Role &amp; Permission</span>
                </a>
                @foreach ($accessible as $slug => $module)
                    <a href="{{ route('admin.modules.access', $slug) }}"
                       class="nav-item {{ request()->routeIs('admin.modules.access') && request()->route('slug') === $slug ? 'active' : '' }}">
                        <i class="bi bi-person-check"></i> <span>Akses {{ $module['name'] }}</span>
                    </a>
                @endforeach
            @endcanany

            <div class="menu-label">Akun</div>
            <form method="POST" action="{{ route('logout') }}"
                  data-confirm="Apakah Anda yakin ingin keluar dari sistem?"
                  data-confirm-title="Konfirmasi Keluar"
                  data-confirm-ok="Ya, Lanjutkan"
                  data-confirm-danger="1">
                @csrf
                <button type="submit" class="nav-item w-100 border-0 bg-transparent text-start" style="color:#ff8a80">
                    <i class="bi bi-box-arrow-right"></i> <span>Keluar</span>
                </button>
            </form>
        </nav>
    </aside>
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <div class="main-content">
        {{-- Top header --}}
        <header class="top-header">
            <div class="header-left d-flex align-items-center gap-3">
                <button class="hamburger-btn" id="sidebarToggle" aria-label="Buka menu">
                    <i class="bi bi-list"></i>
                </button>
                <div class="header-page-info">
                    <div class="fw-semibold" style="font-size:.85rem">@yield('header_title', 'Sistem Informasi STITMA')</div>
                    <div class="header-date">@yield('header_sub', 'Sistem Administrasi Terintegrasi')</div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="header-date d-none d-sm-inline">{{ auth()->user()->name }}</span>
                <span class="header-clock" id="headerClock"></span>
            </div>
        </header>

        <div class="page-content">

            @yield('content')
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Toggle sidebar mobile — pola sama dengan aplikasi SDM
    const sidebar = document.getElementById('appSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    document.getElementById('sidebarToggle')?.addEventListener('click', () => {
        sidebar.classList.toggle('active');
        overlay.classList.toggle('active');
    });
    overlay.addEventListener('click', () => {
        sidebar.classList.remove('active');
        overlay.classList.remove('active');
    });

    // Jam header
    function tickClock() {
        const el = document.getElementById('headerClock');
        if (el) el.textContent = new Date().toLocaleTimeString('id-ID', {hour: '2-digit', minute: '2-digit'});
    }
    tickClock();
    setInterval(tickClock, 15000);

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('table.table-to-cards').forEach(tbl => {
            const headers = Array.from(tbl.querySelectorAll('thead th')).map(th => (th.textContent || '').replace(/\s+/g, ' ').trim());
            tbl.querySelectorAll('tbody tr').forEach(tr => {
                const cells = Array.from(tr.children).filter(el => el.tagName === 'TD');
                if (cells.length === 1 && cells[0].hasAttribute('colspan')) return;
                cells.forEach((td, i) => {
                    if (i === 0) td.setAttribute('data-card-head', '1');
                    if (!td.getAttribute('data-label') && headers[i]) td.setAttribute('data-label', headers[i]);
                });
                const last = cells[cells.length - 1];
                if (last && (last.querySelector('button, a') || (headers[cells.length - 1] || '').toLowerCase() === 'aksi')) {
                    last.setAttribute('data-card-actions', '1');
                }
            });
        });
    });

    let lastAdminScrollY = window.scrollY || 0;
    window.addEventListener('scroll', () => {
        const topbar = document.querySelector('.top-header');
        if (!topbar || window.innerWidth > 768) {
            topbar?.classList.remove('topbar-hidden');
            return;
        }
        const curY = window.scrollY || 0;
        if (sidebar?.classList.contains('active') || curY <= 60) {
            topbar.classList.remove('topbar-hidden');
        } else if (curY > lastAdminScrollY + 6) {
            topbar.classList.add('topbar-hidden');
        } else if (curY < lastAdminScrollY - 6) {
            topbar.classList.remove('topbar-hidden');
        }
        lastAdminScrollY = Math.max(0, curY);
    }, { passive: true });
</script>
@stack('scripts')
@include('partials.loading-screen')
</body>
</html>
