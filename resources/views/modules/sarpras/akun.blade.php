@extends('layouts.sdm-theme', ['judul' => 'Sarana & Prasarana'])

@section('title', 'Data Akun — Sarpras')

@section('sidebar')
    @include('modules.sarpras.sidebar')
@endsection

@section('content')
    <h2 class="page-title">Data Akun</h2>

    <div class="card">
        <div class="flex-between-responsive" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px;padding-bottom:16px;border-bottom:1px solid #eef3f2;">
            <span style="font-size:0.82rem;color:var(--text-muted);">Daftar akun pegawai dari SDM yang memiliki akses modul Sarpras.</span>
            <button type="button" class="btn-save" onclick="document.getElementById('modalAkunSarpras').classList.add('active')"
                    style="height:38px;padding:0 18px;display:inline-flex;align-items:center;gap:6px;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                <i class="fas fa-user-plus"></i> Tambah Akun
            </button>
        </div>

        {{-- Modal Pop-Up Tambah Akun dari Data SDM --}}
        <div class="modal-overlay {{ $errors->any() ? 'active' : '' }}" id="modalAkunSarpras" onclick="if(event.target===this) this.classList.remove('active')">
            <div class="modal-content" style="max-width:520px;padding:0;overflow:hidden;">
                <div class="modal-header" style="padding:15px 20px;">
                    <h4 class="modal-title" style="margin:0;font-size:0.95rem;">Tambah Akun Sarpras</h4>
                    <button type="button" class="btn-close-modal" onclick="document.getElementById('modalAkunSarpras').classList.remove('active')" style="color:#fff;">&times;</button>
                </div>
                <form method="POST" action="{{ route('sarpras.akun.store') }}" onsubmit="return validateAkunSarprasForm(event)">
                    @csrf
                    <div class="modal-body" style="padding:20px;overflow-y:auto;">
                        {{-- Dropdown Search Checkbox: Pegawai (dari SDM) --}}
                        <div style="margin-bottom:14px;">
                            <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:5px;">Pegawai (dari SDM)</label>
                            <div class="ms-dropdown" id="msPegawai">
                                <button type="button" class="ms-trigger" onclick="toggleMsDropdown('msPegawai')">
                                    <span class="ms-trigger-text" id="msPegawaiText">Pilih pegawai dari SDM...</span>
                                    <i class="fas fa-chevron-down" style="font-size:0.72rem;color:#6c8280;"></i>
                                </button>
                                <div class="ms-panel" style="display:none;">
                                    <div class="ms-search-wrap">
                                        <i class="fas fa-search" style="font-size:0.75rem;color:#889998;"></i>
                                        <input type="text" class="ms-search-input" placeholder="Cari nama, NIP, atau email..." oninput="filterMsOptions('msPegawai', this.value)">
                                    </div>
                                    <div class="ms-list">
                                        <label class="ms-option ms-select-all">
                                            <input type="checkbox" id="msPegawaiAll" onchange="toggleMsAll('msPegawai', this.checked, 'Pilih pegawai dari SDM...', 'pegawai dipilih')">
                                            <span>Pilih Semua</span>
                                        </label>
                                        @foreach ($sdmPegawai as $pg)
                                            @php
                                                $pgLabel = $pg['nama_lengkap'] . ' (' . ($pg['nip'] ?: '-') . ')' . (!empty($pg['email']) ? ' — ' . $pg['email'] : '');
                                            @endphp
                                            <label class="ms-option" data-search="{{ strtolower($pgLabel) }}">
                                                <input type="checkbox" name="sdm_pegawai_ids[]" value="{{ $pg['id'] }}" onchange="updateMsSummary('msPegawai', 'Pilih pegawai dari SDM...', 'pegawai dipilih')">
                                                <span>{{ $pgLabel }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Dropdown Search Checkbox: Peran --}}
                        <div>
                            <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:5px;">Peran</label>
                            <div class="ms-dropdown" id="msRole">
                                <button type="button" class="ms-trigger" onclick="toggleMsDropdown('msRole')">
                                    <span class="ms-trigger-text" id="msRoleText">Pilih peran Sarpras...</span>
                                    <i class="fas fa-chevron-down" style="font-size:0.72rem;color:#6c8280;"></i>
                                </button>
                                <div class="ms-panel" style="display:none;">
                                    <div class="ms-search-wrap">
                                        <i class="fas fa-search" style="font-size:0.75rem;color:#889998;"></i>
                                        <input type="text" class="ms-search-input" placeholder="Cari peran..." oninput="filterMsOptions('msRole', this.value)">
                                    </div>
                                    <div class="ms-list" style="max-height:160px;">
                                        <label class="ms-option ms-select-all">
                                            <input type="checkbox" id="msRoleAll" onchange="toggleMsAll('msRole', this.checked, 'Pilih peran Sarpras...', 'peran dipilih')">
                                            <span>Pilih Semua</span>
                                        </label>
                                        @forelse ($sarprasRoles as $sr)
                                            @php
                                                $srLabel = match ($sr->slug) {
                                                    'sarpras.admin' => 'Admin',
                                                    'sarpras.staff' => 'Pegawai',
                                                    'sarpras.pimpinan' => 'Pimpinan',
                                                    default => $sr->name,
                                                };
                                            @endphp
                                            <label class="ms-option" data-search="{{ strtolower($srLabel . ' ' . $sr->slug) }}">
                                                <input type="checkbox" name="role_slugs[]" value="{{ $sr->slug }}" @checked($sr->slug === 'sarpras.staff') onchange="updateMsSummary('msRole', 'Pilih peran Sarpras...', 'peran dipilih')">
                                                <span>{{ $srLabel }}</span>
                                            </label>
                                        @empty
                                            <label class="ms-option" data-search="pegawai">
                                                <input type="checkbox" name="role_slugs[]" value="sarpras.staff" checked onchange="updateMsSummary('msRole', 'Pilih peran Sarpras...', 'peran dipilih')">
                                                <span>Pegawai</span>
                                            </label>
                                            <label class="ms-option" data-search="admin">
                                                <input type="checkbox" name="role_slugs[]" value="sarpras.admin" onchange="updateMsSummary('msRole', 'Pilih peran Sarpras...', 'peran dipilih')">
                                                <span>Admin</span>
                                            </label>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer" style="padding:12px 20px;display:flex;justify-content:flex-end;gap:8px;">
                        <button type="button" class="btn-cancel" onclick="document.getElementById('modalAkunSarpras').classList.remove('active')">Batal</button>
                        <button type="submit" class="btn-save">Daftarkan Akun</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="table-container">
            <table class="custom-table table-to-cards">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Peran</th>
                        <th>Status</th>
                        <th>Login Terakhir</th>
                        <th style="width:80px;text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($accounts as $u)
                        <tr>
                            <td style="font-weight:600;color:var(--primary-dark);">{{ $u->name }}</td>
                            <td>{{ $u->email }}</td>
                            <td>
                                @foreach ($u->roles as $r)
                                    <span class="badge" style="font-size:0.66rem;padding:3px 9px;">
                                        {{ match ($r->slug) { 'sarpras.admin' => 'Admin', 'sarpras.pimpinan' => 'Pimpinan', default => 'Pegawai' } }}
                                    </span>
                                @endforeach
                            </td>
                            <td>
                                <span class="badge {{ $u->is_active ? 'bg-green' : 'bg-red' }}" style="font-size:0.66rem;padding:3px 9px;">
                                    {{ $u->is_active ? 'Aktif' : 'Non-Aktif' }}
                                </span>
                            </td>
                            <td style="font-size:0.76rem;color:var(--text-muted);white-space:nowrap;">
                                {{ $u->last_login_at ? $u->last_login_at->format('d/m/Y H:i') : 'Belum pernah' }}
                            </td>
                            <td style="text-align:center;">
                                <form method="POST" action="{{ route('sarpras.akun.revoke', $u) }}" style="display:inline"
                                      data-confirm="Hapus akses Sarpras untuk {{ $u->name }}?" data-confirm-title="Konfirmasi Hapus" data-confirm-ok="Ya, Hapus" data-confirm-danger="1">
                                    @csrf @method('DELETE')
                                    <button class="action-btn btn-delete" title="Cabut Akses"><i class="fas fa-user-minus"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align:center;padding:24px;color:var(--text-muted);">
                                Belum ada akun terdaftar di modul Sarpras.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-top:16px;padding-top:12px;border-top:1px solid #eef3f2;font-size:0.8rem;color:var(--text-muted);">
            <span>Menampilkan {{ $accounts->firstItem() ?? 0 }}–{{ $accounts->lastItem() ?? 0 }} dari {{ $accounts->total() }} akun</span>
            <div>{{ $accounts->links() }}</div>
        </div>
    </div>
