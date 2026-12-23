@extends('layouts.sdm-theme', ['judul' => 'Sarana & Prasarana'])

@section('title', 'Data Kawasan — Sarpras')

@section('sidebar')
    @include('modules.sarpras.sidebar')
@endsection

@section('content')
    <h2 class="page-title">Data Kawasan</h2>

    @if ($errors->any())
        <div style="background:#fdecec;color:#a32929;border:1px solid #f5cfcf;border-radius:10px;padding:12px 16px;font-size:0.82rem;margin-bottom:14px;">
            <i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}
        </div>
    @endif

    <div class="card">
        <div class="flex-between-responsive" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px;padding-bottom:16px;border-bottom:1px solid #eef3f2;">
            <form method="GET" action="{{ route('sarpras.kawasan') }}" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari kode atau nama kawasan..."
                       style="height:38px;padding:0 14px;border:1.5px solid #dbe6e4;border-radius:10px;width:240px;font-size:0.82rem;background:#fbfdfd;">
                <button type="submit" class="btn-cancel" style="height:38px;padding:0 14px;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                    <i class="fas fa-search"></i>
                </button>
            </form>

            <button type="button" class="btn-save" onclick="var f=document.getElementById('form-kawasan'); f.style.display = f.style.display==='none' ? 'block' : 'none';"
                    style="height:38px;padding:0 18px;display:inline-flex;align-items:center;gap:6px;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                <i class="fas fa-plus"></i> {{ $editing ? 'Edit Kawasan' : 'Tambah Kawasan' }}
            </button>
        </div>

        <form method="POST" id="form-kawasan"
              action="{{ $editing ? route('sarpras.kawasan.update', $editing) : route('sarpras.kawasan.store') }}"
              style="{{ ($editing || $errors->any()) ? 'display:block;' : 'display:none;' }} background:#f6faf9;border:1px solid #e2ebe9;border-radius:14px;padding:16px;margin-bottom:18px;">
            @csrf
            @if ($editing) @method('PUT') @endif
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:14px;">
                <div>
                    <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Kode Kawasan</label>
                    <input type="text" name="kode" value="{{ old('kode', $editing?->kode) }}" required placeholder="KW-01"
                           style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                </div>
                <div>
                    <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Nama Kawasan</label>
                    <input type="text" name="nama" value="{{ old('nama', $editing?->nama) }}" required placeholder="Gedung Utama"
                           style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                </div>
                <div>
                    <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Luas</label>
                    <input type="text" name="luas" value="{{ old('luas', $editing?->luas) }}" placeholder="500 m²"
                           style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                </div>
                <div>
                    <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Penanggung Jawab</label>
                    <input type="text" name="penanggung_jawab" value="{{ old('penanggung_jawab', $editing?->penanggung_jawab) }}"
                           style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                </div>
                <div>
                    <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Keterangan</label>
                    <input type="text" name="keterangan" value="{{ old('keterangan', $editing?->keterangan) }}"
                           style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px;">
                <a href="{{ route('sarpras.kawasan') }}" class="btn-cancel" style="height:36px;padding:0 14px;display:inline-flex;align-items:center;text-decoration:none;border-radius:10px;font-size:0.8rem;">Batal</a>
                <button type="submit" class="btn-save" style="height:36px;padding:0 18px;border-radius:10px;font-size:0.8rem;cursor:pointer;">Simpan</button>
            </div>
        </form>

        <div class="table-container">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Kawasan</th>
                        <th>Luas</th>
                        <th class="text-right">Jumlah Ruang</th>
                        <th>Penanggung Jawab</th>
                        <th style="width:90px;text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $kw)
                        <tr>
                            <td style="font-weight:600;color:var(--primary-dark);white-space:nowrap;">{{ $kw->kode }}</td>
                            <td>
                                <div style="font-weight:500;">{{ $kw->nama }}</div>
                                @if ($kw->keterangan)
                                    <div style="font-size:0.72rem;color:var(--text-muted);">{{ $kw->keterangan }}</div>
                                @endif
                            </td>
                            <td>{{ $kw->luas ?? '-' }}</td>
                            <td class="text-right" style="font-weight:600;color:var(--primary);">{{ $kw->ruangs_count }}</td>
                            <td>{{ $kw->penanggung_jawab ?? '-' }}</td>
                            <td style="text-align:center;white-space:nowrap;">
                                <a href="{{ route('sarpras.kawasan', ['edit' => $kw->id] + $filters) }}" class="action-btn btn-edit" style="text-decoration:none;display:inline-flex;align-items:center;justify-content:center;" title="Edit"><i class="fas fa-pen"></i></a>
                                <form method="POST" action="{{ route('sarpras.kawasan.destroy', $kw) }}" style="display:inline" onsubmit="return confirm('Non-aktifkan kawasan {{ $kw->nama }}?')">
                                    @csrf @method('DELETE')
                                    <button class="action-btn btn-delete" title="Non-aktifkan"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align:center;padding:24px;color:var(--text-muted);">Belum ada data kawasan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-top:16px;padding-top:12px;border-top:1px solid #eef3f2;font-size:0.8rem;color:var(--text-muted);">
            <span>Menampilkan {{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }} dari {{ $items->total() }} kawasan</span>
            <div>{{ $items->links() }}</div>
        </div>
    </div>
@endsection
