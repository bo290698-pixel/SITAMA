@extends('layouts.sdm-theme', ['judul' => 'Sarana & Prasarana'])

@section('title', 'Pengajuan Barang — Sarpras')

@section('sidebar')
    @include('modules.sarpras.sidebar')
@endsection

@section('content')
<div class="page-header-flex" style="margin-bottom:18px;">
    <div>
        <h2 class="page-title">Pengajuan Barang</h2>
        <p class="page-subtitle">Daftar usulan pengadaan &amp; pembelian barang untuk kebutuhan unit kerja.</p>
    </div>
</div>

<div class="card">
    <div class="flex-between-responsive" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:20px;">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <input type="text" id="ajuSearchInput" onkeyup="ajuFilter()" placeholder="Cari kode, pengaju, atau barang..."
                   style="height:38px;padding:0 14px;border:1.5px solid #dbe6e4;border-radius:10px;width:270px;font-size:0.82rem;background:#fbfdfd;">
            <select id="ajuFilterStatus" onchange="ajuFilter()" aria-label="Filter Status"
                    style="height:38px;padding:0 32px 0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fbfdfd;color:#143836;cursor:pointer;font-family:inherit;">
                <option value="">Semua Status</option>
                <option value="Kirim Laporan">Menunggu Verifikasi</option>
                <option value="Tindakan Lapangan">Diproses</option>
                <option value="Konfirmasi Selesai">Selesai</option>
                <option value="Ditolak">Ditolak</option>
            </select>
        </div>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <button id="ajBtnCancelBulk" type="button" onclick="ajExitBulk()"
                    style="display:none;height:38px;padding:0 14px;align-items:center;gap:6px;background:#f3f7f6;color:#5b7371;border:1px solid #dbe6e4;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                Batal
            </button>
            <button id="ajBtnBulkDelete" type="button" onclick="ajHandleBulk()"
                    style="height:38px;padding:0 16px;display:inline-flex;align-items:center;gap:6px;background:#faf5f5;color:#a32929;border:1px solid #efd8d8;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                <i class="fas fa-trash"></i> <span id="ajBulkLabel">Hapus</span>
            </button>
            <button type="button" class="btn-save" onclick="openAjukanBarang()"
                    style="height:38px;padding:0 16px;display:inline-flex;align-items:center;gap:6px;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                <i class="fas fa-cart-plus"></i> {{ $isAdmin ? 'Tambah Pengajuan' : 'Ajukan Barang' }}
            </button>
        </div>
    </div>

    <form id="ajBulkForm" method="POST" action="{{ route('sarpras.aduan.bulkDestroy') }}">
        @csrf
        @method('DELETE')
    <div class="table-container">
        <table class="custom-table" id="ajuTable">
            <thead>
                <tr>
                    <th class="aj-check-col" style="display:none;width:38px;text-align:center;">
                        <input type="checkbox" id="ajCheckAll" onchange="ajToggleAll(this)" style="cursor:pointer;">
                    </th>
                    <th style="cursor:pointer;user-select:none;white-space:nowrap;" onclick="ajuSort(1)">Kode <i class="fas fa-sort" style="margin-left:4px;opacity:0.45;"></i></th>
                    <th style="cursor:pointer;user-select:none;white-space:nowrap;" onclick="ajuSort(2)">Tanggal <i class="fas fa-sort" style="margin-left:4px;opacity:0.45;"></i></th>
                    <th style="cursor:pointer;user-select:none;white-space:nowrap;" onclick="ajuSort(3)">Pengaju <i class="fas fa-sort" style="margin-left:4px;opacity:0.45;"></i></th>
                    <th style="cursor:pointer;user-select:none;white-space:nowrap;" onclick="ajuSort(4)">Kawasan <i class="fas fa-sort" style="margin-left:4px;opacity:0.45;"></i></th>
                    <th style="cursor:pointer;user-select:none;white-space:nowrap;" onclick="ajuSort(5)">Total Belanja <i class="fas fa-sort" style="margin-left:4px;opacity:0.45;"></i></th>
                    <th style="cursor:pointer;user-select:none;white-space:nowrap;" onclick="ajuSort(6)">Status <i class="fas fa-sort" style="margin-left:4px;opacity:0.45;"></i></th>
                    <th style="width:70px;text-align:center;white-space:nowrap;">Aksi</th>
                </tr>
            </thead>
            <tbody id="ajuBody">
                @php
                    $ajuStatusLabels = [
                        'Kirim Laporan' => 'Menunggu Verifikasi',
                        'Verifikasi Admin' => 'Diverifikasi',
                        'Tindakan Lapangan' => 'Diproses',
                        'Konfirmasi Selesai' => 'Selesai',
                        'Ditolak' => 'Ditolak',
                    ];
                @endphp
                @forelse ($pengajuans as $p)
                    @php
                        $bagianTeks = '';
                        $rawDetail = $p->detail;
                        if (preg_match('/^\[([^\]]+)\]\s*(.*)$/u', $rawDetail, $mBag)) {
                            $bagianTeks = $mBag[1];
                            $rawDetail = $mBag[2];
                        }
                        $totalTeks = '-';
                        $rincianBarang = $rawDetail;
                        if (preg_match('/\s*·\s*Total:\s*(Rp[\d\.]+)/u', $rawDetail, $mTot)) {
                            $totalTeks = $mTot[1];
                            $rincianBarang = trim(preg_replace('/\s*·\s*Total:\s*Rp[\d\.]+/u', '', $rawDetail));
                        }
                        $ajuPayload = [
                            'kode' => $p->kode_tiket,
                            'tanggal' => $p->created_at ? $p->created_at->format('d/m/Y H:i') : '-',
                            'pengaju' => $p->nama_pelapor,
                            'bagian' => $bagianTeks,
                            'kawasan' => $p->kawasan,
                            'rincian' => $rincianBarang,
                            'total' => $totalTeks,
                            'catatan' => $p->catatan_admin ?? '',
                            'status' => $ajuStatusLabels[$p->status] ?? $p->status,
                            'raw_status' => $p->status,
                            'update_url' => route('sarpras.aduan.update', $p),
                        ];
                    @endphp
                    <tr data-status="{{ $p->status }}">
                        <td class="aj-check-col" style="display:none;text-align:center;">
                            <input type="checkbox" name="ids[]" class="aj-row-check" value="{{ $p->id }}" onchange="ajUpdateBulkState()" style="cursor:pointer;">
                        </td>
                        <td style="font-weight:700;color:var(--primary-dark);white-space:nowrap;font-family:monospace;letter-spacing:0.4px;">{{ $p->kode_tiket }}</td>
                        <td style="white-space:nowrap;color:var(--text-muted);">{{ $p->created_at ? $p->created_at->format('d/m/Y') : '-' }}</td>
                        <td style="white-space:nowrap;font-weight:600;">{{ $p->nama_pelapor }}</td>
                        <td style="white-space:nowrap;">{{ $p->kawasan }}</td>
                        <td style="white-space:nowrap;font-weight:700;color:#096781;">{{ $totalTeks }}</td>
                        <td style="white-space:nowrap;"><span class="badge">{{ $ajuStatusLabels[$p->status] ?? $p->status }}</span></td>
                        <td style="text-align:center;">
                            <button type="button" class="action-btn btn-edit" title="Lihat Detail" onclick='openViewPengajuan(@json($ajuPayload))'>
                                <i class="fas fa-eye"></i>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center;padding:28px;color:var(--text-muted);">Belum ada pengajuan barang.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    </form>
