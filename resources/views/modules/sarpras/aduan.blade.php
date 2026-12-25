@extends('layouts.sdm-theme')
@section('title', 'Daftar Aduan')

@section('sidebar')
    @include('modules.sarpras.sidebar')
@endsection

@section('content')
<div class="page-header-flex" style="margin-bottom:18px;">
    <div>
        <h2 class="page-title">Daftar Aduan</h2>
        <p class="page-subtitle">Laporan kebersihan, sarana prasarana, dan pengajuan alat dari Portal Aduan.</p>
    </div>
</div>

<div class="card">
    {{-- Toolbar Filter & Hapus Massal di dalam Card --}}
    <div class="flex-between-responsive" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:20px;">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <input type="text" id="aduanSearchInput" onkeyup="aduanFilter()" placeholder="Cari kode tiket, pelapor, atau detail..."
                   style="height:38px;padding:0 14px;border:1.5px solid #dbe6e4;border-radius:10px;width:270px;font-size:0.82rem;background:#fbfdfd;">
            <select id="aduanFilterStatus" onchange="aduanFilter()" aria-label="Filter Status"
                    style="height:38px;padding:0 32px 0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fbfdfd;color:#143836;cursor:pointer;font-family:inherit;">
                <option value="">Semua Status</option>
                <option value="Kirim Laporan">Kirim Laporan</option>
                <option value="Tindakan Lapangan">Tindakan Lapangan</option>
                <option value="Konfirmasi Selesai">Konfirmasi Selesai</option>
                <option value="Ditolak">Ditolak</option>
            </select>
        </div>
        <div class="action-group" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <button id="aduanBtnCancelBulk" type="button" onclick="aduanExitBulk()"
                    style="display:none;height:38px;padding:0 14px;align-items:center;gap:6px;background:#f3f7f6;color:#5b7371;border:1px solid #dbe6e4;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                Batal
            </button>
            <button id="aduanBtnBulkDelete" type="button" onclick="aduanHandleBulk()"
                    style="height:38px;padding:0 16px;display:inline-flex;align-items:center;gap:6px;background:#faf5f5;color:#a32929;border:1px solid #efd8d8;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                <i class="fas fa-trash"></i> <span id="aduanBulkLabel">Hapus</span>
            </button>
        </div>
    </div>

    <form id="aduanBulkForm" method="POST" action="{{ route('sarpras.aduan.bulkDestroy') }}">
        @csrf
        @method('DELETE')
        <div class="table-container">
            <table class="custom-table" id="aduanTable">
                <thead>
                    <tr>
                        <th class="aduan-check-col" style="display:none;width:38px;text-align:center;">
                            <input type="checkbox" id="aduanCheckAll" onchange="aduanToggleAll(this)" style="cursor:pointer;">
                        </th>
                        <th style="cursor:pointer;user-select:none;" onclick="aduanSort(1)">Kode Tiket <i class="fas fa-sort sort-icon" data-col="1" style="margin-left:4px;opacity:0.45;"></i></th>
                        <th style="cursor:pointer;user-select:none;" onclick="aduanSort(2)">Pelapor <i class="fas fa-sort sort-icon" data-col="2" style="margin-left:4px;opacity:0.45;"></i></th>
                        <th style="cursor:pointer;user-select:none;" onclick="aduanSort(3)">Kawasan <i class="fas fa-sort sort-icon" data-col="3" style="margin-left:4px;opacity:0.45;"></i></th>
                        <th style="cursor:pointer;user-select:none;" onclick="aduanSort(4)">Jenis &amp; Ringkasan <i class="fas fa-sort sort-icon" data-col="4" style="margin-left:4px;opacity:0.45;"></i></th>
                        <th style="cursor:pointer;user-select:none;" onclick="aduanSort(5)">Status <i class="fas fa-sort sort-icon" data-col="5" style="margin-left:4px;opacity:0.45;"></i></th>
                        <th style="width:80px;text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="aduanBody">
                    @forelse ($aduans as $a)
                        <tr data-status="{{ $a->status }}">
                            <td class="aduan-check-col" style="display:none;text-align:center;">
                                <input type="checkbox" name="ids[]" class="aduan-row-check" value="{{ $a->id }}" onchange="aduanUpdateBulkState()" style="cursor:pointer;">
                            </td>
                            <td style="font-weight:700;color:var(--primary-dark);white-space:nowrap;">{{ $a->kode_tiket }}</td>
                            <td>
                                <div style="font-weight:600;">{{ $a->nama_pelapor }}</div>
                                <div style="font-size:0.74rem;color:var(--text-muted);">{{ $a->no_wa }}</div>
                            </td>
                            <td style="white-space:nowrap;">{{ $a->kawasan }}</td>
                            <td>
                                <span style="font-weight:600;">{{ $a->jenis }}</span> &middot;
                                <span style="color:var(--text-muted);">{{ \Illuminate\Support\Str::limit($a->detail, 60) }}</span>
                            </td>
                            <td style="white-space:nowrap;">
                                <span class="badge">{{ $a->status }}</span>
                            </td>
                            <td style="text-align:center;">
                                @php
                                    $aduanPayload = [
                                        'id' => $a->id,
                                        'kode' => $a->kode_tiket,
                                        'nama' => $a->nama_pelapor,
                                        'wa' => $a->no_wa,
                                        'kawasan' => $a->kawasan,
                                        'latitude' => $a->latitude,
                                        'longitude' => $a->longitude,
                                        'jenis' => $a->jenis,
                                        'detail' => $a->detail,
                                        'status' => $a->status,
                                        'petugas' => $a->petugas ?? '',
                                        'catatan_verifikasi' => $a->catatan_verifikasi ?? '',
                                        'catatan' => $a->catatan_admin ?? '',
                                        'alasan_tolak' => $a->alasan_tolak ?? '',
                                        'foto_url' => $a->foto_path ? route('sarpras.aduan.foto', $a) : '',
                                        'foto_selesai_url' => $a->foto_selesai_path ? route('sarpras.aduan.fotoSelesai', $a) : '',
                                        'action' => route('sarpras.aduan.update', $a),
                                    ];
                                @endphp
                                <button type="button" class="action-btn btn-edit" title="Lihat / Proses Aduan"
                                        onclick='openAduanModal(@json($aduanPayload))'>
                                    <i class="fas fa-edit"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center;padding:28px;color:var(--text-muted);">Belum ada aduan masuk.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>

    {{-- Bar Bawah: Dropdown Jumlah Data + Info + Pagination --}}
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-top:16px;padding-top:12px;border-top:1px solid #eef3f2;font-size:0.8rem;color:var(--text-muted);">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <select id="aduanPageSize" onchange="aduanChangePageSize()" aria-label="Jumlah Data"
                    style="height:32px;padding:0 26px 0 10px;border:1.5px solid #dbe6e4;border-radius:8px;font-size:0.78rem;background:#fbfdfd;color:#143836;cursor:pointer;font-family:inherit;">
                <option value="10" selected>10 data</option>
                <option value="25">25 data</option>
                <option value="50">50 data</option>
                <option value="all">Semua</option>
            </select>
            <span id="aduanPageInfo">Menampilkan 0 dari 0 data</span>
        </div>
        <div id="aduanPageButtons" class="pagination-container" style="display:flex;align-items:center;gap:4px;"></div>
    </div>
