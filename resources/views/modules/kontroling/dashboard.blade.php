@extends('layouts.sdm-theme', ['judul' => 'Kontroling'])

@section('title', 'Dashboard — Kontroling')

@push('scripts_head')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
@endpush

@section('sidebar')
    <div class="menu-label">Menu Utama</div>
    <a href="{{ route('kontroling.dashboard') }}" class="nav-item active"><i class="fas fa-chart-line"></i> <span>Dashboard</span></a>
    <a href="{{ route('portal') }}" class="nav-item"><i class="fas fa-table-cells-large"></i> <span>Pilih Modul</span></a>
    <div class="menu-label">Pemantauan</div>
    <a href="{{ route('kontroling.dashboard') }}#tugas" class="nav-item"><i class="fas fa-list-check"></i> <span>Tugas &amp; Tindak Lanjut</span></a>
    <a href="{{ route('kontroling.dashboard') }}#rekap" class="nav-item"><i class="fas fa-chart-pie"></i> <span>Rekap Modul</span></a>
    <div class="menu-label">Laporan</div>
    <a href="{{ route('kontroling.dashboard') }}#laporan" class="nav-item"><i class="fas fa-file-invoice"></i> <span>Laporan Terpadu</span></a>
@endsection

@section('content')
<h2 class="page-title">Dashboard Overview</h2>
<p class="page-subtitle">Ringkasan data dari modul SDM, Keuangan, dan Sarpras.</p>

{{-- KPI --}}
<div class="stat-grid">
    <div class="stat-card"><div class="stat-info"><h3>{{ $sdm['pegawai_aktif'] }}</h3><p>Pegawai Aktif (SDM)</p></div>
        <div class="stat-icon" style="background:linear-gradient(135deg,#38bdf8,#0284c7)"><i class="fas fa-users"></i></div></div>
    <div class="stat-card"><div class="stat-info"><h3>{{ $sdm['hadir_persen'] }}%</h3><p>Kehadiran Hari Ini</p></div>
        <div class="stat-icon" style="background:linear-gradient(135deg,#66bb6a,#43a047)"><i class="fas fa-user-check"></i></div></div>
    <div class="stat-card"><div class="stat-info"><h3>{{ $sarpras['total'] }}</h3><p>Total Aset (Sarpras)</p></div>
        <div class="stat-icon" style="background:linear-gradient(135deg,#c084fc,#7c3aed)"><i class="fas fa-boxes-stacked"></i></div></div>
    @if ($keuangan['tersedia'])
        @php $persen = (int) round($keuangan['realisasi'] / max($keuangan['anggaran'], 1) * 100); @endphp
        <div class="stat-card"><div class="stat-info"><h3>{{ $persen }}%</h3><p>Serapan Anggaran</p></div>
            <div class="stat-icon" style="background:linear-gradient(135deg,#ffa726,#fb8c00)"><i class="fas fa-coins"></i></div></div>
    @else
        <div class="stat-card" style="opacity:.65"><div class="stat-info"><h3>—</h3><p>Keuangan (Belum Aktif)</p></div>
            <div class="stat-icon" style="background:linear-gradient(135deg,#cbd5e1,#94a3b8)"><i class="fas fa-coins"></i></div></div>
    @endif
</div>

{{-- Grafik + status modul --}}
<div class="grid-2">
    <div class="card">
        <h4><i class="fas fa-chart-line"></i> Tren Kehadiran 7 Hari Terakhir</h4>
        <canvas id="chartKehadiran" height="130"></canvas>
    </div>
    <div class="card">
        <h4><i class="fas fa-layer-group"></i> Status Modul</h4>
        <div class="modul-row">
            <div style="display:flex; align-items:center; gap:10px">
                <div class="modul-badge" style="background:linear-gradient(135deg,#38bdf8,#0284c7)"><i class="fas fa-users"></i></div>
                <div><div style="font-weight:600; font-size:.8rem">SDM</div><div style="font-size:.68rem; color:#889998">Aktif</div></div>
            </div>
            <span class="badge b-hijau">Normal</span>
        </div>
        <div class="modul-row">
            <div style="display:flex; align-items:center; gap:10px">
                <div class="modul-badge" style="background:linear-gradient(135deg,#94a3b8,#64748b)"><i class="fas fa-coins"></i></div>
                <div><div style="font-weight:600; font-size:.8rem">Keuangan</div><div style="font-size:.68rem; color:#889998">Belum aktif</div></div>
            </div>
            <span class="badge b-abu">Nonaktif</span>
        </div>
        <div class="modul-row">
            <div style="display:flex; align-items:center; gap:10px">
                <div class="modul-badge" style="background:linear-gradient(135deg,#c084fc,#7c3aed)"><i class="fas fa-boxes-stacked"></i></div>
                <div><div style="font-weight:600; font-size:.8rem">Sarpras</div><div style="font-size:.68rem; color:#889998">Aktif</div></div>
            </div>
            <span class="badge {{ $sarpras['perlu_perbaikan'] > 0 ? 'b-kuning' : 'b-hijau' }}">
                {{ $sarpras['perlu_perbaikan'] > 0 ? $sarpras['perlu_perbaikan'] . ' Perbaikan' : 'Normal' }}</span>
        </div>
        <div style="margin-top:16px">
            @php($kesiapan = $sdm['hadir_persen'])
            <div style="display:flex; justify-content:space-between; font-size:.72rem; color:#475569"><span>Kehadiran Hari Ini</span><span><strong>{{ $kesiapan }}%</strong></span></div>
            <div class="progress"><div style="width:{{ $kesiapan }}%; background:linear-gradient(90deg,var(--primary),var(--primary-dark))"></div></div>
        </div>
    </div>
