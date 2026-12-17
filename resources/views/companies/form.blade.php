@extends('layouts.app')
@section('title', 'Perusahaan')
@section('crumb', 'Pengelolaan · Perusahaan · '.($company->exists ? 'Ubah' : 'Baru'))
@section('content')
<x-page-head :title="'Perusahaan — '.($company->exists ? 'Ubah' : 'Baru')" sub="Dipakai pada sidebar (induk) dan kop dokumen cetak." :back="$company->exists ? route('companies.show', $company) : route('companies.index')" />
@php
    $v = fn ($k) => old($k, $company->$k instanceof \Carbon\CarbonInterface ? $company->$k->format('Y-m-d') : $company->$k);
    $chk = fn ($k) => session()->hasOldInput() ? (bool) old($k) : (bool) $company->$k;
    $lockedParent = $company->exists && $company->is_parent;
@endphp
<form method="POST" action="{{ $company->exists ? route('companies.update', $company) : route('companies.store') }}" enctype="multipart/form-data" class="panel narrow">
    @csrf
    @if ($company->exists) @method('PUT') @endif
    <div class="form-section">
    <h2 class="form-title">Identitas</h2>
    <div class="form-grid">
        <div class="field"><label>Kode</label><input class="input" name="code" value="{{ $v('code') }}"></div>
        <div class="field"><label>Nama perusahaan *</label><input class="input" name="name" value="{{ $v('name') }}"></div>
        <div class="field"><label>Kode asal</label><input class="input" name="origin_code" maxlength="10" value="{{ $v('origin_code') }}"><div class="hint">Mis. BDO. Tampil pada formulir cetak. Kosong = pakai kode asal bawaan di menu Pengaturan.</div></div>
        <div class="field"><label>Contact person</label><input class="input" name="contact_person" value="{{ $v('contact_person') }}"></div>
    </div>
    </div>
    <div class="form-section">
    <h2 class="form-title">Alamat &amp; kontak</h2>
    <div class="form-grid">
        <div class="field full"><label>Alamat</label><textarea class="textarea" name="address" rows="2">{{ $v('address') }}</textarea></div>
        <div class="field"><label>Kota</label><input class="input" name="city" value="{{ $v('city') }}"></div>
        <div class="field"><label>Propinsi</label><input class="input" name="province" value="{{ $v('province') }}"></div>
        <div class="field"><label>Negara</label><input class="input" name="country" value="{{ $v('country') }}"></div>
        <div class="field"><label>Kode pos</label><input class="input" name="postal_code" value="{{ $v('postal_code') }}"></div>
        <div class="field"><label>Telepon</label><input class="input" name="phone" value="{{ $v('phone') }}"></div>
        <div class="field"><label>Fax</label><input class="input" name="fax" value="{{ $v('fax') }}"></div>
        <div class="field"><label>E-mail</label><input class="input" name="email" value="{{ $v('email') }}"></div>
        <div class="field"><label>Website</label><input class="input" name="website" value="{{ $v('website') }}"></div>
    </div>
    </div>
    <div class="form-section">
    <h2 class="form-title">Pajak</h2>
    <div class="form-grid">
        <div class="field"><label>NPWP</label><input class="input" name="npwp" value="{{ $v('npwp') }}"></div>
        <div class="field"><label>NPPKP</label><input class="input" name="nppkp" value="{{ $v('nppkp') }}"></div>
        <div class="field"><label>Tgl. PKP</label><input class="input" type="date" name="pkp_date" value="{{ $v('pkp_date') }}"></div>
    </div>
    </div>
    <div class="form-section">
    <h2 class="form-title">Logo &amp; status</h2>
    <div class="form-grid">
        <div class="field full">
            <label>Logo (PNG/JPG, maks. 2 MB)</label>
            @if ($company->logo_path)<div style="margin-bottom:8px"><img class="logo-preview" src="{{ asset('storage/'.$company->logo_path) }}" alt="Logo"></div>@endif
            <input class="input" type="file" name="logo" accept="image/*">
            <div class="hint">Jalankan <code>php artisan storage:link</code> sekali agar logo tampil.</div>
        </div>
        <div class="field full">
            <label class="check"><input type="checkbox" name="is_parent" value="1" @checked($chk('is_parent')) @disabled($lockedParent)> Perusahaan induk</label>
            <div class="hint">Hanya satu induk. Memilih ini akan menggantikan induk yang sekarang; nama induk tampil di sidebar dan halaman login.</div>
        </div>
        <div class="field full">
            <label class="check"><input type="checkbox" name="is_active" value="1" @checked($lockedParent || $chk('is_active')) @disabled($lockedParent)> Aktif</label>
            <div class="hint">Perusahaan nonaktif tidak muncul sebagai pilihan saat menambah Pengirim.</div>
        </div>
    </div>
    </div>
    <x-form-actions :cancel="route('companies.index')" />
</form>
@endsection
