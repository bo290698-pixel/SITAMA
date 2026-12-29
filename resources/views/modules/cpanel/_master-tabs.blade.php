<h2 class="page-title" style="margin-bottom: 14px;">Master Data</h2>

<div class="tabs-nav" style="margin-bottom: 20px;">
    <a href="{{ route('cpanel.users') }}" class="tab-btn {{ request()->routeIs('cpanel.users*') ? 'active' : '' }}" style="text-decoration: none;">
        <i class="fas fa-users-gear"></i> Daftar Akun
    </a>
    <a href="{{ route('cpanel.modules') }}" class="tab-btn {{ request()->routeIs('cpanel.modules*') ? 'active' : '' }}" style="text-decoration: none;">
        <i class="fas fa-cubes"></i> Daftar Modul
    </a>
    <a href="{{ route('cpanel.portals') }}" class="tab-btn {{ request()->routeIs('cpanel.portals*') ? 'active' : '' }}" style="text-decoration: none;">
        <i class="fas fa-globe"></i> Daftar Portal
    </a>
</div>
