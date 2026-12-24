@extends('layouts.sdm-theme', ['judul' => 'Sarana & Prasarana'])

@section('title', 'Peminjaman Ruang — Sarpras')

@section('sidebar')
    @include('modules.sarpras.sidebar')
@endsection

@section('content')
<div class="page-header-flex" style="margin-bottom:18px;">
    <div>
        <h2 class="page-title">Peminjaman Ruang</h2>
        <p class="page-subtitle">Daftar pengajuan peminjaman ruang kuliah, rapat, dan aula kampus.</p>
    </div>
</div>

<div class="card">
    <div class="flex-between-responsive" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:20px;">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <input type="text" id="prSearchInput" onkeyup="prFilter()" placeholder="Cari kode, peminjam, atau ruang..."
                   style="height:38px;padding:0 14px;border:1.5px solid #dbe6e4;border-radius:10px;width:270px;font-size:0.82rem;background:#fbfdfd;">
            <select id="prFilterStatus" onchange="prFilter()" aria-label="Filter Status"
                    style="height:38px;padding:0 32px 0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fbfdfd;color:#143836;cursor:pointer;font-family:inherit;">
                <option value="">Semua Status</option>
                <option value="Kirim Laporan">Menunggu Verifikasi</option>
                <option value="Tindakan Lapangan">Disetujui / Dipakai</option>
                <option value="Konfirmasi Selesai">Selesai</option>
                <option value="Ditolak">Ditolak</option>
            </select>
        </div>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <button id="prBtnCancelBulk" type="button" onclick="prExitBulk()"
                    style="display:none;height:38px;padding:0 14px;align-items:center;gap:6px;background:#f3f7f6;color:#5b7371;border:1px solid #dbe6e4;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                Batal
            </button>
            <button id="prBtnBulkDelete" type="button" onclick="prHandleBulk()"
                    style="height:38px;padding:0 16px;display:inline-flex;align-items:center;gap:6px;background:#faf5f5;color:#a32929;border:1px solid #efd8d8;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                <i class="fas fa-trash"></i> <span id="prBulkLabel">Hapus</span>
            </button>
            <button type="button" class="btn-save" onclick="openAjukanRuang()"
                    style="height:38px;padding:0 16px;display:inline-flex;align-items:center;gap:6px;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                <i class="fas fa-plus"></i> {{ $isAdmin ? 'Tambah Peminjaman Ruang' : 'Pinjam Ruang' }}
            </button>
        </div>
    </div>

    <form id="prBulkForm" method="POST" action="{{ route('sarpras.aduan.bulkDestroy') }}">
        @csrf
        @method('DELETE')
    <div class="table-container">
        <table class="custom-table" id="prTable">
            <thead>
                <tr>
                    <th class="pr-check-col" style="display:none;width:38px;text-align:center;">
                        <input type="checkbox" id="prCheckAll" onchange="prToggleAll(this)" style="cursor:pointer;">
                    </th>
                    <th style="cursor:pointer;user-select:none;white-space:nowrap;" onclick="prSort(1)">Kode <i class="fas fa-sort" style="margin-left:4px;opacity:0.45;"></i></th>
                    <th style="cursor:pointer;user-select:none;white-space:nowrap;" onclick="prSort(2)">Tanggal <i class="fas fa-sort" style="margin-left:4px;opacity:0.45;"></i></th>
                    <th style="cursor:pointer;user-select:none;white-space:nowrap;" onclick="prSort(3)">Peminjam <i class="fas fa-sort" style="margin-left:4px;opacity:0.45;"></i></th>
                    <th style="cursor:pointer;user-select:none;white-space:nowrap;" onclick="prSort(4)">Kawasan <i class="fas fa-sort" style="margin-left:4px;opacity:0.45;"></i></th>
                    <th style="cursor:pointer;user-select:none;white-space:nowrap;" onclick="prSort(5)">Ruang <i class="fas fa-sort" style="margin-left:4px;opacity:0.45;"></i></th>
                    <th style="cursor:pointer;user-select:none;white-space:nowrap;" onclick="prSort(6)">Status <i class="fas fa-sort" style="margin-left:4px;opacity:0.45;"></i></th>
                    <th style="width:70px;text-align:center;white-space:nowrap;">Aksi</th>
                </tr>
            </thead>
            <tbody id="prBody">
                @php
                    $prStatusLabels = [
                        'Kirim Laporan' => 'Menunggu Verifikasi',
                        'Verifikasi Admin' => 'Diverifikasi',
                        'Tindakan Lapangan' => 'Disetujui / Dipakai',
                        'Konfirmasi Selesai' => 'Selesai',
                        'Ditolak' => 'Ditolak',
                    ];
                @endphp
                @forelse ($peminjamans as $p)
                    @php
                        $waktuRange = '';
                        $ruangNama = $p->detail;
                        if (preg_match('/\((\d{2}\/\d{2}\/\d{4}\s+\d{2}:\d{2}\s+s\/d\s+\d{2}\/\d{2}\/\d{4}\s+\d{2}:\d{2})\)/', $p->detail, $mW)) {
                            $waktuRange = $mW[1];
                            $ruangNama = trim(str_replace($mW[0], '', $p->detail));
                        }
                        $prPayload = [
                            'kode' => $p->kode_tiket,
                            'tanggal' => $p->created_at ? $p->created_at->format('d/m/Y H:i') : '-',
                            'peminjam' => $p->nama_pelapor,
                            'kawasan' => $p->kawasan,
                            'ruang' => $ruangNama,
                            'waktu' => $waktuRange,
                            'catatan' => $p->catatan_admin ?? '',
                            'status' => $prStatusLabels[$p->status] ?? $p->status,
                            'raw_status' => $p->status,
                            'update_url' => route('sarpras.aduan.update', $p),
                        ];
                    @endphp
                    <tr data-status="{{ $p->status }}">
                        <td class="pr-check-col" style="display:none;text-align:center;">
                            <input type="checkbox" name="ids[]" class="pr-row-check" value="{{ $p->id }}" onchange="prUpdateBulkState()" style="cursor:pointer;">
                        </td>
                        <td style="font-weight:700;color:var(--primary-dark);white-space:nowrap;font-family:monospace;letter-spacing:0.4px;">{{ $p->kode_tiket }}</td>
                        <td style="white-space:nowrap;color:var(--text-muted);">{{ $p->created_at ? $p->created_at->format('d/m/Y') : '-' }}</td>
                        <td style="white-space:nowrap;font-weight:600;">{{ $p->nama_pelapor }}</td>
                        <td style="white-space:nowrap;">{{ $p->kawasan }}</td>
                        <td>{{ $ruangNama }}</td>
                        <td style="white-space:nowrap;"><span class="badge">{{ $prStatusLabels[$p->status] ?? $p->status }}</span></td>
                        <td style="text-align:center;white-space:nowrap;">
                            <button type="button" class="action-btn btn-edit" title="Lihat Detail" onclick='openViewPinjamRuang(@json($prPayload))'>
                                <i class="fas fa-eye"></i>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center;padding:28px;color:var(--text-muted);">Belum ada data peminjaman ruang.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    </form>
