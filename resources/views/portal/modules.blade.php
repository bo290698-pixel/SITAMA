<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pilih Modul &amp; Peran — SITAMA STIT Madani</title>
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
        .portal-shell {
            zoom: 0.9;
            min-height: 111.12vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .portal-card {
            width: 100%;
            max-width: 900px;
            background: #ffffff;
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 28px 70px rgba(4, 24, 23, 0.42);
        }
        .portal-header {
            position: relative;
            background: linear-gradient(180deg, #008B5E 0%, #096781 100%);
            color: #ffffff;
            padding: 1.75rem 2.25rem;
            overflow: hidden;
        }
        .portal-header::before {
            content: '';
            position: absolute;
            width: 240px;
            height: 240px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.06);
            top: -110px;
            right: -60px;
            pointer-events: none;
        }
        .portal-logo {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            object-fit: cover;
            border: 2px solid rgba(255, 255, 255, 0.25);
            background: #ffffff;
            box-shadow: 0 8px 18px rgba(0, 0, 0, 0.16);
        }
        .btn-logout {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .45rem .9rem;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.22);
            color: #ffffff;
            font-size: .8rem;
            font-weight: 500;
            transition: background .18s, transform .15s;
        }
        .btn-logout:hover {
            background: rgba(255, 255, 255, 0.22);
            color: #ffffff;
            transform: translateY(-1px);
        }
        .portal-body {
            padding: 2rem 2.25rem 2.25rem;
        }
        .step-header {
            display: flex;
            align-items: center;
            gap: .6rem;
            margin-bottom: .9rem;
        }
        .step-badge {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #e6f1f0;
            color: #008B5E;
            font-size: .74rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .step-badge.active {
            background: linear-gradient(180deg, #008B5E 0%, #096781 100%);
            color: #ffffff;
        }
        .step-title {
            font-size: .78rem;
            font-weight: 600;
            letter-spacing: .7px;
            text-transform: uppercase;
            color: #5b7371;
        }
        .portal-module {
            border: 1.5px solid #e2ebe9;
            border-radius: 14px;
            padding: 1rem 1.1rem;
            cursor: pointer;
            transition: all .18s ease;
            display: flex;
            align-items: center;
            gap: .9rem;
            background: #fbfdfd;
            width: 100%;
            text-align: left;
            height: 100%;
        }
        .portal-module:hover {
            border-color: #096781;
            background: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(15, 50, 48, 0.08);
        }
        .portal-module.selected {
            border-color: #008B5E;
            background: #f0f8f7;
            box-shadow: 0 10px 22px rgba(20, 84, 79, 0.14);
        }
        .portal-module .mc-icon {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            background: #e4f1ef;
            color: #008B5E;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            flex-shrink: 0;
            transition: background .18s, color .18s;
        }
        .portal-module.selected .mc-icon {
            background: linear-gradient(180deg, #008B5E 0%, #096781 100%);
            color: #ffffff;
        }
        .portal-module .mc-check {
            margin-left: auto;
            color: #008B5E;
            font-size: 1.1rem;
            opacity: 0;
            transition: opacity .18s;
        }
        .portal-module.selected .mc-check {
            opacity: 1;
        }
        .role-chip {
            border: 1.5px solid #e2ebe9;
            border-radius: 14px;
            padding: .9rem 1rem;
            background: #fbfdfd;
            cursor: pointer;
            transition: all .18s ease;
            display: flex;
            align-items: center;
            gap: .8rem;
            width: 100%;
            text-align: left;
            height: 100%;
        }
        .role-chip:hover {
            border-color: #096781;
            background: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(15, 50, 48, 0.08);
        }
        .role-chip.selected {
            background: linear-gradient(180deg, #008B5E 0%, #096781 100%);
            border-color: #008B5E;
            color: #ffffff;
            box-shadow: 0 12px 24px rgba(20, 84, 79, 0.25);
        }
        .role-chip .rc-icon {
            width: 40px;
            height: 40px;
            border-radius: 11px;
            background: #e4f1ef;
            color: #008B5E;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            flex-shrink: 0;
        }
        .role-chip.selected .rc-icon {
            background: rgba(255, 255, 255, 0.18);
            color: #ffffff;
        }
        .role-chip .rc-title {
            font-weight: 600;
            font-size: .88rem;
            line-height: 1.25;
        }
        .role-chip .rc-desc {
            font-size: .72rem;
            color: #6c8280;
            margin-top: 2px;
        }
        .role-chip.selected .rc-desc {
            color: rgba(255, 255, 255, 0.85);
        }
        .role-chip .rc-check {
            margin-left: auto;
            font-size: 1.05rem;
            color: #ffffff;
            opacity: 0;
            transition: opacity .18s ease;
        }
        .role-chip.selected .rc-check {
            opacity: 1;
        }
        .role-empty {
            background: #f6f9f9;
            border: 1.5px dashed #d4e1df;
            border-radius: 14px;
            padding: 1.25rem;
            color: #6c8280;
            font-size: .84rem;
        }
        .auth-submit {
            padding: .65rem 1.25rem;
            border-radius: 11px;
            font-weight: 600;
            font-size: .86rem;
            background: linear-gradient(180deg, #008B5E 0%, #096781 100%);
            border: none;
            color: #ffffff;
            box-shadow: 0 8px 18px rgba(20, 84, 79, 0.22);
        }
        .auth-submit:hover {
            color: #ffffff;
            opacity: .95;
        }
        @media (max-width: 767.98px) {
            .portal-shell {
                zoom: 1;
                min-height: 100dvh;
                padding: .85rem;
                align-items: flex-start;
            }
            .portal-header {
                padding: 1.15rem 1.1rem;
            }
            .portal-header-row {
                flex-direction: column;
                align-items: stretch !important;
                gap: .95rem !important;
            }
            .portal-header-left {
                gap: .8rem !important;
                min-width: 0;
                width: 100%;
                align-items: center !important;
            }
            .portal-logo {
                display: block;
                width: 50px;
                height: 50px;
                border-radius: 14px;
                flex-shrink: 0;
            }
            .portal-greeting {
                font-size: .96rem !important;
                line-height: 1.28 !important;
                font-weight: 700 !important;
            }
            .portal-sub {
                font-size: .72rem !important;
                line-height: 1.35;
                margin-top: 2px;
            }
            .portal-header-actions {
                display: grid !important;
                grid-template-columns: 1fr 1fr;
                gap: .6rem !important;
                width: 100%;
            }
            .portal-header-actions form {
                width: 100%;
                min-width: 0;
            }
            .btn-logout {
                width: 100%;
                min-width: 0;
                height: 40px;
                padding: 0 .6rem;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: .4rem;
                border-radius: 10px;
                font-size: .76rem;
                white-space: nowrap;
            }
            .btn-logout .d-none {
                display: inline !important;
            }
            .portal-body {
                padding: 1.15rem 1rem 1.35rem;
            }
            .portal-body .row {
                --bs-gutter-x: .65rem;
                --bs-gutter-y: .65rem;
            }
            .portal-module,
            .role-chip {
                position: relative;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                text-align: center;
                padding: .95rem .65rem;
                gap: .5rem;
                min-height: 128px;
                border-radius: 14px;
            }
            .portal-module .mc-icon,
            .role-chip .rc-icon {
                width: 42px;
                height: 42px;
                border-radius: 12px;
                font-size: 1.15rem;
            }
            .portal-module .flex-grow-1,
            .role-chip > span[style*="min-width:0"] {
                width: 100%;
                flex-grow: 0 !important;
            }
            .portal-module .text-truncate,
            .role-chip .rc-desc {
                white-space: normal;
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
                overflow: hidden;
                font-size: .68rem !important;
                line-height: 1.35;
                margin-top: 2px;
            }
            .portal-module .mc-check,
            .role-chip .rc-check {
                position: absolute;
                top: 8px;
                right: 9px;
                margin-left: 0;
                font-size: .95rem;
            }
            .portal-body {
                display: flex;
                flex-direction: column;
            }
            .portal-step-role {
                order: 1;
                margin-bottom: 1.25rem;
            }
            .portal-step-module {
                order: 2;
            }
            .portal-step-module .mb-4 {
                margin-bottom: 0 !important;
            }
            .portal-footer-meta {
                order: 3;
            }
        }
    </style>
</head>
<body>
<div class="portal-shell">
    <div class="portal-card">
        {{-- Header --}}
        <header class="portal-header">
            <div class="d-flex justify-content-between align-items-center gap-3 position-relative portal-header-row" style="z-index:1">
                <div class="d-flex align-items-center gap-3 portal-header-left">
                    <img src="{{ asset('images/logo-stitma.jpg') }}" alt="Logo STITMA" class="portal-logo">
                    <div style="min-width:0">
                        <div class="fw-semibold portal-greeting" style="font-size:1.05rem;line-height:1.3">
                            Assalamualaikum,<br> {{ auth()->user()->name }}
                        </div>
                        <div class="portal-sub" style="font-size:.78rem;color:#c9e3e0">
                            Pilih modul dan peran untuk masuk ke dashboard
                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-shrink-0 portal-header-actions">
                    <a href="{{ route('account.edit') }}" class="btn-logout text-decoration-none">
                        <i class="bi bi-person-gear"></i>
                        <span class="d-none d-sm-inline">Pengaturan Akun</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="flex-shrink-0"
                          data-confirm="Apakah Anda yakin ingin keluar dari sistem?"
                          data-confirm-title="Konfirmasi Keluar"
                          data-confirm-ok="Ya, Lanjutkan"
                          data-confirm-danger="1">
                        @csrf
                        <button type="submit" class="btn-logout">
                            <i class="bi bi-box-arrow-right"></i>
                            <span class="d-none d-sm-inline">Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </header>

        {{-- Body --}}
        <main class="portal-body">
            {{-- Langkah 1 --}}
            <div class="portal-step-module">
            <div class="step-header">
                <span class="step-badge active">1</span>
                <span class="step-title">Pilih Modul</span>
            </div>

            <div class="row g-3 mb-4">
                @forelse ($modules as $slug => $module)
                    <div class="col-6 col-sm-6">
                        <button type="button" class="portal-module" data-module="{{ $slug }}"
                                onclick="selectModule('{{ $slug }}')">
                            <div class="mc-icon"><i class="bi {{ $module['icon'] ?? 'bi-grid' }}"></i></div>
                            <div class="flex-grow-1" style="min-width:0">
                                <div class="fw-semibold" style="font-size:.9rem;color:#143836">{{ $module['name'] }}</div>
                                <div class="text-muted text-truncate" style="font-size:.73rem">
                                    {{ $module['description'] ?? 'Pilih untuk melihat peran' }}
                                </div>
                            </div>
                            <i class="bi bi-check-circle-fill mc-check"></i>
                        </button>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="role-empty text-center py-4">
                            <i class="bi bi-slash-circle fs-3 d-block mb-2"></i>
                            Anda belum diberi akses ke modul mana pun. Hubungi administrator kampus.
                        </div>
                    </div>
                @endforelse
            </div>
            </div>

            {{-- Langkah 2 --}}
            <div class="portal-step-role">
            <div class="step-header">
                <span class="step-badge" id="step2Badge">2</span>
                <span class="step-title">Pilih Peran</span>
            </div>

            <div class="row g-3" id="roleArea">
                <div class="col-12">
                    <div class="role-empty d-flex align-items-center gap-2">
                        <i class="bi bi-info-circle flex-shrink-0"></i>
                        <span>Pilih salah satu modul terlebih dahulu untuk menampilkan peran yang tersedia.</span>
                    </div>
                </div>
            </div>
            </div>

            <div class="portal-footer-meta d-flex justify-content-center align-items-center text-center mt-4 pt-3 border-top"
                 style="font-size:.73rem;color:#7c908e">
                <span>&copy; {{ date('Y') }} STIT Madani Yogyakarta</span>
            </div>
        </main>
    </div>
</div>

<script>
    const rolesByModule = @json($rolesByModule);
    const entriesByModule = @json($entriesByModule);
    const roleDesc = {
        'superadmin': 'Kelola akun & pantau log seluruh modul',
        'admin': 'Kelola data, validasi & persetujuan',
        'user': 'Akses layanan pegawai di modul ini',
        'viewer': 'Pantau laporan & rekap (lihat saja)',
    };
    const roleDescByModule = {
        'sdm': {
            'admin': 'Kelola data pegawai, presensi & persetujuan',
            'user': 'Presensi, izin, cuti & profil pribadi',
            'viewer': 'Pantau rekap kehadiran & statistik SDM',
        },
        'sarpras': {
            'admin': 'Kelola inventaris, ruang, kawasan & verifikasi',
            'user': 'Peminjaman barang/ruang & pengajuan barang',
            'viewer': 'Pantau data inventaris & sirkulasi Sarpras',
        },
        'keuangan': {
            'admin': 'Kelola anggaran, transaksi & persetujuan',
            'user': 'Pengajuan dana & pantau status pribadi',
            'viewer': 'Pantau laporan & ringkasan keuangan',
        },
        'kontroling': {
            'admin': 'Kelola tugas, tindak lanjut & laporan terpadu',
            'viewer': 'Pantau progres tugas & rekap lintas modul',
        },
        'cpanel': {
            'superadmin': 'Kelola akun, hak akses & log aktivitas sistem',
            'admin': 'Kelola akun & pantau aktivitas sistem',
        },
    };
    const roleIcon = {
        'superadmin': 'bi-sliders',
        'admin': 'bi-person-gear',
        'user': 'bi-person',
        'viewer': 'bi-eye',
    };

    function selectModule(slug) {
        document.querySelectorAll('.portal-module').forEach(el => {
            el.classList.toggle('selected', el.dataset.module === slug);
        });

        const badge = document.getElementById('step2Badge');
        if (badge) badge.classList.add('active');

        const roles = rolesByModule[slug] || [];
        const area = document.getElementById('roleArea');

        if (!roles.length) {
            area.innerHTML = `
                <div class="col-12">
                    <div class="role-empty d-flex justify-content-between align-items-center flex-wrap gap-3">
                        <span>Tidak ada peran khusus di modul ini — Anda dapat langsung masuk.</span>
                        <button type="button" class="btn auth-submit" onclick="window.location.href='${entriesByModule[slug]}'">
                            Masuk Modul <i class="bi bi-arrow-right ms-1"></i>
                        </button>
                    </div>
                </div>`;
            return;
        }

        area.innerHTML = roles.map(r => `
            <div class="col-6 col-sm-6 col-lg-4">
                <button type="button" class="role-chip" onclick="pickRole(this, '${slug}', '${r.key}')">
                    <span class="rc-icon"><i class="bi ${roleIcon[r.key] || 'bi-person-badge'}"></i></span>
                    <span style="min-width:0">
                        <span class="rc-title d-block">${r.name}</span>
                        <span class="rc-desc d-block">${(roleDescByModule[slug] && roleDescByModule[slug][r.key]) || roleDesc[r.key] || 'Masuk dengan peran ini'}</span>
                    </span>
                    <i class="bi bi-check-circle-fill rc-check"></i>
                </button>
            </div>`).join('');
    }

    function pickRole(el, slug, roleKey) {
        document.querySelectorAll('.role-chip').forEach(c => {
            c.classList.remove('selected');
            c.disabled = true;
        });
        el.classList.add('selected');
        if (window.sitamaShowLoading) window.sitamaShowLoading();
        window.location.href = `/portal/enter/${slug}?role=${encodeURIComponent(roleKey)}`;
    }
</script>
@include('partials.loading-screen')
</body>
</html>
