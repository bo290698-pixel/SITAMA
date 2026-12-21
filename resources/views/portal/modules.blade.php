<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pilih Modul & Peran — Sistem Informasi STITMA</title>
    <link rel="shortcut icon" href="{{ asset('images/logo-stitma.jpg') }}" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/stitma-theme.css') }}?v={{ filemtime(public_path('css/stitma-theme.css')) }}">
    <style>
        .portal-wrapper {
            min-height: 100vh;
            background: linear-gradient(160deg, rgba(0, 150, 136, 0.94) 0%, rgba(0, 121, 107, 0.97) 100%);
            padding: 32px 16px;
        }
        .portal-card {
            background: var(--white);
            border-radius: 14px;
            box-shadow: 0 15px 40px rgba(0, 77, 64, 0.25);
            padding: 28px 24px;
            max-width: 720px;
            margin: 0 auto;
        }
        .portal-module {
            border: 2px solid #edf2f2;
            border-radius: 12px;
            padding: 14px 16px;
            cursor: pointer;
            transition: all .15s ease;
            display: flex;
            align-items: center;
            gap: 12px;
            background: #fff;
            width: 100%;
            text-align: left;
        }
        .portal-module:hover { border-color: var(--primary-light); }
        .portal-module.selected {
            border-color: var(--primary);
            background: rgba(0, 150, 136, 0.06);
            box-shadow: 0 4px 14px rgba(0, 150, 136, 0.15);
        }
        .portal-module .mc-icon {
            width: 44px; height: 44px; border-radius: 10px;
            background: var(--primary-light); color: var(--primary-dark);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.2rem; flex-shrink: 0;
        }
        .role-chip {
            border: 1.5px solid #dfe7e6;
            border-radius: 14px;
            padding: 12px 16px;
            font-size: .82rem;
            background: #fff;
            cursor: pointer;
            transition: all .18s ease;
            display: flex;
            align-items: center;
            gap: 12px;
            width: 100%;
            text-align: left;
            box-shadow: 0 2px 8px rgba(0, 77, 64, 0.05);
        }
        .role-chip:hover {
            border-color: var(--primary);
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(0, 150, 136, 0.15);
        }
        .role-chip.selected {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            border-color: var(--primary-dark);
            color: #fff;
            font-weight: 500;
        }
        .role-chip .rc-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--primary-light);
            color: var(--primary-dark);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .role-chip.selected .rc-icon {
            background: rgba(255, 255, 255, 0.18);
            color: #fff;
        }
        .role-chip .rc-title {
            font-weight: 600;
            font-size: .85rem;
            line-height: 1.2;
        }
        .role-chip .rc-desc {
            font-size: .7rem;
            opacity: .65;
            margin-top: 1px;
        }
        .role-chip .rc-check {
            margin-left: auto;
            font-size: 1rem;
            color: var(--primary);
            opacity: 0;
            transition: opacity .18s ease;
        }
        .role-chip.selected .rc-check { opacity: 1; color: #fff; }
        .step-label {
            font-size: .72rem;
            font-weight: 600;
            letter-spacing: .8px;
            text-transform: uppercase;
            color: #889998;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
<div class="portal-wrapper">
    <div class="portal-card">
        <div class="d-flex justify-content-between align-items-start mb-4">
            <div class="d-flex align-items-center gap-3">
                <img src="{{ asset('images/logo-stitma.jpg') }}" alt="Logo" width="48" height="48"
                     style="object-fit:contain;border-radius:10px">
                <div>
                    <div class="fw-semibold" style="font-size:.95rem">Assalamualaikum, {{ auth()->user()->name }}</div>
                    <div class="text-muted" style="font-size:.75rem">Pilih modul & peran untuk masuk dashboard</div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-link btn-sm text-decoration-none text-danger p-0"
                        style="font-size:.78rem">Keluar</button>
            </form>
        </div>

        <div class="step-label">1. Pilih Modul</div>
        <div class="row g-2 mb-4">
            @forelse ($modules as $slug => $module)
                <div class="col-12 col-sm-6">
                    <button type="button" class="portal-module" data-module="{{ $slug }}"
                            onclick="selectModule('{{ $slug }}')">
                        <div class="mc-icon"><i class="bi {{ $module['icon'] ?? 'bi-grid' }}"></i></div>
                        <div class="flex-grow-1">
                            <div class="fw-semibold" style="font-size:.85rem">{{ $module['name'] }}</div>
                            <div class="text-muted" style="font-size:.72rem">Pilih untuk melihat peran</div>
                        </div>
                    </button>
                </div>
            @empty
                <div class="col-12 text-center text-muted py-4">
                    <i class="bi bi-slash-circle" style="font-size:1.6rem"></i>
                    <p class="mt-2 mb-0" style="font-size:.85rem">Anda belum diberi akses ke modul mana pun.</p>
                </div>
            @endforelse
        </div>

        <div class="step-label">2. Pilih Peran</div>
        <div class="row g-2" id="roleArea">
            <div class="col-12">
                <p class="text-muted mb-0" style="font-size:.8rem">Pilih modul terlebih dahulu untuk menampilkan peran.</p>
            </div>
        </div>
    </div>
</div>

<script>
    const rolesByModule = @json($rolesByModule);
    const entriesByModule = @json($entriesByModule);
    const roleDesc = {
        'admin': 'Kelola data, validasi presensi & persetujuan',
        'user': 'Presensi, pengajuan izin & cuti pribadi',
        'viewer': 'Pantau laporan & rekap (lihat saja)',
    };
    const roleIcon = {
        'admin': 'bi-person-gear',
        'user': 'bi-person',
        'viewer': 'bi-eye',
    };

    function selectModule(slug) {
        document.querySelectorAll('.portal-module').forEach(el => {
            el.classList.toggle('selected', el.dataset.module === slug);
        });

        const roles = rolesByModule[slug] || [];
        const area = document.getElementById('roleArea');
        if (!roles.length) {
            area.innerHTML = '<div class="col-12"><p class="text-muted mb-0" style="font-size:.8rem">Tidak ada peran khusus di modul ini — langsung masuk.</p>' +
                `<button type="button" class="btn btn-theme btn-sm rounded-3 mt-2" onclick="window.location.href='${entriesByModule[slug]}'">Masuk Modul <i class="bi bi-arrow-right"></i></button></div>`;
        } else {
            area.innerHTML = roles.map((r, i) =>
                `<div class="col-12 col-sm-6 col-lg-4">
                    <button type="button" class="role-chip" onclick="pickRole(this, '${slug}', '${r.key}')">
                        <span class="rc-icon"><i class="bi ${roleIcon[r.key] || 'bi-person-badge'}"></i></span>
                        <span>
                            <span class="rc-title d-block">${r.name}</span>
                            <span class="rc-desc d-block">${roleDesc[r.key] || 'Masuk dengan peran ini'}</span>
                        </span>
                        <i class="bi bi-check-circle-fill rc-check"></i>
                    </button>
                </div>`).join('');
        }
    }

    function pickRole(el, slug, roleKey) {
        document.querySelectorAll('.role-chip').forEach(c => c.classList.remove('selected'));
        el.classList.add('selected');
        setTimeout(() => {
            window.location.href = `/portal/enter/${slug}?role=${encodeURIComponent(roleKey)}`;
        }, 250);
    }
</script>
</body>
</html>
