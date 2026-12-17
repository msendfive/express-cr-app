@php
    $shipment->loadMissing(['creator', 'updater']);
    $fmt = fn ($d) => $d?->format('Y/m/d H:i:s') ?? '-';
@endphp
<div class="audit-bar" role="note" aria-label="Riwayat input dan perubahan data">
    <div>Input : <b>{{ $shipment->creator?->name ?? '-' }}</b> ({{ $fmt($shipment->created_at) }})</div>
    <div>Update : <b>{{ $shipment->updater?->name ?? '-' }}</b> ({{ $fmt($shipment->updated_at) }})</div>
</div>
