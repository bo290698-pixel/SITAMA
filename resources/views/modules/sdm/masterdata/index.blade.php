@extends('layouts.app')

@section('title', 'Master Data — ' . $config['label'])

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <h1 class="h5 mb-1"><i class="bi {{ $config['icon'] }}"></i> {{ $config['label'] }}</h1>
        <p class="text-muted small mb-0">Master Data — Modul SDM</p>
    </div>
</div>

{{-- Tab tipe master data (scrollable di HP) --}}
<nav class="nav nav-pills flex-nowrap overflow-auto gap-1 pb-2 mb-3" style="scrollbar-width:none">
    @foreach (\App\Modules\Sdm\Controllers\MasterDataController::types() as $typeSlug => $t)
        <a href="{{ route('sdm.masterdata', ['type' => $typeSlug]) }}"
           class="nav-link flex-shrink-0 py-1 px-3 {{ $typeSlug === $type ? 'active' : 'text-body-secondary border bg-white' }}">
            {{ $t['label'] }}
        </a>
    @endforeach
</nav>

{{-- Form tambah/ubah (hanya yang berhak) --}}
@if ($canManage)
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body p-3">
        <h2 class="h6 mb-3">
            <i class="bi {{ $editing ? 'bi-pencil' : 'bi-plus-circle' }}"></i>
            {{ $editing ? 'Ubah: ' . $editing->nama : 'Tambah ' . $config['label'] }}
        </h2>
        <form method="POST"
              action="{{ $editing ? route('sdm.masterdata.update', ['type' => $type, 'id' => $editing->id]) : route('sdm.masterdata.store', $type) }}"
              class="row g-2">
            @csrf
            @if ($editing) @method('PUT') @endif

            @if (in_array('kategori', $config['fields']))
                <div class="col-6 col-md-3">
                    <input type="text" name="kategori" value="{{ old('kategori', $editing?->kategori) }}"
                           class="form-control" placeholder="Kategori" required>
                </div>
                <div class="col-6 col-md-2">
                    <input type="text" name="kode" value="{{ old('kode', $editing?->kode) }}"
                           class="form-control" placeholder="Kode">
                </div>
                <div class="col-12 col-md-4">
                    <input type="text" name="nama" value="{{ old('nama', $editing?->nama) }}"
                           class="form-control" placeholder="Nama" required>
                </div>
                <div class="col-6 col-md-2">
                    <input type="number" name="urutan" value="{{ old('urutan', $editing?->urutan ?? 0) }}"
                           class="form-control" placeholder="Urutan" min="0">
                </div>
            @elseif (in_array('kode', $config['fields']))
                <div class="col-6 col-md-3">
                    <input type="text" name="kode" value="{{ old('kode', $editing?->kode) }}"
                           class="form-control" placeholder="Kode">
                </div>
                <div class="col-12 col-md-5">
                    <input type="text" name="nama" value="{{ old('nama', $editing?->nama) }}"
                           class="form-control" placeholder="Nama" required>
                </div>
            @else
                <div class="col-12 col-md-5">
                    <input type="text" name="nama" value="{{ old('nama', $editing?->nama) }}"
                           class="form-control" placeholder="Nama" required>
                </div>
                @if ($config['has_alamat'])
                    <div class="col-12 col-md-4">
                        <input type="text" name="alamat" value="{{ old('alamat', $editing?->alamat) }}"
                               class="form-control" placeholder="Alamat">
                    </div>
                @endif
            @endif

            @if ($config['has_unit'])
                <div class="col-12 col-md-4">
                    <select name="unit_kerja_id" class="form-select">
                        <option value="">— Unit Kerja (opsional) —</option>
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}" @selected(old('unit_kerja_id', $editing?->unit_kerja_id) == $unit->id)>
                                {{ $unit->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="col-12 col-md-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm px-3">Simpan</button>
                @if ($editing)
                    <a href="{{ route('sdm.masterdata', $type) }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                @endif
            </div>
        </form>
    </div>
</div>
@endif

{{-- Daftar --}}
<form method="GET" class="row g-2 mb-2">
    <div class="col-8 col-md-4">
        <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Cari...">
    </div>
    <div class="col-4 col-md-auto">
        <button class="btn btn-sm btn-outline-secondary w-100"><i class="bi bi-search"></i></button>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 table-to-cards">
            <thead class="table-light">
                <tr>
                    @if (in_array('kategori', $config['fields']))
                        <th>Kategori</th><th>Kode</th>
                    @elseif (in_array('kode', $config['fields']))
                        <th>Kode</th>
                    @endif
                    <th>Nama</th>
                    @if ($config['has_unit'])<th>Unit Kerja</th>@endif
                    @if ($config['has_alamat'])<th>Alamat</th>@endif
                    <th>Status</th>
                    @if ($canManage)<th class="text-end">Aksi</th>@endif
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr class="{{ $item->is_active ? '' : 'text-muted opacity-75' }}">
                        @if (in_array('kategori', $config['fields']))
                            <td><span class="badge text-bg-light border">{{ $item->kategori }}</span></td>
                            <td>{{ $item->kode ?? '—' }}</td>
                        @elseif (in_array('kode', $config['fields']))
                            <td>{{ $item->kode ?? '—' }}</td>
                        @endif
                        <td class="fw-semibold">{{ $item->nama }}</td>
                        @if ($config['has_unit'])<td class="small">{{ $item->unitKerja?->nama ?? '—' }}</td>@endif
                        @if ($config['has_alamat'])<td class="small">{{ $item->alamat ?? '—' }}</td>@endif
                        <td>
                            @if ($item->is_active)
                                <span class="badge text-bg-success">Aktif</span>
                            @else
                                <span class="badge text-bg-secondary">Nonaktif</span>
                            @endif
                        </td>
                        @if ($canManage)
                            <td class="text-end text-nowrap">
                                <a href="{{ route('sdm.masterdata', ['type' => $type, 'edit' => $item->id, 'q' => $q]) }}"
                                   class="btn btn-sm btn-outline-primary" title="Ubah"><i class="bi bi-pencil"></i></a>
                                <form method="POST" action="{{ route('sdm.masterdata.destroy', ['type' => $type, 'id' => $item->id]) }}"
                                      class="d-inline" onsubmit="return confirm('Nonaktifkan {{ $item->nama }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="Nonaktifkan"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $items->links() }}</div>

<a href="{{ route('portal') }}" class="btn btn-link btn-sm text-decoration-none mt-2">
    <i class="bi bi-arrow-left"></i> Kembali ke daftar modul
</a>
@endsection
