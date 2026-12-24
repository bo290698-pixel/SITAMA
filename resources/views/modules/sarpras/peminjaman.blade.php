@extends('layouts.sdm-theme', ['judul' => 'Sarana & Prasarana'])

@section('title', 'Daftar Peminjaman — Sarpras')

@section('sidebar')
    @include('modules.sarpras.sidebar')
@endsection

@section('content')
<div class="page-header-flex" style="margin-bottom:18px;">
    <div>
        <h2 class="page-title">Daftar Peminjaman</h2>
        <p class="page-subtitle">Daftar permintaan &amp; peminjaman peralatan kebersihan maupun sarana prasarana.</p>
    </div>
</div>

<div class="card">
    <div class="flex-between-responsive" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:20px;">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <input type="text" id="pinjamSearchInput" onkeyup="pinjamFilter()" placeholder="Cari kode, peminjam, atau alat..."
                   style="height:38px;padding:0 14px;border:1.5px solid #dbe6e4;border-radius:10px;width:270px;font-size:0.82rem;background:#fbfdfd;">
            <select id="pinjamFilterStatus" onchange="pinjamFilter()" aria-label="Filter Status"
                    style="height:38px;padding:0 32px 0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fbfdfd;color:#143836;cursor:pointer;font-family:inherit;">
                <option value="">Semua Status</option>
                <option value="Kirim Laporan">Menunggu Verifikasi</option>
                <option value="Tindakan Lapangan">Diproses / Dipinjam</option>
                <option value="Konfirmasi Selesai">Selesai</option>
                <option value="Ditolak">Ditolak</option>
            </select>
        </div>
        @if ($isAdmin)
            <a href="{{ route('sarpras.aduan.index') }}" class="btn-save" style="height:38px;padding:0 16px;display:inline-flex;align-items:center;gap:6px;border-radius:10px;font-size:0.82rem;text-decoration:none;">
                <i class="fas fa-arrow-right"></i> Proses di Daftar Aduan
            </a>
        @endif
    </div>

    <div class="table-container">
        <table class="custom-table" id="pinjamTable">
            <thead>
                <tr>
                    <th style="cursor:pointer;user-select:none;" onclick="pinjamSort(0)">Kode <i class="fas fa-sort" style="margin-left:4px;opacity:0.45;"></i></th>
                    <th style="cursor:pointer;user-select:none;" onclick="pinjamSort(1)">Tanggal <i class="fas fa-sort" style="margin-left:4px;opacity:0.45;"></i></th>
                    <th style="cursor:pointer;user-select:none;" onclick="pinjamSort(2)">Peminjam <i class="fas fa-sort" style="margin-left:4px;opacity:0.45;"></i></th>
                    <th style="cursor:pointer;user-select:none;" onclick="pinjamSort(3)">Kawasan <i class="fas fa-sort" style="margin-left:4px;opacity:0.45;"></i></th>
                    <th style="cursor:pointer;user-select:none;" onclick="pinjamSort(4)">Rincian Alat <i class="fas fa-sort" style="margin-left:4px;opacity:0.45;"></i></th>
                    <th style="cursor:pointer;user-select:none;" onclick="pinjamSort(5)">Status <i class="fas fa-sort" style="margin-left:4px;opacity:0.45;"></i></th>
                </tr>
            </thead>
            <tbody id="pinjamBody">
                @forelse ($peminjamans as $p)
                    <tr data-status="{{ $p->status }}">
                        <td style="font-weight:700;color:var(--primary-dark);white-space:nowrap;">{{ $p->kode_tiket }}</td>
                        <td style="white-space:nowrap;color:var(--text-muted);">{{ $p->created_at ? $p->created_at->format('d/m/Y') : '-' }}</td>
                        <td>
                            <div style="font-weight:600;">{{ $p->nama_pelapor }}</div>
                            <div style="font-size:0.74rem;color:var(--text-muted);">{{ $p->no_wa }}</div>
                        </td>
                        <td style="white-space:nowrap;">{{ $p->kawasan }}</td>
                        <td>{{ $p->detail }}</td>
                        <td style="white-space:nowrap;"><span class="badge">{{ $p->status }}</span></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center;padding:28px;color:var(--text-muted);">Belum ada data peminjaman / permintaan alat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
let pinjamSortCol = -1;
let pinjamSortAsc = true;

function pinjamFilter() {
    const q = (document.getElementById('pinjamSearchInput')?.value || '').toLowerCase().trim();
    const st = document.getElementById('pinjamFilterStatus')?.value || '';
    document.querySelectorAll('#pinjamBody tr[data-status]').forEach(r => {
        const matchQ = !q || r.textContent.toLowerCase().includes(q);
        const matchSt = !st || r.dataset.status === st;
        r.style.display = (matchQ && matchSt) ? '' : 'none';
    });
}

function pinjamSort(colIdx) {
    const tbody = document.getElementById('pinjamBody');
    const rows = Array.from(document.querySelectorAll('#pinjamBody tr[data-status]'));
    pinjamSortAsc = pinjamSortCol === colIdx ? !pinjamSortAsc : true;
    pinjamSortCol = colIdx;
    rows.sort((a, b) => {
        const ta = (a.children[colIdx]?.textContent || '').trim().toLowerCase();
        const tb = (b.children[colIdx]?.textContent || '').trim().toLowerCase();
        return pinjamSortAsc ? ta.localeCompare(tb) : tb.localeCompare(ta);
    });
    rows.forEach(r => tbody.appendChild(r));
}
</script>
@endpush
