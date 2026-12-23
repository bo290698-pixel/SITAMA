@extends('layouts.sdm-theme', ['judul' => 'Sarana & Prasarana'])

@section('title', 'Dashboard — Sarpras')

@section('sidebar')
    @include('modules.sarpras.sidebar')
@endsection

@section('content')
    <div class="sdm-hero-banner">
        <div class="sdm-hero-content">
            <h2 class="sdm-hero-title">Assalamualaikum, {{ auth()->user()->name }}</h2>
            <p class="sdm-hero-subtitle">
                {{ $isAdmin
                    ? 'Berikut dashboard Anda untuk mengelola inventaris, ruang, kawasan, dan akun Sarpras.'
                    : 'Berikut dashboard Anda untuk memantau data inventaris Sarana & Prasarana.' }}
            </p>
        </div>
        <div class="sdm-hero-actions">
            <div class="sdm-hero-badge" style="margin-bottom:0;font-size:0.92rem;padding:8px 16px;font-weight:600;gap:8px;">
                <i class="fas fa-user"></i>
                <span>{{ $isAdmin ? 'Admin' : 'Pegawai' }}</span>
            </div>
        </div>
    </div>

    <div class="stat-grid">
        <a href="{{ route('sarpras.index') }}" class="stat-card sdm-kpi-card" style="text-decoration:none;cursor:pointer;">
            <div class="stat-info">
                <span class="sdm-kpi-label">Total Inventaris</span>
                <h3>{{ $stats['total_aset'] }}</h3>
                <span class="sdm-kpi-link">Lihat data inventaris <i class="fas fa-arrow-right"></i></span>
            </div>
            <div class="stat-icon"><i class="fas fa-boxes-stacked"></i></div>
        </a>

        <a href="{{ route('sarpras.index', ['kondisi' => 'baik']) }}" class="stat-card sdm-kpi-card" style="text-decoration:none;cursor:pointer;">
            <div class="stat-info">
                <span class="sdm-kpi-label">Kondisi Baik</span>
                <h3>{{ $stats['baik'] }}</h3>
                <span class="sdm-kpi-link">{{ $stats['perbaikan'] }} perlu perbaikan <i class="fas fa-arrow-right"></i></span>
            </div>
            <div class="stat-icon"><i class="fas fa-circle-check"></i></div>
        </a>

        @if ($isAdmin)
            <a href="{{ route('sarpras.ruang') }}" class="stat-card sdm-kpi-card" style="text-decoration:none;cursor:pointer;">
                <div class="stat-info">
                    <span class="sdm-kpi-label">Data Ruang</span>
                    <h3>{{ $stats['total_ruang'] }}</h3>
                    <span class="sdm-kpi-link">Kelola ruang <i class="fas fa-arrow-right"></i></span>
                </div>
                <div class="stat-icon"><i class="fas fa-door-open"></i></div>
            </a>

            <a href="{{ route('sarpras.kawasan') }}" class="stat-card sdm-kpi-card" style="text-decoration:none;cursor:pointer;">
                <div class="stat-info">
                    <span class="sdm-kpi-label">Data Kawasan</span>
                    <h3>{{ $stats['total_kawasan'] }}</h3>
                    <span class="sdm-kpi-link">Kelola kawasan <i class="fas fa-arrow-right"></i></span>
                </div>
                <div class="stat-icon"><i class="fas fa-map-location-dot"></i></div>
            </a>
        @endif
    </div>

    <div class="dashboard-flex-row">
        <div class="card flex-1">
            <div class="sdm-card-head">
                <h4 class="card-title-sm" style="margin:0;">Ringkasan Kategori</h4>
                <span class="sdm-chip-muted">Inventaris</span>
            </div>
            <div class="table-container">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th class="text-right">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($byKategori as $row)
                            <tr>
                                <td style="font-weight:500;">{{ $row->kategori }}</td>
                                <td class="text-right" style="font-weight:700;color:var(--primary);">{{ $row->total }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" style="text-align:center;padding:20px;color:var(--text-muted);">Belum ada data inventaris.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card flex-2">
            <div class="sdm-card-head">
                <h4 class="card-title-sm" style="margin:0;">Inventaris Terbaru</h4>
                <a href="{{ route('sarpras.index') }}" style="font-size:0.74rem;font-weight:600;color:var(--primary);text-decoration:none;">
                    Lihat semua <i class="fas fa-arrow-right" style="font-size:0.68rem;"></i>
                </a>
            </div>
            <div class="table-container">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Lokasi</th>
                            <th>Kondisi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentAsets as $a)
                            <tr>
                                <td style="font-weight:600;color:var(--primary-dark);white-space:nowrap;">{{ $a->kode }}</td>
                                <td style="font-weight:500;">{{ $a->nama }}</td>
                                <td>{{ $a->kategori }}</td>
                                <td>{{ $a->lokasi ?? '-' }}</td>
                                <td>
                                    <span class="badge {{ $a->kondisi === 'baik' ? 'bg-green' : ($a->kondisi === 'rusak_ringan' ? 'bg-warning' : 'bg-red') }}" style="font-size:0.65rem;padding:2px 8px;">
                                        {{ $kondisi[$a->kondisi] ?? $a->kondisi }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align:center;padding:20px;color:var(--text-muted);">Belum ada data inventaris.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
