@extends('layouts.app')

@section('title', 'Pilih Modul')
@section('header_title', 'Pilih Modul')
@section('header_sub', 'Masuk ke modul sesuai tugas Anda')

@section('content')
<div class="mb-3">
    <h1 class="page-title">Selamat datang, {{ auth()->user()->name }}</h1>
    <p class="page-subtitle">Pilih modul yang ingin Anda kerjakan.</p>
</div>

<div class="row g-3">
    @forelse ($modules as $slug => $module)
        <div class="col-12 col-md-6 col-xl-4">
            <a href="{{ route('portal.module', $slug) }}" class="module-card h-100 p-3 d-flex align-items-center gap-3">
                <div class="mc-icon"><i class="bi {{ $module['icon'] ?? 'bi-grid' }}"></i></div>
                <div class="flex-grow-1">
                    <div class="fw-semibold" style="font-size:.9rem">{{ $module['name'] }}</div>
                    <div class="text-muted" style="font-size:.75rem">{{ $module['description'] }}</div>
                </div>
                <i class="bi bi-chevron-right text-muted"></i>
            </a>
        </div>
    @empty
        <div class="col-12">
            <div class="card-theme p-5 text-center text-muted">
                <i class="bi bi-slash-circle" style="font-size:2rem"></i>
                <p class="mt-2 mb-0">Anda belum diberi akses ke modul mana pun.<br>Silakan hubungi administrator.</p>
            </div>
        </div>
    @endforelse
</div>
@endsection
