@extends('layouts.sdm-theme', ['judul' => 'Sarana & Prasarana'])

@section('title', 'Data Aset — Sarpras')

@section('sidebar')
    @include('modules.sarpras.sidebar')
@endsection

@section('content')
    <h2 class="page-title">Master Data</h2>
    @include('modules.sarpras.partials.master-tabs')
    @include('modules.sarpras.content')
@endsection
