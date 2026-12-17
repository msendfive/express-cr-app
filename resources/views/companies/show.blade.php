@extends('layouts.app')
@section('title', $company->name)
@section('crumb', 'Pengelolaan · Perusahaan · Detail')
@section('content')
@php
    $dash = fn ($v) => ($v === null || $v === '') ? '-' : $v;
    $address = collect([$company->city, $company->province, $company->postal_code, $company->country])->filter()->join(', ');
@endphp
<x-page-head :title="$company->name" :back="route('companies.index')">
    <x-slot:meta>
        @if ($company->is_parent)<span class="status-pill blue">Induk</span>@endif
        <span class="status-pill {{ $company->is_active ? '' : 'gray' }}">{{ $company->is_active ? 'Aktif' : 'Nonaktif' }}</span>
    </x-slot:meta>
    <a href="{{ route('companies.edit', $company) }}" class="btn btn-solid">Ubah</a>
</x-page-head>

<div class="stack">
    <div class="grid-2">
        <x-section title="Identitas">
            <div class="kv kv-2">
                @if ($company->logo_path)
                    <x-kv label="Logo" full><img class="logo-preview" src="{{ asset('storage/'.$company->logo_path) }}" alt="Logo {{ $company->name }}"></x-kv>
                @endif
                <x-kv label="Kode">{{ $dash($company->code) }}</x-kv>
                <x-kv label="Kode asal">{{ $dash($company->origin_code) }}</x-kv>
                <x-kv label="Contact person" full>{{ $dash($company->contact_person) }}</x-kv>
            </div>
        </x-section>
        <x-section title="Alamat & kontak">
            <div class="kv kv-2">
                <x-kv label="Alamat" full pre>{{ $dash($company->address) }}</x-kv>
                <x-kv label="Kota / wilayah" full>{{ $dash($address) }}</x-kv>
                <x-kv label="Telepon">{{ $dash($company->phone) }}</x-kv>
                <x-kv label="Fax">{{ $dash($company->fax) }}</x-kv>
                <x-kv label="E-mail">{{ $dash($company->email) }}</x-kv>
                <x-kv label="Website">{{ $dash($company->website) }}</x-kv>
            </div>
        </x-section>
    </div>

    <x-section title="Pajak">
        <div class="kv">
            <x-kv label="NPWP">{{ $dash($company->npwp) }}</x-kv>
            <x-kv label="NPPKP">{{ $dash($company->nppkp) }}</x-kv>
            <x-kv label="Tgl. PKP">{{ $company->pkp_date ? \Illuminate\Support\Carbon::parse($company->pkp_date)->format('d/m/Y') : '-' }}</x-kv>
        </div>
    </x-section>

    <x-section :title="'Pengirim terhubung ('.$senders->count().')'">
        <div class="table-wrap">
            <table>
                <thead><tr><th>KODE</th><th class="wrap">NAMA</th><th>STATUS</th></tr></thead>
                <tbody>
                @forelse ($senders as $sn)
                    <tr>
                        <td class="doc-id">{{ $sn->code }}</td>
                        <td class="client wrap">@can('senders.view')<a class="link" href="{{ route('senders.show', $sn) }}">{{ $sn->name }}</a>@else{{ $sn->name }}@endcan</td>
                        <td><span class="status-pill {{ $sn->is_active ? '' : 'gray' }}">{{ $sn->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty">Belum ada Pengirim di perusahaan ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </x-section>
</div>
@endsection
