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
                Selamat datang di Modul Sarana &amp; Prasarana.
                {{ $isAdmin
                    ? 'Kelola inventaris, ruang, kawasan, dan akun Sarpras.'
                    : 'Pantau peminjaman dan pengajuan barang.' }}
            </p>
        </div>
        <div class="sdm-hero-actions">
            <div class="sdm-hero-badge" style="margin-bottom:0;font-size:0.92rem;padding:8px 16px;font-weight:600;gap:8px;">
                <i class="fas fa-user"></i>
                <span>{{ $isAdmin ? 'Admin' : 'Pegawai' }}</span>
            </div>
        </div>
    </div>

    @if ($isAdmin)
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
                    <table class="custom-table table-to-cards">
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
    @else
        @php
            $statusMap = [
                'Kirim Laporan' => 'Menunggu Verifikasi',
                'Verifikasi Admin' => 'Diverifikasi',
                'Tindakan Lapangan' => 'Diproses',
                'Konfirmasi Selesai' => 'Selesai',
                'Ditolak' => 'Ditolak',
            ];
        @endphp
        <div class="stat-grid">
            <a href="{{ route('sarpras.peminjaman.index') }}" class="stat-card sdm-kpi-card" style="text-decoration:none;cursor:pointer;">
                <div class="stat-info">
                    <span class="sdm-kpi-label">Peminjaman Saya</span>
                    <h3>{{ $pegawaiStats['total_peminjaman'] ?? 0 }}</h3>
                    <span class="sdm-kpi-link">Lihat peminjaman barang <i class="fas fa-arrow-right"></i></span>
                </div>
                <div class="stat-icon"><i class="fas fa-clipboard-list"></i></div>
            </a>

            <a href="{{ route('sarpras.pengajuan.index') }}" class="stat-card sdm-kpi-card" style="text-decoration:none;cursor:pointer;">
                <div class="stat-info">
                    <span class="sdm-kpi-label">Pengajuan Saya</span>
                    <h3>{{ $pegawaiStats['total_pengajuan'] ?? 0 }}</h3>
                    <span class="sdm-kpi-link">Lihat pengajuan barang <i class="fas fa-arrow-right"></i></span>
                </div>
                <div class="stat-icon"><i class="fas fa-cart-plus"></i></div>
            </a>

            <a href="{{ route('sarpras.pengajuan.index') }}" class="stat-card sdm-kpi-card" style="text-decoration:none;cursor:pointer;">
                <div class="stat-info">
                    <span class="sdm-kpi-label">Total Nilai Pengajuan</span>
                    <h3 style="font-size:1.35rem;">Rp{{ number_format($pegawaiStats['total_nominal_pengajuan'] ?? 0, 0, ',', '.') }}</h3>
                    <span class="sdm-kpi-link">Estimasi belanja <i class="fas fa-arrow-right"></i></span>
                </div>
                <div class="stat-icon"><i class="fas fa-wallet"></i></div>
            </a>
        </div>

        <div class="dashboard-flex-row">
            <div class="card flex-1">
                <div class="sdm-card-head">
                    <h4 class="card-title-sm" style="margin:0;">Peminjaman Terbaru</h4>
                    <a href="{{ route('sarpras.peminjaman.index') }}" style="font-size:0.74rem;font-weight:600;color:var(--primary);text-decoration:none;">
                        Lihat semua <i class="fas fa-arrow-right" style="font-size:0.68rem;"></i>
                    </a>
                </div>
                <div class="table-container">
                    <table class="custom-table table-to-cards">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentPeminjaman ?? [] as $pm)
                                <tr>
                                    <td style="font-family:monospace;font-weight:700;color:var(--primary-dark);">{{ $pm->kode_tiket }}</td>
                                    <td style="color:var(--text-muted);white-space:nowrap;">{{ $pm->created_at ? $pm->created_at->format('d/m/Y') : '-' }}</td>
                                    <td><span class="badge">{{ $statusMap[$pm->status] ?? $pm->status }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" style="text-align:center;padding:20px;color:var(--text-muted);">Belum ada peminjaman barang.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card flex-1">
                <div class="sdm-card-head">
                    <h4 class="card-title-sm" style="margin:0;">Pengajuan Terbaru</h4>
                    <a href="{{ route('sarpras.pengajuan.index') }}" style="font-size:0.74rem;font-weight:600;color:var(--primary);text-decoration:none;">
                        Lihat semua <i class="fas fa-arrow-right" style="font-size:0.68rem;"></i>
                    </a>
                </div>
                <div class="table-container">
                    <table class="custom-table table-to-cards">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentPengajuan ?? [] as $pg)
                                <tr>
                                    <td style="font-family:monospace;font-weight:700;color:var(--primary-dark);">{{ $pg->kode_tiket }}</td>
                                    <td style="color:var(--text-muted);white-space:nowrap;">{{ $pg->created_at ? $pg->created_at->format('d/m/Y') : '-' }}</td>
                                    <td><span class="badge">{{ $statusMap[$pg->status] ?? $pg->status }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" style="text-align:center;padding:20px;color:var(--text-muted);">Belum ada pengajuan barang.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
@endsection
