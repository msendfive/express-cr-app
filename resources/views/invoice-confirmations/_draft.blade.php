@php
    $items = $state['items'];
    $nIssue = count($state['issues']);
    $nMissing = $state['missing_total'];
    $confirmMsg = 'Posting konfirmasi? Kiriman akan dikunci.'
        .($nMissing ? " Masih ada {$nMissing} kiriman di sistem yang belum muncul di tagihan." : '')
        .($nIssue ? " Masih ada {$nIssue} No. Resi bermasalah." : '');
@endphp
<div class="section-head"><div><h3>Daftar sementara</h3><p>@if ($state['expedition'])Ekspedisi <b>{{ $state['expedition'] }}</b> · @endif{{ $items->count() }} kiriman · {{ number_format($state['weight'], 3, ',', '.') }} KG</p></div></div>
<div class="table-wrap cards-wrap">
    <table class="table-cards">
        <thead><tr><th>NO. RESI</th><th>NO. TRANSAKSI</th><th>PENERIMA</th><th class="num">JUMLAH</th><th class="num">BERAT (KG)</th><th>HARGA</th><th></th></tr></thead>
        <tbody>
        @forelse ($items as $s)
            <tr>
                <td class="doc-id card-full" data-label="No. Resi">{{ $s->tracking_no }}</td>
                <td data-label="No. Transaksi">{{ $s->transaction_no }}</td>
                <td class="client" data-label="Penerima">{{ $s->recipient_name }}</td>
                <td class="num" data-label="Jumlah">{{ $s->quantity }}</td>
                <td class="num" data-label="Berat (KG)">{{ number_format($s->weight_kg, 3, ',', '.') }}</td>
                <td class="card-full" data-label="Harga"><input class="input num" type="number" step="0.01" min="0" inputmode="decimal" name="amount[{{ $s->id }}]" form="draft-form" value="{{ old("amount.{$s->id}", 0) }}" style="width:150px"></td>
                <td class="card-actions"><div class="row-actions"><button type="submit" form="rm-{{ $s->id }}" class="link danger">Hapus</button></div></td>
            </tr>
        @empty
            <tr><td colspan="7" class="empty">Daftar sementara kosong. Scan atau ketik No. Resi di atas.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@if ($items->isNotEmpty() || $nIssue)
    <div class="hero-actions form-actions" style="margin-top:20px">
        @if ($items->isNotEmpty())
            <button form="draft-form" class="btn btn-solid" onclick="return confirm(@js($confirmMsg))">Posting</button>
        @endif
        <button type="submit" form="clear-draft" class="btn btn-outline">Kosongkan</button>
    </div>
@endif

@foreach ($items as $s)
    <form id="rm-{{ $s->id }}" method="POST" action="{{ route('invoice-confirmations.remove', $s->id) }}" data-ajax>@csrf @method('DELETE')</form>
@endforeach
<form id="clear-draft" method="POST" action="{{ route('invoice-confirmations.clear') }}" data-ajax>@csrf @method('DELETE')</form>
