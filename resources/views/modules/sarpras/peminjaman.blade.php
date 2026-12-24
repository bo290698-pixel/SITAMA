@extends('layouts.sdm-theme', ['judul' => 'Sarana & Prasarana'])

@section('title', 'Peminjaman Barang — Sarpras')

@section('sidebar')
    @include('modules.sarpras.sidebar')
@endsection

@section('content')
<div class="page-header-flex" style="margin-bottom:18px;">
    <div>
        <h2 class="page-title">Peminjaman Barang</h2>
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
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <button id="pmBtnCancelBulk" type="button" onclick="pmExitBulk()"
                    style="display:none;height:38px;padding:0 14px;align-items:center;gap:6px;background:#f3f7f6;color:#5b7371;border:1px solid #dbe6e4;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                Batal
            </button>
            <button id="pmBtnBulkDelete" type="button" onclick="pmHandleBulk()"
                    style="height:38px;padding:0 16px;display:inline-flex;align-items:center;gap:6px;background:#faf5f5;color:#a32929;border:1px solid #efd8d8;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                <i class="fas fa-trash"></i> <span id="pmBulkLabel">Hapus</span>
            </button>
            <button type="button" class="btn-save" onclick="openAjukanPeminjaman()"
                    style="height:38px;padding:0 16px;display:inline-flex;align-items:center;gap:6px;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                <i class="fas fa-plus"></i> {{ $isAdmin ? 'Tambah Peminjaman' : 'Ajukan Peminjaman' }}
            </button>
        </div>
    </div>

    <form id="pmBulkForm" method="POST" action="{{ route('sarpras.aduan.bulkDestroy') }}">
        @csrf
        @method('DELETE')
    <div class="table-container">
        <table class="custom-table" id="pinjamTable">
            <thead>
                <tr>
                    <th class="pm-check-col" style="display:none;width:38px;text-align:center;">
                        <input type="checkbox" id="pmCheckAll" onchange="pmToggleAll(this)" style="cursor:pointer;">
                    </th>
                    <th style="cursor:pointer;user-select:none;white-space:nowrap;" onclick="pinjamSort(1)">Kode <i class="fas fa-sort" style="margin-left:4px;opacity:0.45;"></i></th>
                    <th style="cursor:pointer;user-select:none;white-space:nowrap;" onclick="pinjamSort(2)">Tanggal <i class="fas fa-sort" style="margin-left:4px;opacity:0.45;"></i></th>
                    <th style="cursor:pointer;user-select:none;white-space:nowrap;" onclick="pinjamSort(3)">Peminjam <i class="fas fa-sort" style="margin-left:4px;opacity:0.45;"></i></th>
                    <th style="cursor:pointer;user-select:none;white-space:nowrap;" onclick="pinjamSort(4)">Lokasi / Ruang <i class="fas fa-sort" style="margin-left:4px;opacity:0.45;"></i></th>
                    <th style="cursor:pointer;user-select:none;white-space:nowrap;" onclick="pinjamSort(5)">Rincian Alat <i class="fas fa-sort" style="margin-left:4px;opacity:0.45;"></i></th>
                    <th style="cursor:pointer;user-select:none;white-space:nowrap;" onclick="pinjamSort(6)">Status <i class="fas fa-sort" style="margin-left:4px;opacity:0.45;"></i></th>
                    <th style="width:70px;text-align:center;white-space:nowrap;">Aksi</th>
                </tr>
            </thead>
            <tbody id="pinjamBody">
                @php
                    $pinjamStatusLabels = [
                        'Kirim Laporan' => 'Menunggu Verifikasi',
                        'Verifikasi Admin' => 'Diverifikasi',
                        'Tindakan Lapangan' => 'Diproses / Dipinjam',
                        'Konfirmasi Selesai' => 'Selesai',
                        'Ditolak' => 'Ditolak',
                    ];
                @endphp
                @forelse ($peminjamans as $p)
                    @php
                        $cleanBarang = preg_replace('/\s*·\s*Catatan:.*$/u', '', preg_replace('/\s*\(\d{2}\/\d{2}\/\d{4}\s+\d{2}:\d{2}\s+s\/d\s+\d{2}\/\d{2}\/\d{4}\s+\d{2}:\d{2}\)/', '', preg_replace('/^Pinjam\s*\(\d+\s*barang\):\s*/', '', $p->detail)));
                        $waktuRange = '';
                        if (preg_match('/\((\d{2}\/\d{2}\/\d{4}\s+\d{2}:\d{2}\s+s\/d\s+\d{2}\/\d{2}\/\d{4}\s+\d{2}:\d{2})\)/', $p->detail, $mWaktu)) {
                            $waktuRange = $mWaktu[1];
                        }
                        $catatanTeks = $p->catatan_admin ?: '';
                        if ($catatanTeks === '' && preg_match('/Catatan:\s*(.+)$/u', $p->detail, $mCat)) {
                            $catatanTeks = trim($mCat[1]);
                        }
                        $viewPayload = [
                            'kode' => $p->kode_tiket,
                            'tanggal' => $p->created_at ? $p->created_at->format('d/m/Y H:i') : '-',
                            'peminjam' => $p->nama_pelapor,
                            'wa' => ($p->no_wa && $p->no_wa !== '-') ? $p->no_wa : '',
                            'lokasi' => $p->kawasan,
                            'barang' => $cleanBarang,
                            'waktu' => $waktuRange,
                            'catatan' => $catatanTeks,
                            'status' => $pinjamStatusLabels[$p->status] ?? $p->status,
                            'raw_status' => $p->status,
                            'update_url' => route('sarpras.aduan.update', $p),
                        ];
                    @endphp
                    <tr data-status="{{ $p->status }}">
                        <td class="pm-check-col" style="display:none;text-align:center;">
                            <input type="checkbox" name="ids[]" class="pm-row-check" value="{{ $p->id }}" onchange="pmUpdateBulkState()" style="cursor:pointer;">
                        </td>
                        <td style="font-weight:700;color:var(--primary-dark);white-space:nowrap;font-family:monospace;letter-spacing:0.4px;">{{ $p->kode_tiket }}</td>
                        <td style="white-space:nowrap;color:var(--text-muted);">{{ $p->created_at ? $p->created_at->format('d/m/Y') : '-' }}</td>
                        <td style="white-space:nowrap;">
                            <div style="font-weight:600;color:var(--text-dark);">{{ $p->nama_pelapor }}</div>
                            @if ($p->no_wa && $p->no_wa !== '-')
                                <div style="font-size:0.74rem;color:var(--text-muted);">{{ $p->no_wa }}</div>
                            @endif
                        </td>
                        <td style="white-space:nowrap;">{{ $p->kawasan }}</td>
                        <td>{{ $cleanBarang }}</td>
                        <td style="white-space:nowrap;">
                            <span class="badge">{{ $pinjamStatusLabels[$p->status] ?? $p->status }}</span>
                        </td>
                        <td style="text-align:center;white-space:nowrap;">
                            <button type="button" class="action-btn btn-edit" title="Lihat Detail" onclick='openViewPeminjaman(@json($viewPayload))'>
                                <i class="fas fa-eye"></i>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center;padding:28px;color:var(--text-muted);">Belum ada data peminjaman / permintaan alat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    </form>