</div>

{{-- Ringkasan per modul --}}
<div class="grid-3" id="rekap">
    <div class="card">
        <h4><i class="fas fa-users"></i> Ringkasan SDM</h4>
        <div class="modul-row"><span style="font-size:.78rem">Dosen</span><strong style="font-size:.8rem">{{ $sdm['dosen'] }}</strong></div>
        <div class="modul-row"><span style="font-size:.78rem">Tendik</span><strong style="font-size:.8rem">{{ $sdm['tendik'] }}</strong></div>
        <div class="modul-row"><span style="font-size:.78rem">Izin Menunggu</span><span class="badge {{ $sdm['izin_pending'] ? 'b-kuning' : 'b-hijau' }}">{{ $sdm['izin_pending'] }}</span></div>
        <div class="modul-row"><span style="font-size:.78rem">Cuti Menunggu</span><span class="badge {{ $sdm['cuti_pending'] ? 'b-kuning' : 'b-hijau' }}">{{ $sdm['cuti_pending'] }}</span></div>
    </div>
    <div class="card">
        <h4><i class="fas fa-coins"></i> Ringkasan Keuangan</h4>
        @if ($keuangan['tersedia'])
            <div class="modul-row"><span style="font-size:.78rem">Anggaran Tahunan</span><strong style="font-size:.8rem">Rp {{ number_format($keuangan['anggaran'], 0, ',', '.') }}</strong></div>
            <div class="modul-row"><span style="font-size:.78rem">Realisasi</span><strong style="font-size:.8rem">Rp {{ number_format($keuangan['realisasi'], 0, ',', '.') }}</strong></div>
            <div class="modul-row"><span style="font-size:.78rem">Pengajuan Baru</span><span class="badge b-biru">{{ $keuangan['pengajuan_baru'] }}</span></div>
            <div class="modul-row"><span style="font-size:.78rem">Menunggu Persetujuan</span><span class="badge b-kuning">{{ $keuangan['menunggu_persetujuan'] }}</span></div>
        @else
            <div style="text-align:center; padding:18px 6px; color:#889998; font-size:.78rem">
                <i class="fas fa-plug-circle-xmark" style="font-size:1.4rem; display:block; margin-bottom:6px"></i>
                Modul Keuangan belum aktif —<br>data akan muncul otomatis setelah modul terpasang.
            </div>
        @endif
    </div>
    <div class="card">
        <h4><i class="fas fa-boxes-stacked"></i> Ringkasan Sarpras</h4>
        <div class="modul-row"><span style="font-size:.78rem">Aset Kondisi Baik</span><span class="badge b-hijau">{{ $sarpras['baik'] }}</span></div>
        <div class="modul-row"><span style="font-size:.78rem">Perlu Perbaikan</span><span class="badge {{ $sarpras['perlu_perbaikan'] ? 'b-kuning' : 'b-hijau' }}">{{ $sarpras['perlu_perbaikan'] }}</span></div>
        <div class="modul-row"><span style="font-size:.78rem">Peminjaman Aktif</span><span class="badge b-biru">{{ $sarpras['dipinjam'] }}</span></div>
        <div class="modul-row"><span style="font-size:.78rem">Total Aset</span><strong style="font-size:.8rem">{{ $sarpras['total'] }}</strong></div>
    </div>
</div>

