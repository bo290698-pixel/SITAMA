@extends('layouts.sdm-theme', ['judul' => 'Sarana & Prasarana'])

@section('title', 'Master Data — Sarpras')

@section('sidebar')
    @include('modules.sarpras.sidebar')
@endsection

@section('content')
    <h2 class="page-title">Master Data</h2>
    @include('modules.sarpras.partials.master-tabs')

    <div class="dashboard-flex-row">
        {{-- Pengaturan Kode Inventaris --}}
        <div class="card flex-1">
            <div class="sdm-card-head">
                <h4 class="card-title-sm" style="margin:0;">Pengaturan Kode Inventaris</h4>
                <span class="sdm-chip-muted">{{ $kodeSetting->previewCode() }}</span>
            </div>

            <form method="POST" action="{{ route('sarpras.master.kode.update') }}">
                @csrf
                @method('PUT')

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px;">
                    <div>
                        <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Prefix</label>
                        <input type="text" name="prefix" value="{{ old('prefix', $kodeSetting->prefix) }}" required maxlength="24"
                               style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.84rem;background:#fbfdfd;">
                    </div>
                    <div>
                        <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Pemisah</label>
                        <input type="text" name="separator" value="{{ old('separator', $kodeSetting->separator) }}" required maxlength="8"
                               style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.84rem;background:#fbfdfd;">
                    </div>
                    <div>
                        <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Jumlah Digit</label>
                        <input type="number" name="digit_length" min="2" max="8" value="{{ old('digit_length', $kodeSetting->digit_length) }}" required
                               style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.84rem;background:#fbfdfd;">
                    </div>
                    <div style="display:flex;align-items:flex-end;padding-bottom:8px;">
                        <label style="display:inline-flex;align-items:center;gap:8px;font-size:0.8rem;color:#143836;cursor:pointer;">
                            <input type="checkbox" name="include_year" value="1" @checked(old('include_year', $kodeSetting->include_year))>
                            <span>Sertakan Tahun</span>
                        </label>
                    </div>
                </div>

                <div style="display:flex;justify-content:flex-end;">
                    <button type="submit" class="btn-save" style="height:38px;padding:0 18px;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                        Simpan Format Kode
                    </button>
                </div>
            </form>
        </div>

        {{-- Kategori Barang --}}
        <div class="card flex-2">
            <div class="sdm-card-head" style="margin-bottom:14px;">
                <div>
                    <h4 class="card-title-sm" style="margin:0;">Kategori Barang</h4>
                    <span class="sdm-chip-muted">{{ $kategoris->count() }} Kategori</span>
                </div>
                <button type="button" class="btn-save" onclick="openKategoriModal()"
                        style="height:36px;padding:0 16px;display:inline-flex;align-items:center;gap:6px;border-radius:10px;font-size:0.8rem;cursor:pointer;">
                    <i class="fas fa-plus"></i> Tambah Kategori
                </button>
            </div>

            {{-- Modal Pop-Up Tambah / Edit Kategori --}}
            <div class="modal-overlay {{ $errors->any() ? 'active' : '' }}" id="modalKategori" onclick="if(event.target===this) this.classList.remove('active')">
                <div class="modal-content" style="max-width:440px;padding:0;overflow:hidden;">
                    <div class="modal-header" style="padding:15px 20px;">
                        <h4 class="modal-title" id="modalKategoriTitle" style="margin:0;font-size:0.95rem;">Tambah Kategori Barang</h4>
                        <button type="button" class="btn-close-modal" onclick="document.getElementById('modalKategori').classList.remove('active')" style="color:#fff;">&times;</button>
                    </div>
                    <form method="POST" id="formKategori" action="{{ route('sarpras.master.kategori.store') }}">
                        @csrf
                        <input type="hidden" name="_method" id="katFormMethod" value="POST">
                        <div class="modal-body" style="padding:20px;">
                            <div style="margin-bottom:12px;">
                                <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Kode Kategori</label>
                                <input type="text" name="kode" id="katKode" value="{{ old('kode') }}" placeholder="mis. ELK" required maxlength="32"
                                       style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                            </div>
                            <div style="margin-bottom:12px;">
                                <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Nama Kategori</label>
                                <input type="text" name="nama" id="katNama" value="{{ old('nama') }}" placeholder="Nama kategori barang" required maxlength="100"
                                       style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                            </div>
                            <div id="katStatusWrap" style="display:none;">
                                <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Status</label>
                                <select name="is_active" id="katStatus" style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                                    <option value="1">Aktif</option>
                                    <option value="0">Non-Aktif</option>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer" style="padding:12px 20px;display:flex;justify-content:flex-end;gap:8px;">
                            <button type="button" class="btn-cancel" onclick="document.getElementById('modalKategori').classList.remove('active')">Batal</button>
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
                            <th>Nama Kategori</th>
                            <th>Preview Kode</th>
                            <th>Status</th>
                            <th style="width:90px;text-align:center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($kategoris as $kat)
                            <tr>
                                <td style="font-weight:600;color:var(--primary-dark);">{{ $kat->kode }}</td>
                                <td style="font-weight:500;">{{ $kat->nama }}</td>
                                <td>
                                    <code style="font-size:0.76rem;font-weight:600;color:#096781;background:#e6f6f2;border:1px solid #ccebe3;padding:3px 9px;border-radius:8px;white-space:nowrap;">
                                        {{ $kodeSetting->previewCode($kat->kode) }}
                                    </code>
                                </td>
                                <td>
                                    <span class="badge {{ $kat->is_active ? 'bg-green' : 'bg-red' }}" style="font-size:0.65rem;padding:2px 9px;">
                                        {{ $kat->is_active ? 'Aktif' : 'Non-Aktif' }}
                                    </span>
                                </td>
                                <td style="text-align:center;white-space:nowrap;">
                                    @php
                                        $katPayload = [
                                            'kode' => $kat->kode,
                                            'nama' => $kat->nama,
                                            'is_active' => $kat->is_active ? '1' : '0',
                                            'action' => route('sarpras.master.kategori.update', $kat),
                                        ];
                                    @endphp
                                    <button type="button" class="action-btn btn-edit" title="Edit" onclick='openKategoriModal(@json($katPayload))'><i class="fas fa-pen"></i></button>
                                    <form method="POST" action="{{ route('sarpras.master.kategori.destroy', $kat) }}" style="display:inline" data-confirm="Hapus kategori {{ $kat->nama }}?" data-confirm-title="Konfirmasi Hapus" data-confirm-ok="Ya, Hapus" data-confirm-danger="1">
                                        @csrf @method('DELETE')
                                        <button class="action-btn btn-delete" title="Non-aktifkan"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<script>
function openKategoriModal(data) {
    const modal = document.getElementById('modalKategori');
    const form = document.getElementById('formKategori');
    const title = document.getElementById('modalKategoriTitle');
    const method = document.getElementById('katFormMethod');
    const statusWrap = document.getElementById('katStatusWrap');
    if (data) {
        title.textContent = 'Edit Kategori Barang';
        form.action = data.action;
        method.value = 'PUT';
        document.getElementById('katKode').value = data.kode || '';
        document.getElementById('katNama').value = data.nama || '';
        document.getElementById('katStatus').value = data.is_active || '1';
        statusWrap.style.display = 'block';
    } else {
        title.textContent = 'Tambah Kategori Barang';
        form.action = '{{ route('sarpras.master.kategori.store') }}';
        method.value = 'POST';
        form.reset();
        statusWrap.style.display = 'none';
    }
    modal.classList.add('active');
}
</script>
@endsection
