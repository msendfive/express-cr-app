@extends('layouts.app')
@section('title', 'Pengaturan')
@section('crumb', 'Pengaturan')
@section('content')
<x-page-head title="Pengaturan" sub="Pengaturan umum aplikasi." />
<form method="POST" action="{{ route('settings.general.update') }}" class="panel narrow-sm">
    @csrf @method('PUT')
    <div class="form-grid">
        <div class="field full"><label>Origin Code bawaan *</label><input class="input" name="origin_code" value="{{ old('origin_code', $origin_code) }}" maxlength="10"><div class="hint">Kode kota asal pengiriman, mis. BDO. Dipakai bila sebuah perusahaan belum punya kode asal sendiri (diatur di menu Perusahaan).</div></div>
        <div class="field full"><label>Ukuran kertas cetak *</label>
            <select class="select" name="default_paper">@foreach ($papers as $p)<option value="{{ $p }}" @selected(old('default_paper', $default_paper) === $p)>{{ $p }}</option>@endforeach</select>
            <div class="hint">Ukuran kertas formulir bila ekspedisi belum punya template. Posisi dan ukuran per ekspedisi diatur di menu Template Cetak.</div>
        </div>
    </div>
    <x-form-actions />
</form>
@endsection
