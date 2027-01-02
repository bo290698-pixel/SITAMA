<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login — MadaniONE</title>
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/stitma-theme.css') }}?v={{ filemtime(public_path('css/stitma-theme.css')) }}">
    <style>
        :root {
            --primary: #008F72;
            --secondary: #08758A;
            --text-primary: #153B37;
            --text-secondary: #64748B;
            --surface: #FFFFFF;
            --border: #D5DEDC;
            --danger: #DC2626;
            --radius-card: 24px;
            --radius-input: 12px;
            --radius-btn: 12px;
        }
        *, *::before, *::after {
            box-sizing: border-box;
        }
        .d-none { display: none !important; }
        .d-flex { display: flex !important; }
        .flex-column { flex-direction: column !important; }
        .flex-wrap { flex-wrap: wrap !important; }
        .flex-shrink-0 { flex-shrink: 0 !important; }
        .align-items-center { align-items: center !important; }
        .align-items-start { align-items: flex-start !important; }
        .justify-content-between { justify-content: space-between !important; }
        .gap-2 { gap: .5rem !important; }
        .gap-3 { gap: 1rem !important; }
        .w-100 { width: 100% !important; }
        .mb-0 { margin-bottom: 0 !important; }
        .mb-1 { margin-bottom: .25rem !important; }
        .mb-2 { margin-bottom: .5rem !important; }
        .mb-3 { margin-bottom: 1rem !important; }
        .mb-4 { margin-bottom: 1.5rem !important; }
        .mt-1 { margin-top: .25rem !important; }
        .mt-4 { margin-top: 1.5rem !important; }
        .me-1 { margin-right: .25rem !important; }
        .me-2 { margin-right: .5rem !important; }
        .p-3 { padding: 1rem !important; }
        .py-2 { padding-top: .5rem !important; padding-bottom: .5rem !important; }
        .px-3 { padding-left: 1rem !important; padding-right: 1rem !important; }
        .pt-3 { padding-top: 1rem !important; }
        .pt-4 { padding-top: 1.5rem !important; }
        .border-top { border-top: 1px solid #eef3f2 !important; }
        .rounded-3 { border-radius: .75rem !important; }
        .text-center { text-align: center !important; }
        .text-muted, .text-secondary { color: #6c8280 !important; }
        .small { font-size: .84rem; }
        .fw-medium { font-weight: 500 !important; }
        .fw-semibold { font-weight: 600 !important; }
        .fw-bold { font-weight: 700 !important; }
        .form-label { display: block; margin-bottom: .4rem; }
        .form-control { display: block; width: 100%; font-family: inherit; color: #143836; }
        .form-check { display: flex; align-items: center; gap: .45rem; }
        .form-check-input { width: 16px; height: 16px; accent-color: #008B5E; margin: 0; cursor: pointer; }
        .form-check-label { cursor: pointer; }
        .alert { border: 1px solid transparent; }
        .alert-danger { background: #fdecec; border-color: #f5cfcf; color: #a32929; }
        .alert-warning { background: #fff8e6; border-color: #f6e0a8; color: #8a5a00; }
        .position-relative { position: relative; }
        .h4 { font-size: 1.5rem; margin-top: 0; line-height: 1.25; }
        .btn { cursor: pointer; font-family: inherit; }

        /* Desktop Default (Original Split Layout) */
        body {
            font-family: 'Poppins', sans-serif;
            background:
                linear-gradient(180deg, rgba(5, 36, 40, 0.82) 0%, rgba(9, 72, 88, 0.88) 100%),
                url("{{ asset('images/background.jpg') }}") center center / cover no-repeat fixed;
            min-height: 100vh;
            margin: 0;
            overflow-x: hidden;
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
            min-height: 500px;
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
            justify-content: flex-start;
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
            flex-shrink: 0;
        }
        .auth-brand-name {
            font-size: 1.2rem;
            font-weight: 700;
            letter-spacing: .4px;
        }
        .auth-brand-sub {
            font-size: .78rem;
            color: #c9e3e0;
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
            outline: none;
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
        .auth-google-btn {
            padding: .75rem 1rem;
            border-radius: 12px;
            font-weight: 600;
            font-size: .88rem;
            background: #ffffff;
            border: 1.5px solid #dde6e5;
            color: #143836;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .6rem;
            text-decoration: none;
            transition: background-color .15s, border-color .15s, transform .15s;
        }
        .auth-google-btn:hover {
            background: #f6faf9;
            border-color: #096781;
            color: #096781;
            transform: translateY(-1px);
        }
        .auth-divider {
            display: flex;
            align-items: center;
            gap: .75rem;
            margin: 1.15rem 0;
            color: #889998;
            font-size: .75rem;
        }
        .auth-divider::before,
        .auth-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e5eeec;
        }

        /* Mobile Refined UI (<= 767.98px) */
        @media (max-width: 767.98px) {
            html, body {
                font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
                background:
                    linear-gradient(180deg, rgba(5, 36, 40, 0.84) 0%, rgba(8, 74, 88, 0.90) 100%),
                    url("{{ asset('images/background.jpg') }}") center center / cover no-repeat;
                min-height: 100dvh;
            }
            .auth-shell {
                zoom: 1;
                min-height: 100dvh;
                padding: 16px;
            }
            .auth-card {
                max-width: calc(100vw - 32px);
                min-height: auto;
                grid-template-columns: 1fr;
                border-radius: 24px;
                box-shadow: 0 24px 56px rgba(3, 20, 24, 0.34), 0 4px 16px rgba(3, 20, 24, 0.14);
            }
            .auth-brand {
                padding: 20px;
            }
            .auth-brand-top {
                gap: 14px !important;
                margin-bottom: 0 !important;
            }
            .auth-brand-logo {
                width: 52px;
                height: 52px;
                border-radius: 16px;
            }
            .auth-brand-name {
                font-size: 22px;
                line-height: 1.25;
            }
            .auth-brand-sub {
                font-size: 12px;
                line-height: 1.4;
                overflow-wrap: break-word;
            }
            .auth-brand-mid {
                display: none !important;
            }
            .auth-form-pane {
                padding: 20px;
            }
            .auth-welcome-title {
                font-size: 24px !important;
                font-weight: 700 !important;
                color: var(--text-primary) !important;
            }
            .auth-welcome-desc {
                font-size: 14px !important;
                line-height: 1.5;
                color: var(--text-secondary) !important;
            }
            .form-label {
                font-size: 14px !important;
                font-weight: 600 !important;
                color: var(--text-primary) !important;
                margin-bottom: 8px !important;
            }
            .auth-input {
                height: 50px;
                padding: 0 14px 0 46px;
                font-size: 16px;
                border: 1px solid var(--border);
                border-radius: var(--radius-input);
            }
            .auth-input-pw {
                padding-right: 48px;
            }
            .auth-input:focus {
                border: 2px solid var(--primary);
                box-shadow: 0 0 0 3px rgba(0, 143, 114, 0.12);
            }
            .auth-input-icon {
                font-size: 20px;
                left: 14px;
            }
            .auth-toggle-pw {
                width: 44px;
                height: 44px;
                right: 4px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }
            .auth-google-btn {
                height: 50px;
                font-size: 15px;
                border: 1px solid var(--border);
                border-radius: var(--radius-btn);
            }
            .auth-divider {
                margin: 16px 0;
                font-size: 13px;
            }
            .auth-submit {
                height: 50px;
                margin-top: 20px;
                font-size: 16px;
                font-weight: 700;
                border-radius: var(--radius-btn);
            }
            .auth-footer {
                margin-top: 20px !important;
                font-size: 12px !important;
            }
        }
    </style>
</head>
<body>
<div class="auth-shell">
    <div class="auth-card">
        {{-- Panel Kiri: Branding --}}
        <section class="auth-brand">
            <div class="auth-brand-top position-relative d-flex align-items-center gap-3" style="z-index:1;">
                <img src="{{ asset('images/logo-stitma.jpg') }}" alt="Logo STITMA" class="auth-brand-logo">
                <div style="min-width:0;">
                    <div class="auth-brand-name">Madani ONE</div>
                    <div class="auth-brand-sub">Sistem Informasi Administrasi Terpadu</div>
                </div>
            </div>

            <div class="auth-brand-mid position-relative" style="z-index:1;margin:auto 0;padding:1.25rem 0;">
                <h2 class="auth-brand-title fw-bold mb-3" style="font-size:1.78rem;line-height:1.26;letter-spacing:-.02em;margin-top:0;">
                    Sekolah Tinggi Ilmu Tarbiyah Madani Yogyakarta
                </h2>
                <p class="auth-brand-desc mb-0" style="font-size:.9rem;color:#dff3f0;line-height:1.72;border-left:3px solid rgba(255,255,255,.42);padding-left:.95rem;max-width:34ch;">
                    "Satu portal aman untuk mengelola layanan operasional kampus secara cepat, rapi, dan terpantau."
                </p>
            </div>
        </section>

        {{-- Panel Kanan: Form Login --}}
        <section class="auth-form-pane">
            <div class="mb-4 text-center">
                <h1 class="h4 fw-semibold mb-1 auth-welcome-title" style="color:var(--primary-dark, #096781)">Selamat Datang</h1>
                <p class="small text-muted mb-0 auth-welcome-desc">Masuk dengan akun terdaftar untuk melanjutkan ke portal modul.</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger d-flex align-items-center gap-2 py-2 px-3 rounded-3 mb-3" style="font-size:.82rem" role="alert">
                    <i class="bi bi-exclamation-circle-fill flex-shrink-0"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            @php
                $allowPassword = (bool) config('auth.methods.password', true);
                $allowGoogle = (bool) config('auth.methods.google', false);
            @endphp

            @if ($allowGoogle)
                @if (! $allowPassword)
                    <div class="rounded-3 p-3 mb-3" style="background:#f5faf9;border:1px solid #dfece9;">
                        <div class="d-flex align-items-start gap-2">
                            <i class="bi bi-shield-check mt-1" style="color:#008B5E;font-size:1rem;"></i>
                            <div>
                                <div class="fw-semibold" style="font-size:.82rem;color:#096781;">Autentikasi Akun Google</div>
                                <div class="text-muted" style="font-size:.76rem;line-height:1.5;">
                                    Gunakan email resmi yang telah terdaftar pada sistem internal STIT Madani Yogyakarta.
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                <a href="{{ route('login.google') }}" class="auth-google-btn w-100">
                    <svg width="20" height="20" viewBox="0 0 48 48" aria-hidden="true">
                        <path fill="#FFC107" d="M43.6 20.1H42V20H24v8h11.3C33.6 32.6 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 8 3l5.7-5.7C34 6 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.6-.4-3.9z"/>
                        <path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 8 3l5.7-5.7C34 6 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/>
                        <path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z"/>
                        <path fill="#1976D2" d="M43.6 20.1H42V20H24v8h11.3c-.8 2.3-2.3 4.3-4.1 5.6l6.2 5.2C41 35.5 44 30.2 44 24c0-1.3-.1-2.6-.4-3.9z"/>
                    </svg>
                    <span>Masuk dengan Google</span>
                </a>

                @if (! $allowPassword)
                    <div class="d-flex flex-column gap-2 mt-4 pt-3 border-top" style="border-color:#eef3f2 !important;font-size:.76rem;color:#6c8280;">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-check-circle-fill" style="color:#008B5E;"></i>
                            <span>Masuk sekali klik tanpa kata sandi</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-check-circle-fill" style="color:#008B5E;"></i>
                            <span>Hanya akun internal aktif yang dapat mengakses portal</span>
                        </div>
                    </div>
                @endif
            @endif

            @if ($allowGoogle && $allowPassword)
                <div class="auth-divider">atau</div>
            @endif

            @if ($allowPassword)
                <form method="POST" action="{{ route('login.attempt') }}" id="loginForm" novalidate>
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label small fw-medium text-secondary">Email</label>
                        <div class="auth-input-group">
                            <i class="bi bi-envelope auth-input-icon"></i>
                            <input type="email" name="email" id="email" value="{{ old('email') }}"
                                   class="form-control auth-input" required autocomplete="username"
                                   placeholder="Masukkan email">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label small fw-medium text-secondary">Kata Sandi</label>
                        <div class="auth-input-group">
                            <i class="bi bi-lock auth-input-icon"></i>
                            <input type="password" name="password" id="password"
                                   class="form-control auth-input auth-input-pw" required autocomplete="current-password"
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
                            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                        </span>
                        <span class="submit-loading d-none">
                            <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                            Memverifikasi...
                        </span>
                    </button>
                </form>
            @endif

            @if (! $allowPassword && ! $allowGoogle)
                <div class="alert alert-warning d-flex align-items-center gap-2 py-2 px-3 rounded-3 mb-0" style="font-size:.82rem">
                    <i class="bi bi-shield-exclamation flex-shrink-0"></i>
                    <span>Seluruh metode login sedang dinonaktifkan oleh administrator.</span>
                </div>
            @endif

            <p class="text-center text-muted mt-4 mb-0 auth-footer" style="font-size:.72rem">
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