</div>

{{-- Modal Pop-Up View Detail Peminjaman --}}
<div class="modal-overlay" id="modalViewPeminjaman" onclick="if(event.target===this) this.classList.remove('active')">
    <div class="modal-content" style="max-width:520px;max-height:90vh;display:flex;flex-direction:column;padding:0;overflow:hidden;border-radius:20px;box-shadow:0 24px 60px rgba(7,36,42,0.28);">
        <div class="modal-header" style="padding:16px 22px;flex-shrink:0;background:linear-gradient(180deg,#008B5E 0%,#096781 100%);">
            <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:34px;height:34px;border-radius:10px;background:rgba(255,255,255,0.16);display:flex;align-items:center;justify-content:center;font-size:0.9rem;color:#fff;">
                    <i class="fas fa-clipboard-check"></i>
                </div>
                <div>
                    <h4 class="modal-title" style="margin:0;font-size:0.96rem;font-weight:700;">Detail Peminjaman</h4>
                    <div id="vpTanggal" style="font-size:0.7rem;color:rgba(255,255,255,0.82);margin-top:1px;"></div>
                </div>
            </div>
            <button type="button" class="btn-close-modal" onclick="document.getElementById('modalViewPeminjaman').classList.remove('active')" style="width:32px;height:32px;border-radius:9px;background:rgba(255,255,255,0.14);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:1.15rem;border:none;cursor:pointer;">&times;</button>
        </div>
        <div class="modal-body" style="padding:20px 22px;overflow-y:auto;flex:1;min-height:0;font-size:0.82rem;color:#143836;">
            {{-- Header Kode & Status --}}
            <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 14px;border-radius:14px;background:linear-gradient(135deg,#f3faf8 0%,#edf6f8 100%);border:1px solid #d7e9e6;margin-bottom:16px;">
                <div>
                    <div style="font-size:0.63rem;text-transform:uppercase;letter-spacing:0.7px;color:#6c8280;font-weight:600;">Kode Peminjaman</div>
                    <div id="vpKode" style="font-family:monospace;font-weight:700;font-size:0.98rem;color:#096781;letter-spacing:0.8px;margin-top:1px;"></div>
                </div>
                <span id="vpStatus" style="font-size:0.72rem;font-weight:700;color:#008B5E;background:#e6f6f2;border:1px solid #ccebe3;padding:5px 12px;border-radius:999px;"></span>
            </div>

            {{-- Metadata 2 Kolom --}}
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;padding-bottom:14px;border-bottom:1px solid #eef3f2;margin-bottom:16px;">
                <div style="display:flex;align-items:flex-start;gap:9px;">
                    <div style="width:30px;height:30px;border-radius:9px;background:#f2f8f7;color:#008B5E;display:flex;align-items:center;justify-content:center;font-size:0.78rem;flex-shrink:0;">
                        <i class="fas fa-user"></i>
                    </div>
                    <div>
                        <div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:0.5px;color:#6c8280;font-weight:600;">Peminjam</div>
                        <div id="vpPeminjam" style="font-weight:600;color:#143836;line-height:1.3;"></div>
                        <div id="vpWa" style="font-size:0.73rem;color:#6c8280;margin-top:1px;"></div>
                    </div>
                </div>
                <div style="display:flex;align-items:flex-start;gap:9px;">
                    <div style="width:30px;height:30px;border-radius:9px;background:#f2f8f7;color:#008B5E;display:flex;align-items:center;justify-content:center;font-size:0.78rem;flex-shrink:0;">
                        <i class="fas fa-door-open"></i>
                    </div>
                    <div>
                        <div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:0.5px;color:#6c8280;font-weight:600;">Lokasi / Ruang</div>
                        <div id="vpLokasi" style="font-weight:600;color:#143836;line-height:1.3;"></div>
                    </div>
                </div>
            </div>

            <div id="vpWaktuWrap" style="display:none;margin-bottom:14px;padding:10px 14px;border-radius:12px;background:#f3faf8;border:1px solid #d7e9e6;align-items:center;gap:10px;">
                <i class="fas fa-clock" style="color:#008B5E;"></i>
                <div>
                    <div style="font-size:0.63rem;text-transform:uppercase;letter-spacing:0.5px;color:#6c8280;font-weight:600;">Rentang Peminjaman</div>
                    <div id="vpWaktu" style="color:#096781;font-weight:700;font-size:0.8rem;"></div>
                </div>
            </div>

            {{-- Daftar Barang ala Kartu --}}
            <div style="border:1px solid #dfece9;border-radius:14px;overflow:hidden;margin-bottom:14px;">
                <div style="padding:9px 14px;background:#f6faf9;border-bottom:1px solid #e6f0ee;font-size:0.68rem;text-transform:uppercase;letter-spacing:0.6px;color:#5b7371;font-weight:700;">
                    Barang Dipinjam
                </div>
                <div id="vpBarang" style="padding:6px 14px;background:#ffffff;line-height:1.5;"></div>
            </div>

            <div id="vpCatatanWrap" style="display:none;background:#f8fbfa;border:1px solid #dfece9;border-radius:12px;padding:11px 14px;margin-bottom:14px;">
                <div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:0.5px;color:#6c8280;font-weight:700;margin-bottom:3px;">Catatan</div>
                <div id="vpCatatan" style="line-height:1.5;color:#5b7371;font-size:0.8rem;"></div>
            </div>

            @if ($isAdmin)
                <form id="vpVerifyForm" method="POST" action="" style="display:none;background:#ffffff;border:1.5px solid #ccebe3;border-radius:12px;padding:14px;">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="workflow_action" id="vpWorkflowAction" value="">
                    <div style="font-size:0.78rem;font-weight:700;color:#096781;margin-bottom:8px;">Verifikasi Admin</div>
                    <textarea name="catatan_verifikasi" id="vpCatatanVerif" rows="2" placeholder="Catatan verifikasi atau alasan penolakan..."
                              style="width:100%;padding:8px 10px;border:1.5px solid #d7e4e2;border-radius:9px;font-size:0.8rem;font-family:inherit;margin-bottom:10px;resize:vertical;"></textarea>
                    <div style="display:flex;gap:8px;">
                        <button type="button" onclick="submitVpVerify('terima')" class="btn-save" style="flex:1;justify-content:center;height:36px;border-radius:9px;font-size:0.8rem;">
                            <i class="fas fa-check"></i> Diterima
                        </button>
                        <button type="button" onclick="submitVpVerify('tolak')" style="flex:1;height:36px;border-radius:9px;border:1px solid #efd8d8;background:#faf5f5;color:#a32929;font-size:0.8rem;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:6px;">
                            <i class="fas fa-xmark"></i> Ditolak
                        </button>
                    </div>
                </form>
            @endif
        </div>
        <div class="modal-footer" style="padding:12px 22px;display:flex;justify-content:flex-end;flex-shrink:0;background:#f8fbfa;border-top:1px solid #e6f0ee;">
            <button type="button" class="btn-cancel" onclick="document.getElementById('modalViewPeminjaman').classList.remove('active')" style="border-radius:10px;padding:0 18px;height:38px;font-weight:600;">Tutup</button>
        </div>
    </div>
</div>

{{-- Modal Pop-Up Ajukan Peminjaman --}}
<div class="modal-overlay" id="modalAjukanPeminjaman" onclick="if(event.target===this) this.classList.remove('active')">
    <div class="modal-content" style="max-width:540px;max-height:92vh;display:flex;flex-direction:column;padding:0;overflow:hidden;border-radius:20px;box-shadow:0 24px 60px rgba(7,36,42,0.28);">
        <div class="modal-header" style="padding:16px 22px;flex-shrink:0;background:linear-gradient(180deg,#008B5E 0%,#096781 100%);">
            <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:34px;height:34px;border-radius:10px;background:rgba(255,255,255,0.16);display:flex;align-items:center;justify-content:center;font-size:0.9rem;color:#fff;">
                    <i class="fas fa-clipboard-list"></i>
                </div>
                <div>
                    <h4 class="modal-title" style="margin:0;font-size:0.98rem;font-weight:700;letter-spacing:-0.01em;">Ajukan Peminjaman</h4>
                    <div style="font-size:0.7rem;color:rgba(255,255,255,0.82);margin-top:1px;">Formulir permintaan &amp; peminjaman barang</div>
                </div>
            </div>
            <button type="button" class="btn-close-modal" onclick="document.getElementById('modalAjukanPeminjaman').classList.remove('active')" style="width:32px;height:32px;border-radius:9px;background:rgba(255,255,255,0.14);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:1.15rem;border:none;cursor:pointer;">&times;</button>
        </div>
        <form method="POST" action="{{ route('sarpras.peminjaman.store') }}" onsubmit="return validatePinjamCart(event)" style="display:flex;flex-direction:column;flex:1;min-height:0;">
            @csrf
            <input type="hidden" name="kode_tiket" id="pinjamKode" value="">
            <div class="modal-body" style="padding:18px 22px;overflow-y:auto;flex:1;min-height:0;">
                {{-- Strip Info Ringkas: Kode & Peminjam --}}
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:11px 14px;border-radius:14px;background:linear-gradient(135deg,#f3faf8 0%,#edf6f8 100%);border:1px solid #d7e9e6;margin-bottom:16px;">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div style="width:34px;height:34px;border-radius:50%;background:linear-gradient(180deg,#008B5E 0%,#096781 100%);color:#fff;display:flex;align-items:center;justify-content:center;font-size:0.8rem;font-weight:700;flex-shrink:0;">
                            {{ strtoupper(substr(auth()->user()?->name ?? 'P', 0, 1)) }}
                        </div>
                        <div>
                            <div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:0.6px;color:#6c8280;font-weight:600;">Peminjam</div>
                            <div style="font-size:0.82rem;font-weight:700;color:#143836;line-height:1.25;">{{ auth()->user()?->name }}</div>
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:0.6px;color:#6c8280;font-weight:600;">Kode Peminjaman</div>
                        <div id="pinjamKodeText" style="display:inline-block;margin-top:2px;font-family:monospace;font-size:0.82rem;font-weight:700;letter-spacing:0.8px;color:#096781;background:#ffffff;border:1px solid #ccebe3;padding:2px 10px;border-radius:8px;">--------</div>
                    </div>
                </div>

                {{-- Pilih Barang Search + Cart --}}
                <div style="margin-bottom:14px;position:relative;">
                    <label style="display:block;font-size:0.74rem;font-weight:600;color:#335452;margin-bottom:6px;">Pilih Barang</label>
                    <div style="position:relative;">
                        <i class="fas fa-search" style="position:absolute;left:13px;top:50%;transform:translateY(-50%);color:#7fa19d;font-size:0.78rem;pointer-events:none;"></i>
                        <input type="text" id="barangSearchInput" autocomplete="off"
                               onfocus="renderBarangDropdown()" oninput="renderBarangDropdown()"
                               placeholder="Cari kode atau nama barang..."
                               style="width:100%;height:40px;padding:0 14px 0 36px;border:1.5px solid #d7e4e2;border-radius:11px;font-size:0.82rem;background:#fbfdfd;color:#143836;outline:none;transition:border-color .15s;">
                    </div>
                    <div id="barangDropdownList" style="display:none;position:absolute;left:0;right:0;top:100%;margin-top:5px;background:#fff;border:1.5px solid #d7e4e2;border-radius:12px;box-shadow:0 14px 32px rgba(9,103,129,0.16);max-height:190px;overflow-y:auto;z-index:50;"></div>

                    {{-- Keranjang Barang --}}
                    <div id="pinjamCartWrap" style="margin-top:10px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                            <span style="font-size:0.72rem;font-weight:600;color:#5b7371;">Keranjang Barang</span>
                            <span id="pinjamCartCount" style="font-size:0.68rem;font-weight:700;color:#096781;background:#e6f6f2;border:1px solid #ccebe3;padding:2px 9px;border-radius:999px;">0 barang</span>
                        </div>
                        <div id="pinjamCartList" style="display:flex;flex-direction:column;gap:6px;min-height:44px;padding:8px;border:1.5px dashed #c8e3dd;border-radius:12px;background:#f8fbfa;">
                            <div style="font-size:0.76rem;color:#8aa3a0;text-align:center;padding:5px 0;">Belum ada barang dipilih.</div>
                        </div>
                        <div id="pinjamCartInputs"></div>
                    </div>
                </div>

                {{-- Rentang Waktu --}}
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px;">
                    <div>
                        <label style="display:block;font-size:0.74rem;font-weight:600;color:#335452;margin-bottom:6px;">Dari</label>
                        <input type="datetime-local" id="pinjamMulai" readonly
                               style="width:100%;height:39px;padding:0 11px;border:1.5px solid #dbe6e4;border-radius:11px;font-size:0.79rem;background:#f2f6f5;color:#096781;font-weight:600;cursor:not-allowed;">
                    </div>
                    <div>
                        <label style="display:block;font-size:0.74rem;font-weight:600;color:#335452;margin-bottom:6px;">Sampai</label>
                        <input type="datetime-local" name="waktu_selesai" id="pinjamSelesai" required
                               style="width:100%;height:39px;padding:0 11px;border:1.5px solid #d7e4e2;border-radius:11px;font-size:0.79rem;background:#fbfdfd;color:#143836;">
                    </div>
                </div>

                {{-- Catatan --}}
                <div>
                    <label style="display:block;font-size:0.74rem;font-weight:600;color:#335452;margin-bottom:6px;">Catatan</label>
                    <textarea name="catatan" rows="2" placeholder="Keperluan atau catatan tambahan..."
                              style="width:100%;padding:9px 12px;border:1.5px solid #d7e4e2;border-radius:11px;font-size:0.82rem;background:#fbfdfd;color:#143836;font-family:inherit;resize:vertical;"></textarea>
                </div>
            </div>
            <div class="modal-footer" style="padding:12px 22px;display:flex;justify-content:flex-end;gap:8px;flex-shrink:0;background:#f8fbfa;border-top:1px solid #e6f0ee;">
                <button type="button" class="btn-cancel" onclick="document.getElementById('modalAjukanPeminjaman').classList.remove('active')" style="border-radius:10px;padding:0 16px;height:38px;">Batal</button>
                <button type="submit" class="btn-save" style="border-radius:10px;padding:0 20px;height:38px;display:inline-flex;align-items:center;gap:7px;">
                    <i class="fas fa-paper-plane" style="font-size:0.76rem;"></i> Kirim Pengajuan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
@php
    $barangItems = ($barangs ?? collect())->map(fn ($b) => [
        'id' => $b->id,
        'kode' => $b->kode,
        'nama' => $b->nama,
        'lokasi' => $b->lokasi ?? '',
    ])->values()->all();
@endphp
const ALL_BARANGS = @json($barangItems);
let pinjamCart = [];

function openViewPeminjaman(d) {
    document.getElementById('vpKode').textContent = d.kode || '-';
    document.getElementById('vpStatus').textContent = d.status || '-';
    document.getElementById('vpPeminjam').textContent = d.peminjam || '-';
    const waEl = document.getElementById('vpWa');
    if (d.wa) {
        waEl.textContent = d.wa;
        waEl.style.display = 'block';
    } else {
        waEl.textContent = '';
        waEl.style.display = 'none';
    }
    document.getElementById('vpLokasi').textContent = d.lokasi || '-';
    document.getElementById('vpTanggal').textContent = d.tanggal ? `Diajukan pada ${d.tanggal}` : '';

    // Render barang dipinjam sebagai baris rapi
    const brgEl = document.getElementById('vpBarang');
    const items = (d.barang || '').split(/\s*,\s*/).filter(Boolean);
    if (items.length > 0) {
        brgEl.innerHTML = items.map((it, i) => {
            const border = i < items.length - 1 ? 'border-bottom:1px dashed #e6f0ee;' : '';
            const parts = it.split(/\s*-\s*/);
            if (parts.length >= 2) {
                const kode = parts[0];
                const nama = parts.slice(1).join(' - ');
                return `<div style="display:flex;align-items:center;gap:8px;padding:7px 0;${border}">
                    <span style="font-family:monospace;font-size:0.72rem;font-weight:700;color:#096781;background:#e6f6f2;border:1px solid #ccebe3;padding:2px 7px;border-radius:6px;white-space:nowrap;">${kode}</span>
                    <span style="font-weight:600;color:#143836;">${nama}</span>
                </div>`;
            }
            return `<div style="padding:7px 0;${border}font-weight:500;color:#143836;">${it}</div>`;
        }).join('');
    } else {
        brgEl.innerHTML = '<div style="padding:7px 0;color:#6c8280;">-</div>';
    }

    const waktuWrap = document.getElementById('vpWaktuWrap');
    if (d.waktu) {
        document.getElementById('vpWaktu').textContent = d.waktu;
        waktuWrap.style.display = 'flex';
    } else {
        waktuWrap.style.display = 'none';
    }

    const catWrap = document.getElementById('vpCatatanWrap');
    if (d.catatan) {
        document.getElementById('vpCatatan').textContent = d.catatan;
        catWrap.style.display = 'block';
    } else {
        catWrap.style.display = 'none';
    }

    const vf = document.getElementById('vpVerifyForm');
    if (vf) {
        if (d.raw_status === 'Kirim Laporan' && d.update_url) {
            vf.action = d.update_url;
            document.getElementById('vpCatatanVerif').value = '';
            vf.style.display = 'block';
        } else {
            vf.style.display = 'none';
        }
    }

    document.getElementById('modalViewPeminjaman').classList.add('active');
}

function submitVpVerify(action) {
    const cat = document.getElementById('vpCatatanVerif').value.trim();
    if (action === 'tolak' && !cat) {
        window.sitamaToast?.('Tuliskan alasan penolakan terlebih dahulu.', 'error');
        document.getElementById('vpCatatanVerif').focus();
        return;
    }
    document.getElementById('vpWorkflowAction').value = action;
    document.getElementById('vpVerifyForm').submit();
}

function generateKodePeminjaman() {
    const chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
    let out = '';
    for (let i = 0; i < 8; i++) {
        out += chars[Math.floor(Math.random() * chars.length)];
    }
    return out;
}

function openAjukanPeminjaman() {
    const now = new Date();
    now.setSeconds(0, 0);
    const pad = n => String(n).padStart(2, '0');
    const val = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}T${pad(now.getHours())}:${pad(now.getMinutes())}`;
    const kodeBaru = generateKodePeminjaman();
    document.getElementById('pinjamKode').value = kodeBaru;
    const kodeTxt = document.getElementById('pinjamKodeText');
    if (kodeTxt) kodeTxt.textContent = kodeBaru;
    document.getElementById('pinjamMulai').value = val;
    const selesai = document.getElementById('pinjamSelesai');
    selesai.min = val;
    if (selesai.value && selesai.value < val) selesai.value = '';
    pinjamCart = [];
    document.getElementById('barangSearchInput').value = '';
    document.getElementById('barangDropdownList').style.display = 'none';
    renderPinjamCart();
    document.getElementById('modalAjukanPeminjaman').classList.add('active');
}

function renderBarangDropdown() {
    const input = document.getElementById('barangSearchInput');
    const list = document.getElementById('barangDropdownList');
    const q = (input.value || '').toLowerCase().trim();
    const selectedIds = new Set(pinjamCart.map(x => x.id));
    const filtered = ALL_BARANGS.filter(b => {
        if (selectedIds.has(b.id)) return false;
        const hay = `${b.kode} ${b.nama} ${b.lokasi}`.toLowerCase();
        return !q || hay.includes(q);
    }).slice(0, 30);

    if (filtered.length === 0) {
        list.innerHTML = '<div style="padding:10px 12px;font-size:0.78rem;color:#94a3b8;text-align:center;">Barang tidak ditemukan / sudah dipilih.</div>';
    } else {
        list.innerHTML = filtered.map(b => `
            <div onclick="addBarangToCart(${b.id})"
                 style="padding:9px 12px;font-size:0.8rem;cursor:pointer;border-bottom:1px solid #f2f6f5;display:flex;justify-content:space-between;align-items:center;gap:8px;"
                 onmouseover="this.style.background='#f2f8f7'" onmouseout="this.style.background='#fff'">
                <div>
                    <strong style="color:#096781;">${b.kode}</strong> — <span>${b.nama}</span>
                    ${b.lokasi ? `<div style="font-size:0.72rem;color:#6c8280;">${b.lokasi}</div>` : ''}
                </div>
                <span style="font-size:0.72rem;color:#008B5E;font-weight:600;white-space:nowrap;"><i class="fas fa-plus"></i> Tambah</span>
            </div>
        `).join('');
    }
    list.style.display = 'block';
}

function addBarangToCart(id) {
    const found = ALL_BARANGS.find(b => b.id === id);
    if (!found || pinjamCart.some(x => x.id === id)) return;
    pinjamCart.push(found);
    document.getElementById('barangSearchInput').value = '';
    document.getElementById('barangDropdownList').style.display = 'none';
    renderPinjamCart();
}

function removeBarangFromCart(id) {
    pinjamCart = pinjamCart.filter(x => x.id !== id);
    renderPinjamCart();
}

function renderPinjamCart() {
    const list = document.getElementById('pinjamCartList');
    const inputs = document.getElementById('pinjamCartInputs');
    const count = document.getElementById('pinjamCartCount');
    count.textContent = `${pinjamCart.length} barang`;

    if (pinjamCart.length === 0) {
        list.innerHTML = '<div style="font-size:0.76rem;color:#94a3b8;text-align:center;padding:4px 0;">Belum ada barang dipilih.</div>';
        inputs.innerHTML = '';
        return;
    }

    list.innerHTML = pinjamCart.map(b => `
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;background:#fff;border:1px solid #dfece9;border-radius:8px;padding:7px 10px;font-size:0.78rem;">
            <div>
                <strong style="color:#096781;">${b.kode}</strong> — ${b.nama}
                ${b.lokasi ? `<span style="color:#6c8280;font-size:0.72rem;"> (${b.lokasi})</span>` : ''}
            </div>
            <button type="button" onclick="removeBarangFromCart(${b.id})" title="Hapus"
                    style="background:#faf5f5;border:1px solid #efd8d8;color:#a32929;width:24px;height:24px;border-radius:6px;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;font-size:0.7rem;">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `).join('');

    inputs.innerHTML = pinjamCart.map(b => `<input type="hidden" name="aset_ids[]" value="${b.id}">`).join('');
}

function validatePinjamCart(e) {
    if (pinjamCart.length === 0) {
        e.preventDefault();
        if (window.sitamaToast) {
            window.sitamaToast('Pilih minimal 1 barang ke dalam keranjang.', 'error');
        } else {
            alert('Pilih minimal 1 barang ke dalam keranjang.');
        }
        document.getElementById('barangSearchInput').focus();
        return false;
    }
    return true;
}

document.addEventListener('click', function (e) {
    const inp = document.getElementById('barangSearchInput');
    const dd = document.getElementById('barangDropdownList');
    if (dd && inp && !inp.contains(e.target) && !dd.contains(e.target)) {
        dd.style.display = 'none';
    }
});

let pmBulkMode = false;
function pmHandleBulk() {
    if (!pmBulkMode) {
        pmBulkMode = true;
        document.querySelectorAll('.pm-check-col').forEach(el => el.style.display = '');
        document.getElementById('pmBtnCancelBulk').style.display = 'inline-flex';
        pmUpdateBulkState();
        return;
    }
    const checked = document.querySelectorAll('.pm-row-check:checked').length;
    if (checked === 0) {
        window.sitamaToast?.('Pilih minimal satu data yang ingin dihapus.', 'error');
        return;
    }
    window.sitamaConfirm({
        title: 'Konfirmasi Hapus',
        message: `Hapus ${checked} peminjaman terpilih secara permanen?`,
        confirmText: 'Ya, Hapus',
        danger: true,
    }).then((ok) => {
        if (ok) document.getElementById('pmBulkForm').submit();
    });
}
function pmExitBulk() {
    pmBulkMode = false;
    document.querySelectorAll('.pm-check-col').forEach(el => el.style.display = 'none');
    document.querySelectorAll('.pm-row-check').forEach(c => c.checked = false);
    document.getElementById('pmCheckAll').checked = false;
    document.getElementById('pmBtnCancelBulk').style.display = 'none';
    document.getElementById('pmBulkLabel').textContent = 'Hapus';
}
function pmToggleAll(master) {
    document.querySelectorAll('.pm-row-check').forEach(c => c.checked = master.checked);
    pmUpdateBulkState();
}
function pmUpdateBulkState() {
    const count = document.querySelectorAll('.pm-row-check:checked').length;
    document.getElementById('pmBulkLabel').textContent = count > 0 ? `Hapus (${count})` : 'Hapus';
}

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
