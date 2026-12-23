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
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari kode atau judul kawasan..."
                       style="height:38px;padding:0 14px;border:1.5px solid #dbe6e4;border-radius:10px;width:250px;font-size:0.82rem;background:#fbfdfd;">
                <button type="submit" class="btn-cancel" style="height:38px;padding:0 14px;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                    <i class="fas fa-search"></i>
                </button>
            </form>

            <button type="button" class="btn-save" onclick="openKawasanModal()"
                    style="height:38px;padding:0 18px;display:inline-flex;align-items:center;gap:6px;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                <i class="fas fa-plus"></i> Tambah Kawasan
            </button>
        </div>

        <div class="table-container">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Judul &amp; Deskripsi</th>
                        <th>Luas</th>
                        <th>Dokumen</th>
                        <th>Titik Lokasi</th>
                        <th style="width:90px;text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $kw)
                        <tr>
                            <td style="font-weight:600;color:var(--primary-dark);white-space:nowrap;">{{ $kw->kode }}</td>
                            <td>
                                <div style="display:flex;align-items:center;gap:10px;">
                                    @if ($kw->foto)
                                        <img src="{{ route('sarpras.kawasan.foto', $kw) }}" alt="{{ $kw->nama }}"
                                             style="width:40px;height:40px;border-radius:10px;object-fit:cover;border:1.5px solid #dbe6e4;flex-shrink:0;">
                                    @else
                                        <div style="width:40px;height:40px;border-radius:10px;background:#e4f1ef;color:var(--primary);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                            <i class="fas fa-map-location-dot"></i>
                                        </div>
                                    @endif
                                    <div>
                                        <div style="font-weight:600;color:var(--primary-dark);">{{ $kw->nama }}</div>
                                        @if ($kw->keterangan)
                                            <div style="font-size:0.73rem;color:var(--text-muted);">{{ $kw->keterangan }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td style="white-space:nowrap;">{{ $kw->luas ?: '-' }}</td>
                            <td>
                                @if (!empty($kw->dokumen))
                                    <div style="display:flex;flex-wrap:wrap;gap:4px;">
                                        @foreach ($kw->dokumen as $idx => $doc)
                                            <a href="{{ route('sarpras.kawasan.dokumen.download', [$kw, $idx]) }}"
                                               class="badge" style="text-decoration:none;font-size:0.65rem;padding:3px 8px;" title="Unduh {{ $doc['name'] ?? 'Dokumen' }}">
                                                <i class="fas fa-file-arrow-down" style="margin-right:3px;"></i>{{ \Illuminate\Support\Str::limit($doc['name'] ?? 'Dokumen', 18) }}
                                            </a>
                                        @endforeach
                                    </div>
                                @else
                                    <span style="font-size:0.74rem;color:var(--text-muted);">-</span>
                                @endif
                            </td>
                            <td style="white-space:nowrap;">
                                @if ($kw->latitude && $kw->longitude)
                                    <a href="https://www.google.com/maps?q={{ $kw->latitude }},{{ $kw->longitude }}" target="_blank" rel="noopener"
                                       class="badge" style="text-decoration:none;font-size:0.66rem;padding:3px 9px;" title="Buka di Google Maps">
                                        <i class="fas fa-location-dot" style="margin-right:4px;"></i>{{ number_format((float) $kw->latitude, 5) }}, {{ number_format((float) $kw->longitude, 5) }}
                                    </a>
                                @else
                                    <span style="font-size:0.74rem;color:var(--text-muted);">-</span>
                                @endif
                            </td>
                            <td style="text-align:center;white-space:nowrap;">
                                @php
                                    $kwPayload = [
                                        'id' => $kw->id,
                                        'kode' => $kw->kode,
                                        'nama' => $kw->nama,
                                        'foto_url' => $kw->foto ? route('sarpras.kawasan.foto', $kw) : '',
                                        'luas' => $kw->luas,
                                        'latitude' => $kw->latitude,
                                        'longitude' => $kw->longitude,
                                        'keterangan' => $kw->keterangan,
                                    ];
                                @endphp
                                <button type="button" class="action-btn btn-edit" title="Edit Kawasan"
                                        onclick='openKawasanModal(@json($kwPayload))'>
                                    <i class="fas fa-pen"></i>
                                </button>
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

    {{-- Modal Popup Tambah / Edit Kawasan --}}
    <div id="kawasanModal" class="modal-overlay" style="display:none;" onclick="if(event.target===this) closeKawasanModal()">
        <div class="modal-content" style="max-width:560px;padding:0;overflow:hidden;">
            <div class="modal-header" style="padding:15px 20px;display:flex;justify-content:space-between;align-items:center;">
                <h4 id="kawasanModalTitle" class="modal-title" style="margin:0;font-size:0.95rem;">Tambah Kawasan</h4>
                <button type="button" onclick="closeKawasanModal()" style="background:none;border:none;color:#fff;font-size:1.3rem;cursor:pointer;line-height:1;">&times;</button>
            </div>
            <form id="kawasanModalForm" method="POST" action="{{ route('sarpras.kawasan.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_method" id="kawasanMethod" value="POST">
                <div style="padding:18px 20px;">
                    {{-- Foto Profil Kawasan --}}
                    <div style="display:flex;align-items:center;gap:14px;padding:12px 14px;background:#f6faf9;border:1px solid #e2ebe9;border-radius:14px;margin-bottom:14px;">
                        <div style="position:relative;width:68px;height:68px;flex-shrink:0;">
                            <img id="kwFotoPreview" src="" alt="Preview" style="display:none;width:68px;height:68px;border-radius:14px;object-fit:cover;border:2px solid #dbe6e4;">
                            <div id="kwFotoPlaceholder" style="width:68px;height:68px;border-radius:14px;background:#e4f1ef;color:var(--primary);display:flex;align-items:center;justify-content:center;font-size:1.5rem;border:2px solid #dbe6e4;">
                                <i class="fas fa-image"></i>
                            </div>
                            <label for="kwFotoInput" title="Pilih Foto Kawasan"
                                   style="position:absolute;right:-6px;bottom:-6px;width:26px;height:26px;border-radius:50%;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;font-size:0.7rem;cursor:pointer;border:2px solid #fff;box-shadow:0 3px 8px rgba(0,0,0,0.18);">
                                <i class="fas fa-camera"></i>
                            </label>
                            <input type="file" id="kwFotoInput" name="foto" accept="image/jpeg,image/png,image/webp" style="display:none;" onchange="previewKawasanFoto(this)">
                        </div>
                        <div>
                            <div style="font-size:0.8rem;font-weight:600;color:var(--primary-dark);">Foto Profil Kawasan</div>
                            <div id="kwFotoHint" style="font-size:0.72rem;color:var(--text-muted);margin-top:2px;">Klik ikon kamera untuk unggah foto (JPG/PNG/WEBP, maks 2MB).</div>
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1.6fr;gap:12px;margin-bottom:12px;">
                        <div>
                            <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Kode</label>
                            <input type="text" name="kode" id="kwKode" required placeholder="KW-05"
                                   style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fbfdfd;">
                        </div>
                        <div>
                            <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Judul Kawasan</label>
                            <input type="text" name="nama" id="kwNama" required placeholder="Kompleks ..."
                                   style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fbfdfd;">
                        </div>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;margin-bottom:12px;">
                        <div>
                            <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Luas</label>
                            <input type="text" name="luas" id="kwLuas" placeholder="500 m²"
                                   style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fbfdfd;">
                        </div>
                        <div>
                            <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Latitude</label>
                            <input type="text" name="latitude" id="kwLat" placeholder="-7.84250570"
                                   style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fbfdfd;">
                        </div>
                        <div>
                            <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Longitude</label>
                            <input type="text" name="longitude" id="kwLng" placeholder="110.43632864"
                                   style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fbfdfd;">
                        </div>
                    </div>
                    <div style="margin-bottom:12px;">
                        <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Deskripsi</label>
                        <textarea name="keterangan" id="kwDesc" rows="2" placeholder="Deskripsi singkat kawasan..."
                                  style="width:100%;padding:9px 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fbfdfd;font-family:inherit;resize:vertical;"></textarea>
                    </div>
                    <div>
                        <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Dokumen-dokumen</label>
                        <input type="file" name="dokumen_files[]" id="kwDocs" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx"
                               style="width:100%;height:38px;padding:6px 10px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.76rem;background:#fbfdfd;">
                    </div>
                </div>
                <div class="modal-footer" style="padding:12px 20px;display:flex;justify-content:flex-end;gap:8px;">
                    <button type="button" class="btn-cancel" onclick="closeKawasanModal()" style="height:36px;padding:0 14px;cursor:pointer;">Batal</button>
                    <button type="submit" class="btn-save" style="height:36px;padding:0 18px;cursor:pointer;">Simpan</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function openKawasanModal(data) {
        const form = document.getElementById('kawasanModalForm');
        const title = document.getElementById('kawasanModalTitle');
        const method = document.getElementById('kawasanMethod');
        const docs = document.getElementById('kwDocs');
        const fotoInput = document.getElementById('kwFotoInput');
        const preview = document.getElementById('kwFotoPreview');
        const placeholder = document.getElementById('kwFotoPlaceholder');
        const hint = document.getElementById('kwFotoHint');
        if (docs) docs.value = '';
        if (fotoInput) fotoInput.value = '';

        if (data && data.id) {
            title.textContent = 'Edit Kawasan';
            form.action = '/sarpras/kawasan/' + data.id;
            method.value = 'PUT';
            document.getElementById('kwKode').value = data.kode || '';
            document.getElementById('kwNama').value = data.nama || '';
            document.getElementById('kwLuas').value = data.luas || '';
            document.getElementById('kwLat').value = data.latitude || '';
            document.getElementById('kwLng').value = data.longitude || '';
            document.getElementById('kwDesc').value = data.keterangan || '';
            if (data.foto_url) {
                preview.src = data.foto_url;
                preview.style.display = 'block';
                placeholder.style.display = 'none';
                hint.textContent = 'Klik ikon kamera untuk mengganti foto kawasan.';
            } else {
                preview.style.display = 'none';
                placeholder.style.display = 'flex';
                hint.textContent = 'Klik ikon kamera untuk unggah foto (JPG/PNG/WEBP, maks 2MB).';
            }
        } else {
            title.textContent = 'Tambah Kawasan';
            form.action = '{{ route('sarpras.kawasan.store') }}';
            method.value = 'POST';
            document.getElementById('kwKode').value = '';
            document.getElementById('kwNama').value = '';
            document.getElementById('kwLuas').value = '';
            document.getElementById('kwLat').value = '';
            document.getElementById('kwLng').value = '';
            document.getElementById('kwDesc').value = '';
            preview.style.display = 'none';
            placeholder.style.display = 'flex';
            hint.textContent = 'Klik ikon kamera untuk unggah foto (JPG/PNG/WEBP, maks 2MB).';
        }

        document.getElementById('kawasanModal').style.display = 'flex';
    }

    function previewKawasanFoto(input) {
        const preview = document.getElementById('kwFotoPreview');
        const placeholder = document.getElementById('kwFotoPlaceholder');
        const hint = document.getElementById('kwFotoHint');
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function (e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
                placeholder.style.display = 'none';
                hint.textContent = input.files[0].name;
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    function closeKawasanModal() {
        document.getElementById('kawasanModal').style.display = 'none';
    }
</script>
@endpush
