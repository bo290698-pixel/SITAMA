@extends('layouts.sdm-theme', ['judul' => 'Sarana & Prasarana'])

@section('title', 'Data Ruang — Sarpras')

@section('sidebar')
    @include('modules.sarpras.sidebar')
@endsection

@section('content')
    <h2 class="page-title">Master Data</h2>
    @include('modules.sarpras.partials.master-tabs')

    <div class="card">
        <div class="flex-between-responsive" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px;padding-bottom:16px;border-bottom:1px solid #eef3f2;">
            <form method="GET" action="{{ route('sarpras.ruang') }}" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari kode atau nama ruang..."
                       style="height:38px;padding:0 14px;border:1.5px solid #dbe6e4;border-radius:10px;width:230px;font-size:0.82rem;background:#fbfdfd;">
                <select name="kawasan_id" onchange="this.form.submit()" aria-label="Filter Kawasan"
                        style="height:38px;padding:0 28px 0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fbfdfd;color:#143836;cursor:pointer;">
                    <option value="">Semua Kawasan</option>
                    @foreach ($kawasanList as $kw)
                        <option value="{{ $kw->id }}" @selected((string) ($filters['kawasan_id'] ?? '') === (string) $kw->id)>{{ $kw->nama }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn-cancel" style="height:38px;padding:0 14px;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                    <i class="fas fa-search"></i>
                </button>
            </form>

            <button type="button" class="btn-save" onclick="openRuangModal()"
                    style="height:38px;padding:0 18px;display:inline-flex;align-items:center;gap:6px;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                <i class="fas fa-plus"></i> Tambah Ruang
            </button>
        </div>

        {{-- Modal Pop-Up Tambah / Edit Ruang --}}
        <div class="modal-overlay {{ $errors->any() ? 'active' : '' }}" id="modalRuang" onclick="if(event.target===this) this.classList.remove('active')">
            <div class="modal-content" style="max-width:560px;padding:0;overflow:hidden;">
                <div class="modal-header" style="padding:15px 20px;">
                    <h4 class="modal-title" id="modalRuangTitle" style="margin:0;font-size:0.95rem;">Tambah Ruang</h4>
                    <button type="button" class="btn-close-modal" onclick="document.getElementById('modalRuang').classList.remove('active')" style="color:#fff;">&times;</button>
                </div>
                <form method="POST" id="form-ruang" action="{{ route('sarpras.ruang.store') }}">
                    @csrf
                    <input type="hidden" name="_method" id="ruangFormMethod" value="POST">
                    <div class="modal-body" style="padding:20px;max-height:72vh;overflow-y:auto;">
                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:12px;">
                            <div>
                                <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Kode Ruang</label>
                                <input type="text" name="kode" id="ruangKode" value="{{ old('kode') }}" required placeholder="R-101"
                                       style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                            </div>
                            <div>
                                <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Nama Ruang</label>
                                <input type="text" name="nama" id="ruangNama" value="{{ old('nama') }}" required placeholder="Ruang Kuliah 1"
                                       style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                            </div>
                            <div>
                                <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Kawasan</label>
                                <select name="kawasan_id" id="ruangKawasan" style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                                    <option value="">Pilih kawasan</option>
                                    @foreach ($kawasanList as $kw)
                                        <option value="{{ $kw->id }}" @selected((string) old('kawasan_id') === (string) $kw->id)>{{ $kw->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Kapasitas</label>
                                <input type="number" name="kapasitas" id="ruangKapasitas" min="0" value="{{ old('kapasitas') }}" placeholder="40"
                                       style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                            </div>
                            <div>
                                <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Kondisi</label>
                                <select name="kondisi" id="ruangKondisi" style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                                    @foreach ($kondisi as $k => $label)
                                        <option value="{{ $k }}" @selected(old('kondisi', 'baik') === $k)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Penanggung Jawab</label>
                                <input type="text" name="penanggung_jawab" id="ruangPj" value="{{ old('penanggung_jawab') }}"
                                       style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer" style="padding:12px 20px;display:flex;justify-content:flex-end;gap:8px;">
                        <button type="button" class="btn-cancel" onclick="document.getElementById('modalRuang').classList.remove('active')">Batal</button>
                        <button type="submit" class="btn-save">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="table-container">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Ruang</th>
                        <th>Kawasan</th>
                        <th class="text-right">Kapasitas</th>
                        <th>Kondisi</th>
                        <th>Penanggung Jawab</th>
                        <th style="width:90px;text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $r)
                        <tr>
                            <td style="font-weight:600;color:var(--primary-dark);white-space:nowrap;">{{ $r->kode }}</td>
                            <td style="font-weight:500;">{{ $r->nama }}</td>
                            <td>{{ $r->kawasan?->nama ?? '-' }}</td>
                            <td class="text-right">{{ $r->kapasitas ?? '-' }}</td>
                            <td>
                                <span class="badge {{ $r->kondisi === 'baik' ? 'bg-green' : ($r->kondisi === 'rusak_ringan' ? 'bg-warning' : 'bg-red') }}" style="font-size:0.65rem;padding:3px 9px;">
                                    {{ $kondisi[$r->kondisi] ?? $r->kondisi }}
                                </span>
                            </td>
                            <td>{{ $r->penanggung_jawab ?? '-' }}</td>
                            <td style="text-align:center;white-space:nowrap;">
                                @php
                                    $rPayload = [
                                        'kode' => $r->kode,
                                        'nama' => $r->nama,
                                        'kawasan_id' => $r->kawasan_id ?? '',
                                        'kapasitas' => $r->kapasitas ?? '',
                                        'kondisi' => $r->kondisi ?? 'baik',
                                        'penanggung_jawab' => $r->penanggung_jawab ?? '',
                                        'action' => route('sarpras.ruang.update', $r),
                                    ];
                                @endphp
                                <button type="button" class="action-btn btn-edit" title="Edit" onclick='openRuangModal(@json($rPayload))'><i class="fas fa-pen"></i></button>
                                <form method="POST" action="{{ route('sarpras.ruang.destroy', $r) }}" style="display:inline" data-confirm="Hapus ruang {{ $r->nama }}?" data-confirm-title="Konfirmasi Hapus" data-confirm-ok="Ya, Hapus" data-confirm-danger="1">
                                    @csrf @method('DELETE')
                                    <button class="action-btn btn-delete" title="Non-aktifkan"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center;padding:24px;color:var(--text-muted);">Belum ada data ruang.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-top:16px;padding-top:12px;border-top:1px solid #eef3f2;font-size:0.8rem;color:var(--text-muted);">
            <span>Menampilkan {{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }} dari {{ $items->total() }} ruang</span>
            <div>{{ $items->links() }}</div>
        </div>
    </div>

<script>
function openRuangModal(data) {
    const modal = document.getElementById('modalRuang');
    const form = document.getElementById('form-ruang');
    const title = document.getElementById('modalRuangTitle');
    const method = document.getElementById('ruangFormMethod');
    if (data) {
        title.textContent = 'Edit Ruang';
        form.action = data.action;
        method.value = 'PUT';
        document.getElementById('ruangKode').value = data.kode || '';
        document.getElementById('ruangNama').value = data.nama || '';
        document.getElementById('ruangKawasan').value = data.kawasan_id || '';
        document.getElementById('ruangKapasitas').value = data.kapasitas || '';
        document.getElementById('ruangKondisi').value = data.kondisi || 'baik';
        document.getElementById('ruangPj').value = data.penanggung_jawab || '';
    } else {
        title.textContent = 'Tambah Ruang';
        form.action = '{{ route('sarpras.ruang.store') }}';
        method.value = 'POST';
        form.reset();
        document.getElementById('ruangKondisi').value = 'baik';
    }
    modal.classList.add('active');
}
</script>
@endsection