</div>

{{-- Modal Pop-Up Workflow Penanganan Aduan --}}
<div class="modal-overlay" id="aduanModal">
    <div class="modal-content" style="max-width:580px;padding:0;overflow:hidden;">
        <div class="modal-header" style="padding:15px 20px;">
            <h4 class="modal-title" id="amTitle" style="margin:0;font-size:0.95rem;">Detail Aduan</h4>
            <button type="button" class="btn-close-modal" onclick="closeAduanModal()" style="color:#fff;">&times;</button>
        </div>
        <form id="amForm" method="POST" action="" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <input type="hidden" name="workflow_action" id="amWorkflowAction" value="">
            <div class="modal-body" style="padding:20px;max-height:74vh;overflow-y:auto;">
                {{-- Indikator 4 Tahap Workflow (read-only) --}}
                <div id="amStepper" style="display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin-bottom:16px;">
                    <div class="wf-ind" data-step="1" style="padding:8px 6px;border-radius:10px;border:1.5px solid #dfece9;background:#f8fbfa;color:#5b7371;font-size:0.68rem;font-weight:600;text-align:center;">
                        <div style="font-size:0.6rem;opacity:0.75;">01</div>Laporan
                    </div>
                    <div class="wf-ind" data-step="2" style="padding:8px 6px;border-radius:10px;border:1.5px solid #dfece9;background:#f8fbfa;color:#5b7371;font-size:0.68rem;font-weight:600;text-align:center;">
                        <div style="font-size:0.6rem;opacity:0.75;">02</div>Verifikasi Admin
                    </div>
                    <div class="wf-ind" data-step="3" style="padding:8px 6px;border-radius:10px;border:1.5px solid #dfece9;background:#f8fbfa;color:#5b7371;font-size:0.68rem;font-weight:600;text-align:center;">
                        <div style="font-size:0.6rem;opacity:0.75;">03</div>Tindakan Lapangan
                    </div>
                    <div class="wf-ind" data-step="4" style="padding:8px 6px;border-radius:10px;border:1.5px solid #dfece9;background:#f8fbfa;color:#5b7371;font-size:0.68rem;font-weight:600;text-align:center;">
                        <div style="font-size:0.6rem;opacity:0.75;">04</div>Selesai
                    </div>
                </div>

                {{-- Ringkasan Laporan User --}}
                <div style="background:#f6faf9;border:1px solid #dfece9;border-radius:12px;padding:12px 14px;margin-bottom:16px;font-size:0.82rem;">
                    <div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:6px;">
                        <strong id="amPelapor" style="color:var(--primary-dark);"></strong>
                        <span id="amKawasan" class="badge"></span>
                    </div>
                    <div id="amDetail" style="color:var(--text-dark);line-height:1.55;"></div>
                    <div id="amCoordWrap" style="display:none;margin-top:8px;font-size:0.75rem;">
                        <a id="amCoordLink" href="#" target="_blank" rel="noopener" style="color:#096781;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;gap:5px;">
                            <i class="fas fa-map-location-dot"></i> <span id="amCoordText"></span>
                        </a>
                    </div>
                    <div id="amFotoWrap" style="display:none;margin-top:10px;">
                        <div style="font-size:0.72rem;color:var(--text-muted);margin-bottom:4px;">Foto Laporan Awal:</div>
                        <img id="amFoto" src="" alt="Bukti Foto" style="max-width:100%;max-height:190px;border-radius:10px;border:1px solid #dfece9;object-fit:cover;">
                    </div>
                </div>

                {{-- PANEL TAHAP 2: VERIFIKASI ADMIN (Diterima / Ditolak + Catatan) --}}
                <div id="panelVerifikasi" style="display:none;background:#ffffff;border:1.5px solid #ccebe3;border-radius:12px;padding:14px;">
                    <div style="font-size:0.84rem;font-weight:700;color:var(--primary-dark);margin-bottom:10px;">
                        Tahap 2 · Verifikasi Admin
                    </div>
                    <div class="form-group" style="margin-bottom:10px;">
                        <label style="display:block;font-size:0.78rem;font-weight:600;margin-bottom:5px;">Petugas / Kader</label>
                        <input type="text" name="petugas" id="amVerifyPetugas" class="form-control" readonly style="background:#f6faf9;">
                    </div>
                    <div class="form-group" style="margin-bottom:12px;">
                        <label style="display:block;font-size:0.78rem;font-weight:600;margin-bottom:5px;">Catatan Verifikasi / Alasan</label>
                        <textarea name="catatan_verifikasi" id="amCatatanVerifikasi" class="form-control" rows="2" placeholder="Tuliskan catatan verifikasi atau alasan penolakan..."></textarea>
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <button type="button" onclick="submitWorkflow('terima')" class="btn-save" style="flex:1;justify-content:center;">
                            <i class="fas fa-check"></i> Diterima
                        </button>
                        <button type="button" onclick="submitWorkflow('tolak')" style="flex:1;height:38px;padding:0 16px;border-radius:10px;border:1px solid #efd8d8;background:#faf5f5;color:#a32929;font-size:0.82rem;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:6px;">
                            <i class="fas fa-xmark"></i> Ditolak
                        </button>
                    </div>
                </div>

                {{-- PANEL TAHAP 3: TINDAKAN LAPANGAN (Dokumentasi & Catatan -> Selesai) --}}
                <div id="panelTindakan" style="display:none;background:#ffffff;border:1.5px solid #ccebe3;border-radius:12px;padding:14px;">
                    <div style="font-size:0.84rem;font-weight:700;color:var(--primary-dark);margin-bottom:10px;">
                        Tahap 3 · Tindakan Lapangan &amp; Dokumentasi Perbaikan
                    </div>
                    <div id="amVerifyNotePreview" style="display:none;background:#f6faf9;border:1px solid #dfece9;border-radius:10px;padding:9px 12px;margin-bottom:12px;font-size:0.78rem;color:var(--text-muted);"></div>
                    <div class="form-group" style="margin-bottom:10px;">
                        <label style="display:block;font-size:0.78rem;font-weight:600;margin-bottom:5px;">Petugas / Kader Pelaksana</label>
                        <input type="text" id="amTindakanPetugas" class="form-control" readonly style="background:#f6faf9;">
                    </div>
                    <div class="form-group" style="margin-bottom:10px;">
                        <label style="display:block;font-size:0.78rem;font-weight:600;margin-bottom:5px;">Foto Dokumentasi Perbaikan</label>
                        <input type="file" name="foto_selesai" id="amFotoSelesaiInput" accept="image/*" class="form-control" style="padding:6px 10px;">
                    </div>
                    <div class="form-group" style="margin-bottom:14px;">
                        <label style="display:block;font-size:0.78rem;font-weight:600;margin-bottom:5px;">Catatan Hasil Perbaikan *</label>
                        <textarea name="catatan_admin" id="amCatatan" class="form-control" rows="3" placeholder="Jelaskan tindakan perbaikan yang telah dilakukan..."></textarea>
                    </div>
                    <button type="button" onclick="submitWorkflow('selesai')" class="btn-save" style="width:100%;justify-content:center;">
                        <i class="fas fa-circle-check"></i> Selesaikan &amp; Konfirmasi Selesai
                    </button>
                </div>

                {{-- PANEL TAHAP 4: SELESAI (Ringkasan Dokumentasi) --}}
                <div id="panelSelesai" style="display:none;background:#e6f6f2;border:1px solid #ccebe3;border-radius:12px;padding:14px;font-size:0.82rem;">
                    <div style="font-weight:700;color:#008B5E;margin-bottom:6px;"><i class="fas fa-circle-check"></i> Proses Selesai</div>
                    <div id="amDonePetugas" style="color:var(--primary-dark);margin-bottom:4px;"></div>
                    <div id="amDoneVerifyCatatan" style="color:var(--text-muted);margin-bottom:4px;line-height:1.5;"></div>
                    <div id="amDoneCatatan" style="color:var(--text-dark);line-height:1.55;"></div>
                    <div id="amDoneFotoWrap" style="display:none;margin-top:10px;">
                        <div style="font-size:0.72rem;color:var(--text-muted);margin-bottom:4px;">Foto Dokumentasi Perbaikan:</div>
                        <img id="amDoneFoto" src="" alt="Dokumentasi Perbaikan" style="max-width:100%;max-height:200px;border-radius:10px;border:1px solid #ccebe3;object-fit:cover;">
                    </div>
                </div>

                {{-- PANEL DITOLAK --}}
                <div id="panelDitolak" style="display:none;background:#faf5f5;border:1px solid #efd8d8;border-radius:12px;padding:14px;font-size:0.82rem;color:#a32929;">
                    <div style="font-weight:700;margin-bottom:4px;"><i class="fas fa-circle-xmark"></i> Laporan Ditolak</div>
                    <div id="amRejectedReason" style="line-height:1.55;"></div>
                </div>
            </div>
            <div class="modal-footer" style="padding:12px 20px;display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" class="btn-cancel" onclick="closeAduanModal()">Tutup</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
