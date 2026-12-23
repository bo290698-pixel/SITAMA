<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pengaturan Akun — SITAMA STIT Madani</title>
    <link rel="shortcut icon" href="{{ asset('images/logo-stitma.jpg') }}" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/stitma-theme.css') }}?v={{ filemtime(public_path('css/stitma-theme.css')) }}">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background:
                linear-gradient(145deg, rgba(10, 46, 44, 0.78) 0%, rgba(20, 84, 79, 0.68) 50%, rgba(13, 59, 56, 0.82) 100%),
                url("{{ asset('images/background.jpg') }}") center center / cover no-repeat fixed;
            min-height: 100vh;
            margin: 0;
        }
        .account-shell {
            zoom: 0.85;
            min-height: 117.65vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.25rem;
        }
        .account-card {
            width: 100%;
            max-width: 600px;
            background: #ffffff;
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 28px 70px rgba(4, 24, 23, 0.42);
        }
        .account-header {
            background: linear-gradient(135deg, #0d3b38 0%, #14544f 55%, #1d7068 100%);
            color: #ffffff;
            padding: 1.5rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }
        .btn-header-pill {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .42rem .9rem;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.24);
            color: #ffffff;
            font-size: .8rem;
            font-weight: 500;
            text-decoration: none;
            transition: background .18s ease;
        }
        .btn-header-pill:hover {
            background: rgba(255, 255, 255, 0.24);
            color: #ffffff;
        }
        .account-body {
            padding: 1.5rem 2rem 1.6rem;
        }
        .profile-summary {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 1.15rem;
            background: #f6faf9;
            border: 1px solid #e2ebe9;
            border-radius: 14px;
            margin-bottom: 1.5rem;
        }
        .profile-avatar {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            background: linear-gradient(135deg, #14544f 0%, #1d7068 100%);
            color: #ffffff;
            font-size: 1.25rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .form-control {
            border-radius: 10px;
            border: 1.5px solid #dbe6e4;
            padding: .62rem .9rem;
            font-size: .88rem;
            background: #fbfdfd;
        }
        .form-control:focus {
            border-color: #14544f;
            box-shadow: 0 0 0 3px rgba(20, 84, 79, 0.12);
            background: #ffffff;
        }
        .pw-wrap {
            position: relative;
        }
        .pw-wrap .form-control {
            padding-right: 2.6rem;
        }
        .pw-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            color: #6c8280;
            cursor: pointer;
            padding: 4px;
        }
        .btn-save-account {
            background: linear-gradient(135deg, #0d3b38 0%, #14544f 100%);
            color: #ffffff;
            border: none;
            border-radius: 11px;
            padding: .68rem 1.4rem;
            font-weight: 600;
            font-size: .88rem;
            box-shadow: 0 8px 18px rgba(13, 59, 56, 0.22);
        }
        .btn-save-account:hover {
            color: #ffffff;
            opacity: .95;
        }
    </style>
</head>
<body>
<div class="account-shell">
    <div class="account-card">
        <header class="account-header">
            <div>
                <h1 class="h5 fw-semibold mb-0">Pengaturan Akun</h1>
                <div style="font-size:.76rem;color:#c9e3e0">Kelola profil dan kata sandi akun SITAMA</div>
            </div>
            <a href="{{ route('portal') }}" class="btn-header-pill">
                <i class="bi bi-arrow-left"></i> Portal
            </a>
        </header>

        <main class="account-body">
            <div class="profile-summary">
                <div class="profile-avatar">{{ mb_substr($user->name, 0, 1) }}</div>
                <div>
                    <div class="fw-semibold" style="color:#143836;font-size:.95rem">{{ $user->name }}</div>
                    <div class="small text-muted">{{ $user->email }}</div>
                </div>
            </div>

            @if (session('ok'))
                <div class="alert alert-success py-2 px-3 rounded-3 small mb-3">
                    <i class="bi bi-check-circle-fill me-1"></i> {{ session('ok') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger py-2 px-3 rounded-3 small mb-3">
                    <i class="bi bi-exclamation-circle-fill me-1"></i> {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('account.update') }}" autocomplete="off">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="name" class="form-label small fw-medium text-secondary">Nama Lengkap</label>
                    <input type="text" id="name" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label small fw-medium text-secondary">Email</label>
                    <input type="email" id="email" class="form-control" value="{{ $user->email }}" readonly style="background:#f1f5f4;color:#5b7371;">
                </div>

                <hr class="my-4" style="border-color:#e2ebe9">

                <div class="mb-3">
                    <label for="current_password" class="form-label small fw-medium text-secondary">Password Lama</label>
                    <div class="pw-wrap">
                        <input type="password" id="current_password" name="current_password" class="form-control" placeholder="Diisi jika ingin mengubah password">
                        <button type="button" class="pw-toggle" onclick="togglePw(this)"><i class="bi bi-eye"></i></button>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label small fw-medium text-secondary">Password Baru</label>
                    <div class="pw-wrap">
                        <input type="password" id="password" name="password" class="form-control" placeholder="Minimal 8 karakter">
                        <button type="button" class="pw-toggle" onclick="togglePw(this)"><i class="bi bi-eye"></i></button>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="password_confirmation" class="form-label small fw-medium text-secondary">Konfirmasi Password Baru</label>
                    <div class="pw-wrap">
                        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" placeholder="Ulangi password baru">
                        <button type="button" class="pw-toggle" onclick="togglePw(this)"><i class="bi bi-eye"></i></button>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('portal') }}" class="btn btn-light rounded-3 px-3" style="border:1px solid #dbe6e4;font-size:.86rem;">Batal</a>
                    <button type="submit" class="btn btn-save-account">
                        <i class="bi bi-check-lg me-1"></i> Simpan
                    </button>
                </div>
            </form>
        </main>
    </div>
</div>

<script>
    function togglePw(btn) {
        const input = btn.parentElement.querySelector('input');
        const icon = btn.querySelector('i');
        if (!input) return;
        const hidden = input.type === 'password';
        input.type = hidden ? 'text' : 'password';
        if (icon) icon.className = hidden ? 'bi bi-eye-slash' : 'bi bi-eye';
    }
</script>
@include('partials.loading-screen')
</body>
</html>
