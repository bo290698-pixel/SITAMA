@extends('layouts.sdm-theme', ['judul' => 'Control Panel'])

@section('title', 'Daftar Akun — Control Panel')

@section('sidebar')
    @include('modules.cpanel.sidebar')
@endsection

@section('content')
    <h2 class="page-title">Daftar Akun</h2>

    @if ($errors->any())
        <div style="background:#fdecec;color:#a32929;border:1px solid #f5cfcf;border-radius:10px;padding:12px 16px;font-size:0.82rem;margin-bottom:14px;">
            <i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}
        </div>
    @endif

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
                    <i class="fas fa-user-slash"></i> <span id="cpanelBulkLabel">Non-Aktifkan</span>
                </button>
                <button type="button" class="btn-save" onclick="toggleUserForm()"
                        style="height:38px;padding:0 18px;display:inline-flex;align-items:center;gap:6px;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                    <i class="fas fa-plus"></i> {{ $editing ? 'Edit Akun' : 'Tambah Akun' }}
                </button>
            </div>
        </div>

        {{-- Form Tambah / Edit Akun --}}
        <form id="cpanelUserForm" method="POST"
              action="{{ $editing ? route('cpanel.users.update', $editing) : route('cpanel.users.store') }}"
              style="{{ ($editing || $errors->any()) ? 'display:block;' : 'display:none;' }} background:#f6faf9;border:1px solid #e2ebe9;border-radius:14px;padding:18px;margin-bottom:18px;">
            @csrf
            @if ($editing) @method('PUT') @endif

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:14px;">
                <div>
                    <label style="display:block;font-size:0.76rem;font-weight:600;color:#5b7371;margin-bottom:5px;">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name', $editing?->name) }}" required
                           style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                </div>
                <div>
                    <label style="display:block;font-size:0.76rem;font-weight:600;color:#5b7371;margin-bottom:5px;">Email</label>
                    <input type="email" name="email" value="{{ old('email', $editing?->email) }}" required
                           style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                </div>
                <div>
                    <label style="display:block;font-size:0.76rem;font-weight:600;color:#5b7371;margin-bottom:5px;">
                        Password {{ $editing ? '(opsional)' : '' }}
                    </label>
                    <input type="password" name="password" {{ $editing ? '' : 'required' }} placeholder="Minimal 8 karakter"
                           style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                </div>
                <div>
                    <label style="display:block;font-size:0.76rem;font-weight:600;color:#5b7371;margin-bottom:5px;">Status</label>
                    <select name="is_active" style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fff;">
                        <option value="1" @selected((string) old('is_active', $editing ? (int) $editing->is_active : 1) === '1')>Aktif</option>
                        <option value="0" @selected((string) old('is_active', $editing ? (int) $editing->is_active : 1) === '0')>Non-Aktif</option>
                    </select>
                </div>
            </div>

            <div style="margin-bottom:14px;">
                <label style="display:block;font-size:0.76rem;font-weight:600;color:#5b7371;margin-bottom:8px;">Role</label>
                @php
                    $assigned = old('roles', $editing ? $editing->roles->pluck('id')->all() : []);
                @endphp
                <div style="display:flex;flex-wrap:wrap;gap:8px;">
                    @foreach ($roles as $r)
                        <label style="display:inline-flex;align-items:center;gap:6px;border:1.5px solid #dbe6e4;border-radius:999px;padding:5px 13px;font-size:0.76rem;background:#fff;cursor:pointer;color:#143836;">
                            <input type="checkbox" name="roles[]" value="{{ $r->id }}" @checked(in_array($r->id, $assigned)) style="margin:0;">
                            <span>{{ $r->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:8px;">
                <a href="{{ route('cpanel.users') }}" class="btn-cancel" style="height:36px;padding:0 14px;display:inline-flex;align-items:center;text-decoration:none;border-radius:10px;font-size:0.8rem;">Batal</a>
                <button type="submit" class="btn-save" style="height:36px;padding:0 18px;border-radius:10px;font-size:0.8rem;cursor:pointer;">Simpan</button>
            </div>
        </form>

        {{-- Tabel Daftar Akun --}}
        @php
            $nextDir = fn ($col) => ($sort === $col && $dir === 'asc') ? 'desc' : 'asc';
            $sortUrl = fn ($col) => route('cpanel.users', array_merge($filters, ['sort' => $col, 'dir' => $nextDir($col)]));
        @endphp

        <form id="cpanelBulkForm" method="POST" action="{{ route('cpanel.users.bulk-deactivate') }}">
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
                            <th>Role</th>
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
                                    <div style="display:flex;flex-wrap:wrap;gap:4px;">
                                        @forelse ($u->roles as $r)
                                            <span class="badge" style="font-size:0.65rem;padding:2px 8px;">{{ $r->name }}</span>
                                        @empty
                                            <span style="font-size:0.74rem;color:var(--text-muted);">-</span>
                                        @endforelse
                                    </div>
                                </td>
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
                                    <a href="{{ route('cpanel.users', array_merge($filters, ['edit' => $u->id])) }}"
                                       class="action-btn btn-edit" style="text-decoration:none;display:inline-flex;align-items:center;justify-content:center;" title="Edit Akun">
                                        <i class="fas fa-user-edit"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="text-align:center;padding:24px;color:var(--text-muted);">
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

    function toggleUserForm() {
        const f = document.getElementById('cpanelUserForm');
        if (!f) return;
        f.style.display = f.style.display === 'none' ? 'block' : 'none';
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
        if (label) label.textContent = 'Non-Aktifkan';
    }

    function cpanelToggleAll(master) {
        document.querySelectorAll('.cp-row-check').forEach(cb => { cb.checked = master.checked; });
        cpanelUpdateBulk();
    }

    function cpanelUpdateBulk() {
        const count = document.querySelectorAll('.cp-row-check:checked').length;
        const label = document.getElementById('cpanelBulkLabel');
        if (label && cpBulkMode) {
            label.textContent = count > 0 ? `Non-Aktifkan (${count})` : 'Pilih Akun';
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
