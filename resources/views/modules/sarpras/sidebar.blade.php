@php
    $sarprasIsAdmin = $isAdmin ?? \App\Modules\Sarpras\Controllers\SarprasController::isAdmin(request());
    $isMasterTab = request()->routeIs('sarpras.index', 'sarpras.ruang*', 'sarpras.kawasan*', 'sarpras.master*');
@endphp

<div class="menu-label">Menu Utama</div>
<a href="{{ route('sarpras.dashboard') }}" class="nav-item {{ request()->routeIs('sarpras.dashboard') ? 'active' : '' }}">
    <i class="fas fa-gauge-high"></i> <span>Dashboard</span>
</a>

<div class="menu-label">Sirkulasi</div>
@if ($sarprasIsAdmin)
    <a href="{{ route('sarpras.aduan.index') }}" class="nav-item {{ request()->routeIs('sarpras.aduan*') ? 'active' : '' }}">
        <i class="fas fa-bullhorn"></i> <span>Daftar Aduan</span>
    </a>
@endif
<a href="{{ route('sarpras.peminjaman.index') }}" class="nav-item {{ request()->routeIs('sarpras.peminjaman.index', 'sarpras.peminjaman.store') ? 'active' : '' }}">
    <i class="fas fa-clipboard-list"></i> <span>Peminjaman Barang</span>
</a>
<a href="{{ route('sarpras.peminjaman_ruang.index') }}" class="nav-item {{ request()->routeIs('sarpras.peminjaman_ruang*') ? 'active' : '' }}">
    <i class="fas fa-door-open"></i> <span>Peminjaman Ruang</span>
</a>
<a href="{{ route('sarpras.pengajuan.index') }}" class="nav-item {{ request()->routeIs('sarpras.pengajuan*') ? 'active' : '' }}">
    <i class="fas fa-cart-plus"></i> <span>Pengajuan Barang</span>
</a>

@if ($sarprasIsAdmin)
    <div class="menu-label">Pengaturan</div>
    <a href="{{ route('sarpras.index') }}" class="nav-item {{ $isMasterTab ? 'active' : '' }}">
        <i class="fas fa-database"></i> <span>Master Data</span>
    </a>
    <a href="{{ route('sarpras.akun') }}" class="nav-item {{ request()->routeIs('sarpras.akun*') ? 'active' : '' }}">
        <i class="fas fa-users-gear"></i> <span>Data Akun</span>
    </a>
@endif
