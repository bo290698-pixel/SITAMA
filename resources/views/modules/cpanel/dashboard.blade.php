@extends('layouts.sdm-theme', ['judul' => 'Control Panel'])

@section('title', 'Dashboard — Control Panel')

@section('sidebar')
    @include('modules.cpanel.sidebar')
@endsection

@section('content')
    {{-- Hero Welcome Banner --}}
    <div class="sdm-hero-banner">
        <div class="sdm-hero-content">
            <h2 class="sdm-hero-title">Assalamualaikum, {{ auth()->user()->name }}</h2>
            <p class="sdm-hero-subtitle">Selamat datang di Modul Control Panel. Pusat kendali administrator untuk mengelola akun dan memantau aktivitas seluruh modul.</p>
        </div>
        <div class="sdm-hero-actions">
            <div class="sdm-hero-badge" style="margin-bottom:0;font-size:0.92rem;padding:8px 16px;font-weight:600;gap:8px;">
                <i class="fas fa-user"></i>
                <span>Superadmin</span>
            </div>
        </div>
    </div>

    {{-- KPI Stat Cards --}}
    <div class="stat-grid">
        <a href="{{ route('cpanel.users') }}" class="stat-card sdm-kpi-card" style="text-decoration:none;cursor:pointer;">
            <div class="stat-info">
                <span class="sdm-kpi-label">Total Akun</span>
                <h3>{{ $stats['total_users'] }}</h3>
                <span class="sdm-kpi-link">{{ $stats['active_users'] }} aktif &middot; {{ $stats['inactive_users'] }} non-aktif <i class="fas fa-arrow-right"></i></span>
            </div>
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>
        </a>

        <a href="{{ route('cpanel.users', ['status' => 'active']) }}" class="stat-card sdm-kpi-card" style="text-decoration:none;cursor:pointer;">
            <div class="stat-info">
                <span class="sdm-kpi-label">Akun Aktif</span>
                <h3>{{ $stats['active_users'] }}</h3>
                <span class="sdm-kpi-link">{{ $stats['total_roles'] }} role terdaftar <i class="fas fa-arrow-right"></i></span>
            </div>
            <div class="stat-icon">
                <i class="fas fa-user-check"></i>
            </div>
        </a>

        <a href="{{ route('cpanel.modules') }}" class="stat-card sdm-kpi-card" style="text-decoration:none;cursor:pointer;">
            <div class="stat-info">
                <span class="sdm-kpi-label">Modul Aktif</span>
                <h3>{{ $stats['enabled_modules'] }}</h3>
                <span class="sdm-kpi-link">Kelola daftar modul <i class="fas fa-arrow-right"></i></span>
            </div>
            <div class="stat-icon">
                <i class="fas fa-cubes"></i>
            </div>
        </a>

        <a href="{{ route('cpanel.logs') }}" class="stat-card sdm-kpi-card" style="text-decoration:none;cursor:pointer;">
            <div class="stat-info">
                <span class="sdm-kpi-label">Aktivitas Hari Ini</span>
                <h3>{{ $stats['logs_today'] }}</h3>
                <span class="sdm-kpi-link">{{ $stats['logs_total'] }} total log tercatat <i class="fas fa-arrow-right"></i></span>
            </div>
            <div class="stat-icon">
                <i class="fas fa-clock-rotate-left"></i>
            </div>
        </a>
    </div>

    {{-- 2 Kolom Ringkasan: Modul Aktif & Aktivitas Terbaru --}}
    <div class="dashboard-flex-row">
        <div class="card flex-1">
            <div class="sdm-card-head">
                <h4 class="card-title-sm" style="margin:0;">Ringkasan Modul</h4>
                <span class="sdm-chip-muted">{{ count($modules) }} Aktif</span>
            </div>

            <div class="table-container">
                <table class="custom-table table-to-cards">
                    <thead>
                        <tr>
                            <th>Modul</th>
                            <th class="text-right">Aktivitas</th>
                            <th class="text-right">Akses</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($modules as $slug => $mod)
                            <tr>
                                <td>
                                    <div style="font-weight:600;color:var(--primary-dark);">{{ $mod['name'] }}</div>
                                    <div style="font-size:0.7rem;color:var(--text-muted);">{{ $mod['entry'] ?? '/' }}</div>
                                </td>
                                <td class="text-right" style="font-weight:600;color:var(--primary);">
                                    {{ $moduleActivity[$slug] ?? 0 }}
                                </td>
                                <td class="text-right">
                                    <a href="{{ $mod['entry'] ?? route('portal') }}" class="action-btn btn-edit" style="text-decoration:none;padding:4px 10px;font-size:0.72rem;" title="Buka {{ $mod['name'] }}">
                                        Buka <i class="fas fa-arrow-right" style="margin-left:3px;font-size:0.65rem;"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card flex-2">
            <div class="sdm-card-head">
                <h4 class="card-title-sm" style="margin:0;">Aktivitas Terbaru</h4>
                <a href="{{ route('cpanel.logs') }}" style="font-size:0.74rem;font-weight:600;color:var(--primary);text-decoration:none;">
                    Lihat semua <i class="fas fa-arrow-right" style="font-size:0.68rem;"></i>
                </a>
            </div>

            <div class="table-container">
                <table class="custom-table table-to-cards">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Modul</th>
                            <th>Aksi</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentLogs as $log)
                            <tr>
                                <td style="white-space:nowrap;font-size:0.76rem;color:var(--text-muted);">
                                    {{ $log->created_at?->format('d/m/Y H:i') }}
                                </td>
                                <td style="font-weight:500;">
                                    {{ $log->user?->name ?? 'Sistem' }}
                                </td>
                                <td>
                                    <span class="badge" style="font-size:0.65rem;padding:3px 9px;">{{ strtoupper($log->module_slug) }}</span>
                                </td>
                                <td style="font-family:monospace;font-size:0.75rem;color:var(--primary-dark);">
                                    {{ $log->action }}
                                </td>
                                <td style="font-size:0.74rem;color:var(--text-muted);">
                                    {{ $log->ip_address ?? '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align:center;padding:24px;color:var(--text-muted);">
                                    Belum ada catatan aktivitas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
