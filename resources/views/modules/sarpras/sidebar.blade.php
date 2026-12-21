@extends('layouts.sdm-theme', ['judul' => 'Sarana & Prasarana', 'ikon_modul' => 'fa-building'])

@section('sidebar')
    <div class="menu-label">Menu Utama</div>
    <a href="{{ route('portal') }}" class="nav-item"><i class="fas fa-table-cells-large"></i> <span>Pilih Modul</span></a>
    <div class="menu-label">Inventaris</div>
    <a href="{{ route('sarpras.index') }}" class="nav-item active"><i class="fas fa-boxes-stacked"></i> <span>Data Aset</span></a>
    <div class="menu-label">Transaksi</div>
    <a href="{{ route('sarpras.peminjaman') }}" class="nav-item"><i class="fas fa-calendar-check"></i> <span>Peminjaman</span></a>
    <a href="{{ route('sarpras.pemeliharaan') }}" class="nav-item"><i class="fas fa-screwdriver-wrench"></i> <span>Pemeliharaan</span></a>
    <a href="{{ route('sarpras.mutasi') }}" class="nav-item"><i class="fas fa-right-left"></i> <span>Mutasi Aset</span></a>
    <div class="menu-label">Laporan</div>
    <a href="{{ route('sarpras.laporan') }}" class="nav-item"><i class="fas fa-file-invoice"></i> <span>Laporan Sarpras</span></a>
@endsection