let aduanBulkMode = false;
let aduanPage = 1;
let aduanPageSize = 10;
let aduanSortCol = -1;
let aduanSortAsc = true;

function getAduanRows() {
    return Array.from(document.querySelectorAll('#aduanBody tr[data-status]'));
}

function aduanFilter() {
    aduanPage = 1;
    aduanRender();
}

function aduanChangePageSize() {
    const val = document.getElementById('aduanPageSize').value;
    aduanPageSize = val === 'all' ? 999999 : parseInt(val, 10);
    aduanPage = 1;
    aduanRender();
}

function aduanRender() {
    const q = (document.getElementById('aduanSearchInput')?.value || '').toLowerCase().trim();
    const st = document.getElementById('aduanFilterStatus')?.value || '';
    const rows = getAduanRows();

    const matched = rows.filter(r => {
        const text = r.textContent.toLowerCase();
        const rSt = r.dataset.status || '';
        return (!q || text.includes(q)) && (!st || rSt === st);
    });

    rows.forEach(r => r.style.display = 'none');

    const total = matched.length;
    const start = (aduanPage - 1) * aduanPageSize;
    const end = Math.min(start + aduanPageSize, total);
    matched.slice(start, end).forEach(r => r.style.display = '');

    const info = document.getElementById('aduanPageInfo');
    if (info) {
        info.textContent = total === 0
            ? 'Menampilkan 0 dari 0 data'
            : `Menampilkan ${start + 1}–${end} dari ${total} data`;
    }

    const pager = document.getElementById('aduanPageButtons');
    if (!pager) return;
    const totalPages = Math.max(1, Math.ceil(total / aduanPageSize));
    let html = '';
    for (let i = 1; i <= totalPages; i++) {
        html += `<button type="button" onclick="aduanGoPage(${i})" class="page-btn ${i === aduanPage ? 'active' : ''}">${i}</button>`;
    }
    pager.innerHTML = totalPages > 1 ? html : '';
}

