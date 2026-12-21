<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'STITMA') — STITMA Integrated Administration System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root { --stitma-primary: #0d6efd; }
        body { background: #f5f7fa; }
        @media (max-width: 575.98px) {
            body { font-size: .925rem; }
            main.container { padding-left: .75rem; padding-right: .75rem; }
        }
        .navbar-stitma { background: #fff; box-shadow: 0 1px 4px rgba(0,0,0,.06); }
        .module-card { transition: transform .12s ease, box-shadow .12s ease; }
        .module-card:hover { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(0,0,0,.08); }
        .module-card .bi { font-size: 2rem; color: var(--stitma-primary); }
    </style>
    @stack('styles')
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-stitma sticky-top">
    <div class="container">
        <a class="navbar-brand fw-semibold d-flex align-items-center gap-2" href="{{ route('portal') }}">
            <img src="{{ asset('images/logo-stitma.jpg') }}" alt="Logo STITMA" width="32" height="32"
                 class="rounded" style="object-fit:cover">
            <span>STITMA</span>
        </a>
        @auth
            <button class="navbar-toggler border-0 p-1 ms-auto" type="button" data-bs-toggle="collapse"
                    data-bs-target="#navbarUser" aria-controls="navbarUser" aria-expanded="false"
                    aria-label="Menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse mt-2 mt-lg-0" id="navbarUser">
                <div class="ms-lg-auto d-flex flex-column flex-lg-row align-items-lg-center gap-2 gap-lg-3 w-100 w-lg-auto">
                    <span class="small text-muted">
                        <i class="bi bi-person-circle"></i> {{ auth()->user()->name }}
                        <span class="d-none d-lg-inline">
                            @foreach(auth()->user()->roles as $role)
                                <span class="badge text-bg-light border">{{ $role->name }}</span>
                            @endforeach
                        </span>
                    </span>
                    @canany(['users.manage'])
                        <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-gear"></i> Kelola Akun
                        </a>
                    @endcanany
                    <form method="POST" action="{{ route('logout') }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-danger w-100">
                            <i class="bi bi-box-arrow-right"></i> Keluar
                        </button>
                    </form>
                </div>
            </div>
        @endauth
    </div>
</nav>

<main class="container py-4">
    @if (session('ok'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('ok') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    @yield('content')
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
