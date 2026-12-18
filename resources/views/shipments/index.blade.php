@extends('layouts.app')
@section('title', 'Daftar Pengiriman')
@section('crumb', 'Daftar Pengiriman')
@section('content')
<div class="shipments-page">
<x-page-head title="Daftar Pengiriman" sub="Cari, filter, cetak dokumen, dan ekspor rekap. Ekspor mengikuti filter yang aktif.">
    @can('shipments.export')
        <a class="btn btn-outline" href="{{ request()->fullUrlWithQuery(['export' => 'xlsx', 'page' => null]) }}"><x-icon name="download" :size="16" /> Excel</a>
        <a class="btn btn-outline" href="{{ request()->fullUrlWithQuery(['export' => 'pdf', 'page' => null]) }}"><x-icon name="download" :size="16" /> PDF</a>
    @endcan
    @can('shipments.create')<a href="{{ route('shipments.create') }}" class="btn btn-solid"><x-icon name="plus" :size="16" /> Pengiriman Baru</a>@endcan
</x-page-head>

<div class="panel filter-panel" style="margin-bottom:20px">
    <form method="GET" class="filters" style="margin-bottom:0">
        {{ $sort->hidden() }}
        <div class="range">
            <input type="date" class="input" name="date_from" value="{{ $filters['date_from'] }}">
            <span>s/d</span>
            <input type="date" class="input" name="date_to" value="{{ $filters['date_to'] }}">
        </div>
        <select class="select" name="expedition_id">
            <option value="">Ekspedisi [Semua]</option>
            <option value="direct" @selected($filters['expedition_id'] === 'direct')>{{ \App\Models\Shipment::DIRECT_LABEL }}</option>
            @foreach ($expeditions as $id => $name)<option value="{{ $id }}" @selected($filters['expedition_id'] == $id)>{{ $name }}</option>@endforeach
        </select>
        <input class="input" name="q" value="{{ $filters['q'] }}" placeholder="No. Transaksi / No. Resi / Penerima">
        <select class="select" name="sender_id">
            <option value="">Pengirim [Semua]</option>
            @foreach ($senders as $id => $name)<option value="{{ $id }}" @selected($filters['sender_id'] == $id)>{{ $name }}</option>@endforeach
        </select>
        @if ($companies->count() > 1)
        <select class="select" name="company_id">
            <option value="">Perusahaan [Semua]</option>
            @foreach ($companies as $id => $name)<option value="{{ $id }}" @selected($filters['company_id'] == $id)>{{ $name }}</option>@endforeach
        </select>
        @endif
        <select class="select" name="service_type">
            <option value="">Tipe Layanan [Semua]</option>
            @foreach (\App\Enums\ServiceType::cases() as $c)<option value="{{ $c->value }}" @selected($filters['service_type'] === $c->value)>{{ $c->label() }}</option>@endforeach
        </select>
        <select class="select" name="status">
            <option value="">Status [Semua]</option>
            @foreach ($statuses as $c)<option value="{{ $c->value }}" @selected($filters['status'] === $c->value)>{{ $c->label() }}</option>@endforeach
        </select>
        <button class="btn btn-solid" style="justify-content:center">Terapkan filter</button>
    </form>
</div>

<div class="stats" style="grid-template-columns:repeat(3,minmax(0,1fr))">
    <article class="stat"><div class="stat-label">Jumlah pengiriman</div><div class="stat-value">{{ number_format($totals->c) }}</div></article>
    <article class="stat"><div class="stat-label">Total paket</div><div class="stat-value">{{ number_format($totals->q) }}</div></article>
    <article class="stat"><div class="stat-label">Total berat</div><div class="stat-value">{{ number_format($totals->w, 3, ',', '.') }} <small style="font-size:12px">KG</small></div></article>
</div>