function aduanGoPage(p) {
    aduanPage = p;
    aduanRender();
}

function aduanSort(colIdx) {
    const tbody = document.getElementById('aduanBody');
    const rows = getAduanRows();
    aduanSortAsc = aduanSortCol === colIdx ? !aduanSortAsc : true;
    aduanSortCol = colIdx;

    rows.sort((a, b) => {
        const ta = (a.children[colIdx]?.textContent || '').trim().toLowerCase();
        const tb = (b.children[colIdx]?.textContent || '').trim().toLowerCase();
        return aduanSortAsc ? ta.localeCompare(tb) : tb.localeCompare(ta);
    });
    rows.forEach(r => tbody.appendChild(r));
    aduanRender();
}

function aduanHandleBulk() {
    if (!aduanBulkMode) {
        aduanBulkMode = true;
        document.querySelectorAll('.aduan-check-col').forEach(el => el.style.display = '');
        document.getElementById('aduanBtnCancelBulk').style.display = 'inline-flex';
        aduanUpdateBulkState();
        return;
    }
    const checked = document.querySelectorAll('.aduan-row-check:checked').length;
    if (checked === 0) {
        window.sitamaToast('Pilih minimal satu aduan yang ingin dihapus.', 'error');
        return;
    }
    window.sitamaConfirm({
        title: 'Hapus Aduan Terpilih',
        message: `Hapus ${checked} aduan terpilih secara permanen?`,
        confirmText: 'Ya, Hapus',
        danger: true,
    }).then((ok) => {
        if (ok) document.getElementById('aduanBulkForm').submit();
    });
}

