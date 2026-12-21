@extends('layouts.app')

@section('title', $module['name'] ?? 'Modul')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body text-center py-5">
        <i class="bi {{ $module['icon'] ?? 'bi-grid' }} text-primary" style="font-size:3rem"></i>
        <h1 class="h4 mt-3 mb-1">{{ $module['name'] }}</h1>
        <p class="text-muted">{{ $module['description'] }}</p>
        <span class="badge text-bg-secondary">Modul dalam pengerjaan</span>
        <div class="mt-4">
            <a href="{{ route('portal') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-arrow-left"></i> Kembali ke daftar modul
            </a>
        </div>
    </div>
</div>
@endsection
