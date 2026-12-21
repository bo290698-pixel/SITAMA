@extends('layouts.sdm-theme', ['judul' => 'Sarana & Prasarana'])

@section('title', $page . ' — Sarpras')

@section('sidebar')
    @include('modules.sarpras.sidebar')
@endsection

@section('content')
<h2 class="page-title">{{ $page }}</h2>
<p class="page-subtitle">Modul Sarana &amp; Prasarana</p>
<div class="card" style="text-align:center; padding:40px">
    <i class="fas fa-screwdriver-wrench" style="font-size:2.5rem; color:var(--primary-light)"></i>
    <h3 style="font-size:1rem; margin:12px 0 4px">Dalam Pengerjaan</h3>
    <p class="page-subtitle">Fitur {{ strtolower($page) }} akan segera tersedia.</p>
    <a href="{{ route('sarpras.index') }}" class="btn btn-outline" style="text-decoration:none">Kembali ke Data Aset</a>
</div>
@endsection
