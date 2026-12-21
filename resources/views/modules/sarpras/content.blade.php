<h2 class="page-title">Inventaris Sarana &amp; Prasarana</h2>
<p class="page-subtitle">Kelola aset, kondisi, dan penanggung jawabnya.</p>

{{-- Statistik --}}
<div class="stat-grid">
    <div class="stat-card"><div class="stat-info"><h3>{{ $stats['total'] }}</h3><p>Total Aset</p></div>
        <div class="stat-icon" style="background:linear-gradient(135deg,#38bdf8,#0284c7)"><i class="fas fa-boxes-stacked"></i></div></div>
    <div class="stat-card"><div class="stat-info"><h3>{{ $stats['baik'] }}</h3><p>Kondisi Baik</p></div>
        <div class="stat-icon" style="background:linear-gradient(135deg,#66bb6a,#43a047)"><i class="fas fa-circle-check"></i></div></div>
    <div class="stat-card"><div class="stat-info"><h3>{{ $stats['perbaikan'] }}</h3><p>Perlu Perbaikan</p></div>
        <div class="stat-icon" style="background:linear-gradient(135deg,#ffa726,#fb8c00)"><i class="fas fa-triangle-exclamation"></i></div></div>
    <div class="stat-card"><div class="stat-info"><h3>{{ $stats['dipinjam'] }}</h3><p>Peminjaman Aktif</p></div>
        <div class="stat-icon" style="background:linear-gradient(135deg,#c084fc,#7c3aed)"><i class="fas fa-calendar-check"></i></div></div>
</div>

<div class="card">
    {{-- Tabs kategori --}}
    <div class="tabs">
        <a class="tab-btn {{ empty($filters['kategori']) ? 'active' : '' }}" href="{{ route('sarpras.index') }}">Semua Aset</a>
        @foreach ($kategori as $k)
            <a class="tab-btn {{ ($filters['kategori'] ?? '') === $k ? 'active' : '' }}"
               href="{{ route('sarpras.index', ['kategori' => $k] + array_diff_key($filters, ['kategori' => ''])) }}">{{ $k }}</a>
        @endforeach
    </div>

    {{-- Toolbar --}}
    <form class="toolbar" method="GET">
        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari kode / nama aset..." style="flex:1; min-width:180px">
        <select name="kondisi">
            <option value="">Semua Kondisi</option>
            @foreach ($kondisi as $k => $label)
                <option value="{{ $k }}" @selected(($filters['kondisi'] ?? '') === $k)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="lokasi">
            <option value="">Semua Lokasi</option>
            @foreach ($lokasiList as $l)
                <option value="{{ $l }}" @selected(($filters['lokasi'] ?? '') === $l)>{{ $l }}</option>
            @endforeach
        </select>
        <button class="btn btn-primary" type="button" onclick="var f=document.getElementById('form-tambah'); f.style.display = f.style.display==='none' ? 'block' : 'none';">
            <i class="fas fa-plus"></i> {{ $editing ? 'Edit Aset' : 'Tambah Aset' }}
        </button>
    </form>

    {{-- Form tambah/ubah --}}
    <form method="POST" id="form-tambah"
          action="{{ $editing ? route('sarpras.update', $editing) : route('sarpras.store') }}"
          style="{{ $editing ? 'display:block;' : 'display:none;' }} background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:14px; margin-bottom:14px;">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="toolbar" style="margin-bottom:0">
            @if (!$editing)
                <input type="text" name="kode" placeholder="Kode (kosongkan = otomatis)" style="width:150px">
            @endif
            <input type="text" name="nama" value="{{ old('nama', $editing?->nama) }}" placeholder="Nama aset" required style="flex:1; min-width:160px">
            <select name="kategori" required>
                @foreach ($kategori as $k)
                    <option value="{{ $k }}" @selected(old('kategori', $editing?->kategori) === $k)>{{ $k }}</option>
                @endforeach
            </select>
            <input type="text" name="lokasi" value="{{ old('lokasi', $editing?->lokasi) }}" placeholder="Lokasi">
            <select name="kondisi">
                @foreach ($kondisi as $k => $label)
                    <option value="{{ $k }}" @selected(old('kondisi', $editing?->kondisi) === $k)>{{ $label }}</option>
                @endforeach
            </select>
            <input type="text" name="penanggung_jawab" value="{{ old('penanggung_jawab', $editing?->penanggung_jawab) }}" placeholder="Penanggung jawab">
            <select name="status">
                @foreach ($status as $s => $label)
                    <option value="{{ $s }}" @selected(old('status', $editing?->status ?? 'tersedia') === $s)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary">Simpan</button>
            @if ($editing)<a class="btn btn-outline" href="{{ route('sarpras.index') }}">Batal</a>@endif
        </div>
    </form>

    {{-- Tabel --}}
    <table class="table">
        <thead><tr>
            <th>Kode</th><th>Nama Aset</th><th>Kategori</th><th>Lokasi</th>
            <th>Kondisi</th><th>Penanggung Jawab</th><th>Status</th><th style="text-align:right">Aksi</th>
        </tr></thead>
        <tbody>
        @forelse ($items as $a)
            <tr>
                <td style="color:var(--primary-dark); font-weight:600">{{ $a->kode }}</td>
                <td><strong>{{ $a->nama }}</strong></td>
                <td>{{ $a->kategori }}</td>
                <td>{{ $a->lokasi ?? '—' }}</td>
                <td><span class="badge {{ ['baik' => 'b-hijau', 'rusak_ringan' => 'b-kuning', 'rusak_berat' => 'b-merah'][$a->kondisi] }}">
                    {{ $kondisi[$a->kondisi] }}</span></td>
                <td>@if ($a->penanggung_jawab)
                        <span class="avatar-pj">{{ collect(explode(' ', $a->penanggung_jawab))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('') }}</span>
                        {{ $a->penanggung_jawab }}
                    @else — @endif</td>
                <td><span class="badge {{ ['tersedia' => 'b-abu', 'dipinjam' => 'b-biru', 'diperbaiki' => 'b-kuning'][$a->status] }}">
                    {{ $status[$a->status] }}</span></td>
                <td style="text-align:right; white-space:nowrap">
                    <a class="aksi-btn a-lihat" style="text-decoration:none" title="Edit"
                       href="{{ route('sarpras.index', ['edit' => $a->id] + $filters) }}"><i class="fas fa-pen"></i></a>
                    <form method="POST" action="{{ route('sarpras.destroy', $a) }}" style="display:inline"
                          onsubmit="return confirm('Tandai aset {{ $a->kode }} non-aktif?')">
                        @csrf @method('DELETE')
                        <button class="aksi-btn a-hapus" title="Non-aktifkan"><i class="fas fa-trash"></i></button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" style="text-align:center; color:#889998; padding:24px">Belum ada data aset.</td></tr>
        @endforelse
        </tbody>
    </table>
    <p style="font-size:0.7rem; color:#889998; margin:12px 0 0; text-align:right">
        Menampilkan {{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }} dari {{ $items->total() }} aset
    </p>
    {{ $items->links() }}
</div>
