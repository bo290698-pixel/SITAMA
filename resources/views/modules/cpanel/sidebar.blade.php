<div class="menu-label">Menu Utama</div>
<a href="{{ route('cpanel.dashboard') }}" class="nav-item {{ request()->routeIs('cpanel.dashboard') ? 'active' : '' }}">
    <i class="fas fa-gauge-high"></i> <span>Dashboard</span>
</a>

<div class="menu-label">Administrasi</div>
<a href="{{ route('cpanel.users') }}" class="nav-item {{ request()->routeIs('cpanel.users*') ? 'active' : '' }}">
    <i class="fas fa-users-gear"></i> <span>Daftar Akun</span>
</a>
<a href="{{ route('cpanel.modules') }}" class="nav-item {{ request()->routeIs('cpanel.modules*') ? 'active' : '' }}">
    <i class="fas fa-cubes"></i> <span>Daftar Modul</span>
</a>
<a href="{{ route('cpanel.portals') }}" class="nav-item {{ request()->routeIs('cpanel.portals*') ? 'active' : '' }}">
    <i class="fas fa-globe"></i> <span>Daftar Portal</span>
</a>
<a href="{{ route('cpanel.logs') }}" class="nav-item {{ request()->routeIs('cpanel.logs*') ? 'active' : '' }}">
    <i class="fas fa-clock-rotate-left"></i> <span>Log Aktivitas</span>
</a>
<a href="{{ route('cpanel.blacklist') }}" class="nav-item {{ request()->routeIs('cpanel.blacklist*') ? 'active' : '' }}">
    <i class="fas fa-ban"></i> <span>Daftar Blacklist</span>
</a>
