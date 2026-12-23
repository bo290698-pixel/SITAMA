@php
    $sarprasIsAdmin = $isAdmin ?? \App\Modules\Sarpras\Controllers\SarprasController::isAdmin(request());
@endphp

<div class="menu-label">Menu Utama</div>
<a href="{{ route('sarpras.dashboard') }}" class="nav-item {{ request()->routeIs('sarpras.dashboard') ? 'active' : '' }}">
    <i class="fas fa-gauge-high"></i> <span>Dashboard</span>
</a>

<div class="menu-label">Inventaris</div>
<a href="{{ route('sarpras.index') }}" class="nav-item {{ request()->routeIs('sarpras.index') ? 'active' : '' }}">
    <i class="fas fa-boxes-stacked"></i> <span>Data Inventaris</span>
</a>

@if ($sarprasIsAdmin)
    <a href="{{ route('sarpras.ruang') }}" class="nav-item {{ request()->routeIs('sarpras.ruang*') ? 'active' : '' }}">
        <i class="fas fa-door-open"></i> <span>Data Ruang</span>
    </a>
    <a href="{{ route('sarpras.kawasan') }}" class="nav-item {{ request()->routeIs('sarpras.kawasan*') ? 'active' : '' }}">
        <i class="fas fa-map-location-dot"></i> <span>Data Kawasan</span>
    </a>
    <a href="{{ route('sarpras.aduan.index') }}" class="nav-item {{ request()->routeIs('sarpras.aduan*') ? 'active' : '' }}">
        <i class="fas fa-bullhorn"></i> <span>Daftar Aduan</span>
    </a>

    <div class="menu-label">Pengaturan</div>
    <a href="{{ route('sarpras.master') }}" class="nav-item {{ request()->routeIs('sarpras.master*') ? 'active' : '' }}">
        <i class="fas fa-sliders"></i> <span>Master Data</span>
    </a>
    <a href="{{ route('sarpras.akun') }}" class="nav-item {{ request()->routeIs('sarpras.akun*') ? 'active' : '' }}">
        <i class="fas fa-users-gear"></i> <span>Data Akun</span>
    </a>
@endif
