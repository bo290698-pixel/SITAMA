@extends('layouts.sdm-theme', ['judul' => 'Control Panel'])

@section('title', 'Daftar Akun — Control Panel')

@section('sidebar')
    @include('modules.cpanel.sidebar')
@endsection

@section('content')
    <h2 class="page-title">Daftar Akun</h2>

    <div class="card">
        {{-- Toolbar Filter & Aksi di Dalam Card --}}
        <div class="flex-between-responsive" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px;padding-bottom:16px;border-bottom:1px solid #eef3f2;">
            <form method="GET" action="{{ route('cpanel.users') }}" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama atau email..."
                       style="height:38px;padding:0 14px;border:1.5px solid #dbe6e4;border-radius:10px;width:230px;font-size:0.82rem;background:#fbfdfd;">
                <select name="status" onchange="this.form.submit()" aria-label="Filter Status"
                        style="height:38px;padding:0 28px 0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fbfdfd;color:#143836;cursor:pointer;">
                    <option value="">Semua Status</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option>
                    <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Non-Aktif</option>
                </select>
                <select name="role" onchange="this.form.submit()" aria-label="Filter Role"
                        style="height:38px;padding:0 28px 0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fbfdfd;color:#143836;cursor:pointer;">
                    <option value="">Semua Role</option>
                    @foreach ($roles as $r)
                        <option value="{{ $r->slug }}" @selected(($filters['role'] ?? '') === $r->slug)>{{ $r->name }}</option>
                    @endforeach
                </select>
                <input type="hidden" name="per_page" value="{{ $perPage }}">
                <button type="submit" class="btn-cancel" style="height:38px;padding:0 14px;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                    <i class="fas fa-search"></i>
                </button>
            </form>

            <div class="action-group" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <button id="cpanelCancelBulk" type="button" onclick="cpanelExitBulk()"
                        style="display:none;height:38px;padding:0 14px;align-items:center;gap:6px;background:#f3f7f6;color:#5b7371;border:1px solid #dbe6e4;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                    Batal
                </button>
                <button id="cpanelBulkBtn" type="button" onclick="cpanelHandleBulk()"
                        style="height:38px;padding:0 16px;display:inline-flex;align-items:center;gap:6px;background:#faf5f5;color:#a32929;border:1px solid #efd8d8;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                    <i class="fas fa-trash"></i> <span id="cpanelBulkLabel">Hapus</span>
                </button>
                <button type="button" class="btn-save" onclick="openCpanelUserModal()"
                        style="height:38px;padding:0 18px;display:inline-flex;align-items:center;gap:6px;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                    <i class="fas fa-plus"></i> Tambah Akun
                </button>
            </div>
        </div>

        {{-- Modal Pop-Up Tambah / Edit Akun --}}
        <div class="modal-overlay {{ $errors->any() ? 'active' : '' }}" id="cpanelUserModal" onclick="if(event.target===this) this.classList.remove('active')">
            <div class="modal-content" style="max-width:560px;max-height:90vh;display:flex;flex-direction:column;padding:0;overflow:hidden;border-radius:18px;box-shadow:0 24px 60px rgba(7,36,42,0.28);">
                <div class="modal-header" style="padding:15px 20px;flex-shrink:0;background:linear-gradient(180deg,#008B5E 0%,#096781 100%);">
                    <h4 class="modal-title" id="cpModalTitle" style="margin:0;font-size:0.95rem;">Tambah Akun</h4>
                    <button type="button" class="btn-close-modal" onclick="document.getElementById('cpanelUserModal').classList.remove('active')" style="color:#fff;">&times;</button>
                </div>
                <form id="cpanelUserForm" method="POST" action="{{ route('cpanel.users.store') }}" style="display:flex;flex-direction:column;flex:1;min-height:0;">
                    @csrf
                    <input type="hidden" name="_method" id="cpFormMethod" value="POST">
                    <div class="modal-body" style="padding:20px;overflow-y:auto;flex:1;min-height:0;">
                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-bottom:14px;">
                            <div>
                                <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:5px;">Nama Lengkap</label>
                                <input type="text" name="name" id="cpName" value="{{ old('name') }}" required
                                       style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                            </div>
                            <div>
                                <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:5px;">Email</label>
                                <input type="email" name="email" id="cpEmail" value="{{ old('email') }}" required
                                       style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                            </div>
                            <div>
                                <label id="cpPassLabel" style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:5px;">Password</label>
                                <input type="password" name="password" id="cpPassword" placeholder="Minimal 8 karakter"
                                       style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                            </div>
                            <div>
                                <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:5px;">Status</label>
                                <select name="is_active" id="cpStatus" style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                                    <option value="1">Aktif</option>
                                    <option value="0">Non-Aktif</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label style="display:block;font-size:0.75rem;font-weight:600;color:#5b7371;margin-bottom:6px;">Role per Modul</label>
                            @php
                                $rolesByModule = $roles
                                    ->reject(fn ($r) => $r->module_slug === 'core' || $r->slug === 'superadmin')
                                    ->groupBy(fn ($r) => $r->module_slug ?: 'lainnya');
                                $moduleLabels = [
                                    'sdm' => 'SDM',
                                    'sarpras' => 'Sarpras',
                                    'keuangan' => 'Keuangan',
                                    'kontroling' => 'Kontroling',
                                ];
                                $roleCatalog = $roles
                                    ->reject(fn ($r) => $r->module_slug === 'core' || $r->slug === 'superadmin')
                                    ->map(fn ($r) => [
                                        'id' => (int) $r->id,
                                        'name' => $r->name,
                                        'module' => $moduleLabels[$r->module_slug] ?? ucfirst($r->module_slug),
                                    ])->values()->all();
                            @endphp
                            <div style="display:flex;gap:8px;margin-bottom:10px;">
                                <select id="cpRolePicker" onchange="addCpanelRoleFromDropdown()"
                                        style="flex:1;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fbfdfd;color:#143836;cursor:pointer;">
                                    <option value="">Pilih Role per Modul...</option>
                                    @foreach ($rolesByModule as $modSlug => $modRoles)
                                        <optgroup label="{{ $moduleLabels[$modSlug] ?? ucfirst($modSlug) }}">
                                            @foreach ($modRoles as $r)
                                                <option value="{{ $r->id }}">{{ $r->name }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                            </div>
                            <div id="cpSelectedRolesWrap" style="display:flex;flex-wrap:wrap;gap:7px;min-height:36px;padding:8px 10px;border:1.5px dashed #ccebe3;border-radius:12px;background:#f8fbfa;">
                                <span style="font-size:0.75rem;color:#94a3b8;">Belum ada role dipilih.</span>
                            </div>
                            <div id="cpSelectedRolesInputs"></div>
                        </div>
                    </div>
                    <div class="modal-footer" style="padding:12px 20px;display:flex;justify-content:flex-end;gap:8px;flex-shrink:0;background:#f8fbfa;border-top:1px solid #e6f0ee;">
                        <button type="button" class="btn-cancel" onclick="document.getElementById('cpanelUserModal').classList.remove('active')" style="border-radius:10px;padding:0 16px;height:36px;">Batal</button>
                        <button type="submit" class="btn-save" style="border-radius:10px;padding:0 18px;height:36px;">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Tabel Daftar Akun --}}
        @php
            $nextDir = fn ($col) => ($sort === $col && $dir === 'asc') ? 'desc' : 'asc';
            $sortUrl = fn ($col) => route('cpanel.users', array_merge($filters, ['sort' => $col, 'dir' => $nextDir($col)]));
        @endphp

        <form id="cpanelBulkForm" method="POST" action="{{ route('cpanel.users.bulk-delete') }}">
            @csrf
            <div class="table-container">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th class="cp-check-col" style="display:none;width:38px;text-align:center;">
                                <input type="checkbox" id="cpCheckAll" onchange="cpanelToggleAll(this)" style="cursor:pointer;">
                            </th>
                            <th><a href="{{ $sortUrl('name') }}" style="color:inherit;text-decoration:none;">Nama <i class="fas fa-sort" style="opacity:0.45;margin-left:3px;"></i></a></th>
                            <th><a href="{{ $sortUrl('email') }}" style="color:inherit;text-decoration:none;">Email <i class="fas fa-sort" style="opacity:0.45;margin-left:3px;"></i></a></th>
                            <th><a href="{{ $sortUrl('is_active') }}" style="color:inherit;text-decoration:none;">Status <i class="fas fa-sort" style="opacity:0.45;margin-left:3px;"></i></a></th>
                            <th><a href="{{ $sortUrl('last_login_at') }}" style="color:inherit;text-decoration:none;">Login Terakhir <i class="fas fa-sort" style="opacity:0.45;margin-left:3px;"></i></a></th>
                            <th style="width:72px;text-align:center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $u)
                            <tr>
                                <td class="cp-check-col" style="display:none;text-align:center;">
                                    @if ((int) $u->id !== (int) auth()->id())
                                        <input type="checkbox" name="ids[]" value="{{ $u->id }}" class="cp-row-check" onchange="cpanelUpdateBulk()" style="cursor:pointer;">
                                    @endif
                                </td>
                                <td style="font-weight:600;color:var(--primary-dark);">{{ $u->name }}</td>
                                <td>{{ $u->email }}</td>
                                <td>
                                    @if ($u->is_active)
                                        <span class="badge bg-green" style="font-size:0.66rem;padding:3px 9px;">Aktif</span>
                                    @else
                                        <span class="badge bg-red" style="font-size:0.66rem;padding:3px 9px;">Non-Aktif</span>
                                    @endif
                                </td>
                                <td style="font-size:0.76rem;color:var(--text-muted);white-space:nowrap;">
                                    {{ $u->last_login_at ? $u->last_login_at->format('d/m/Y H:i') : 'Belum pernah' }}
                                </td>
                                <td style="text-align:center;">
                                    @php
                                        $uPayload = [
                                            'name' => $u->name,
                                            'email' => $u->email,
                                            'is_active' => $u->is_active ? '1' : '0',
                                            'roles' => $u->roles->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
                                            'action' => route('cpanel.users.update', $u),
                                        ];
                                    @endphp
                                    <button type="button" onclick='openCpanelUserModal(@json($uPayload))'
                                            class="action-btn btn-edit" style="display:inline-flex;align-items:center;justify-content:center;" title="Edit Akun">
                                        <i class="fas fa-user-edit"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align:center;padding:24px;color:var(--text-muted);">
                                    Tidak ada data akun ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </form>

        {{-- Bar Bawah: Dropdown Jumlah Data + Info + Pagination --}}
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-top:16px;padding-top:12px;border-top:1px solid #eef3f2;font-size:0.8rem;color:var(--text-muted);">
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <form method="GET" action="{{ route('cpanel.users') }}" style="margin:0;">
                    @foreach (Arr::except($filters, ['per_page']) as $k => $v)
                        @if ($v !== null && $v !== '')
                            <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                        @endif
                    @endforeach
                    <select name="per_page" onchange="this.form.submit()" aria-label="Jumlah Data"
                            style="height:32px;padding:0 26px 0 10px;border:1.5px solid #dbe6e4;border-radius:8px;font-size:0.78rem;background:#fbfdfd;color:#143836;cursor:pointer;">
                        <option value="10" @selected($perPage === 10)>10 data</option>
                        <option value="25" @selected($perPage === 25)>25 data</option>
                        <option value="50" @selected($perPage === 50)>50 data</option>
                    </select>
                </form>
                <span>Menampilkan {{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }} dari {{ $users->total() }} akun</span>
            </div>
            <div>{{ $users->links() }}</div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    let cpBulkMode = false;

    const CP_ROLE_CATALOG = @json($roleCatalog ?? []);
    let cpSelectedRoleIds = [];

    function renderCpanelSelectedRoles() {
        const wrap = document.getElementById('cpSelectedRolesWrap');
        const inputs = document.getElementById('cpSelectedRolesInputs');
        const picker = document.getElementById('cpRolePicker');

        if (picker) {
            const chosen = new Set(cpSelectedRoleIds);
            Array.from(picker.options).forEach(opt => {
                if (opt.value) opt.disabled = chosen.has(Number(opt.value));
            });
        }

        if (cpSelectedRoleIds.length === 0) {
            wrap.innerHTML = '<span style="font-size:0.75rem;color:#94a3b8;">Belum ada role dipilih.</span>';
            inputs.innerHTML = '';
            return;
        }

        wrap.innerHTML = cpSelectedRoleIds.map(id => {
            const r = CP_ROLE_CATALOG.find(x => x.id === id);
            if (!r) return '';
            return `<span style="display:inline-flex;align-items:center;gap:6px;background:#e6f6f2;border:1px solid #ccebe3;color:#096781;padding:4px 10px;border-radius:999px;font-size:0.75rem;font-weight:600;">
                <span>${r.module} · ${r.name}</span>
                <button type="button" onclick="removeCpanelRole(${r.id})" style="background:none;border:none;color:#008B5E;cursor:pointer;font-size:0.85rem;line-height:1;padding:0;">&times;</button>
            </span>`;
        }).join('');

        inputs.innerHTML = cpSelectedRoleIds.map(id => `<input type="hidden" name="roles[]" value="${id}">`).join('');
    }

    function addCpanelRoleFromDropdown() {
        const picker = document.getElementById('cpRolePicker');
        const val = Number(picker?.value || 0);
        if (val > 0 && !cpSelectedRoleIds.includes(val)) {
            cpSelectedRoleIds.push(val);
            renderCpanelSelectedRoles();
        }
        if (picker) picker.value = '';
    }

    function removeCpanelRole(id) {
        cpSelectedRoleIds = cpSelectedRoleIds.filter(x => x !== id);
        renderCpanelSelectedRoles();
    }

    function openCpanelUserModal(data) {
        const modal = document.getElementById('cpanelUserModal');
        const form = document.getElementById('cpanelUserForm');
        const title = document.getElementById('cpModalTitle');
        const method = document.getElementById('cpFormMethod');
        const pass = document.getElementById('cpPassword');
        const passLbl = document.getElementById('cpPassLabel');

        if (data) {
            title.textContent = 'Edit Akun';
            form.action = data.action;
            method.value = 'PUT';
            document.getElementById('cpName').value = data.name || '';
            document.getElementById('cpEmail').value = data.email || '';
            document.getElementById('cpStatus').value = data.is_active || '1';
            pass.value = '';
            pass.required = false;
            passLbl.textContent = 'Password Baru';
            const validIds = new Set(CP_ROLE_CATALOG.map(r => r.id));
            cpSelectedRoleIds = (data.roles || []).map(Number).filter(id => validIds.has(id));
        } else {
            title.textContent = 'Tambah Akun';
            form.action = '{{ route('cpanel.users.store') }}';
            method.value = 'POST';
            form.reset();
            document.getElementById('cpStatus').value = '1';
            pass.required = true;
            passLbl.textContent = 'Password';
            cpSelectedRoleIds = [];
        }
        const picker = document.getElementById('cpRolePicker');
        if (picker) picker.value = '';
        renderCpanelSelectedRoles();
        modal.classList.add('active');
    }

    function cpanelExitBulk() {
        cpBulkMode = false;
        document.querySelectorAll('.cp-check-col').forEach(el => { el.style.display = 'none'; });
        document.querySelectorAll('.cp-row-check').forEach(cb => { cb.checked = false; });
        const all = document.getElementById('cpCheckAll');
        if (all) all.checked = false;
        const cancel = document.getElementById('cpanelCancelBulk');
        if (cancel) cancel.style.display = 'none';
        const label = document.getElementById('cpanelBulkLabel');
        if (label) label.textContent = 'Hapus';
    }

    function cpanelToggleAll(master) {
        document.querySelectorAll('.cp-row-check').forEach(cb => { cb.checked = master.checked; });
        cpanelUpdateBulk();
    }

    function cpanelUpdateBulk() {
        const count = document.querySelectorAll('.cp-row-check:checked').length;
        const label = document.getElementById('cpanelBulkLabel');
        if (label && cpBulkMode) {
            label.textContent = count > 0 ? `Hapus (${count})` : 'Hapus';
        }
    }

    function cpanelHandleBulk() {
        if (!cpBulkMode) {
            cpBulkMode = true;
            document.querySelectorAll('.cp-check-col').forEach(el => { el.style.display = ''; });
            const cancel = document.getElementById('cpanelCancelBulk');
            if (cancel) cancel.style.display = 'inline-flex';
            cpanelUpdateBulk();
            return;
        }
        const checked = document.querySelectorAll('.cp-row-check:checked');
        if (checked.length === 0) {
            window.sitamaToast('Pilih minimal satu akun terlebih dahulu.', 'error');
            return;
        }
        window.sitamaConfirm({
            title: 'Konfirmasi Hapus',
            message: `Hapus ${checked.length} akun terpilih?`,
            confirmText: 'Ya, Hapus',
            danger: true,
        }).then((ok) => {
            if (ok) document.getElementById('cpanelBulkForm').submit();
        });
    }
</script>
@endpush
