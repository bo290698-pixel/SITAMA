@extends('layouts.app')

@section('title', $user->exists ? 'Ubah Pengguna' : 'Tambah Pengguna')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h1 class="h5 mb-3">
                    <i class="bi bi-person"></i>
                    {{ $user->exists ? 'Ubah Pengguna: ' . $user->name : 'Tambah Pengguna' }}
                </h1>

                <form method="POST"
                      action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}">
                    @csrf
                    @if ($user->exists)
                        @method('PUT')
                    @endif

                    <div class="mb-3">
                        <label class="form-label" for="name">Nama Lengkap</label>
                        <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}"
                               class="form-control @error('name') is-invalid @enderror" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}"
                               class="form-control @error('email') is-invalid @enderror" required>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="password">
                            Kata Sandi {{ $user->exists ? '(kosongkan bila tidak diubah)' : '' }}
                        </label>
                        <input type="password" name="password" id="password"
                               class="form-control @error('password') is-invalid @enderror"
                               autocomplete="new-password">
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Minimal 10 karakter.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label d-block">Status Akun</label>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="is_active" id="status1"
                                   value="1" @checked(old('is_active', $user->is_active ?? true))>
                            <label class="form-check-label" for="status1">Aktif</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="is_active" id="status0"
                                   value="0" @checked(old('is_active', $user->is_active) === false)>
                            <label class="form-check-label" for="status0">Nonaktif</label>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label d-block">Role (per modul — satu pengguna boleh punya role beda di tiap modul)</label>
                        @forelse ($roles->groupBy('module_slug') as $moduleSlug => $moduleRoles)
                            <div class="border rounded-2 p-2 mb-2">
                                <div class="small fw-semibold text-muted text-uppercase mb-1">
                                    <i class="bi bi-grid"></i> {{ $moduleSlug }}
                                    <a href="{{ route('admin.modules.access', $moduleSlug) }}"
                                       class="text-decoration-none fw-normal">(atur via modul)</a>
                                </div>
                                @foreach ($moduleRoles as $role)
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="roles[]"
                                               id="role-{{ $role->id }}" value="{{ $role->id }}"
                                               @checked(in_array($role->id, old('roles', $assignedRoleIds)))>
                                        <label class="form-check-label" for="role-{{ $role->id }}">
                                            {{ $role->name }} <span class="text-muted small">({{ $role->slug }})</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        @empty
                            <p class="text-muted small mb-0">Belum ada role. Buat dulu di halaman Role.</p>
                        @endforelse
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Simpan</button>
                        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
