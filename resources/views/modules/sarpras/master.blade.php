@extends('layouts.sdm-theme', ['judul' => 'Sarana & Prasarana'])

@section('title', 'Master Data — Sarpras')

@section('sidebar')
    @include('modules.sarpras.sidebar')
@endsection

@section('content')
    <h2 class="page-title">Master Data</h2>

    @if ($errors->any())
        <div style="background:#fdecec;color:#a32929;border:1px solid #f5cfcf;border-radius:10px;padding:12px 16px;font-size:0.82rem;margin-bottom:14px;">
            <i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}
        </div>
    @endif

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
            <div class="sdm-card-head">
                <h4 class="card-title-sm" style="margin:0;">Kategori Barang</h4>
                <span class="sdm-chip-muted">{{ $kategoris->count() }} Kategori</span>
            </div>

            <form method="POST"
                  action="{{ $editingKat ? route('sarpras.master.kategori.update', $editingKat) : route('sarpras.master.kategori.store') }}"
                  style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:16px;padding-bottom:14px;border-bottom:1px solid #eef3f2;">
                @csrf
                @if ($editingKat) @method('PUT') @endif
                <input type="text" name="kode" value="{{ old('kode', $editingKat?->kode) }}" placeholder="Kode (mis. ELK)" required maxlength="32"
                       style="height:38px;width:130px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fbfdfd;">
                <input type="text" name="nama" value="{{ old('nama', $editingKat?->nama) }}" placeholder="Nama kategori barang" required maxlength="100"
                       style="height:38px;flex:1;min-width:180px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fbfdfd;">
                @if ($editingKat)
                    <select name="is_active" style="height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fbfdfd;">
                        <option value="1" @selected($editingKat->is_active)>Aktif</option>
                        <option value="0" @selected(! $editingKat->is_active)>Non-Aktif</option>
                    </select>
                @endif
                <button type="submit" class="btn-save" style="height:38px;padding:0 16px;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                    {{ $editingKat ? 'Simpan' : 'Tambah' }}
                </button>
                @if ($editingKat)
                    <a href="{{ route('sarpras.master') }}" class="btn-cancel" style="height:38px;padding:0 12px;display:inline-flex;align-items:center;text-decoration:none;border-radius:10px;font-size:0.82rem;">Batal</a>
                @endif
            </form>

            <div class="table-container">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Kategori</th>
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
                                    <span class="badge {{ $kat->is_active ? 'bg-green' : 'bg-red' }}" style="font-size:0.65rem;padding:2px 9px;">
                                        {{ $kat->is_active ? 'Aktif' : 'Non-Aktif' }}
                                    </span>
                                </td>
                                <td style="text-align:center;white-space:nowrap;">
                                    <a href="{{ route('sarpras.master', ['edit_kat' => $kat->id]) }}" class="action-btn btn-edit" style="text-decoration:none;display:inline-flex;align-items:center;justify-content:center;" title="Edit"><i class="fas fa-pen"></i></a>
                                    <form method="POST" action="{{ route('sarpras.master.kategori.destroy', $kat) }}" style="display:inline" onsubmit="return confirm('Non-aktifkan kategori {{ $kat->nama }}?')">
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
@endsection
