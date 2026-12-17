@extends('layouts.app')
@section('title', 'Pengguna')
@section('crumb', 'Pengguna · '.($user ? 'Ubah' : 'Baru'))
@section('content')
@php
    $self = $user && $user->is(auth()->user());
    $count = $user ? $user->roles->count() : 0;
    // Hanya dipilih bila pengguna punya tepat satu grup; yang punya banyak grup harus memilih ulang.
    $chosen = old('role', $count === 1 ? $user->roles->first()->name : null);
@endphp
<x-page-head :title="'Pengguna — '.($user ? 'Ubah' : 'Baru')" :back="$user ? route('users.show', $user) : route('users.index')" />
<form method="POST" action="{{ $user ? route('users.update', $user) : route('users.store') }}" class="panel narrow">
    @csrf
    @if ($user) @method('PUT') @endif
    <div class="form-section">
    <h2 class="form-title">Akun</h2>
    <div class="form-grid">
        <div class="field"><label>Username *</label><input class="input" name="username" value="{{ old('username', $user?->username) }}"></div>
        <div class="field"><label>Nama lengkap *</label><input class="input" name="name" value="{{ old('name', $user?->name) }}"></div>
        <div class="field"><label>E-mail</label><input class="input" inputmode="email" name="email" value="{{ old('email', $user?->email) }}"></div>
        <div class="field">
            <label>Password {{ $user ? '(kosongkan jika tidak diubah)' : '*' }}</label>
            <input class="input" type="password" name="password" autocomplete="new-password">
            <div class="hint">Minimal 8 karakter.</div>
        </div>
    </div>
    </div>
    <div class="form-section">
    <h2 class="form-title">Hak akses &amp; status</h2>
    <div class="form-grid">
        <div class="field full">
            <label>Grup *</label>
            <div class="role-list">
                @foreach ($roles as $r)
                    <label class="check"><input type="radio" name="role" value="{{ $r }}" @checked($chosen === $r) @disabled($self)> {{ $r }}</label>
                @endforeach
            </div>
            @error('role')<div class="hint" style="color:#b91c1c">{{ $message }}</div>@enderror
            @if ($self)
                <div class="hint">Grup akun Anda sendiri tidak dapat diubah dari sini.</div>
            @elseif ($count > 1)
                <div class="hint" style="color:#b45309">Pengguna ini masih memegang {{ $count }} grup ({{ $user->roles->pluck('name')->join(', ') }}). Pilih satu grup; grup lainnya akan dilepas saat disimpan.</div>
            @else
                <div class="hint">Satu pengguna hanya memiliki satu grup. Butuh kombinasi hak? Buat grup baru di Grup &amp; Hak Akses.</div>
            @endif
        </div>
        <div class="field full">
            <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user?->is_active ?? true)) @disabled($self)> Akun aktif</label>
            @if ($self)<div class="hint">Anda tidak dapat menonaktifkan akun sendiri.</div>@endif
        </div>
    </div>
    </div>
    <x-form-actions :cancel="$user ? route('users.show', $user) : route('users.index')" />
</form>
@endsection