</div>

{{-- Modal Pop-Up View Detail Pengajuan Barang --}}
<div class="modal-overlay" id="modalViewPengajuan" onclick="if(event.target===this) this.classList.remove('active')">
    <div class="modal-content" style="max-width:520px;max-height:90vh;display:flex;flex-direction:column;padding:0;overflow:hidden;border-radius:20px;box-shadow:0 24px 60px rgba(7,36,42,0.28);">
        <div class="modal-header" style="padding:16px 22px;flex-shrink:0;background:linear-gradient(180deg,#008B5E 0%,#096781 100%);">
            <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:34px;height:34px;border-radius:10px;background:rgba(255,255,255,0.16);display:flex;align-items:center;justify-content:center;font-size:0.9rem;color:#fff;">
                    <i class="fas fa-receipt"></i>
                </div>
                <div>
                    <h4 class="modal-title" style="margin:0;font-size:0.96rem;font-weight:700;">Detail Pengajuan Barang</h4>
                    <div id="vaTanggal" style="font-size:0.7rem;color:rgba(255,255,255,0.82);margin-top:1px;"></div>
                </div>
            </div>
            <button type="button" class="btn-close-modal" onclick="document.getElementById('modalViewPengajuan').classList.remove('active')" style="width:32px;height:32px;border-radius:9px;background:rgba(255,255,255,0.14);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:1.15rem;border:none;cursor:pointer;">&times;</button>
        </div>
        <div class="modal-body" style="padding:20px 22px;overflow-y:auto;flex:1;min-height:0;font-size:0.82rem;color:#143836;">
            {{-- Header Kode & Status --}}
            <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 14px;border-radius:14px;background:linear-gradient(135deg,#f3faf8 0%,#edf6f8 100%);border:1px solid #d7e9e6;margin-bottom:16px;">
                <div>
                    <div style="font-size:0.63rem;text-transform:uppercase;letter-spacing:0.7px;color:#6c8280;font-weight:600;">Kode Pengajuan</div>
                    <div id="vaKode" style="font-family:monospace;font-weight:700;font-size:0.98rem;color:#096781;letter-spacing:0.8px;margin-top:1px;"></div>
                </div>
                <span id="vaStatus" style="font-size:0.72rem;font-weight:700;color:#008B5E;background:#e6f6f2;border:1px solid #ccebe3;padding:5px 12px;border-radius:999px;"></span>
            </div>

            {{-- Metadata 2 Kolom --}}
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;padding-bottom:14px;border-bottom:1px solid #eef3f2;margin-bottom:16px;">
                <div style="display:flex;align-items:flex-start;gap:9px;">
                    <div style="width:30px;height:30px;border-radius:9px;background:#f2f8f7;color:#008B5E;display:flex;align-items:center;justify-content:center;font-size:0.78rem;flex-shrink:0;">
                        <i class="fas fa-user"></i>
                    </div>
                    <div>
                        <div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:0.5px;color:#6c8280;font-weight:600;">Pengaju</div>
                        <div id="vaPengaju" style="font-weight:600;color:#143836;line-height:1.3;"></div>
                        <div id="vaBagian" style="font-size:0.73rem;color:#6c8280;margin-top:1px;"></div>
                    </div>
                </div>
                <div style="display:flex;align-items:flex-start;gap:9px;">
                    <div style="width:30px;height:30px;border-radius:9px;background:#f2f8f7;color:#008B5E;display:flex;align-items:center;justify-content:center;font-size:0.78rem;flex-shrink:0;">
                        <i class="fas fa-location-dot"></i>
                    </div>
                    <div>
                        <div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:0.5px;color:#6c8280;font-weight:600;">Kawasan</div>
                        <div id="vaKawasan" style="font-weight:600;color:#143836;line-height:1.3;"></div>
                    </div>
                </div>
            </div>

            {{-- Rincian Barang ala Struk --}}
            <div style="border:1px solid #dfece9;border-radius:14px;overflow:hidden;margin-bottom:14px;">
                <div style="padding:9px 14px;background:#f6faf9;border-bottom:1px solid #e6f0ee;font-size:0.68rem;text-transform:uppercase;letter-spacing:0.6px;color:#5b7371;font-weight:700;display:flex;justify-content:space-between;">
                    <span>Rincian Barang</span>
                    <span>Estimasi</span>
                </div>
                <div id="vaRincian" style="padding:4px 14px;background:#ffffff;"></div>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:11px 14px;background:linear-gradient(135deg,#f3faf8 0%,#edf6f8 100%);border-top:1px solid #d7e9e6;">
                    <span style="font-size:0.78rem;font-weight:700;color:#335452;">Total Belanja</span>
                    <strong id="vaTotal" style="font-size:1.02rem;color:#096781;"></strong>
                </div>
            </div>

            <div id="vaCatatanWrap" style="display:none;background:#f8fbfa;border:1px solid #dfece9;border-radius:12px;padding:11px 14px;margin-bottom:14px;">
                <div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:0.5px;color:#6c8280;font-weight:700;margin-bottom:3px;">Catatan</div>
                <div id="vaCatatan" style="line-height:1.5;color:#5b7371;font-size:0.8rem;"></div>
            </div>

            @if ($isAdmin)
                <form id="vaVerifyForm" method="POST" action="" style="display:none;background:#ffffff;border:1.5px solid #ccebe3;border-radius:12px;padding:14px;">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="workflow_action" id="vaWorkflowAction" value="">
                    <div style="font-size:0.78rem;font-weight:700;color:#096781;margin-bottom:8px;">Verifikasi Admin</div>
                    <textarea name="catatan_verifikasi" id="vaCatatanVerif" rows="2" placeholder="Catatan verifikasi atau alasan penolakan..."
                              style="width:100%;padding:8px 10px;border:1.5px solid #d7e4e2;border-radius:9px;font-size:0.8rem;font-family:inherit;margin-bottom:10px;resize:vertical;"></textarea>
                    <div style="display:flex;gap:8px;">
                        <button type="button" onclick="submitVaVerify('terima')" class="btn-save" style="flex:1;justify-content:center;height:36px;border-radius:9px;font-size:0.8rem;">
                            <i class="fas fa-check"></i> Diterima
                        </button>
                        <button type="button" onclick="submitVaVerify('tolak')" style="flex:1;height:36px;border-radius:9px;border:1px solid #efd8d8;background:#faf5f5;color:#a32929;font-size:0.8rem;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:6px;">
                            <i class="fas fa-xmark"></i> Ditolak
                        </button>
                    </div>
                </form>
            @endif
        </div>
        <div class="modal-footer" style="padding:12px 22px;display:flex;justify-content:flex-end;flex-shrink:0;background:#f8fbfa;border-top:1px solid #e6f0ee;">
            <button type="button" class="btn-cancel" onclick="document.getElementById('modalViewPengajuan').classList.remove('active')" style="border-radius:10px;padding:0 18px;height:38px;font-weight:600;">Tutup</button>
        </div>
    </div>
</div>

{{-- Modal Pop-Up Ajukan Barang (Keranjang Belanja) --}}
<div class="modal-overlay" id="modalAjukanBarang" onclick="if(event.target===this) this.classList.remove('active')">
    <div class="modal-content" style="max-width:600px;max-height:92vh;display:flex;flex-direction:column;padding:0;overflow:hidden;border-radius:20px;box-shadow:0 24px 60px rgba(7,36,42,0.28);">
        <div class="modal-header" style="padding:16px 22px;flex-shrink:0;background:linear-gradient(180deg,#008B5E 0%,#096781 100%);">
            <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:34px;height:34px;border-radius:10px;background:rgba(255,255,255,0.16);display:flex;align-items:center;justify-content:center;font-size:0.9rem;color:#fff;">
                    <i class="fas fa-cart-plus"></i>
                </div>
                <div>
                    <h4 class="modal-title" style="margin:0;font-size:0.98rem;font-weight:700;">Pengajuan Pembelian Barang</h4>
                    <div style="font-size:0.7rem;color:rgba(255,255,255,0.82);margin-top:1px;">Tambahkan barang dan estimasi harga ke keranjang</div>
                </div>
            </div>
            <button type="button" class="btn-close-modal" onclick="document.getElementById('modalAjukanBarang').classList.remove('active')" style="width:32px;height:32px;border-radius:9px;background:rgba(255,255,255,0.14);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:1.15rem;border:none;cursor:pointer;">&times;</button>
        </div>
        <form method="POST" action="{{ route('sarpras.pengajuan.store') }}" onsubmit="return validateAjuCart(event)" style="display:flex;flex-direction:column;flex:1;min-height:0;">
            @csrf
            <div class="modal-body" style="padding:18px 22px;overflow-y:auto;flex:1;min-height:0;">
                {{-- Identitas Pengaju --}}
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-bottom:16px;">
                    <div>
                        <label style="display:block;font-size:0.72rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Nama Pengaju</label>
                        <input type="text" value="{{ auth()->user()?->name }}" readonly
                               style="width:100%;height:38px;padding:0 11px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.8rem;background:#f2f6f5;color:#096781;font-weight:600;">
                    </div>
                    <div>
                        <label style="display:block;font-size:0.72rem;font-weight:600;color:#5b7371;margin-bottom:4px;">Bagian / Unit</label>
                        <input type="text" name="bagian" value="{{ $userBagian ?: '-' }}" readonly
                               style="width:100%;height:38px;padding:0 11px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.8rem;background:#f2f6f5;color:#096781;font-weight:600;cursor:not-allowed;">
                    </div>
                    <div>
                        <label style="display:block;font-size:0.72rem;font-weight:600;color:#335452;margin-bottom:4px;">Kawasan</label>
                        <select name="kawasan" required style="width:100%;height:38px;padding:0 10px;border:1.5px solid #d7e4e2;border-radius:10px;font-size:0.8rem;background:#fbfdfd;">
                            <option value="">Isi Kawasan</option>
                            @foreach ($kawasans ?? [] as $kwNama)
                                <option value="{{ $kwNama }}">{{ $kwNama }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Form Tambah Item ke Keranjang --}}
                <div style="background:#f3faf8;border:1px solid #d7e9e6;border-radius:14px;padding:12px;margin-bottom:12px;">
                    <div style="font-size:0.72rem;font-weight:700;color:#096781;margin-bottom:8px;">Tambah Barang ke Keranjang</div>
                    <div style="display:grid;grid-template-columns:1.8fr 0.7fr 1.1fr auto;gap:8px;align-items:end;">
                        <div>
                            <label style="display:block;font-size:0.68rem;color:#5b7371;margin-bottom:3px;">Nama Barang</label>
                            <input type="text" id="cartNama" placeholder="mis. Spidol Boardmarker"
                                   style="width:100%;height:36px;padding:0 10px;border:1.5px solid #d7e4e2;border-radius:9px;font-size:0.8rem;background:#fff;">
                        </div>
                        <div>
                            <label style="display:block;font-size:0.68rem;color:#5b7371;margin-bottom:3px;">Qty</label>
                            <input type="number" id="cartQty" min="1" value="1"
                                   style="width:100%;height:36px;padding:0 8px;border:1.5px solid #d7e4e2;border-radius:9px;font-size:0.8rem;background:#fff;">
                        </div>
                        <div>
                            <label style="display:block;font-size:0.68rem;color:#5b7371;margin-bottom:3px;">Harga Satuan (Rp)</label>
                            <input type="number" id="cartHarga" min="0" step="500" placeholder="0"
                                   style="width:100%;height:36px;padding:0 10px;border:1.5px solid #d7e4e2;border-radius:9px;font-size:0.8rem;background:#fff;">
                        </div>
                        <button type="button" onclick="addAjuCartItem()" class="btn-save"
                                style="height:36px;padding:0 12px;border-radius:9px;font-size:0.78rem;display:inline-flex;align-items:center;gap:5px;white-space:nowrap;">
                            <i class="fas fa-plus"></i> Tambah
                        </button>
                    </div>
                </div>

                {{-- Daftar Keranjang Belanja --}}
                <div style="margin-bottom:14px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                        <span style="font-size:0.72rem;font-weight:600;color:#5b7371;">Keranjang Belanja</span>
                        <span id="ajuCartCount" style="font-size:0.68rem;font-weight:700;color:#096781;background:#e6f6f2;border:1px solid #ccebe3;padding:2px 9px;border-radius:999px;">0 item</span>
                    </div>
                    <div id="ajuCartList" style="display:flex;flex-direction:column;gap:6px;min-height:48px;padding:8px;border:1.5px dashed #c8e3dd;border-radius:12px;background:#f8fbfa;">
                        <div style="font-size:0.76rem;color:#8aa3a0;text-align:center;padding:6px 0;">Keranjang masih kosong.</div>
                    </div>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:8px;padding:8px 12px;border-radius:10px;background:#eef6f4;border:1px solid #d7e9e6;">
                        <span style="font-size:0.78rem;font-weight:600;color:#335452;">Total Estimasi</span>
                        <strong id="ajuCartTotal" style="font-size:0.95rem;color:#096781;">Rp0</strong>
                    </div>
                    <div id="ajuCartInputs"></div>
                </div>

                <div>
                    <label style="display:block;font-size:0.72rem;font-weight:600;color:#335452;margin-bottom:5px;">Catatan</label>
                    <textarea name="catatan" rows="2" placeholder="Alasan kebutuhan atau spesifikasi..."
                              style="width:100%;padding:9px 12px;border:1.5px solid #d7e4e2;border-radius:10px;font-size:0.8rem;background:#fbfdfd;font-family:inherit;resize:vertical;"></textarea>
                </div>
            </div>
            <div class="modal-footer" style="padding:12px 22px;display:flex;justify-content:flex-end;gap:8px;flex-shrink:0;background:#f8fbfa;border-top:1px solid #e6f0ee;">
                <button type="button" class="btn-cancel" onclick="document.getElementById('modalAjukanBarang').classList.remove('active')" style="border-radius:10px;padding:0 16px;height:38px;">Batal</button>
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
let ajuCart = [];

function formatRp(num) {
    return 'Rp' + (Number(num) || 0).toLocaleString('id-ID');
}

function openAjukanBarang() {
    ajuCart = [];
    document.getElementById('cartNama').value = '';
    document.getElementById('cartQty').value = '1';
    document.getElementById('cartHarga').value = '';
    renderAjuCart();
    document.getElementById('modalAjukanBarang').classList.add('active');
}

function addAjuCartItem() {
    const nama = (document.getElementById('cartNama').value || '').trim();
    const qty = Math.max(1, parseInt(document.getElementById('cartQty').value, 10) || 1);
    const harga = Math.max(0, parseInt(document.getElementById('cartHarga').value, 10) || 0);

    if (!nama) {
        window.sitamaToast?.('Isi nama barang terlebih dahulu.', 'error');
        document.getElementById('cartNama').focus();
        return;
    }

    ajuCart.push({ nama, jumlah: qty, harga });
    document.getElementById('cartNama').value = '';
    document.getElementById('cartQty').value = '1';
    document.getElementById('cartHarga').value = '';
    document.getElementById('cartNama').focus();
    renderAjuCart();
}

function removeAjuCartItem(idx) {
    ajuCart.splice(idx, 1);
    renderAjuCart();
}

function updateAjuCartItem(idx, field, value) {
    if (!ajuCart[idx]) return;
    if (field === 'nama') {
        ajuCart[idx].nama = value;
    } else if (field === 'jumlah') {
        ajuCart[idx].jumlah = Math.max(1, parseInt(value, 10) || 1);
    } else if (field === 'harga') {
        ajuCart[idx].harga = Math.max(0, parseInt(value, 10) || 0);
    }
    syncAjuCartTotalsAndInputs();
}

function syncAjuCartTotalsAndInputs() {
    const inputs = document.getElementById('ajuCartInputs');
    const totalEl = document.getElementById('ajuCartTotal');
    let total = 0;

    ajuCart.forEach((it, i) => {
        const sub = it.jumlah * it.harga;
        total += sub;
        const subEl = document.getElementById(`ajuSub-${i}`);
        if (subEl) subEl.textContent = formatRp(sub);
    });

    inputs.innerHTML = ajuCart.map((it, i) => `
        <input type="hidden" name="items[${i}][nama]" value="${(it.nama || '').replace(/"/g, '&quot;')}">
        <input type="hidden" name="items[${i}][jumlah]" value="${it.jumlah}">
        <input type="hidden" name="items[${i}][harga]" value="${it.harga}">
    `).join('');

    totalEl.textContent = formatRp(total);
}

function renderAjuCart() {
    const list = document.getElementById('ajuCartList');
    const count = document.getElementById('ajuCartCount');

    count.textContent = `${ajuCart.length} item`;
    if (ajuCart.length === 0) {
        list.innerHTML = '<div style="font-size:0.76rem;color:#8aa3a0;text-align:center;padding:6px 0;">Keranjang masih kosong.</div>';
        syncAjuCartTotalsAndInputs();
        return;
    }

    list.innerHTML = ajuCart.map((it, i) => {
        const sub = it.jumlah * it.harga;
        const safeNama = (it.nama || '').replace(/"/g, '&quot;');
        return `
            <div style="display:grid;grid-template-columns:1.6fr 0.6fr 1fr auto auto;align-items:center;gap:6px;background:#fff;border:1px solid #dfece9;border-radius:9px;padding:7px 9px;font-size:0.78rem;">
                <input type="text" value="${safeNama}" oninput="updateAjuCartItem(${i}, 'nama', this.value)" placeholder="Nama barang"
                       style="width:100%;height:30px;padding:0 8px;border:1px solid #dbe6e4;border-radius:7px;font-size:0.78rem;font-weight:600;color:#143836;background:#fbfdfd;">
                <input type="number" min="1" value="${it.jumlah}" oninput="updateAjuCartItem(${i}, 'jumlah', this.value)" title="Qty"
                       style="width:100%;height:30px;padding:0 6px;border:1px solid #dbe6e4;border-radius:7px;font-size:0.78rem;text-align:center;background:#fbfdfd;">
                <input type="number" min="0" step="500" value="${it.harga}" oninput="updateAjuCartItem(${i}, 'harga', this.value)" title="Harga Satuan (Rp)"
                       style="width:100%;height:30px;padding:0 8px;border:1px solid #dbe6e4;border-radius:7px;font-size:0.78rem;background:#fbfdfd;">
                <strong id="ajuSub-${i}" style="color:#096781;white-space:nowrap;font-size:0.78rem;min-width:86px;text-align:right;">${formatRp(sub)}</strong>
                <button type="button" onclick="removeAjuCartItem(${i})" title="Hapus"
                        style="background:#faf5f5;border:1px solid #efd8d8;color:#a32929;width:24px;height:24px;border-radius:6px;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;font-size:0.7rem;">
                    <i class="fas fa-times"></i>
                </button>
            </div>`;
    }).join('');

    syncAjuCartTotalsAndInputs();
}

function validateAjuCart(e) {
    if (ajuCart.length === 0) {
        e.preventDefault();
        window.sitamaToast?.('Tambahkan minimal 1 barang ke keranjang belanja.', 'error');
        document.getElementById('cartNama').focus();
        return false;
    }
    return true;
}

function openViewPengajuan(d) {
    document.getElementById('vaKode').textContent = d.kode || '-';
    document.getElementById('vaStatus').textContent = d.status || '-';
    document.getElementById('vaPengaju').textContent = d.pengaju || '-';
    const bagEl = document.getElementById('vaBagian');
    if (d.bagian && d.bagian !== '-') {
        bagEl.textContent = d.bagian;
        bagEl.style.display = 'block';
    } else {
        bagEl.textContent = '';
        bagEl.style.display = 'none';
    }
    document.getElementById('vaKawasan').textContent = d.kawasan || '-';
    document.getElementById('vaTanggal').textContent = d.tanggal ? `Diajukan pada ${d.tanggal}` : '';
    document.getElementById('vaTotal').textContent = d.total || '-';

    // Render rincian barang sebagai baris struk rapi
    const rinEl = document.getElementById('vaRincian');
    const raw = (d.rincian || '').trim();
    const parts = raw ? raw.split(/\s*,\s*(?=[^,]*\(\d+\s*x\s*Rp)/) : [];
    if (parts.length > 0) {
        rinEl.innerHTML = parts.map((p, i) => {
            const m = p.match(/^(.+?)\s*\((\d+)\s*x\s*Rp([\d\.]+)\)$/);
            const border = i < parts.length - 1 ? 'border-bottom:1px dashed #e6f0ee;' : '';
            if (m) {
                const qty = parseInt(m[2], 10) || 1;
                const price = parseInt(m[3].replace(/\./g, ''), 10) || 0;
                const sub = 'Rp' + (qty * price).toLocaleString('id-ID');
                return `<div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:9px 0;${border}">
                    <div>
                        <div style="font-weight:600;color:#143836;">${m[1]}</div>
                        <div style="font-size:0.73rem;color:#6c8280;">${qty} &times; Rp${m[3]}</div>
                    </div>
                    <strong style="color:#096781;white-space:nowrap;">${sub}</strong>
                </div>`;
            }
            return `<div style="padding:9px 0;${border}color:#143836;">${p}</div>`;
        }).join('');
    } else {
        rinEl.innerHTML = `<div style="padding:9px 0;color:#6c8280;">${raw || '-'}</div>`;
    }

    const catWrap = document.getElementById('vaCatatanWrap');
    if (d.catatan) {
        document.getElementById('vaCatatan').textContent = d.catatan;
        catWrap.style.display = 'block';
    } else {
        catWrap.style.display = 'none';
    }

    const vf = document.getElementById('vaVerifyForm');
    if (vf) {
        if (d.raw_status === 'Kirim Laporan' && d.update_url) {
            vf.action = d.update_url;
            document.getElementById('vaCatatanVerif').value = '';
            vf.style.display = 'block';
        } else {
            vf.style.display = 'none';
        }
    }

    document.getElementById('modalViewPengajuan').classList.add('active');
}

function submitVaVerify(action) {
    const cat = document.getElementById('vaCatatanVerif').value.trim();
    if (action === 'tolak' && !cat) {
        window.sitamaToast?.('Tuliskan alasan penolakan terlebih dahulu.', 'error');
        document.getElementById('vaCatatanVerif').focus();
        return;
    }
    document.getElementById('vaWorkflowAction').value = action;
    document.getElementById('vaVerifyForm').submit();
}

let ajBulkMode = false;
function ajHandleBulk() {
    if (!ajBulkMode) {
        ajBulkMode = true;
        document.querySelectorAll('.aj-check-col').forEach(el => el.style.display = '');
        document.getElementById('ajBtnCancelBulk').style.display = 'inline-flex';
        ajUpdateBulkState();
        return;
    }
    const checked = document.querySelectorAll('.aj-row-check:checked').length;
    if (checked === 0) {
        window.sitamaToast?.('Pilih minimal satu data yang ingin dihapus.', 'error');
        return;
    }
    window.sitamaConfirm({
        title: 'Konfirmasi Hapus',
        message: `Hapus ${checked} pengajuan barang terpilih secara permanen?`,
        confirmText: 'Ya, Hapus',
        danger: true,
    }).then((ok) => {
        if (ok) document.getElementById('ajBulkForm').submit();
    });
}
function ajExitBulk() {
    ajBulkMode = false;
    document.querySelectorAll('.aj-check-col').forEach(el => el.style.display = 'none');
    document.querySelectorAll('.aj-row-check').forEach(c => c.checked = false);
    document.getElementById('ajCheckAll').checked = false;
    document.getElementById('ajBtnCancelBulk').style.display = 'none';
    document.getElementById('ajBulkLabel').textContent = 'Hapus';
}
function ajToggleAll(master) {
    document.querySelectorAll('.aj-row-check').forEach(c => c.checked = master.checked);
    ajUpdateBulkState();
}
function ajUpdateBulkState() {
    const count = document.querySelectorAll('.aj-row-check:checked').length;
    document.getElementById('ajBulkLabel').textContent = count > 0 ? `Hapus (${count})` : 'Hapus';
}

let ajuSortCol = -1;
let ajuSortAsc = true;

function ajuSort(colIdx) {
    const tbody = document.getElementById('ajuBody');
    const rows = Array.from(document.querySelectorAll('#ajuBody tr[data-status]'));
    ajuSortAsc = ajuSortCol === colIdx ? !ajuSortAsc : true;
    ajuSortCol = colIdx;
    rows.sort((a, b) => {
        const ta = (a.children[colIdx]?.textContent || '').trim().toLowerCase();
        const tb = (b.children[colIdx]?.textContent || '').trim().toLowerCase();
        return ajuSortAsc ? ta.localeCompare(tb) : tb.localeCompare(ta);
    });
    rows.forEach(r => tbody.appendChild(r));
}

function ajuFilter() {
    const q = (document.getElementById('ajuSearchInput')?.value || '').toLowerCase().trim();
    const st = document.getElementById('ajuFilterStatus')?.value || '';
    document.querySelectorAll('#ajuBody tr[data-status]').forEach(r => {
        const matchQ = !q || r.textContent.toLowerCase().includes(q);
        const matchSt = !st || r.dataset.status === st;
        r.style.display = (matchQ && matchSt) ? '' : 'none';
    });
}
</script>
@endpush
