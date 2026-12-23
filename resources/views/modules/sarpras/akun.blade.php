@extends('layouts.sdm-theme', ['judul' => 'Sarana & Prasarana'])

@section('title', 'Data Akun — Sarpras')

@section('sidebar')
    @include('modules.sarpras.sidebar')
@endsection

@section('content')
    <h2 class="page-title">Data Akun</h2>

    @if ($errors->any())
        <div style="background:#fdecec;color:#a32929;border:1px solid #f5cfcf;border-radius:10px;padding:12px 16px;font-size:0.82rem;margin-bottom:14px;">
            <i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}
        </div>
    @endif

    <div class="card">
        {{-- Form Tambah Akun dari Data SDM --}}
        <form method="POST" action="{{ route('sarpras.akun.store') }}"
              style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:18px;padding-bottom:16px;border-bottom:1px solid #eef3f2;">
            @csrf
            <select name="sdm_pegawai_id" required aria-label="Pilih Pegawai SDM"
                    style="height:38px;flex:1;min-width:260px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fbfdfd;color:#143836;cursor:pointer;">
                <option value="">Pilih pegawai dari SDM...</option>
                @foreach ($sdmPegawai as $pg)
                    <option value="{{ $pg['id'] }}">
                        {{ $pg['nama_lengkap'] }} ({{ $pg['nip'] ?: '-' }}){{ !empty($pg['email']) ? ' — ' . $pg['email'] : '' }}
                    </option>
                @endforeach
            </select>
            <select name="role_slug" required aria-label="Pilih Peran"
                    style="height:38px;width:180px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fbfdfd;color:#143836;cursor:pointer;">
                <option value="sarpras.staff">Pegawai</option>
                <option value="sarpras.admin">Admin</option>
            </select>
            <button type="submit" class="btn-save" style="height:38px;padding:0 18px;display:inline-flex;align-items:center;gap:6px;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                <i class="fas fa-user-plus"></i> Daftarkan Akun
            </button>
        </form>

        <div class="table-container">
            <table class="custom-table">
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
                                        {{ $r->slug === 'sarpras.admin' ? 'Admin' : 'Pegawai' }}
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
                                      onsubmit="return confirm('Cabut akses Sarpras untuk {{ $u->name }}?')">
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
