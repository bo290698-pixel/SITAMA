{{-- Layout tema SDM untuk modul-modul Laravel baru (Sarpras, Kontroling, dst.) --}}
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'STITMA') — Sistem Informasi STITMA</title>
<link rel="shortcut icon" href="{{ asset('images/logo-stitma.jpg') }}" type="image/x-icon">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/sdm/css/global-sdm.css">
<link rel="stylesheet" href="/assets/sdm/css/modul-app.css">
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
                <span class="sub-title">{{ $judul }}</span>
            </div>
        </div>
        <nav class="sidebar-menu">
            @yield('sidebar')
        </nav>
    </aside>
    <div class="sidebar-overlay" id="sidebar-overlay"></div>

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
                    <a href="/portal" class="menu-item"><i class="fas fa-table-cells-large"></i> Pilih Modul</a>
                    <div style="border-top:1px solid #eee; margin:5px 0;"></div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="menu-item logout" style="width:100%; border:none; background:none; text-align:left; cursor:pointer; font-family:inherit;">
                            <i class="fas fa-right-from-bracket"></i> Log Out
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main class="content-body">
            @if (session('ok'))
                <div class="alert-success-sdm" style="background:#dcfce7; color:#15803d; border-radius:8px; padding:12px 16px; font-size:.8rem; margin-bottom:14px;">
                    <i class="fas fa-check-circle"></i> {{ session('ok') }}
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
@include('partials.loading-screen')
</body>
</html>
