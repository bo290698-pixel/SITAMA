@extends('layouts.sdm-theme', ['judul' => 'Kontroling'])

@section('title', ($detail['title'] ?? 'Statistik Modul') . ' — Kontroling')

@push('scripts_head')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
@endpush

@section('sidebar')
    @include('modules.kontroling._sidebar')
@endsection

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
    <div>
        <h2 class="page-title" style="margin-bottom:4px;">{{ $detail['title'] }}</h2>
        <p class="page-subtitle" style="margin:0;">Pemantauan statistik real-time khusus Pimpinan.</p>
    </div>
    <span class="badge b-hijau" style="padding:6px 12px; font-size:.76rem;"><i class="fas fa-user-shield"></i> Pimpinan</span>
</div>

@if ($slug === 'sdm')
    @php $s = $detail['summary']; @endphp
    <div class="stat-grid">
        <div class="stat-card"><div class="stat-info"><h3>{{ $s['pegawai_aktif'] }}</h3><p>Pegawai Aktif</p></div>
            <div class="stat-icon" style="background:linear-gradient(135deg,#38bdf8,#0284c7)"><i class="fas fa-users"></i></div></div>
        <div class="stat-card"><div class="stat-info"><h3>{{ $s['hadir_persen'] }}%</h3><p>Hadir Hari Ini ({{ $s['hadir_hari_ini'] }})</p></div>
            <div class="stat-icon" style="background:linear-gradient(135deg,#66bb6a,#43a047)"><i class="fas fa-user-check"></i></div></div>
        <div class="stat-card"><div class="stat-info"><h3>{{ $s['izin_pending'] + $s['cuti_pending'] }}</h3><p>Izin/Cuti Menunggu</p></div>
            <div class="stat-icon" style="background:linear-gradient(135deg,#ffa726,#fb8c00)"><i class="fas fa-clock"></i></div></div>
        <div class="stat-card"><div class="stat-info"><h3>{{ $s['alpha_bulan'] }}</h3><p>Alpha Bulan Ini</p></div>
            <div class="stat-icon" style="background:linear-gradient(135deg,#ef5350,#c62828)"><i class="fas fa-user-xmark"></i></div></div>
    </div>

    <div class="grid-2">
        <div class="card">
            <h4><i class="fas fa-chart-line"></i> Tren Kehadiran 7 Hari Terakhir</h4>
            <canvas id="chartSdmModul" height="130"></canvas>
        </div>
        <div class="card">
            <h4><i class="fas fa-id-badge"></i> Komposisi Pegawai &amp; Bulan Berjalan</h4>
            <div class="modul-row"><span style="font-size:.8rem">Dosen</span><strong>{{ $s['dosen'] }}</strong></div>
            <div class="modul-row"><span style="font-size:.8rem">Tendik</span><strong>{{ $s['tendik'] }}</strong></div>
            @foreach ($detail['by_status'] as $st)
                <div class="modul-row"><span style="font-size:.8rem">Status {{ $st['label'] }}</span><strong>{{ $st['total'] }}</strong></div>
            @endforeach
            <div class="modul-row"><span style="font-size:.8rem">Izin Bulan Ini</span><span class="badge b-biru">{{ $s['izin_bulan'] }}</span></div>
            <div class="modul-row"><span style="font-size:.8rem">Cuti Bulan Ini</span><span class="badge b-kuning">{{ $s['cuti_bulan'] }}</span></div>
        </div>
    </div>

    <div class="card">
        <h4><i class="fas fa-hourglass-half"></i> Antrean Pengajuan Izin &amp; Cuti Terbaru</h4>
        <div class="table-container">
            <table class="table table-to-cards">
                <thead><tr><th>Pegawai</th><th>Jenis</th><th>Periode</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($detail['pending_list'] as $p)
                    <tr>
                        <td><strong>{{ $p['nama_lengkap'] }}</strong><div style="font-size:.7rem;color:#889998">{{ $p['nip'] }}</div></td>
                        <td>{{ $p['jenis_izin'] }}</td>
                        <td>{{ $p['tgl_mulai'] }} s/d {{ $p['tgl_selesai'] }}</td>
                        <td><span class="badge b-kuning">{{ $p['status'] }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="text-align:center;color:#889998;padding:20px;">Tidak ada pengajuan pending.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

@elseif ($slug === 'keuangan')
    @php
        $s = $detail['summary'];
        $serapan = $s['anggaran'] > 0 ? round(($s['realisasi'] / $s['anggaran']) * 100, 1) : 0;
    @endphp
    <div class="stat-grid">
        <div class="stat-card"><div class="stat-info"><h3>Rp {{ number_format($s['pagu'] / 1000000, 1, ',', '.') }} Jt</h3><p>Total Pagu Unit</p></div>
            <div class="stat-icon" style="background:linear-gradient(135deg,#008B5E,#096781)"><i class="fas fa-wallet"></i></div></div>
        <div class="stat-card"><div class="stat-info"><h3>Rp {{ number_format($s['realisasi'] / 1000000, 1, ',', '.') }} Jt</h3><p>Total Realisasi</p></div>
            <div class="stat-icon" style="background:linear-gradient(135deg,#66bb6a,#43a047)"><i class="fas fa-receipt"></i></div></div>
        <div class="stat-card"><div class="stat-info"><h3>{{ $serapan }}%</h3><p>Serapan Anggaran</p></div>
            <div class="stat-icon" style="background:linear-gradient(135deg,#38bdf8,#0284c7)"><i class="fas fa-percent"></i></div></div>
        <div class="stat-card"><div class="stat-info"><h3>{{ $s['menunggu_persetujuan'] }}</h3><p>Menunggu Persetujuan</p></div>
            <div class="stat-icon" style="background:linear-gradient(135deg,#ffa726,#fb8c00)"><i class="fas fa-hourglass-half"></i></div></div>
    </div>

    <div class="grid-2">
        <div class="card">
            <h4><i class="fas fa-building-columns"></i> Penyerapan per Unit Kerja</h4>
            <div class="table-container">
                <table class="table table-to-cards">
                    <thead><tr><th>Unit</th><th style="text-align:right">Pagu</th><th style="text-align:right">Realisasi</th></tr></thead>
                    <tbody>
                    @foreach ($detail['unit_breakdown'] as $u)
                        <tr>
                            <td><strong>{{ $u['nama'] }}</strong><div style="font-size:.68rem;color:#889998">{{ $u['kode'] }}</div></td>
                            <td style="text-align:right">Rp {{ number_format($u['pagu_anggaran'], 0, ',', '.') }}</td>
                            <td style="text-align:right;font-weight:700;color:#0d3b38">Rp {{ number_format($u['total_realisasi'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card">
            <h4><i class="fas fa-tags"></i> Realisasi per Kategori Pengeluaran</h4>
            @foreach ($detail['kategori_breakdown'] as $k)
                <div class="modul-row">
                    <span style="font-size:.8rem">{{ $k['kode'] }} &middot; {{ $k['nama'] }}</span>
                    <strong style="font-size:.82rem">Rp {{ number_format($k['total'], 0, ',', '.') }}</strong>
                </div>
            @endforeach
        </div>
    </div>

    <div class="card">
        <h4><i class="fas fa-file-invoice-dollar"></i> Pengajuan Pencairan Terbaru</h4>
        <div class="table-container">
            <table class="table table-to-cards">
                <thead><tr><th>No. Pengajuan</th><th>Judul</th><th>Unit</th><th style="text-align:right">Nominal</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($detail['recent_pengajuan'] as $p)
                    <tr>
                        <td><strong>{{ $p['no_pengajuan'] }}</strong></td>
                        <td>{{ $p['judul'] }}</td>
                        <td>{{ $p['nama_unit'] ?? '-' }}</td>
                        <td style="text-align:right">Rp {{ number_format($p['nominal'], 0, ',', '.') }}</td>
                        <td><span class="badge {{ in_array($p['status'], ['approved','completed']) ? 'b-hijau' : ($p['status'] === 'rejected' ? 'b-merah' : 'b-kuning') }}">{{ strtoupper($p['status']) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center;color:#889998;padding:20px;">Belum ada data pengajuan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

@elseif ($slug === 'sarpras')
    @php $s = $detail['summary']; @endphp
    <div class="stat-grid">
        <div class="stat-card"><div class="stat-info"><h3>{{ $s['total'] }}</h3><p>Total Aset</p></div>
            <div class="stat-icon" style="background:linear-gradient(135deg,#c084fc,#7c3aed)"><i class="fas fa-boxes-stacked"></i></div></div>
        <div class="stat-card"><div class="stat-info"><h3>{{ $s['baik'] }}</h3><p>Kondisi Baik</p></div>
            <div class="stat-icon" style="background:linear-gradient(135deg,#66bb6a,#43a047)"><i class="fas fa-check-circle"></i></div></div>
        <div class="stat-card"><div class="stat-info"><h3>{{ $s['perlu_perbaikan'] }}</h3><p>Perlu Perbaikan</p></div>
            <div class="stat-icon" style="background:linear-gradient(135deg,#ffa726,#fb8c00)"><i class="fas fa-screwdriver-wrench"></i></div></div>
        <div class="stat-card"><div class="stat-info"><h3>{{ $s['aduan_aktif'] }} / {{ $s['aduan_total'] }}</h3><p>Aduan Aktif</p></div>
            <div class="stat-icon" style="background:linear-gradient(135deg,#ef5350,#c62828)"><i class="fas fa-triangle-exclamation"></i></div></div>
    </div>

    <div class="grid-2">
        <div class="card">
            <h4><i class="fas fa-layer-group"></i> Aset per Kategori</h4>
            @forelse ($detail['by_kategori'] as $kat)
                <div class="modul-row"><span style="font-size:.8rem">{{ $kat->kategori ?: 'Lainnya' }}</span><strong>{{ $kat->total }}</strong></div>
            @empty
                <div style="color:#889998;font-size:.8rem">Belum ada data kategori aset.</div>
            @endforelse
        </div>
        <div class="card">
            <h4><i class="fas fa-chart-pie"></i> Status &amp; Kondisi Aset</h4>
            <div class="modul-row"><span style="font-size:.8rem">Tersedia</span><span class="badge b-hijau">{{ $s['tersedia'] }}</span></div>
            <div class="modul-row"><span style="font-size:.8rem">Sedang Dipinjam</span><span class="badge b-biru">{{ $s['dipinjam'] }}</span></div>
            <div class="modul-row"><span style="font-size:.8rem">Dalam Perbaikan</span><span class="badge b-kuning">{{ $s['diperbaiki'] }}</span></div>
            <div class="modul-row"><span style="font-size:.8rem">Rusak Ringan</span><strong>{{ $s['rusak_ringan'] }}</strong></div>
            <div class="modul-row"><span style="font-size:.8rem">Rusak Berat</span><strong style="color:#c62828">{{ $s['rusak_berat'] }}</strong></div>
        </div>
    </div>

    <div class="card">
        <h4><i class="fas fa-bullhorn"></i> Aduan Sarpras Terbaru</h4>
        <div class="table-container">
            <table class="table table-to-cards">
                <thead><tr><th>Tiket</th><th>Kawasan</th><th>Jenis</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($detail['recent_aduan'] as $ad)
                    <tr>
                        <td><strong>{{ $ad->kode_tiket }}</strong></td>
                        <td>{{ $ad->kawasan ?? '-' }}</td>
                        <td>{{ $ad->jenis ?? '-' }}</td>
                        <td><span class="badge b-biru">{{ $ad->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="text-align:center;color:#889998;padding:20px;">Belum ada aduan sarpras.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection

@push('scripts')
@if ($slug === 'sdm')
<script>
new Chart(document.getElementById('chartSdmModul'), {
    type: 'line',
    data: {
        labels: @json($detail['tren']['labels']),
        datasets: [
            { label: 'Hadir', data: @json($detail['tren']['hadir']), borderColor: '#14544f', backgroundColor: 'rgba(20,84,79,.12)', fill: true, tension: .35 },
            { label: 'Izin', data: @json($detail['tren']['izin']), borderColor: '#f59e0b', backgroundColor: 'rgba(245,158,11,.08)', fill: true, tension: .35 }
        ]
    },
    options: { responsive: true, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true } } }
});
</script>
@endif
@endpush
