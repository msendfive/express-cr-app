@if (! empty($choices))
    <div class="panel" style="margin-bottom:20px">
        <div class="section-head"><div><h3>No. Resi ditemukan di lebih dari satu ekspedisi</h3><p>Pilih kiriman yang dimaksud.</p></div></div>
        <div class="stack" style="gap:10px">
            @foreach ($choices as $c)
                <form method="POST" action="{{ route('invoice-confirmations.add') }}" class="btn-row" style="align-items:center;justify-content:space-between" data-ajax>
                    @csrf
                    <input type="hidden" name="tracking_no" value="{{ $trackingNo }}">
                    <input type="hidden" name="shipment_id" value="{{ $c['id'] }}">
                    <div style="min-width:0;overflow-wrap:anywhere"><b>{{ $c['expedition'] }}</b> · {{ $c['transaction_no'] }} · {{ $c['recipient'] }}</div>
                    <button class="btn btn-outline">Pilih</button>
                </form>
            @endforeach
        </div>
    </div>
@endif
