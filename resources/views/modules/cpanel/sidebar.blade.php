<div class="menu-label">Menu Utama</div>
<a href="{{ route('cpanel.dashboard') }}" class="nav-item {{ request()->routeIs('cpanel.dashboard') ? 'active' : '' }}">
    <i class="fas fa-gauge-high"></i> <span>Dashboard</span>
</a>
<a href="{{ route('cpanel.users') }}" class="nav-item {{ request()->routeIs('cpanel.users*', 'cpanel.modules*', 'cpanel.portals*') ? 'active' : '' }}">
    <i class="fas fa-database"></i> <span>Master Data</span>
</a>

<div class="menu-label">Kontroling</div>
<a href="{{ route('cpanel.logs') }}" class="nav-item {{ request()->routeIs('cpanel.logs*') ? 'active' : '' }}">
    <i class="fas fa-clock-rotate-left"></i> <span>Log Aktivitas</span>
</a>
<a href="{{ route('cpanel.blacklist') }}" class="nav-item {{ request()->routeIs('cpanel.blacklist*') ? 'active' : '' }}">
    <i class="fas fa-ban"></i> <span>Daftar Blacklist</span>
</a>
