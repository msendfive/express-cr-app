@extends('layouts.app')
@section('title', 'Ganti Password')
@section('crumb', 'Ganti Password')
@section('content')
<x-page-head title="Ganti Password" :sub="'Akun: '.auth()->user()->username.' · '.auth()->user()->name" />
<form method="POST" action="{{ route('profile.password.update') }}" class="panel narrow-sm">
    @csrf @method('PUT')
    <div class="stack">
        <div class="field"><label>Password saat ini</label><input class="input" type="password" name="current_password" autocomplete="current-password"></div>
        <div class="field"><label>Password baru</label><input class="input" type="password" name="password" autocomplete="new-password"><div class="hint">Minimal 8 karakter.</div></div>
        <div class="field"><label>Ulangi password baru</label><input class="input" type="password" name="password_confirmation" autocomplete="new-password"></div>
    </div>
    <x-form-actions submit="Simpan password" />
</form>
@endsection