@endsection

@push('styles')
<style>
    .ms-dropdown { position: relative; }
    .ms-trigger {
        width: 100%; min-height: 39px; padding: 7px 12px; border: 1.5px solid #dbe6e4; border-radius: 10px;
        background: #fff; color: #143836; font-family: inherit; font-size: 0.82rem; cursor: pointer;
        display: flex; align-items: center; justify-content: space-between; gap: 8px; text-align: left;
    }
    .ms-trigger:focus { outline: none; border-color: #096781; }
    .ms-trigger-text { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .ms-trigger-text.placeholder { color: #889998; }
    .ms-panel {
        margin-top: 6px; border: 1.5px solid #dbe6e4; border-radius: 12px; background: #fff;
        box-shadow: 0 12px 28px rgba(13, 59, 56, 0.12); overflow: hidden;
    }
    .ms-search-wrap {
        display: flex; align-items: center; gap: 8px; padding: 8px 12px;
        background: #f6faf9; border-bottom: 1px solid #e6f0ee;
    }
    .ms-search-input {
        width: 100%; border: none; background: transparent; font-family: inherit;
        font-size: 0.8rem; color: #143836; outline: none;
    }
    .ms-list { max-height: 200px; overflow-y: auto; padding: 4px; }
    .ms-option {
        display: flex; align-items: center; gap: 9px; padding: 8px 10px; border-radius: 8px;
        font-size: 0.8rem; color: #143836; cursor: pointer; user-select: none;
    }
    .ms-option:hover { background: #f2f8f7; }
    .ms-option input[type="checkbox"] { width: 16px; height: 16px; accent-color: #008B5E; flex-shrink: 0; cursor: pointer; }
    .ms-select-all { font-weight: 600; color: #096781; border-bottom: 1px solid #eef3f2; border-radius: 6px 6px 0 0; margin-bottom: 2px; }
</style>
@endpush

@push('scripts')
<script>
function toggleMsDropdown(id) {
    const root = document.getElementById(id);
    if (!root) return;
    const panel = root.querySelector('.ms-panel');
    const isOpen = panel.style.display === 'block';
    document.querySelectorAll('.ms-dropdown .ms-panel').forEach(p => p.style.display = 'none');
    if (!isOpen) {
        panel.style.display = 'block';
        panel.querySelector('.ms-search-input')?.focus();
    }
}

function filterMsOptions(id, q) {
    const root = document.getElementById(id);
    if (!root) return;
    const term = (q || '').toLowerCase().trim();
    root.querySelectorAll('.ms-option:not(.ms-select-all)').forEach(opt => {
        const hay = opt.dataset.search || '';
        opt.style.display = !term || hay.includes(term) ? 'flex' : 'none';
    });
    syncMsAllState(id);
}

function toggleMsAll(id, checked, placeholder, unitLabel) {
    const root = document.getElementById(id);
    if (!root) return;
    root.querySelectorAll('.ms-option:not(.ms-select-all)').forEach(opt => {
        if (opt.style.display !== 'none') {
            const cb = opt.querySelector('input[type="checkbox"]');
            if (cb) cb.checked = checked;
        }
    });
    updateMsSummary(id, placeholder, unitLabel);
}

function syncMsAllState(id) {
    const root = document.getElementById(id);
    if (!root) return;
    const allCb = root.querySelector('.ms-select-all input[type="checkbox"]');
    if (!allCb) return;
    const visibleCbs = Array.from(root.querySelectorAll('.ms-option:not(.ms-select-all)'))
        .filter(opt => opt.style.display !== 'none')
        .map(opt => opt.querySelector('input[type="checkbox"]'))
        .filter(Boolean);
    const checkedCount = visibleCbs.filter(cb => cb.checked).length;
    allCb.checked = visibleCbs.length > 0 && checkedCount === visibleCbs.length;
    allCb.indeterminate = checkedCount > 0 && checkedCount < visibleCbs.length;
}

function updateMsSummary(id, placeholder, unitLabel) {
    const root = document.getElementById(id);
    if (!root) return;
    const textEl = root.querySelector('.ms-trigger-text');
    const checked = Array.from(root.querySelectorAll('.ms-option:not(.ms-select-all) input[type="checkbox"]:checked'));
    if (checked.length === 0) {
        textEl.textContent = placeholder;
        textEl.classList.add('placeholder');
    } else if (checked.length === 1) {
        textEl.textContent = checked[0].nextElementSibling?.textContent?.trim() || ('1 ' + unitLabel);
        textEl.classList.remove('placeholder');
    } else {
        textEl.textContent = `${checked.length} ${unitLabel}`;
        textEl.classList.remove('placeholder');
    }
    syncMsAllState(id);
}

function validateAkunSarprasForm(e) {
    const pegawaiChecked = document.querySelectorAll('#msPegawai .ms-option:not(.ms-select-all) input[type="checkbox"]:checked').length;
    const roleChecked = document.querySelectorAll('#msRole .ms-option:not(.ms-select-all) input[type="checkbox"]:checked').length;
    if (pegawaiChecked === 0) {
        e.preventDefault();
        if (typeof window.sitamaToast === 'function') window.sitamaToast('Pilih minimal satu pegawai dari SDM.', 'error');
        return false;
    }
    if (roleChecked === 0) {
        e.preventDefault();
        if (typeof window.sitamaToast === 'function') window.sitamaToast('Pilih minimal satu peran Sarpras.', 'error');
        return false;
    }
    return true;
}

document.addEventListener('click', (e) => {
    if (!e.target.closest('.ms-dropdown')) {
        document.querySelectorAll('.ms-dropdown .ms-panel').forEach(p => p.style.display = 'none');
    }
});

document.addEventListener('DOMContentLoaded', () => {
    updateMsSummary('msPegawai', 'Pilih pegawai dari SDM...', 'pegawai dipilih');
    updateMsSummary('msRole', 'Pilih peran Sarpras...', 'peran dipilih');
});
</script>
@endpush