{{-- Tugas & tindak lanjut --}}
<div class="card" id="tugas">
    <h4><i class="fas fa-list-check"></i> Tugas &amp; Tindak Lanjut</h4>
    <form class="toolbar" method="GET">
        <select name="modul">
            <option value="">Semua Modul</option>
            @foreach ($modul as $k => $label)
                <option value="{{ $k }}" @selected(($filters['modul'] ?? '') === $k)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="status">
            <option value="">Semua Status</option>
            @foreach ($statusList as $k => $label)
                <option value="{{ $k }}" @selected(($filters['status'] ?? '') === $k)>{{ $label }}</option>
            @endforeach
        </select>
        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari tugas..." style="flex:1; min-width:160px">
        <button type="button" class="btn btn-primary" onclick="var f=document.getElementById('form-tugas'); f.style.display = f.style.display==='none' ? 'flex' : 'none';">
            <i class="fas fa-plus"></i> {{ $editing ? 'Edit Tugas' : 'Tambah Tugas' }}
        </button>
    </form>

    <form method="POST" id="form-tugas" action="{{ $editing ? route('kontroling.tugas.simpan', ['edit' => $editing->id]) : route('kontroling.tugas.simpan') }}"
          style="{{ $editing ? 'display:flex;' : 'display:none;' }} flex-wrap:wrap; gap:10px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:14px; margin-bottom:14px;">
        @csrf
        <input type="text" name="judul" value="{{ old('judul', $editing?->judul) }}" placeholder="Judul tugas" required style="flex:1; min-width:200px">
        <select name="modul" required>
            @foreach ($modul as $k => $label)
                <option value="{{ $k }}" @selected(old('modul', $editing?->modul) === $k)>{{ $label }}</option>
            @endforeach
        </select>
        <input type="text" name="pic" value="{{ old('pic', $editing?->pic) }}" placeholder="PIC" required>
        <input type="date" name="tenggat" value="{{ old('tenggat', $editing?->tenggat?->format('Y-m-d')) }}">
        <select name="status">
            @foreach ($statusList as $k => $label)
                <option value="{{ $k }}" @selected(old('status', $editing?->status ?? 'belum_selesai') === $k)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-primary">Simpan</button>
        @if ($editing)<a class="btn btn-outline" href="{{ route('kontroling.dashboard') }}">Batal</a>@endif
    </form>

    <table class="table">
        <thead><tr><th>Tugas</th><th>Modul</th><th>PIC</th><th>Tenggat</th><th>Status</th><th style="text-align:right">Aksi</th></tr></thead>
        <tbody>
        @forelse ($tugas as $t)
            <tr>
                <td><strong>{{ $t->judul }}</strong></td>
                <td><span class="badge {{ ['sdm' => 'b-biru', 'keuangan' => 'b-kuning', 'sarpras' => 'b-merah'][$t->modul] }}">{{ $modul[$t->modul] }}</span></td>
                <td>{{ $t->pic }}</td>
                <td>{{ $t->tenggat?->translatedFormat('d M Y') ?? '—' }}</td>
                <td><span class="badge {{ ['belum_selesai' => 'b-biru', 'proses' => 'b-kuning', 'selesai' => 'b-hijau'][$t->status] }}">{{ $statusList[$t->status] }}</span></td>
                <td style="text-align:right; white-space:nowrap">
                    <a class="aksi-btn a-lihat" style="text-decoration:none" title="Edit"
                       href="{{ route('kontroling.dashboard', ['edit' => $t->id] + $filters) }}#tugas"><i class="fas fa-pen"></i></a>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" style="text-align:center; color:#889998; padding:24px">Belum ada tugas.</td></tr>
        @endforelse
        </tbody>
    </table>
    {{ $tugas->links() }}
</div>
@endsection

@push('scripts')
<script>
new Chart(document.getElementById('chartKehadiran'), {
    type: 'line',
    data: {
        labels: @json($tren['labels']),
        datasets: [
            { label: 'Hadir', data: @json($tren['hadir']), borderColor: '#009688', tension: 0.35, fill: false },
            { label: 'Izin', data: @json($tren['izin']), borderColor: '#fb8c00', borderDash: [6, 4], tension: 0.35, fill: false }
        ]
    },
    options: { plugins: { legend: { position: 'top', labels: { font: { family: 'Poppins', size: 10 } } } },
        scales: { y: { beginAtZero: true, ticks: { font: { size: 10 } } }, x: { ticks: { font: { size: 10 } } } } }
});
</script>
@endpush
