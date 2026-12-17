@extends('layouts.app')
@section('title', 'Perusahaan')
@section('crumb', 'Pengelolaan · Perusahaan')
@section('content')
<x-page-head title="Perusahaan" sub="Perusahaan induk dan anak perusahaan. Setiap Pengirim terhubung ke satu perusahaan; itu menentukan kop cetak dan laporan per perusahaan.">
    <a href="{{ route('companies.create') }}" class="btn btn-solid"><x-icon name="plus" :size="16" /> Baru</a>
</x-page-head>
<div class="panel">
    <form method="GET" class="toolbar"><input class="input" name="q" value="{{ $q }}" placeholder="Cari nama / kode / kota..." aria-label="Cari perusahaan"><button class="btn btn-outline">Cari</button>@if ($q !== '')<a class="btn btn-outline" href="{{ route('companies.index') }}">Reset</a>@endif</form>
    <div class="table-wrap">
        <table>
            <thead><tr><th class="wrap">NAMA</th><th>KODE</th><th>KOTA</th><th>KODE ASAL</th><th class="num">PENGIRIM</th><th>STATUS</th><th></th></tr></thead>
            <tbody>
            @forelse ($companies as $c)
                <tr>
                    <td class="doc-id wrap"><a class="link" href="{{ route('companies.show', $c) }}">{{ $c->name }}</a> @if ($c->is_parent)<span class="status-pill blue">Induk</span>@endif</td>
                    <td>{{ $c->code }}</td>
                    <td>{{ $c->city }}</td>
                    <td>{{ $c->origin_code }}</td>
                    <td class="num">{{ $c->senders_count }}</td>
                    <td><span class="status-pill {{ $c->is_active ? '' : 'gray' }}">{{ $c->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td class="col-actions"><div class="row-actions">
                        <a class="link" href="{{ route('companies.show', $c) }}">Detail</a>
                        <a class="link" href="{{ route('companies.edit', $c) }}">Ubah</a>
                        @unless ($c->is_parent)
                            <form method="POST" action="{{ route('companies.destroy', $c) }}" onsubmit="return confirm('Hapus perusahaan ini?')">
                                @csrf @method('DELETE')<button class="link danger">Hapus</button>
                            </form>
                        @endunless
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">{{ $q !== '' ? 'Tidak ada perusahaan yang cocok.' : 'Belum ada perusahaan.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
