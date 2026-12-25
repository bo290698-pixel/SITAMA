@extends('layouts.app')

@section('title', 'Role & Permission')

@section('content')
<h1 class="h4 mb-3"><i class="bi bi-shield-lock"></i> Role &amp; Permission</h1>

<div class="row g-4">
    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-to-cards">
                    <thead class="table-light">
                        <tr>
                            <th>Role</th>
                            <th>Modul</th>
                            <th>Pengguna</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($roles as $role)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $role->name }}</div>
                                    <div class="small text-muted">{{ $role->slug }}</div>
                                    <div class="mt-1">
                                        @foreach ($role->permissions as $perm)
                                            <span class="badge text-bg-light border small">{{ $perm->slug }}</span>
                                        @endforeach
                                    </div>
                                </td>
                                <td><span class="badge text-bg-secondary">{{ $role->module_slug }}</span></td>
                                <td>{{ $role->users_count }}</td>
                                <td class="text-end">
                                    @unless ($role->is_superadmin)
                                        <button type="button" class="btn btn-sm btn-outline-primary"
                                                data-bs-toggle="modal" data-bs-target="#role-modal-{{ $role->id }}">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h6"><i class="bi bi-plus-circle"></i> Tambah Role</h2>
                <form method="POST" action="{{ route('admin.roles.store') }}">
                    @csrf
                    <div class="mb-2">
                        <input type="text" name="name" class="form-control form-control-sm" placeholder="Nama role" required>
                    </div>
                    <div class="mb-2">
                        <select name="module_slug" class="form-select form-select-sm" required>
                            <option value="core">core</option>
                            @foreach (array_keys(\App\Core\Support\Modules::enabled()) as $slug)
                                <option value="{{ $slug }}">{{ $slug }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Permission</label>
                        @foreach ($permissions as $moduleSlug => $perms)
                            <div class="small text-muted mt-1">{{ $moduleSlug }}</div>
                            @foreach ($perms as $perm)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]"
                                           id="new-perm-{{ $perm->id }}" value="{{ $perm->id }}">
                                    <label class="form-check-label small" for="new-perm-{{ $perm->id }}">{{ $perm->slug }}</label>
                                </div>
                            @endforeach
                        @endforeach
                    </div>
                    <button class="btn btn-primary btn-sm">Simpan Role</button>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Modal edit per role --}}
@foreach ($roles->where('is_superadmin', false) as $role)
    <div class="modal fade" id="role-modal-{{ $role->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('admin.roles.update', $role) }}">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title">Ubah Role: {{ $role->name }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nama</label>
                            <input type="text" name="name" value="{{ $role->name }}" class="form-control" required>
                        </div>
                        <label class="form-label d-block">Permission</label>
                        @foreach ($permissions as $moduleSlug => $perms)
                            <div class="small text-muted mt-1">{{ $moduleSlug }}</div>
                            @foreach ($perms as $perm)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]"
                                           id="perm-{{ $role->id }}-{{ $perm->id }}" value="{{ $perm->id }}"
                                           @checked($role->permissions->contains('id', $perm->id))>
                                    <label class="form-check-label small" for="perm-{{ $role->id }}-{{ $perm->id }}">{{ $perm->slug }}</label>
                                </div>
                            @endforeach
                        @endforeach
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach
@endsection
