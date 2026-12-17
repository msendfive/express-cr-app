@extends('layouts.app')
@section('title', $shipment->transaction_no)
@section('crumb', 'Daftar Pengiriman · '.$shipment->transaction_no)
@section('content')
@php
    $pill = ['draft' => 'gray', 'sent' => 'blue', 'confirmed' => ''][$shipment->status->value];
    $track = $shipment->expedition?->trackingUrl($shipment->tracking_no);
    $dash = fn ($v) => ($v === null || $v === '') ? '-' : $v;
    $confirmation = $shipment->invoiceItem?->confirmation;
    $types = ['form' => 'Formulir', 'label' => 'Label', 'envelope' => 'Amplop'];
@endphp
<x-page-head :title="'Pengiriman '.$shipment->transaction_no" :back="route('shipments.index')">
    <x-slot:meta><span class="status-pill {{ $pill }}">{{ $shipment->status->label() }}</span></x-slot:meta>
    @if ($track)
        @if ($shipment->expedition->trackingNeedsPaste())
            <a class="btn btn-outline" target="_blank" rel="noopener noreferrer" href="{{ $track }}" data-copy="{{ trim($shipment->tracking_no) }}" title="No. Resi disalin otomatis, tempel di halaman tujuan (Ctrl+V)">Lacak</a>
        @else
            <a class="btn btn-outline" target="_blank" rel="noopener noreferrer" href="{{ $track }}">Lacak</a>
        @endif
    @endif
    @can('shipments.print')
        <a class="btn btn-outline" target="_blank" href="{{ route('shipments.print', [$shipment, 'form']) }}">Formulir</a>
        <a class="btn btn-outline" target="_blank" href="{{ route('shipments.print', [$shipment, 'label']) }}">Label</a>
        <a class="btn btn-outline" target="_blank" href="{{ route('shipments.print', [$shipment, 'envelope']) }}">Amplop</a>
    @endcan
    @can('shipments.update')
        @unless ($shipment->isLocked())<a class="btn btn-solid" href="{{ route('shipments.edit', $shipment) }}">Ubah</a>@endunless
    @endcan
</x-page-head>

<div class="stack">
    <x-section title="Dokumen">
        <div class="kv">
            <x-kv label="Tanggal">{{ $shipment->transaction_date->format('d/m/Y') }}</x-kv>
            <x-kv label="No. Transaksi">{{ $shipment->transaction_no }}</x-kv>
            <x-kv label="Tipe layanan">{{ $shipment->service_type->label() }}</x-kv>
            <x-kv label="Pengirim">{{ $dash($shipment->sender?->name) }}</x-kv>
            <x-kv label="Perusahaan">{{ $dash($shipment->companyLabel()) }}</x-kv>
            <x-kv label="Ekspedisi">{{ $dash($shipment->carrierName()) }}</x-kv>
            <x-kv label="No. Resi">{{ $dash($shipment->tracking_no) }}</x-kv>
            <x-kv label="Cara bayar">{{ $shipment->payment_method->label() }}</x-kv>
            <x-kv label="Konfirmasi tagihan">
                @if ($confirmation)
                    @can('invoices.view')<a class="link" href="{{ route('invoice-confirmations.show', $confirmation) }}">{{ $confirmation->confirmation_no }}</a>@else{{ $confirmation->confirmation_no }}@endcan
                @else
                    -
                @endif
            </x-kv>
        </div>
    </x-section>

    <div class="grid-2">
        <x-section title="Penerima">
            <div class="kv kv-2">
                <x-kv label="Nama" full>{{ $shipment->recipient_name }}</x-kv>
                <x-kv label="Alamat" full pre>{{ $shipment->recipient_address }}</x-kv>
                <x-kv label="Telepon">{{ $dash($shipment->recipient_phone) }}</x-kv>
                <x-kv label="E-mail">{{ $dash($shipment->recipient_email) }}</x-kv>
                <x-kv label="Kontak (PIC)">{{ $dash($shipment->recipient_contact) }}</x-kv>
                <x-kv label="Kontak master">{{ $dash($shipment->contact ? $shipment->contact->code.' · '.$shipment->contact->name : null) }}</x-kv>
            </div>
        </x-section>
        <x-section title="Barang">
            <div class="kv kv-2">
                <x-kv label="Jenis">{{ $shipment->item_type->label() }}</x-kv>
                <x-kv label="Jumlah">{{ number_format($shipment->quantity) }}</x-kv>
                <x-kv label="Berat">{{ number_format($shipment->weight_kg, 3, ',', '.') }} KG</x-kv>
                <x-kv label="Dimensi (P × L × T)">{{ $dash($shipment->dimensionsLabel()) }}</x-kv>
                <x-kv label="Rincian barang" full pre>{{ $dash($shipment->item_detail) }}</x-kv>
                <x-kv label="Catatan" full pre>{{ $dash($shipment->note) }}</x-kv>
            </div>
        </x-section>
    </div>

    <x-section title="Riwayat cetak">
        <div class="table-wrap">
            <table>
                <thead><tr><th>WAKTU</th><th>DOKUMEN</th><th>PENGGUNA</th></tr></thead>
                <tbody>
                @forelse ($printLogs as $log)
                    <tr>
                        <td>{{ $log->printed_at?->format('d/m/Y H:i:s') }}</td>
                        <td>{{ $types[$log->type] ?? $log->type }}</td>
                        <td class="client">{{ $log->printer?->name ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty">Belum pernah dicetak.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </x-section>

    @include('partials.audit-bar', ['record' => $shipment])
</div>
<script>
// Tautan Lacak tanpa {resi}: salin No. Resi ke clipboard, lalu biarkan tautan terbuka seperti biasa.
document.addEventListener('click', function (e) {
    const a = e.target.closest('a[data-copy]');
    if (!a) return;
    const text = a.dataset.copy;
    if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(text).catch(function () {}); return; }
    const t = document.createElement('textarea');
    t.value = text; t.style.position = 'fixed'; t.style.opacity = '0';
    document.body.appendChild(t); t.select();
    try { document.execCommand('copy'); } catch (err) {}
    t.remove();
});
</script>
@endsection
