<h2 class="page-title">Data Inventaris</h2>

@if ($errors->any())
    <div style="background:#fdecec;color:#a32929;border:1px solid #f5cfcf;border-radius:10px;padding:12px 16px;font-size:0.82rem;margin-bottom:14px;">
        <i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}
    </div>
@endif

<div class="card">
    {{-- Toolbar Filter & Aksi di Dalam Card --}}
    <div class="flex-between-responsive" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px;padding-bottom:16px;border-bottom:1px solid #eef3f2;">
        <form method="GET" action="{{ route('sarpras.index') }}" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari kode atau nama..."
                   style="height:38px;padding:0 14px;border:1.5px solid #dbe6e4;border-radius:10px;width:220px;font-size:0.82rem;background:#fbfdfd;">
            <select name="kategori" onchange="this.form.submit()" aria-label="Filter Kategori"
                    style="height:38px;padding:0 28px 0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fbfdfd;color:#143836;cursor:pointer;">
                <option value="">Semua Kategori</option>
                @foreach ($kategori as $k)
                    <option value="{{ $k }}" @selected(($filters['kategori'] ?? '') === $k)>{{ $k }}</option>
                @endforeach
            </select>
            <select name="kondisi" onchange="this.form.submit()" aria-label="Filter Kondisi"
                    style="height:38px;padding:0 28px 0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fbfdfd;color:#143836;cursor:pointer;">
                <option value="">Semua Kondisi</option>
                @foreach ($kondisi as $k => $label)
                    <option value="{{ $k }}" @selected(($filters['kondisi'] ?? '') === $k)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-cancel" style="height:38px;padding:0 14px;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                <i class="fas fa-search"></i>
            </button>
        </form>

        @if ($isAdmin)
            <button type="button" class="btn-save" onclick="var f=document.getElementById('form-tambah'); f.style.display = f.style.display==='none' ? 'block' : 'none';"
                    style="height:38px;padding:0 18px;display:inline-flex;align-items:center;gap:6px;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                <i class="fas fa-plus"></i> {{ $editing ? 'Edit Inventaris' : 'Tambah Inventaris' }}
            </button>
        @endif
    </div>

    {{-- Form Tambah / Edit (Admin) --}}
    @if ($isAdmin)
        <form method="POST" id="form-tambah"
              action="{{ $editing ? route('sarpras.update', $editing) : route('sarpras.store') }}"
              style="{{ ($editing || $errors->any()) ? 'display:block;' : 'display:none;' }} background:#f6faf9;border:1px solid #e2ebe9;border-radius:14px;padding:16px;margin-bottom:18px;">
            @csrf
            @if ($editing) @method('PUT') @endif
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:14px;">
                @if (!$editing)
                    <div>
                        <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Kode Inventaris</label>
                        <input type="text" name="kode" placeholder="Otomatis: {{ $kodePreview ?? 'SPT-0001' }}"
                               style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                    </div>
                @endif
                <div>
                    <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Nama Barang</label>
                    <input type="text" name="nama" value="{{ old('nama', $editing?->nama) }}" required
                           style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                </div>
                <div>
                    <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Kategori</label>
                    <select name="kategori" required style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                        @foreach ($kategori as $k)
                            <option value="{{ $k }}" @selected(old('kategori', $editing?->kategori) === $k)>{{ $k }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Lokasi / Ruang</label>
                    <input type="text" name="lokasi" list="sarprasRuangList" value="{{ old('lokasi', $editing?->lokasi) }}" placeholder="Pilih atau ketik ruang"
                           style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                    <datalist id="sarprasRuangList">
                        @foreach ($lokasiList as $l)
                            <option value="{{ $l }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div>
                    <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Kondisi</label>
                    <select name="kondisi" style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                        @foreach ($kondisi as $k => $label)
                            <option value="{{ $k }}" @selected(old('kondisi', $editing?->kondisi) === $k)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Penanggung Jawab</label>
                    <input type="text" name="penanggung_jawab" value="{{ old('penanggung_jawab', $editing?->penanggung_jawab) }}"
                           style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                </div>
                <div>
                    <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Status</label>
                    <select name="status" style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                        @foreach ($status as $s => $label)
                            <option value="{{ $s }}" @selected(old('status', $editing?->status ?? 'tersedia') === $s)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px;">
                <a href="{{ route('sarpras.index') }}" class="btn-cancel" style="height:36px;padding:0 14px;display:inline-flex;align-items:center;text-decoration:none;border-radius:10px;font-size:0.8rem;">Batal</a>
                <button type="submit" class="btn-save" style="height:36px;padding:0 18px;border-radius:10px;font-size:0.8rem;cursor:pointer;">Simpan</button>
            </div>
        </form>
    @endif

    {{-- Tabel --}}
    <div class="table-container">
        <table class="custom-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Lokasi</th>
                    <th>Kondisi</th>
                    <th>Penanggung Jawab</th>
                    <th>Status</th>
                    @if ($isAdmin)
                        <th style="width:90px;text-align:center;">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $a)
                    <tr>
                        <td style="color:var(--primary-dark);font-weight:600;white-space:nowrap;">{{ $a->kode }}</td>
                        <td style="font-weight:500;">{{ $a->nama }}</td>
                        <td>{{ $a->kategori }}</td>
                        <td>{{ $a->lokasi ?? '-' }}</td>
                        <td>
                            <span class="badge {{ $a->kondisi === 'baik' ? 'bg-green' : ($a->kondisi === 'rusak_ringan' ? 'bg-warning' : 'bg-red') }}" style="font-size:0.65rem;padding:3px 9px;">
                                {{ $kondisi[$a->kondisi] ?? $a->kondisi }}
                            </span>
                        </td>
                        <td>{{ $a->penanggung_jawab ?? '-' }}</td>
                        <td>
                            <span class="badge" style="font-size:0.65rem;padding:3px 9px;">
                                {{ $status[$a->status] ?? $a->status }}
                            </span>
                        </td>
                        @if ($isAdmin)
                            <td style="text-align:center;white-space:nowrap;">
                                <a class="action-btn btn-edit" style="text-decoration:none;display:inline-flex;align-items:center;justify-content:center;" title="Edit"
                                   href="{{ route('sarpras.index', ['edit' => $a->id] + $filters) }}"><i class="fas fa-pen"></i></a>
                                <form method="POST" action="{{ route('sarpras.destroy', $a) }}" style="display:inline"
                                      onsubmit="return confirm('Tandai inventaris {{ $a->kode }} non-aktif?')">
                                    @csrf @method('DELETE')
                                    <button class="action-btn btn-delete" title="Non-aktifkan"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $isAdmin ? 8 : 7 }}" style="text-align:center;color:var(--text-muted);padding:24px;">Belum ada data inventaris.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-top:16px;padding-top:12px;border-top:1px solid #eef3f2;font-size:0.8rem;color:var(--text-muted);">
        <span>Menampilkan {{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }} dari {{ $items->total() }} inventaris</span>
        <div>{{ $items->links() }}</div>
    </div>
</div>