function aduanExitBulk() {
    aduanBulkMode = false;
    document.querySelectorAll('.aduan-check-col').forEach(el => el.style.display = 'none');
    document.querySelectorAll('.aduan-row-check').forEach(c => c.checked = false);
    document.getElementById('aduanCheckAll').checked = false;
    document.getElementById('aduanBtnCancelBulk').style.display = 'none';
    document.getElementById('aduanBulkLabel').textContent = 'Hapus';
}

function aduanToggleAll(master) {
    document.querySelectorAll('.aduan-row-check').forEach(c => c.checked = master.checked);
    aduanUpdateBulkState();
}

function aduanUpdateBulkState() {
    const count = document.querySelectorAll('.aduan-row-check:checked').length;
    document.getElementById('aduanBulkLabel').textContent = count > 0 ? `Hapus (${count})` : 'Hapus';
}

function renderStepperIndicator(status) {
    let activeStep = 2; // Kirim Laporan -> menunggu tahap 2 (Verifikasi Admin)
    if (status === 'Tindakan Lapangan' || status === 'Verifikasi Admin') activeStep = 3;
    else if (status === 'Konfirmasi Selesai') activeStep = 4;
    else if (status === 'Ditolak') activeStep = 0;

    document.querySelectorAll('#amStepper .wf-ind').forEach(el => {
        const s = parseInt(el.dataset.step, 10);
        if (activeStep === 0 && s === 2) {
            el.style.background = '#faf5f5';
            el.style.borderColor = '#e5a3a3';
            el.style.color = '#a32929';
        } else if (s < activeStep || (activeStep === 4 && s === 4)) {
            el.style.background = '#e6f6f2';
            el.style.borderColor = '#008B5E';
            el.style.color = '#008B5E';
        } else if (s === activeStep) {
            el.style.background = 'linear-gradient(180deg, #008B5E 0%, #096781 100%)';
            el.style.borderColor = '#096781';
            el.style.color = '#ffffff';
        } else {
            el.style.background = '#f8fbfa';
            el.style.borderColor = '#dfece9';
            el.style.color = '#5b7371';
        }
    });
}

