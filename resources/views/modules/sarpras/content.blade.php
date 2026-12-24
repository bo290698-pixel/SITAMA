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
            <button type="button" class="btn-save" onclick="openInventarisModal()"
                    style="height:38px;padding:0 18px;display:inline-flex;align-items:center;gap:6px;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                <i class="fas fa-plus"></i> Tambah Inventaris
            </button>
        @endif
    </div>

    {{-- Modal Pop-Up Tambah / Edit Inventaris (Admin) --}}
    @if ($isAdmin)
        <div class="modal-overlay {{ $errors->any() ? 'active' : '' }}" id="modalInventaris" onclick="if(event.target===this) this.classList.remove('active')">
            <div class="modal-content" style="max-width:600px;padding:0;overflow:hidden;">
                <div class="modal-header" style="padding:15px 20px;">
                    <h4 class="modal-title" id="modalInvTitle" style="margin:0;font-size:0.95rem;">Tambah Inventaris</h4>
                    <button type="button" class="btn-close-modal" onclick="document.getElementById('modalInventaris').classList.remove('active')" style="color:#fff;">&times;</button>
                </div>
                <form method="POST" id="form-tambah" action="{{ route('sarpras.store') }}">
                    @csrf
                    <input type="hidden" name="_method" id="invFormMethod" value="POST">
                    <div class="modal-body" style="padding:20px;max-height:72vh;overflow-y:auto;">
                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
                            <div id="invKodeWrap">
                                <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Kode Inventaris</label>
                                <input type="text" name="kode" id="invKode" readonly
                                       style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#f2f6f5;color:#096781;font-weight:600;cursor:not-allowed;">
                            </div>
                            <div>
                                <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Nama Barang</label>
                                <input type="text" name="nama" id="invNama" value="{{ old('nama') }}" required
                                       style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                            </div>
                            <div>
                                <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Kategori</label>
                                <select name="kategori" id="invKategori" onchange="updateAutoKode()" required style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                                    <option value="">Isi Kategori</option>
                                    @foreach ($kategori as $k)
                                        <option value="{{ $k }}" @selected(old('kategori') === $k)>{{ $k }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Ruang</label>
                                <select name="lokasi" id="invLokasi" style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                                    <option value="">Isi Ruang</option>
                                    @foreach ($lokasiList as $l)
                                        <option value="{{ $l }}" @selected(old('lokasi') === $l)>{{ $l }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Kondisi</label>
                                <select name="kondisi" id="invKondisi" required style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                                    <option value="">Isi Kondisi</option>
                                    @foreach ($kondisi as $k => $label)
                                        <option value="{{ $k }}" @selected(old('kondisi') === $k)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Penanggung Jawab</label>
                                <input type="text" name="penanggung_jawab" id="invPj" value="{{ old('penanggung_jawab') }}"
                                       style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                            </div>
                            <div>
                                <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Status</label>
                                <select name="status" id="invStatus" required style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                                    <option value="">Isi Status</option>
                                    @foreach ($status as $s => $label)
                                        <option value="{{ $s }}" @selected(old('status') === $s)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer" style="padding:12px 20px;display:flex;justify-content:flex-end;gap:8px;">
                        <button type="button" class="btn-cancel" onclick="document.getElementById('modalInventaris').classList.remove('active')">Batal</button>
                        <button type="submit" class="btn-save">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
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
                                @php
                                    $aPayload = [
                                        'kode' => $a->kode,
                                        'nama' => $a->nama,
                                        'kategori' => $a->kategori,
                                        'lokasi' => $a->lokasi ?? '',
                                        'kondisi' => $a->kondisi ?? 'baik',
                                        'penanggung_jawab' => $a->penanggung_jawab ?? '',
                                        'status' => $a->status ?? 'tersedia',
                                        'action' => route('sarpras.update', $a),
                                    ];
                                @endphp
                                <button type="button" class="action-btn btn-edit" title="Edit" onclick='openInventarisModal(@json($aPayload))'><i class="fas fa-pen"></i></button>
                                <form method="POST" action="{{ route('sarpras.destroy', $a) }}" style="display:inline"
                                      data-confirm="Hapus inventaris {{ $a->kode }}?" data-confirm-title="Konfirmasi Hapus" data-confirm-ok="Ya, Hapus" data-confirm-danger="1">
                                    @csrf @method('DELETE')
                                    <button class="action-btn btn-delete" title="Hapus"><i class="fas fa-trash"></i></button>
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

@if ($isAdmin)
<script>
const INV_KODE_MAP = @json($kategoriKodeMap ?? []);
const INV_KODE_DEFAULT = @json($kodePreview ?? 'SPT-0001');

function updateAutoKode() {
    const method = document.getElementById('invFormMethod')?.value;
    if (method === 'PUT') return;
    const kat = document.getElementById('invKategori')?.value || '';
    const kodeInput = document.getElementById('invKode');
    if (kodeInput) {
        kodeInput.value = kat ? (INV_KODE_MAP[kat] || INV_KODE_DEFAULT) : '';
        kodeInput.placeholder = kat ? '' : 'Otomatis setelah pilih kategori';
    }
}

function openInventarisModal(data) {
    const modal = document.getElementById('modalInventaris');
    const form = document.getElementById('form-tambah');
    const title = document.getElementById('modalInvTitle');
    const method = document.getElementById('invFormMethod');
    const kodeWrap = document.getElementById('invKodeWrap');
    if (data) {
        title.textContent = 'Edit Inventaris';
        form.action = data.action;
        method.value = 'PUT';
        kodeWrap.style.display = 'block';
        document.getElementById('invKode').value = data.kode || '';
        document.getElementById('invNama').value = data.nama || '';
        document.getElementById('invKategori').value = data.kategori || '';
        document.getElementById('invLokasi').value = data.lokasi || '';
        document.getElementById('invKondisi').value = data.kondisi || 'baik';
        document.getElementById('invPj').value = data.penanggung_jawab || '';
        document.getElementById('invStatus').value = data.status || 'tersedia';
    } else {
        title.textContent = 'Tambah Inventaris';
        form.action = '{{ route('sarpras.store') }}';
        method.value = 'POST';
        kodeWrap.style.display = 'block';
        form.reset();
        document.getElementById('invKategori').value = '';
        document.getElementById('invLokasi').value = '';
        document.getElementById('invKondisi').value = '';
        document.getElementById('invStatus').value = '';
        updateAutoKode();
    }
    modal.classList.add('active');
}
</script>
@endif