<div class="panel shipment-table-panel">
    @php $canPrintLabels = auth()->user()->can('shipments.print'); @endphp
    @if ($canPrintLabels)
        <div id="labelBar" style="display:none;gap:14px;align-items:center;flex-wrap:wrap;padding:10px 14px;background:#eff6ff;border-bottom:1px solid #bfdbfe">
            <span><strong id="selCount">0</strong> pengiriman dipilih</span>
            <label class="chk">Mulai dari label ke- <input class="input" type="number" id="labelStart" min="1" max="500" value="1" style="width:72px;display:inline-block"></label>
            <button type="button" class="btn btn-solid" id="labelPrint">Cetak label terpilih</button>
            <button type="button" class="btn btn-outline" id="selClear">Batal pilih</button>
        </div>
    @endif
    <div class="table-wrap">
        <table data-no-sort>
            <thead><tr>
                @if ($canPrintLabels)<th style="width:34px"><input type="checkbox" id="selAll" title="Pilih semua di halaman ini" aria-label="Pilih semua di halaman ini"></th>@endif
                <x-sort-th :sort="$sort" by="date">TANGGAL</x-sort-th>
                <x-sort-th :sort="$sort" by="no">NO. TRANSAKSI</x-sort-th>
                <x-sort-th :sort="$sort" by="sender">PENGIRIM</x-sort-th>
                @if ($companies->count() > 1)<x-sort-th :sort="$sort" by="company" class="wrap">PERUSAHAAN</x-sort-th>@endif
                <x-sort-th :sort="$sort" by="recipient" class="wrap">PENERIMA</x-sort-th>
                <x-sort-th :sort="$sort" by="expedition" class="wrap">EKSPEDISI</x-sort-th>
                <x-sort-th :sort="$sort" by="tracking" class="wrap">NO. RESI</x-sort-th>
                <x-sort-th :sort="$sort" by="status">STATUS</x-sort-th>
                <th></th>
            </tr></thead>
            <tbody>
            @forelse ($shipments as $s)
                <tr>
                    @if ($canPrintLabels)<td><input type="checkbox" class="sel" value="{{ $s->id }}" aria-label="Pilih {{ $s->transaction_no }}"></td>@endif
                    <td>{{ $s->transaction_date->format('d M Y') }}</td>
                    <td class="doc-id"><a class="link" href="{{ route('shipments.show', $s) }}">{{ $s->transaction_no }}</a></td>
                    <td>{{ $s->sender?->name }}</td>
                    @if ($companies->count() > 1)<td class="wrap">{{ $s->companyLabel() }}</td>@endif
                    <td class="client wrap">{{ $s->recipient_name }}</td>
                    <td class="wrap">{{ $s->carrierName() }}</td>
                    <td class="wrap">{{ $s->tracking_no ?? '-' }}</td>
                    <td><span class="status-pill {{ ['draft' => 'gray', 'sent' => 'blue', 'confirmed' => ''][$s->status->value] }}">{{ $s->status->label() }}</span></td>
                    <td class="col-actions"><div class="row-actions">
                        @php
                            $track = $s->expedition?->trackingUrl($s->tracking_no);
                            $canEdit = auth()->user()->can('shipments.update') && ! $s->isLocked();
                            $canDelete = auth()->user()->can('shipments.delete') && ! $s->isLocked();
                            $canPrint = auth()->user()->can('shipments.print');
                        @endphp
                        <a class="link" href="{{ route('shipments.show', $s) }}">Detail</a>
                        @if ($track)
                            @if ($s->expedition->trackingNeedsPaste())
                                <a class="link" target="_blank" rel="noopener noreferrer" href="{{ $track }}" data-copy="{{ trim($s->tracking_no) }}" title="No. Resi disalin otomatis, tempel di halaman tujuan (Ctrl+V)">Lacak</a>
                            @else
                                <a class="link" target="_blank" rel="noopener noreferrer" href="{{ $track }}">Lacak</a>
                            @endif
                        @endif
                        @if ($canEdit)<a class="link" href="{{ route('shipments.edit', $s) }}">Ubah</a>@endif
                        @if ($canDelete)
                            <form method="POST" action="{{ route('shipments.destroy', $s) }}" onsubmit="return confirm('Hapus pengiriman ini?')">
                                @csrf @method('DELETE')<button class="link danger">Hapus</button>
                            </form>
                        @endif
                        @if ($canPrint)
                            <x-row-menu label="Cetak">
                                @if ($canPrint)
                                    <a class="act-item" target="_blank" href="{{ route('shipments.print', [$s, 'form']) }}">Formulir</a>
                                    <a class="act-item" target="_blank" href="{{ route('shipments.print', [$s, 'label']) }}">Label</a>
                                    <a class="act-item" target="_blank" href="{{ route('shipments.print', [$s, 'envelope']) }}">Amplop</a>
                                @endif
                            </x-row-menu>
                        @endif
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="{{ ($companies->count() > 1 ? 9 : 8) + ($canPrintLabels ? 1 : 0) }}" class="empty">Tidak ada data pada filter ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $shipments->links('vendor.pagination.express') }}
</div>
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

// Pilih beberapa pengiriman (halaman ini) lalu cetak labelnya sekaligus; urutan label = urutan baris di tabel.
(function () {
    const bar = document.getElementById('labelBar');
    if (!bar) return;
    const boxes = () => Array.from(document.querySelectorAll('input.sel'));
    const all = document.getElementById('selAll'), count = document.getElementById('selCount');
    function sync() {
        const on = boxes().filter(b => b.checked);
        count.textContent = on.length;
        bar.style.display = on.length ? 'flex' : 'none';
        all.checked = on.length > 0 && on.length === boxes().length;
        all.indeterminate = on.length > 0 && on.length < boxes().length;
    }
    document.addEventListener('change', function (e) {
        if (e.target === all) boxes().forEach(b => { b.checked = all.checked; });
        if (e.target === all || e.target.classList.contains('sel')) sync();
    });
    document.getElementById('selClear').addEventListener('click', function () { boxes().forEach(b => { b.checked = false; }); sync(); });
    document.getElementById('labelPrint').addEventListener('click', function () {
        const ids = boxes().filter(b => b.checked).map(b => b.value);
        if (!ids.length) return;
        const start = Math.max(1, parseInt(document.getElementById('labelStart').value, 10) || 1);
        window.open(@js(route('shipments.print-labels')) + '?' + ids.map(id => 'ids[]=' + encodeURIComponent(id)).join('&') + '&start=' + start, '_blank');
    });
    sync();
})();
</script>
@endsection