function normalizeStatus(st) {
    if (st === '01. Lapor' || st === 'Kirim Laporan' || !st) return 'Kirim Laporan';
    if (st === '02. Disposisi' || st === '03. Eksekusi' || st === 'Verifikasi Admin' || st === 'Tindakan Lapangan') return 'Tindakan Lapangan';
    if (st === '04. Tuntas' || st === 'Konfirmasi Selesai') return 'Konfirmasi Selesai';
    if (st === 'Ditolak') return 'Ditolak';
    return 'Kirim Laporan';
}

function submitWorkflow(action) {
    if (action === 'tolak') {
        const reason = document.getElementById('amCatatanVerifikasi').value.trim();
        if (!reason) {
            alert('Tuliskan catatan/alasan penolakan terlebih dahulu.');
            document.getElementById('amCatatanVerifikasi').focus();
            return;
        }
    }
    if (action === 'selesai') {
        const cat = document.getElementById('amCatatan').value.trim();
        if (!cat) {
            alert('Tuliskan catatan hasil perbaikan sebelum menyelesaikan aduan.');
            document.getElementById('amCatatan').focus();
            return;
        }
        document.getElementById('amVerifyPetugas').value = document.getElementById('amTindakanPetugas').value;
    }
    document.getElementById('amWorkflowAction').value = action;
    document.getElementById('amForm').submit();
}

const CURRENT_USER_NAME = @json(auth()->user()?->name ?? 'Admin Sarpras');

