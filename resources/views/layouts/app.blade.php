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
            <a href="{{ route('portal') }}" class="nav-item {{ request()->routeIs('portal') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2"></i> <span>Pilih Modul</span>
            </a>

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
            <form method="POST" action="{{ route('logout') }}">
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
            @if (session('ok'))
                <div class="alert alert-success alert-dismissible fade show" style="font-size:.85rem">
                    {{ session('ok') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" style="font-size:.85rem">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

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
</script>
@stack('scripts')
@include('partials.loading-screen')
</body>
</html>
