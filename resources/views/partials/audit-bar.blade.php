@php
    $record->loadMissing(['creator', 'updater']);
    $fmt = fn ($d) => $d?->format('Y/m/d H:i:s') ?? '-';
@endphp
<div class="audit-bar" role="note" aria-label="Riwayat input dan perubahan data">
    <div>Input : <b>{{ $record->creator?->name ?? '-' }}</b> ({{ $fmt($record->created_at) }})</div>
    <div>Update : <b>{{ $record->updater?->name ?? '-' }}</b> ({{ $fmt($record->updated_at) }})</div>
</div>
