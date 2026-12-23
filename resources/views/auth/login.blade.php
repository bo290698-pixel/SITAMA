<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login — MadaniONE</title>
    <link rel="shortcut icon" href="{{ asset('images/logo-stitma.jpg') }}" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/stitma-theme.css') }}?v={{ filemtime(public_path('css/stitma-theme.css')) }}">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background:
                linear-gradient(180deg, rgba(5, 36, 40, 0.82) 0%, rgba(9, 72, 88, 0.88) 100%),
                url("{{ asset('images/background.jpg') }}") center center / cover no-repeat fixed;
            min-height: 100vh;
            margin: 0;
        }
        .auth-shell {
            zoom: 0.9;
            min-height: 111.12vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .auth-card {
            width: 100%;
            max-width: 960px;
            background: #ffffff;
            border-radius: 22px;
            border: 1px solid rgba(255, 255, 255, 0.22);
            overflow: hidden;
            box-shadow: 0 30px 75px rgba(3, 20, 24, 0.55);
            display: grid;
            grid-template-columns: 1.05fr 1fr;
        }
        .auth-brand {
            position: relative;
            background: linear-gradient(180deg, #008B5E 0%, #096781 100%);
            color: #ffffff;
            padding: 3rem 2.5rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
        }
        .auth-brand::before,
        .auth-brand::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.06);
            pointer-events: none;
        }
        .auth-brand::before {
            width: 280px;
            height: 280px;
            top: -90px;
            right: -80px;
        }
        .auth-brand::after {
            width: 220px;
            height: 220px;
            bottom: -70px;
            left: -70px;
        }
        .auth-brand-logo {
            width: 64px;
            height: 64px;
            border-radius: 16px;
            object-fit: cover;
            border: 2px solid rgba(255, 255, 255, 0.25);
            background: #ffffff;
            box-shadow: 0 10px 24px rgba(0, 0, 0, 0.18);
        }
        .auth-pill {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
            padding: .4rem .8rem;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.11);
            border: 1px solid rgba(255, 255, 255, 0.16);
            font-size: .75rem;
            color: #e8f5f3;
            backdrop-filter: blur(4px);
        }
        .auth-form-pane {
            padding: 3rem 2.75rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .auth-input-group {
            position: relative;
        }
        .auth-input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #7c908e;
            font-size: 1rem;
            pointer-events: none;
        }
        .auth-input {
            padding: .72rem 2.7rem .72rem 2.65rem;
            border-radius: 12px;
            border: 1.5px solid #dde6e5;
            font-size: .9rem;
            background-color: #fbfdfd;
            transition: border-color .2s, box-shadow .2s, background-color .2s;
        }
        .auth-input:focus {
            border-color: var(--primary-dark, #096781);
            background-color: #ffffff;
            box-shadow: 0 0 0 4px rgba(20, 84, 79, 0.1);
        }
        .auth-toggle-pw {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            color: #7c908e;
            padding: 4px 6px;
            border-radius: 8px;
            cursor: pointer;
        }
        .auth-toggle-pw:hover {
            color: var(--primary-dark, #096781);
        }
        .auth-submit {
            padding: .78rem 1rem;
            border-radius: 12px;
            font-weight: 600;
            font-size: .92rem;
            background: linear-gradient(180deg, #008B5E 0%, #096781 100%);
            border: none;
            color: #ffffff;
            box-shadow: 0 10px 20px rgba(20, 84, 79, 0.22);
            transition: transform .15s, box-shadow .15s, opacity .15s;
        }
        .auth-submit:hover:not(:disabled) {
            transform: translateY(-1px);
            box-shadow: 0 14px 24px rgba(20, 84, 79, 0.28);
            color: #ffffff;
        }
        .auth-submit:disabled {
            opacity: .75;
            cursor: not-allowed;
        }
        @media (max-width: 767.98px) {
            .auth-shell {
                padding: 1rem;
            }
            .auth-card {
                grid-template-columns: 1fr;
                border-radius: 18px;
            }
            .auth-brand {
                padding: 1.75rem 1.5rem;
            }
            .auth-brand-features,
            .auth-brand-footer {
                display: none !important;
            }
            .auth-form-pane {
                padding: 2rem 1.5rem;
            }
        }
    </style>
</head>
<body>
<div class="auth-shell">
    <div class="auth-card">
        {{-- Panel Kiri: Branding --}}
        <section class="auth-brand">
            <div class="position-relative" style="z-index:1">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <img src="{{ asset('images/logo-stitma.jpg') }}" alt="Logo STITMA" class="auth-brand-logo">
                    <div>
                        <div class="fw-bold" style="font-size:1.15rem;letter-spacing:.4px">MadaniONE</div>
                        <div style="font-size:.75rem;color:#c9e3e0">STITMA Yogyakarta</div>
                    </div>
                </div>

                <h2 class="fw-semibold mb-2" style="font-size:1.55rem;line-height:1.35">
                    Sistem Administrasi Terintegrasi
                </h2>
                <p class="mb-0" style="font-size:.86rem;color:#d6ece9;line-height:1.6">
                    Satu portal aman untuk mengelola layanan operasional kampus secara cepat, rapi, dan terpantau.
                </p>

                <div class="auth-brand-features d-flex flex-wrap gap-2 mt-4">
                    <span class="auth-pill"><i class="bi bi-people"></i> SDM</span>
                    <span class="auth-pill"><i class="bi bi-building"></i> Sarpras</span>
                    <span class="auth-pill"><i class="bi bi-graph-up"></i> Kontroling</span>
                </div>
            </div>

            <div class="auth-brand-footer position-relative pt-4" style="z-index:1;font-size:.74rem;color:#b8d7d3">
                <i class="bi bi-shield-lock me-1"></i> Akses internal dilindungi autentikasi &amp; audit trail.
            </div>
        </section>

        {{-- Panel Kanan: Form Login --}}
        <section class="auth-form-pane">
            <div class="mb-4">
                <h1 class="h4 fw-semibold mb-1" style="color:var(--primary-dark, #096781)">Selamat Datang</h1>
                <p class="small text-muted mb-0">Masuk dengan akun terdaftar untuk melanjutkan ke portal modul.</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger d-flex align-items-center gap-2 py-2 px-3 rounded-3 mb-3" style="font-size:.82rem">
                    <i class="bi bi-exclamation-circle-fill flex-shrink-0"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" id="loginForm" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="email" class="form-label small fw-medium text-secondary">Email</label>
                    <div class="auth-input-group">
                        <i class="bi bi-envelope auth-input-icon"></i>
                        <input type="email" name="email" id="email" value="{{ old('email') }}"
                               class="form-control auth-input" required autofocus autocomplete="username"
                               placeholder="nama@stitmadani.ac.id">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label small fw-medium text-secondary">Kata Sandi</label>
                    <div class="auth-input-group">
                        <i class="bi bi-lock auth-input-icon"></i>
                        <input type="password" name="password" id="password"
                               class="form-control auth-input" required autocomplete="current-password"
                               placeholder="Masukkan kata sandi">
                        <button type="button" class="auth-toggle-pw" id="togglePassword"
                                aria-label="Tampilkan atau sembunyikan kata sandi">
                            <i class="bi bi-eye" id="togglePasswordIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="d-flex align-items-center justify-content-between mb-4">
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember">
                        <label class="form-check-label small text-secondary" for="remember">Ingat saya</label>
                    </div>
                    <span class="small text-muted" style="font-size:.75rem">Lupa akses? Hubungi admin</span>
                </div>

                <button type="submit" class="btn auth-submit w-100" id="loginSubmit">
                    <span class="submit-label">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke Portal
                    </span>
                    <span class="submit-loading d-none">
                        <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                        Memverifikasi...
                    </span>
                </button>
            </form>

            <p class="text-center text-muted mt-4 mb-0" style="font-size:.72rem">
                &copy; {{ date('Y') }} STIT Madani Yogyakarta
            </p>
        </section>
    </div>
</div>

<script>
    (function () {
        const pwInput = document.getElementById('password');
        const toggleBtn = document.getElementById('togglePassword');
        const toggleIcon = document.getElementById('togglePasswordIcon');
        const form = document.getElementById('loginForm');
        const submitBtn = document.getElementById('loginSubmit');

        if (toggleBtn && pwInput && toggleIcon) {
            toggleBtn.addEventListener('click', function () {
                const isHidden = pwInput.type === 'password';
                pwInput.type = isHidden ? 'text' : 'password';
                toggleIcon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
            });
        }

        if (form && submitBtn) {
            form.addEventListener('submit', function () {
                submitBtn.disabled = true;
                submitBtn.querySelector('.submit-label').classList.add('d-none');
                submitBtn.querySelector('.submit-loading').classList.remove('d-none');
            });
        }
    })();
</script>
@include('partials.loading-screen')
</body>
</html>
