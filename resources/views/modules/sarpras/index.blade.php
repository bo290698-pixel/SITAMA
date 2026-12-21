@extends('layouts.sdm-theme', ['judul' => 'Sarana & Prasarana'])

@section('title', 'Data Aset — Sarpras')

@section('sidebar')
    @include('modules.sarpras.sidebar')
@endsection

@section('content')
    @include('modules.sarpras.content')
@endsection
