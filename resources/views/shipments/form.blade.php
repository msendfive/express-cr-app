@extends('layouts.app')
@section('title', 'Pengiriman Barang')
@section('crumb', 'Pengiriman Barang · '.($shipment ? 'Ubah' : 'Baru'))
@section('content')
@php
    $s = $shipment;
    $v = fn ($k, $d = null) => old($k, $s ? ($s->$k instanceof \BackedEnum ? $s->$k->value : ($s->$k instanceof \Carbon\CarbonInterface ? $s->$k->format('Y-m-d') : $s->$k)) : $d);
@endphp
<x-page-head :title="'Pengiriman Barang — '.($s ? 'Ubah' : 'Baru')" sub="Alamat penerima terisi otomatis dari master Kontak dan dapat disunting per transaksi." :back="route('shipments.index')" />

<form method="POST" action="{{ $s ? route('shipments.update', $s) : route('shipments.store') }}" class="stack">
    @csrf
    @if ($s) @method('PUT') @endif

    <div class="grid-2">
        <div class="panel">
            <div class="form-section">
            <h2 class="form-title">Dokumen</h2>
            <div class="form-grid">
                <div class="field"><label>No. Transaksi</label><input class="input" disabled value="{{ $s?->transaction_no ?? '(otomatis)' }}"></div>
                <div class="field"><label>Tanggal *</label><input class="input" type="date" name="transaction_date" value="{{ $v('transaction_date', now()->toDateString()) }}"></div>
                <div class="field"><label>Tipe Layanan</label>
                    <select class="select" name="service_type">
                        @foreach ($serviceTypes as $c)<option value="{{ $c->value }}" @selected($v('service_type', 'domestic') === $c->value)>{{ $c->label() }}</option>@endforeach
                    </select>
                </div>
                <div class="field"><label>Pengirim *</label>
                    <select class="select" name="sender_id" id="sender_id">
                        <option value="">- pilih pengirim -</option>
                        @foreach ($senders as $c)<option value="{{ $c->id }}" @selected($v('sender_id') == $c->id)>{{ $c->name }}@if ($c->company_name) · {{ $c->company_name }}@endif</option>@endforeach
                    </select>
                </div>
            </div>
            </div>
            <div class="form-section">
            <h2 class="form-title">Penerima</h2>
            <div class="form-grid">
                <div class="field full"><label>Tujuan Kirim *</label>
                    <select class="select" name="contact_id" id="contact_id">
                        <option value="">- pilih kontak -</option>
                        @foreach ($contacts as $c)
                            <option value="{{ $c->id }}" @selected($v('contact_id') == $c->id)
                                data-name="{{ $c->name }}" data-contact="{{ $c->contact_name }}"
                                data-phone="{{ $c->phone }}" data-email="{{ $c->email }}" data-sender="{{ $c->sender_id }}"
                                data-address="{{ trim($c->address.' '.$c->city.' '.$c->province.' '.$c->postal_code.' '.$c->country) }}">
                                {{ $c->code }} - {{ $c->name }}{{ $c->destination_code ? ' ('.$c->destination_code.')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="field full"><label>Nama Penerima *</label><input class="input" name="recipient_name" id="recipient_name" value="{{ $v('recipient_name') }}"></div>
                <div class="field full"><label>Alamat *</label><textarea class="textarea" name="recipient_address" id="recipient_address" rows="3">{{ $v('recipient_address') }}</textarea></div>
                <div class="field"><label>Kontak</label><input class="input" name="recipient_contact" id="recipient_contact" value="{{ $v('recipient_contact') }}"></div>
                <div class="field"><label>Telepon</label><input class="input" name="recipient_phone" id="recipient_phone" inputmode="tel" value="{{ $v('recipient_phone') }}"></div>
                <div class="field full"><label>E-mail</label><input class="input" name="recipient_email" id="recipient_email" inputmode="email" value="{{ $v('recipient_email') }}"></div>
            </div>
            </div>
        </div>

        <div class="panel">
            <div class="form-section">
            <h2 class="form-title">Pengiriman &amp; Barang</h2>
            <div class="form-grid">
                <div class="field full"><label>Cara Kirim</label>
                    <select class="select" name="delivery_mode" id="delivery_mode">
                        @foreach ($deliveryModes as $c)<option value="{{ $c->value }}" @selected($v('delivery_mode', 'expedition') === $c->value)>{{ $c->label() }}</option>@endforeach
                    </select>
                    <div class="hint js-direct-hint" style="display:none">Diantar sendiri oleh perusahaan: tanpa ekspedisi dan tanpa No. Resi.</div>
                </div>
                <div class="field js-exp"><label>Ekspedisi *</label>
                    <select class="select" name="expedition_id">
                        <option value="">- pilih ekspedisi -</option>
                        @foreach ($expeditions as $c)<option value="{{ $c->id }}" @selected($v('expedition_id') == $c->id)>{{ $c->name }}</option>@endforeach
                    </select>
                </div>
                <div class="field js-exp"><label>No. Resi *</label><input class="input" name="tracking_no" value="{{ $v('tracking_no') }}"></div>
                <div class="field"><label>Cara Bayar</label>
                    <select class="select" name="payment_method">
                        @foreach ($paymentMethods as $c)<option value="{{ $c->value }}" @selected($v('payment_method', 'credit') === $c->value)>{{ $c->label() }}</option>@endforeach
                    </select>
                </div>
                <div class="field"><label>Jenis Barang</label>
                    <select class="select" name="item_type">
                        @foreach ($itemTypes as $c)<option value="{{ $c->value }}" @selected($v('item_type', 'package') === $c->value)>{{ $c->label() }}</option>@endforeach
                    </select>
                </div>
                <div class="field full"><label>Detail Barang</label><textarea class="textarea" name="item_detail" rows="2">{{ $v('item_detail') }}</textarea></div>
                <div class="field"><label>Jumlah</label><input class="input" type="number" min="1" inputmode="numeric" name="quantity" value="{{ $v('quantity', 1) }}"></div>
                <div class="field"><label>Berat (KG)</label><input class="input" type="number" step="0.001" min="0" inputmode="decimal" name="weight_kg" value="{{ $v('weight_kg', '1.000') }}"></div>
                <div class="field full"><label>Dimensi Barang (cm): Panjang × Lebar × Tinggi</label>
                    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px">
                        <input class="input" type="number" step="0.01" min="0" inputmode="decimal" name="length_cm" placeholder="Panjang" value="{{ $v('length_cm') }}">
                        <input class="input" type="number" step="0.01" min="0" inputmode="decimal" name="width_cm" placeholder="Lebar" value="{{ $v('width_cm') }}">
                        <input class="input" type="number" step="0.01" min="0" inputmode="decimal" name="height_cm" placeholder="Tinggi" value="{{ $v('height_cm') }}">
                    </div>
                </div>
                <div class="field full"><label>Catatan</label><textarea class="textarea" name="note" rows="2">{{ $v('note') }}</textarea></div>
                <div class="field full"><label>Status</label>
                    <select class="select" name="status">
                        <option value="sent" @selected($v('status', 'sent') === 'sent')>Terkirim</option>
                        <option value="draft" @selected($v('status') === 'draft')>Draft</option>
                    </select>
                </div>
            </div>
            </div>
        </div>
    </div>

    @if ($s?->exists)
        @include('partials.audit-bar', ['record' => $s])
    @endif

    <x-form-actions :cancel="route('shipments.index')" />
</form>

<script>
    (function () {
        const mode = document.getElementById('delivery_mode');
        const sync = () => {
            const direct = mode.value === 'direct';
            document.querySelectorAll('.js-exp').forEach(f => {
                f.style.display = direct ? 'none' : '';
                f.querySelectorAll('input,select').forEach(i => { i.disabled = direct; });
            });
            document.querySelectorAll('.js-direct-hint').forEach(h => { h.style.display = direct ? '' : 'none'; });
        };
        mode.addEventListener('change', sync);
        sync();
    })();
    document.getElementById('contact_id').addEventListener('change', function () {
        const o = this.options[this.selectedIndex];
        if (!o.value) return;
        document.getElementById('recipient_name').value = o.dataset.name || '';
        document.getElementById('recipient_address').value = o.dataset.address || '';
        document.getElementById('recipient_contact').value = o.dataset.contact || '';
        document.getElementById('recipient_phone').value = o.dataset.phone || '';
        document.getElementById('recipient_email').value = o.dataset.email || '';
        if (o.dataset.sender) document.getElementById('sender_id').value = o.dataset.sender;
    });
</script>
@endsection
