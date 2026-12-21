<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk — Sistem Informasi STITMA</title>
    <link rel="shortcut icon" href="{{ asset('images/logo-stitma.jpg') }}" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/stitma-theme.css') }}?v={{ filemtime(public_path('css/stitma-theme.css')) }}">
</head>
<body>
<div class="login-wrapper">
    <div>
        <div class="text-center mb-3">
            <img src="{{ asset('images/logo-stitma.jpg') }}" alt="Logo STITMA"
                 class="login-logo rounded-circle" width="72" height="72">
        </div>
        <div class="login-card">
            <div class="text-center mb-4">
                <h1 class="h5 mb-1" style="color:var(--primary-dark)">Sistem Informasi</h1>
                <p class="small mb-0" style="color:#889998">STITMA Terintegrasi — Masuk untuk melanjutkan</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger py-2" style="font-size:.8rem">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="email" class="form-label small fw-medium">Email</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}"
                           class="form-control" required autofocus autocomplete="username"
                           placeholder="email@stitma.sch.id">
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label small fw-medium">Kata Sandi</label>
                    <input type="password" name="password" id="password"
                           class="form-control" required autocomplete="current-password"
                           placeholder="••••••••">
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label small" for="remember">Ingat saya di perangkat ini</label>
                </div>
                <button type="submit" class="btn btn-theme w-100 rounded-3" style="padding:10px">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                </button>
            </form>

            <p class="text-center text-muted mt-4 mb-0" style="font-size:.72rem">
                Masalah akses? Hubungi administrator kampus.
            </p>
        </div>
    </div>
</div>
</body>
</html>