function openAduanModal(d) {
    const normStatus = normalizeStatus(d.status);
    document.getElementById('amTitle').textContent = `Aduan ${d.kode} — ${d.jenis}`;
    document.getElementById('amPelapor').textContent = `${d.nama} (${d.wa})`;
    document.getElementById('amKawasan').textContent = d.kawasan;
    document.getElementById('amDetail').textContent = d.detail;
    document.getElementById('amForm').action = d.action;

    renderStepperIndicator(normStatus);

    // Reset semua panel tahap
    ['panelVerifikasi', 'panelTindakan', 'panelSelesai', 'panelDitolak'].forEach(id => {
        document.getElementById(id).style.display = 'none';
    });
    document.getElementById('amCatatanVerifikasi').value = d.catatan_verifikasi || '';
    document.getElementById('amVerifyPetugas').value = CURRENT_USER_NAME;
    document.getElementById('amTindakanPetugas').value = CURRENT_USER_NAME;
    document.getElementById('amCatatan').value = '';
    const fileInp = document.getElementById('amFotoSelesaiInput');
    if (fileInp) fileInp.value = '';

    if (normStatus === 'Kirim Laporan') {
        document.getElementById('panelVerifikasi').style.display = 'block';
    } else if (normStatus === 'Tindakan Lapangan') {
        document.getElementById('panelTindakan').style.display = 'block';
        const vPrev = document.getElementById('amVerifyNotePreview');
        if (d.catatan_verifikasi) {
            vPrev.innerHTML = `<strong style="color:var(--primary-dark);">Catatan Verifikasi (Tahap 2):</strong> ${d.catatan_verifikasi}`;
            vPrev.style.display = 'block';
        } else {
            vPrev.style.display = 'none';
        }
    } else if (normStatus === 'Konfirmasi Selesai') {
        document.getElementById('panelSelesai').style.display = 'block';
        document.getElementById('amDonePetugas').textContent = d.petugas ? `Petugas: ${d.petugas}` : '';
        document.getElementById('amDoneVerifyCatatan').textContent = d.catatan_verifikasi ? `Catatan Verifikasi (Tahap 2): ${d.catatan_verifikasi}` : '';
        document.getElementById('amDoneCatatan').textContent = d.catatan ? `Catatan Perbaikan (Tahap 3): ${d.catatan}` : '';
        const dfw = document.getElementById('amDoneFotoWrap');
        if (d.foto_selesai_url) {
            document.getElementById('amDoneFoto').src = d.foto_selesai_url;
            dfw.style.display = 'block';
        } else {
            dfw.style.display = 'none';
        }
    } else if (normStatus === 'Ditolak') {
        document.getElementById('panelDitolak').style.display = 'block';
        document.getElementById('amRejectedReason').textContent = d.alasan_tolak || 'Laporan tidak dapat diproses.';
    }

    const coordWrap = document.getElementById('amCoordWrap');
    const coordLink = document.getElementById('amCoordLink');
    const coordText = document.getElementById('amCoordText');
    if (d.latitude !== null && d.latitude !== undefined && d.longitude !== null && d.longitude !== undefined) {
        const latStr = Number(d.latitude).toFixed(6);
        const lngStr = Number(d.longitude).toFixed(6);
        coordLink.href = `https://www.google.com/maps?q=${latStr},${lngStr}`;
        coordText.textContent = `Titik Pelapor: ${latStr}, ${lngStr}`;
        coordWrap.style.display = 'block';
    } else {
        coordWrap.style.display = 'none';
    }

    const fotoWrap = document.getElementById('amFotoWrap');
    const fotoImg = document.getElementById('amFoto');
    if (d.foto_url) {
        fotoImg.src = d.foto_url;
        fotoWrap.style.display = 'block';
    } else {
        fotoWrap.style.display = 'none';
    }

    document.getElementById('aduanModal').classList.add('active');
}

function closeAduanModal() {
    document.getElementById('aduanModal').classList.remove('active');
}

document.addEventListener('DOMContentLoaded', aduanRender);
</script>
@endpush