</div>

{{-- Modal Pop-Up View Detail Peminjaman Ruang --}}
<div class="modal-overlay" id="modalViewPinjamRuang" onclick="if(event.target===this) this.classList.remove('active')">
    <div class="modal-content" style="max-width:500px;max-height:90vh;display:flex;flex-direction:column;padding:0;overflow:hidden;border-radius:20px;box-shadow:0 24px 60px rgba(7,36,42,0.28);">
        <div class="modal-header" style="padding:16px 22px;flex-shrink:0;background:linear-gradient(180deg,#008B5E 0%,#096781 100%);">
            <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:34px;height:34px;border-radius:10px;background:rgba(255,255,255,0.16);display:flex;align-items:center;justify-content:center;font-size:0.9rem;color:#fff;">
                    <i class="fas fa-door-open"></i>
                </div>
                <div>
                    <h4 class="modal-title" style="margin:0;font-size:0.96rem;font-weight:700;">Detail Peminjaman Ruang</h4>
                    <div id="vrTanggal" style="font-size:0.7rem;color:rgba(255,255,255,0.82);margin-top:1px;"></div>
                </div>
            </div>
            <button type="button" class="btn-close-modal" onclick="document.getElementById('modalViewPinjamRuang').classList.remove('active')" style="width:32px;height:32px;border-radius:9px;background:rgba(255,255,255,0.14);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:1.15rem;border:none;cursor:pointer;">&times;</button>
        </div>
        <div class="modal-body" style="padding:20px 22px;overflow-y:auto;flex:1;min-height:0;font-size:0.82rem;color:#143836;">
            <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 14px;border-radius:14px;background:linear-gradient(135deg,#f3faf8 0%,#edf6f8 100%);border:1px solid #d7e9e6;margin-bottom:16px;">
                <div>
                    <div style="font-size:0.63rem;text-transform:uppercase;letter-spacing:0.7px;color:#6c8280;font-weight:600;">Kode Peminjaman</div>
                    <div id="vrKode" style="font-family:monospace;font-weight:700;font-size:0.98rem;color:#096781;letter-spacing:0.8px;margin-top:1px;"></div>
                </div>
                <span id="vrStatus" style="font-size:0.72rem;font-weight:700;color:#008B5E;background:#e6f6f2;border:1px solid #ccebe3;padding:5px 12px;border-radius:999px;"></span>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;padding-bottom:14px;border-bottom:1px solid #eef3f2;margin-bottom:14px;">
                <div>
                    <div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:0.5px;color:#6c8280;font-weight:600;">Peminjam</div>
                    <div id="vrPeminjam" style="font-weight:600;color:#143836;margin-top:2px;"></div>
                </div>
                <div>
                    <div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:0.5px;color:#6c8280;font-weight:600;">Kawasan</div>
                    <div id="vrKawasan" style="font-weight:600;color:#143836;margin-top:2px;"></div>
                </div>
            </div>
            <div style="margin-bottom:12px;padding:10px 14px;border-radius:12px;background:#f8fbfa;border:1px solid #dfece9;">
                <div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:0.5px;color:#6c8280;font-weight:600;margin-bottom:2px;">Ruang Dipinjam</div>
                <div id="vrRuang" style="font-weight:700;color:#096781;"></div>
            </div>
            <div id="vrWaktuWrap" style="display:none;margin-bottom:12px;padding:10px 14px;border-radius:12px;background:#f3faf8;border:1px solid #d7e9e6;align-items:center;gap:10px;">
                <i class="fas fa-clock" style="color:#008B5E;"></i>
                <div>
                    <div style="font-size:0.63rem;text-transform:uppercase;letter-spacing:0.5px;color:#6c8280;font-weight:600;">Jadwal Pemakaian</div>
                    <div id="vrWaktu" style="color:#096781;font-weight:700;font-size:0.8rem;"></div>
                </div>
            </div>
            <div id="vrCatatanWrap" style="display:none;background:#f8fbfa;border:1px solid #dfece9;border-radius:12px;padding:11px 14px;margin-bottom:14px;">
                <div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:0.5px;color:#6c8280;font-weight:700;margin-bottom:3px;">Catatan</div>
                <div id="vrCatatan" style="line-height:1.5;color:#5b7371;font-size:0.8rem;"></div>
            </div>

            @if ($isAdmin)
                <form id="vrVerifyForm" method="POST" action="" style="display:none;background:#ffffff;border:1.5px solid #ccebe3;border-radius:12px;padding:14px;">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="workflow_action" id="vrWorkflowAction" value="">
                    <div style="font-size:0.78rem;font-weight:700;color:#096781;margin-bottom:8px;">Verifikasi Admin</div>
                    <textarea name="catatan_verifikasi" id="vrCatatanVerif" rows="2" placeholder="Catatan verifikasi atau alasan penolakan..."
                              style="width:100%;padding:8px 10px;border:1.5px solid #d7e4e2;border-radius:9px;font-size:0.8rem;font-family:inherit;margin-bottom:10px;resize:vertical;"></textarea>
                    <div style="display:flex;gap:8px;">
                        <button type="button" onclick="submitVrVerify('terima')" class="btn-save" style="flex:1;justify-content:center;height:36px;border-radius:9px;font-size:0.8rem;">
                            <i class="fas fa-check"></i> Diterima
                        </button>
                        <button type="button" onclick="submitVrVerify('tolak')" style="flex:1;height:36px;border-radius:9px;border:1px solid #efd8d8;background:#faf5f5;color:#a32929;font-size:0.8rem;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:6px;">
                            <i class="fas fa-xmark"></i> Ditolak
                        </button>
                    </div>
                </form>
            @endif
        </div>
        <div class="modal-footer" style="padding:12px 22px;display:flex;justify-content:flex-end;flex-shrink:0;background:#f8fbfa;border-top:1px solid #e6f0ee;">
            <button type="button" class="btn-cancel" onclick="document.getElementById('modalViewPinjamRuang').classList.remove('active')" style="border-radius:10px;padding:0 18px;height:38px;font-weight:600;">Tutup</button>
        </div>
    </div>
</div>

{{-- Modal Pop-Up Ajukan Peminjaman Ruang --}}
<div class="modal-overlay" id="modalAjukanRuang" onclick="if(event.target===this) this.classList.remove('active')">
    <div class="modal-content" style="max-width:520px;max-height:92vh;display:flex;flex-direction:column;padding:0;overflow:hidden;border-radius:20px;box-shadow:0 24px 60px rgba(7,36,42,0.28);">
        <div class="modal-header" style="padding:16px 22px;flex-shrink:0;background:linear-gradient(180deg,#008B5E 0%,#096781 100%);">
            <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:34px;height:34px;border-radius:10px;background:rgba(255,255,255,0.16);display:flex;align-items:center;justify-content:center;font-size:0.9rem;color:#fff;">
                    <i class="fas fa-door-open"></i>
                </div>
                <div>
                    <h4 class="modal-title" style="margin:0;font-size:0.96rem;font-weight:700;">Ajukan Peminjaman Ruang</h4>
                    <div style="font-size:0.7rem;color:rgba(255,255,255,0.82);margin-top:1px;">Formulir jadwal pemakaian ruang kampus</div>
                </div>
            </div>
            <button type="button" class="btn-close-modal" onclick="document.getElementById('modalAjukanRuang').classList.remove('active')" style="width:32px;height:32px;border-radius:9px;background:rgba(255,255,255,0.14);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:1.15rem;border:none;cursor:pointer;">&times;</button>
        </div>
        <form method="POST" action="{{ route('sarpras.peminjaman_ruang.store') }}" style="display:flex;flex-direction:column;flex:1;min-height:0;">
            @csrf
            <input type="hidden" name="kode_tiket" id="prKode" value="">
            <div class="modal-body" style="padding:18px 22px;overflow-y:auto;flex:1;min-height:0;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:11px 14px;border-radius:14px;background:linear-gradient(135deg,#f3faf8 0%,#edf6f8 100%);border:1px solid #d7e9e6;margin-bottom:16px;">
                    <div>
                        <div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:0.6px;color:#6c8280;font-weight:600;">Peminjam</div>
                        <div style="font-size:0.84rem;font-weight:700;color:#143836;">{{ auth()->user()?->name }}</div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:0.6px;color:#6c8280;font-weight:600;">Kode</div>
                        <div id="prKodeText" style="display:inline-block;margin-top:2px;font-family:monospace;font-size:0.82rem;font-weight:700;letter-spacing:0.8px;color:#096781;background:#fff;border:1px solid #ccebe3;padding:2px 10px;border-radius:8px;">--------</div>
                    </div>
                </div>
                <div style="margin-bottom:14px;">
                    <label style="display:block;font-size:0.74rem;font-weight:600;color:#335452;margin-bottom:6px;">Pilih Ruang</label>
                    <select name="ruang_id" required style="width:100%;height:40px;padding:0 12px;border:1.5px solid #d7e4e2;border-radius:11px;font-size:0.82rem;background:#fbfdfd;">
                        <option value="">Isi Ruang</option>
                        @foreach ($ruangs ?? [] as $rg)
                            <option value="{{ $rg->id }}">{{ $rg->kode }} — {{ $rg->nama }}{{ $rg->kawasan ? ' (' . $rg->kawasan->nama . ')' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px;">
                    <div>
                        <label style="display:block;font-size:0.74rem;font-weight:600;color:#335452;margin-bottom:6px;">Dari</label>
                        <input type="datetime-local" name="waktu_mulai" required
                               style="width:100%;height:39px;padding:0 11px;border:1.5px solid #d7e4e2;border-radius:11px;font-size:0.79rem;background:#fbfdfd;">
                    </div>
                    <div>
                        <label style="display:block;font-size:0.74rem;font-weight:600;color:#335452;margin-bottom:6px;">Sampai</label>
                        <input type="datetime-local" name="waktu_selesai" required
                               style="width:100%;height:39px;padding:0 11px;border:1.5px solid #d7e4e2;border-radius:11px;font-size:0.79rem;background:#fbfdfd;">
                    </div>
                </div>
                <div>
                    <label style="display:block;font-size:0.74rem;font-weight:600;color:#335452;margin-bottom:6px;">Catatan / Keperluan</label>
                    <textarea name="catatan" rows="2" placeholder="Kegiatan atau kebutuhan tambahan..."
                              style="width:100%;padding:9px 12px;border:1.5px solid #d7e4e2;border-radius:11px;font-size:0.82rem;background:#fbfdfd;font-family:inherit;resize:vertical;"></textarea>
                </div>
            </div>
            <div class="modal-footer" style="padding:12px 22px;display:flex;justify-content:flex-end;gap:8px;flex-shrink:0;background:#f8fbfa;border-top:1px solid #e6f0ee;">
                <button type="button" class="btn-cancel" onclick="document.getElementById('modalAjukanRuang').classList.remove('active')" style="border-radius:10px;padding:0 16px;height:38px;">Batal</button>
                <button type="submit" class="btn-save" style="border-radius:10px;padding:0 20px;height:38px;display:inline-flex;align-items:center;gap:7px;">
                    <i class="fas fa-paper-plane" style="font-size:0.75rem;"></i> Kirim Pengajuan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openAjukanRuang() {
    const chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
    let kode = '';
    for (let i = 0; i < 8; i++) kode += chars[Math.floor(Math.random() * chars.length)];
    document.getElementById('prKode').value = kode;
    document.getElementById('prKodeText').textContent = kode;
    document.getElementById('modalAjukanRuang').classList.add('active');
}

function openViewPinjamRuang(d) {
    document.getElementById('vrKode').textContent = d.kode || '-';
    document.getElementById('vrStatus').textContent = d.status || '-';
    document.getElementById('vrPeminjam').textContent = d.peminjam || '-';
    document.getElementById('vrKawasan').textContent = d.kawasan || '-';
    document.getElementById('vrRuang').textContent = d.ruang || '-';
    document.getElementById('vrTanggal').textContent = d.tanggal ? `Diajukan pada ${d.tanggal}` : '';

    const wWrap = document.getElementById('vrWaktuWrap');
    if (d.waktu) {
        document.getElementById('vrWaktu').textContent = d.waktu;
        wWrap.style.display = 'flex';
    } else {
        wWrap.style.display = 'none';
    }

    const cWrap = document.getElementById('vrCatatanWrap');
    if (d.catatan) {
        document.getElementById('vrCatatan').textContent = d.catatan;
        cWrap.style.display = 'block';
    } else {
        cWrap.style.display = 'none';
    }
    const vf = document.getElementById('vrVerifyForm');
    if (vf) {
        if (d.raw_status === 'Kirim Laporan' && d.update_url) {
            vf.action = d.update_url;
            document.getElementById('vrCatatanVerif').value = '';
            vf.style.display = 'block';
        } else {
            vf.style.display = 'none';
        }
    }
    document.getElementById('modalViewPinjamRuang').classList.add('active');
}

function submitVrVerify(action) {
    const cat = document.getElementById('vrCatatanVerif').value.trim();
    if (action === 'tolak' && !cat) {
        window.sitamaToast?.('Tuliskan alasan penolakan terlebih dahulu.', 'error');
        document.getElementById('vrCatatanVerif').focus();
        return;
    }
    document.getElementById('vrWorkflowAction').value = action;
    document.getElementById('vrVerifyForm').submit();
}

let prBulkMode = false;
function prHandleBulk() {
    if (!prBulkMode) {
        prBulkMode = true;
        document.querySelectorAll('.pr-check-col').forEach(el => el.style.display = '');
        document.getElementById('prBtnCancelBulk').style.display = 'inline-flex';
        prUpdateBulkState();
        return;
    }
    const checked = document.querySelectorAll('.pr-row-check:checked').length;
    if (checked === 0) {
        window.sitamaToast?.('Pilih minimal satu data yang ingin dihapus.', 'error');
        return;
    }
    window.sitamaConfirm({
        title: 'Konfirmasi Hapus',
        message: `Hapus ${checked} peminjaman ruang terpilih secara permanen?`,
        confirmText: 'Ya, Hapus',
        danger: true,
    }).then((ok) => {
        if (ok) document.getElementById('prBulkForm').submit();
    });
}
function prExitBulk() {
    prBulkMode = false;
    document.querySelectorAll('.pr-check-col').forEach(el => el.style.display = 'none');
    document.querySelectorAll('.pr-row-check').forEach(c => c.checked = false);
    document.getElementById('prCheckAll').checked = false;
    document.getElementById('prBtnCancelBulk').style.display = 'none';
    document.getElementById('prBulkLabel').textContent = 'Hapus';
}
function prToggleAll(master) {
    document.querySelectorAll('.pr-row-check').forEach(c => c.checked = master.checked);
    prUpdateBulkState();
}
function prUpdateBulkState() {
    const count = document.querySelectorAll('.pr-row-check:checked').length;
    document.getElementById('prBulkLabel').textContent = count > 0 ? `Hapus (${count})` : 'Hapus';
}

let prSortCol = -1;
let prSortAsc = true;
function prSort(colIdx) {
    const tbody = document.getElementById('prBody');
    const rows = Array.from(document.querySelectorAll('#prBody tr[data-status]'));
    prSortAsc = prSortCol === colIdx ? !prSortAsc : true;
    prSortCol = colIdx;
    rows.sort((a, b) => {
        const ta = (a.children[colIdx]?.textContent || '').trim().toLowerCase();
        const tb = (b.children[colIdx]?.textContent || '').trim().toLowerCase();
        return prSortAsc ? ta.localeCompare(tb) : tb.localeCompare(ta);
    });
    rows.forEach(r => tbody.appendChild(r));
}

function prFilter() {
    const q = (document.getElementById('prSearchInput')?.value || '').toLowerCase().trim();
    const st = document.getElementById('prFilterStatus')?.value || '';
    document.querySelectorAll('#prBody tr[data-status]').forEach(r => {
        const matchQ = !q || r.textContent.toLowerCase().includes(q);
        const matchSt = !st || r.dataset.status === st;
        r.style.display = (matchQ && matchSt) ? '' : 'none';
    });
}
</script>
@endpush
