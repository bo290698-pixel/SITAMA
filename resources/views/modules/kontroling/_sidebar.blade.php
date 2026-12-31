<div class="menu-label">Menu Utama</div>
<a href="{{ route('kontroling.dashboard') }}" class="nav-item {{ request()->routeIs('kontroling.dashboard') ? 'active' : '' }}">
    <i class="fas fa-chart-line"></i> <span>Dashboard Utama</span>
</a>

<div class="menu-label">Statistik Modul</div>
<a href="{{ route('kontroling.modul', 'sdm') }}" class="nav-item {{ request()->is('kontroling/modul/sdm') ? 'active' : '' }}">
    <i class="fas fa-users"></i> <span>SDM</span>
</a>
<a href="{{ route('kontroling.modul', 'keuangan') }}" class="nav-item {{ request()->is('kontroling/modul/keuangan') ? 'active' : '' }}">
    <i class="fas fa-coins"></i> <span>Keuangan</span>
</a>
<a href="{{ route('kontroling.modul', 'sarpras') }}" class="nav-item {{ request()->is('kontroling/modul/sarpras') ? 'active' : '' }}">
    <i class="fas fa-boxes-stacked"></i> <span>Sarana &amp; Prasarana</span>
</a>
