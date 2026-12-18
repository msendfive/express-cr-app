@extends('layouts.app')
@section('title', 'Hasil Konfirmasi Tagihan')
@section('crumb', 'Hasil Konfirmasi Tagihan')
@section('content')
<x-page-head title="Hasil Konfirmasi Tagihan" sub="Rekap konfirmasi tagihan per periode. Ekspor mengikuti filter yang aktif; Excel berisi rincian per No. Resi.">
    @can('invoices.export')
        <a class="btn btn-outline" href="{{ request()->fullUrlWithQuery(['export' => 'xlsx', 'page' => null]) }}"><x-icon name="download" :size="16" /> Excel</a>
        <a class="btn btn-outline" href="{{ request()->fullUrlWithQuery(['export' => 'pdf', 'page' => null]) }}"><x-icon name="download" :size="16" /> PDF</a>
    @endcan
    @can('invoices.create')<a href="{{ route('invoice-confirmations.create') }}" class="btn btn-solid"><x-icon name="plus" :size="16" /> Konfirmasi Baru</a>@endcan
</x-page-head>

<form method="GET" class="panel filter-panel" style="margin-bottom:20px">
    <div class="filters" style="margin-bottom:0">
        {{ $sort->hidden() }}
        <div class="range"><input type="date" class="input" name="date_from" value="{{ $f['date_from'] }}"><span>s/d</span><input type="date" class="input" name="date_to" value="{{ $f['date_to'] }}"></div>
        <select class="select" name="expedition_id"><option value="">Ekspedisi [Semua]</option>@foreach ($expeditions as $id => $n)<option value="{{ $id }}" @selected($f['expedition_id'] == $id)>{{ $n }}</option>@endforeach</select>
        @if ($companies->count() > 1)<select class="select" name="company_id"><option value="">Perusahaan [Semua]</option>@foreach ($companies as $id => $n)<option value="{{ $id }}" @selected($f['company_id'] == $id)>{{ $n }}</option>@endforeach</select>@endif
        <input class="input" name="q" value="{{ $f['q'] }}" placeholder="No. Konfirmasi / No. Resi / Penerima" aria-label="Cari konfirmasi">
        <button class="btn btn-solid" style="justify-content:center">Terapkan</button>
    </div>
</form>

<div class="stats">
    <article class="stat"><div class="stat-label">Jumlah konfirmasi</div><div class="stat-value">{{ number_format($totals['count']) }}</div></article>
    <article class="stat"><div class="stat-label">Total paket</div><div class="stat-value">{{ number_format($totals['packages']) }}</div></article>
    <article class="stat"><div class="stat-label">Total berat (KG)</div><div class="stat-value">{{ number_format($totals['weight'], 3, ',', '.') }}</div></article>
    <article class="stat"><div class="stat-label">Total harga</div><div class="stat-value">{{ \App\Support\Rupiah::format($totals['amount']) }}</div></article>
</div>

<div class="panel">
    <div class="table-wrap">
        <table data-no-sort>
            <thead><tr>
                <x-sort-th :sort="$sort" by="no">NO. KONFIRMASI</x-sort-th>
                <x-sort-th :sort="$sort" by="date">TANGGAL</x-sort-th>
                <x-sort-th :sort="$sort" by="expedition">EKSPEDISI</x-sort-th>
                <x-sort-th :sort="$sort" by="items" class="num">KIRIMAN</x-sort-th>
                <x-sort-th :sort="$sort" by="packages" class="num">PAKET</x-sort-th>
                <x-sort-th :sort="$sort" by="weight" class="num">BERAT (KG)</x-sort-th>
                <x-sort-th :sort="$sort" by="amount" class="num">TOTAL HARGA</x-sort-th>
                <th></th>
            </tr></thead>
            <tbody>
            @forelse ($rows as $c)
                <tr>
                    <td class="doc-id">{{ $c->confirmation_no }}</td>
                    <td>{{ $c->confirmed_date->format('d/m/Y') }}</td>
                    <td class="client">{{ $c->expedition?->name }}</td>
                    <td class="num">{{ $c->items_count }}</td>
                    <td class="num">{{ $c->total_packages }}</td>
                    <td class="num">{{ number_format($c->total_weight, 3, ',', '.') }}</td>
                    <td class="num">{{ \App\Support\Rupiah::format($c->total_amount) }}</td>
                    <td><div class="row-actions"><a class="link" href="{{ route('invoice-confirmations.show', $c) }}">Lihat</a></div></td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty">Tidak ada data pada filter ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $rows->links('vendor.pagination.express') }}
</div>
@endsection
