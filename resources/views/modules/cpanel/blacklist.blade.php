@extends('layouts.sdm-theme', ['judul' => 'Control Panel'])

@section('title', 'Daftar Blacklist — Control Panel')

@section('sidebar')
    @include('modules.cpanel.sidebar')
@endsection

@section('content')
    <h2 class="page-title">Daftar Blacklist</h2>

    <div class="card">
        {{-- Toolbar Filter & Aksi di Dalam Card --}}
        <div class="flex-between-responsive" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px;padding-bottom:16px;border-bottom:1px solid #eef3f2;">
            <form method="GET" action="{{ route('cpanel.blacklist') }}" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Cari alamat IP atau alasan..."
                       style="height:38px;padding:0 14px;border:1.5px solid #dbe6e4;border-radius:10px;width:250px;font-size:0.82rem;background:#fbfdfd;">
                <button type="submit" class="btn-cancel" style="height:38px;padding:0 14px;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                    <i class="fas fa-search"></i>
                </button>
            </form>

            <div class="action-group" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <button id="blCancelBulk" type="button" onclick="blExitBulk()"
                        style="display:none;height:38px;padding:0 14px;align-items:center;gap:6px;background:#f3f7f6;color:#5b7371;border:1px solid #dbe6e4;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                    Batal
                </button>
                <button id="blBulkBtn" type="button" onclick="blHandleBulk()"
                        style="height:38px;padding:0 16px;display:inline-flex;align-items:center;gap:6px;background:#faf5f5;color:#a32929;border:1px solid #efd8d8;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                    <i class="fas fa-trash"></i> <span id="blBulkLabel">Hapus</span>
                </button>
                <button type="button" class="btn-save" onclick="document.getElementById('modalAddBlacklist').classList.add('active')"
                        style="height:38px;padding:0 18px;display:inline-flex;align-items:center;gap:6px;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                    <i class="fas fa-ban"></i> Blokir IP
                </button>
            </div>
        </div>

        <form id="blBulkForm" method="POST" action="{{ route('cpanel.blacklist.bulk-delete') }}">
            @csrf
            <div class="table-container">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th class="bl-check-col" style="display:none;width:38px;text-align:center;">
                                <input type="checkbox" id="blCheckAll" onchange="blToggleAll(this)" style="cursor:pointer;">
                            </th>
                            <th>Alamat IP</th>
                            <th>Alasan</th>
                            <th>Diblokir Oleh</th>
                            <th>Waktu Blokir</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $item)
                            <tr>
                                <td class="bl-check-col" style="display:none;text-align:center;">
                                    <input type="checkbox" name="ids[]" value="{{ $item->id }}" class="bl-row-check" onchange="blUpdateBulk()" style="cursor:pointer;">
                                </td>
                                <td style="font-family:monospace;font-weight:700;color:#a32929;white-space:nowrap;">{{ $item->ip_address }}</td>
                                <td>{{ $item->reason ?: '-' }}</td>
                                <td>{{ $item->blocker?->name ?? '-' }}</td>
                                <td style="font-size:0.78rem;color:var(--text-muted);white-space:nowrap;">
                                    {{ $item->created_at ? $item->created_at->format('d/m/Y H:i') : '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align:center;padding:24px;color:var(--text-muted);">
                                    Belum ada IP dalam daftar blacklist.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </form>

        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-top:16px;padding-top:12px;border-top:1px solid #eef3f2;font-size:0.8rem;color:var(--text-muted);">
            <span>Menampilkan {{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }} dari {{ $items->total() }} IP</span>
            <div>{{ $items->links() }}</div>
        </div>
    </div>

    {{-- Modal Pop-Up Blokir IP --}}
    <div class="modal-overlay" id="modalAddBlacklist" onclick="if(event.target===this) this.classList.remove('active')">
        <div class="modal-content" style="max-width:440px;padding:0;overflow:hidden;border-radius:18px;box-shadow:0 24px 60px rgba(7,36,42,0.28);">
            <div class="modal-header" style="padding:15px 20px;background:linear-gradient(180deg,#008B5E 0%,#096781 100%);">
                <h4 class="modal-title" style="margin:0;font-size:0.95rem;">Blokir IP</h4>
                <button type="button" class="btn-close-modal" onclick="document.getElementById('modalAddBlacklist').classList.remove('active')" style="color:#fff;">&times;</button>
            </div>
            <form method="POST" action="{{ route('cpanel.blacklist.store') }}">
                @csrf
                <div class="modal-body" style="padding:20px;">
                    <div style="margin-bottom:12px;">
                        <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:5px;">Alamat IP</label>
                        <input type="text" name="ip_address" required placeholder="mis. 103.10.20.30"
                               style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;font-family:monospace;background:#fff;">
                    </div>
                    <div>
                        <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:5px;">Alasan</label>
                        <input type="text" name="reason" placeholder="Alasan pemblokiran..."
                               style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                    </div>
                </div>
                <div class="modal-footer" style="padding:12px 20px;display:flex;justify-content:flex-end;gap:8px;background:#f8fbfa;border-top:1px solid #e6f0ee;">
                    <button type="button" class="btn-cancel" onclick="document.getElementById('modalAddBlacklist').classList.remove('active')" style="border-radius:10px;padding:0 16px;height:36px;">Batal</button>
                    <button type="submit" class="btn-save" style="border-radius:10px;padding:0 18px;height:36px;">Blokir</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    let blBulkMode = false;
    function blExitBulk() {
        blBulkMode = false;
        document.querySelectorAll('.bl-check-col').forEach(el => { el.style.display = 'none'; });
        document.querySelectorAll('.bl-row-check').forEach(cb => { cb.checked = false; });
        const all = document.getElementById('blCheckAll');
        if (all) all.checked = false;
        document.getElementById('blCancelBulk').style.display = 'none';
        document.getElementById('blBulkLabel').textContent = 'Hapus';
    }
    function blToggleAll(master) {
        document.querySelectorAll('.bl-row-check').forEach(cb => { cb.checked = master.checked; });
        blUpdateBulk();
    }
    function blUpdateBulk() {
        const count = document.querySelectorAll('.bl-row-check:checked').length;
        if (blBulkMode) {
            document.getElementById('blBulkLabel').textContent = count > 0 ? `Hapus (${count})` : 'Hapus';
        }
    }
    function blHandleBulk() {
        if (!blBulkMode) {
            blBulkMode = true;
            document.querySelectorAll('.bl-check-col').forEach(el => { el.style.display = ''; });
            document.getElementById('blCancelBulk').style.display = 'inline-flex';
            blUpdateBulk();
            return;
        }
        const checked = document.querySelectorAll('.bl-row-check:checked');
        if (checked.length === 0) {
            window.sitamaToast('Pilih minimal satu IP terlebih dahulu.', 'error');
            return;
        }
        window.sitamaConfirm({
            title: 'Konfirmasi Hapus',
            message: `Hapus ${checked.length} IP terpilih dari blacklist?`,
            confirmText: 'Ya, Hapus',
            danger: true,
        }).then((ok) => {
            if (ok) document.getElementById('blBulkForm').submit();
        });
    }
</script>
@endpush
