@extends('layouts.app')

@section('title', 'Akses Pengguna — ' . $module['name'])

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <h1 class="h5 mb-1"><i class="bi {{ $module['icon'] }}"></i> Akses Pengguna — {{ $module['name'] }}</h1>
        <p class="text-muted small mb-0">Atur role pengguna di modul ini (multi-role per modul).</p>
    </div>
    <a href="{{ route('portal') }}" class="btn btn-link btn-sm text-decoration-none">
        <i class="bi bi-arrow-left"></i> Daftar modul
    </a>
</div>

{{-- Beri role --}}
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body p-3">
        <h2 class="h6 mb-3"><i class="bi bi-person-plus"></i> Beri Role di Modul Ini</h2>
        <form method="POST" action="{{ route('admin.modules.assign', $slug) }}" class="row g-2">
            @csrf
            <div class="col-12 col-md-5">
                <select name="user_id" class="form-select form-select-sm" required>
                    <option value="">— Pilih pengguna —</option>
                    @foreach (\App\Models\User::orderBy('name')->get(['id', 'name', 'email']) as $u)
                        <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-8 col-md-5">
                <select name="role_id" class="form-select form-select-sm" required>
                    <option value="">— Pilih role modul —</option>
                    @foreach ($moduleRoles as $role)
                        <option value="{{ $role->id }}">{{ $role->name }} ({{ $role->slug }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-4 col-md-2 d-grid">
                <button class="btn btn-primary btn-sm">Beri</button>
            </div>
        </form>
        @if ($moduleRoles->isEmpty())
            <p class="text-muted small mt-2 mb-0">
                Belum ada role untuk modul ini. <a href="{{ route('admin.roles.index') }}">Buat role dulu</a>
                dengan modul <code>{{ $slug }}</code>.
            </p>
        @endif
    </div>
</div>

{{-- Daftar pengguna yang punya role di modul ini --}}
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 table-to-cards">
            <thead class="table-light">
                <tr>
                    <th>Pengguna</th>
                    <th>Role di Modul</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($assignments as $user)
                    <tr class="{{ $user->is_active ? '' : 'text-muted opacity-75' }}">
                        <td>
                            <div class="fw-semibold">{{ $user->name }}</div>
                            <div class="small text-muted">{{ $user->email }}</div>
                        </td>
                        <td>
                            @foreach ($user->roles as $role)
                                <span class="badge text-bg-light border">{{ $role->name }}</span>
                            @endforeach
                        </td>
                        <td>
                            @if ($user->is_active)
                                <span class="badge text-bg-success">Aktif</span>
                            @else
                                <span class="badge text-bg-secondary">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            @foreach ($user->roles as $role)
                                <form method="POST" action="{{ route('admin.modules.revoke', ['slug' => $slug, 'user' => $user->id, 'role' => $role->id]) }}"
                                      class="d-inline" onsubmit="return confirm('Cabut role {{ $role->name }} dari {{ $user->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="Cabut role {{ $role->name }}">
                                        <i class="bi bi-x-lg"></i> {{ $role->name }}
                                    </button>
                                </form>
                            @endforeach
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">
                        Belum ada pengguna dengan role di modul ini.
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $assignments->links() }}</div>
@endsection
