@extends('layouts.app')
@section('title', $conf->confirmation_no)
@section('crumb', 'Hasil Konfirmasi · '.$conf->confirmation_no)
@section('content')
<x-page-head :title="'Konfirmasi '.$conf->confirmation_no" :sub="'Diposting '.$conf->posted_at?->format('d/m/Y H:i').' oleh '.$conf->poster?->name" :back="route('invoice-confirmations.index')">
    @can('invoices.delete')
        <form method="POST" action="{{ route('invoice-confirmations.destroy', $conf) }}" onsubmit="return confirm('Batalkan konfirmasi ini? Kiriman akan dibuka kembali.')">
            @csrf @method('DELETE')<button class="btn btn-danger">Batalkan Konfirmasi</button>
        </form>
    @endcan
</x-page-head>

<div class="stack">
    <x-section title="Ringkasan">
        <div class="kv">
            <x-kv label="Tanggal">{{ $conf->confirmed_date->format('d/m/Y') }}</x-kv>
            <x-kv label="Ekspedisi">{{ $conf->expedition?->name ?? '-' }}</x-kv>
            <x-kv label="Total paket">{{ $conf->total_packages }}</x-kv>
            <x-kv label="Total berat">{{ number_format($conf->total_weight, 3, ',', '.') }} KG</x-kv>
            <x-kv label="Total harga">{{ \App\Support\Rupiah::format($conf->total_amount) }}</x-kv>
            <x-kv label="Terbilang" full><i>{{ \App\Support\Rupiah::terbilang($conf->total_amount) }}</i></x-kv>
        </div>
    </x-section>

    <x-section title="Rincian resi">
        <div class="table-wrap">
            <table>
                <thead><tr><th>NO. RESI</th><th>NO. TRANSAKSI</th><th class="wrap">PENERIMA</th><th class="num">HARGA</th></tr></thead>
                <tbody>
                @foreach ($conf->items as $i)
                    <tr>
                        <td class="doc-id">{{ $i->tracking_no }}</td>
                        <td>{{ $i->shipment?->transaction_no }}</td>
                        <td class="client wrap">{{ $i->shipment?->recipient_name }}</td>
                        <td class="num">{{ \App\Support\Rupiah::format($i->amount) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </x-section>
</div>
@endsection
