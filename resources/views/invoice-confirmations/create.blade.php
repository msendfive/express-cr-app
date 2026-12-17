@extends('layouts.app')
@section('title', 'Konfirmasi Tagihan')
@section('crumb', 'Konfirmasi Tagihan')
@section('content')
<x-page-head title="Konfirmasi Tagihan" sub="Scan atau ketik No. Resi dari tagihan ekspedisi, isi harga, cocokkan, lalu Posting." />

<form id="scan-form" method="POST" action="{{ route('invoice-confirmations.add') }}" class="panel" style="margin-bottom:20px" data-ajax>
    @csrf
    <div class="filters scan-row" style="margin-bottom:0;grid-template-columns:minmax(0,1fr) auto;align-items:end">
        <div class="field"><label for="tracking_no">No. Resi</label><input class="input" id="tracking_no" name="tracking_no" value="{{ old('tracking_no') }}" autocomplete="off" autofocus placeholder="Scan barcode atau ketik No. Resi, lalu Enter"></div>
        <button class="btn btn-solid">Tambah</button>
    </div>
    <div id="scan-status" class="hint" role="status" aria-live="polite" style="min-height:22px"></div>
    <div class="hint">
        Ekspedisi terisi otomatis dari No. Resi. Satu konfirmasi hanya untuk satu ekspedisi.
        <label style="margin-left:12px;cursor:pointer"><input type="checkbox" id="scan-sound" checked> Bunyi saat scan</label>
    </div>
</form>

<div id="scan-choices">@include('invoice-confirmations._choices', ['choices' => session('choices', []), 'trackingNo' => old('tracking_no')])</div>

<form id="draft-form" method="POST" action="{{ route('invoice-confirmations.store') }}">@csrf</form>
<div class="panel" id="draft-list">@include('invoice-confirmations._draft', ['state' => $state])</div>

<div id="recon">@include('invoice-confirmations._recon', ['state' => $state])</div>

<script src="{{ asset('js/invoice-scan.js') }}?v={{ @filemtime(public_path('js/invoice-scan.js')) }}" defer></script>
@endsection
