@extends('layouts.app')

@section('title', 'Pilih Modul')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-1">Selamat datang, {{ auth()->user()->name }}</h1>
        <p class="text-muted mb-0">Pilih modul yang ingin Anda kerjakan.</p>
    </div>
</div>

@forelse ($modules as $slug => $module)
    <a href="{{ route('portal.module', $slug) }}" class="text-decoration-none">
        <div class="card module-card border-0 shadow-sm mb-3">
            <div class="card-body d-flex align-items-center gap-3">
                <i class="bi {{ $module['icon'] ?? 'bi-grid' }}"></i>
                <div>
                    <div class="fw-semibold">{{ $module['name'] }}</div>
                    <div class="text-muted small">{{ $module['description'] }}</div>
                </div>
                <i class="bi bi-chevron-right ms-auto text-muted"></i>
            </div>
        </div>
    </a>
@empty
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center text-muted py-5">
            <i class="bi bi-slash-circle" style="font-size:2rem"></i>
            <p class="mt-2 mb-0">Anda belum diberi akses ke modul mana pun.<br>Silakan hubungi administrator.</p>
        </div>
    </div>
@endforelse
@endsection
