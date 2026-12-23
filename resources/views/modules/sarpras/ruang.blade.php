@extends('layouts.sdm-theme', ['judul' => 'Sarana & Prasarana'])

@section('title', 'Data Ruang — Sarpras')

@section('sidebar')
    @include('modules.sarpras.sidebar')
@endsection

@section('content')
    <h2 class="page-title">Data Ruang</h2>

    @if ($errors->any())
        <div style="background:#fdecec;color:#a32929;border:1px solid #f5cfcf;border-radius:10px;padding:12px 16px;font-size:0.82rem;margin-bottom:14px;">
            <i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}
        </div>
    @endif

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

            <button type="button" class="btn-save" onclick="var f=document.getElementById('form-ruang'); f.style.display = f.style.display==='none' ? 'block' : 'none';"
                    style="height:38px;padding:0 18px;display:inline-flex;align-items:center;gap:6px;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                <i class="fas fa-plus"></i> {{ $editing ? 'Edit Ruang' : 'Tambah Ruang' }}
            </button>
        </div>

        <form method="POST" id="form-ruang"
              action="{{ $editing ? route('sarpras.ruang.update', $editing) : route('sarpras.ruang.store') }}"
              style="{{ ($editing || $errors->any()) ? 'display:block;' : 'display:none;' }} background:#f6faf9;border:1px solid #e2ebe9;border-radius:14px;padding:16px;margin-bottom:18px;">
            @csrf
            @if ($editing) @method('PUT') @endif
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:14px;">
                <div>
                    <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Kode Ruang</label>
                    <input type="text" name="kode" value="{{ old('kode', $editing?->kode) }}" required placeholder="R-101"
                           style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                </div>
                <div>
                    <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Nama Ruang</label>
                    <input type="text" name="nama" value="{{ old('nama', $editing?->nama) }}" required placeholder="Ruang Kuliah 1"
                           style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                </div>
                <div>
                    <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Kawasan</label>
                    <select name="kawasan_id" style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                        <option value="">Pilih kawasan</option>
                        @foreach ($kawasanList as $kw)
                            <option value="{{ $kw->id }}" @selected((string) old('kawasan_id', $editing?->kawasan_id) === (string) $kw->id)>{{ $kw->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Kapasitas</label>
                    <input type="number" name="kapasitas" min="0" value="{{ old('kapasitas', $editing?->kapasitas) }}" placeholder="40"
                           style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                </div>
                <div>
                    <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Kondisi</label>
                    <select name="kondisi" style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                        @foreach ($kondisi as $k => $label)
                            <option value="{{ $k }}" @selected(old('kondisi', $editing?->kondisi ?? 'baik') === $k)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Penanggung Jawab</label>
                    <input type="text" name="penanggung_jawab" value="{{ old('penanggung_jawab', $editing?->penanggung_jawab) }}"
                           style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px;">
                <a href="{{ route('sarpras.ruang') }}" class="btn-cancel" style="height:36px;padding:0 14px;display:inline-flex;align-items:center;text-decoration:none;border-radius:10px;font-size:0.8rem;">Batal</a>
                <button type="submit" class="btn-save" style="height:36px;padding:0 18px;border-radius:10px;font-size:0.8rem;cursor:pointer;">Simpan</button>
            </div>
        </form>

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
                                <a href="{{ route('sarpras.ruang', ['edit' => $r->id] + $filters) }}" class="action-btn btn-edit" style="text-decoration:none;display:inline-flex;align-items:center;justify-content:center;" title="Edit"><i class="fas fa-pen"></i></a>
                                <form method="POST" action="{{ route('sarpras.ruang.destroy', $r) }}" style="display:inline" onsubmit="return confirm('Non-aktifkan ruang {{ $r->nama }}?')">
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
@endsection
