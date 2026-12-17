@php
    [$w, $h] = $template->dimensions();
    $ox = $template->offset_x;
    $oy = $template->offset_y;
    $mm = fn ($n) => rtrim(rtrim(number_format($n, 1, ',', ''), '0'), ',');
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Cetak {{ $type }} - {{ $shipment->transaction_no }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; margin: 0; color: #000; background: #e5e7eb; }
        .no-print { padding: 10px 14px; background: #f1f5f9; border-bottom: 1px solid #cbd5e1; }
        .sheet { position: relative; width: {{ $w }}mm; height: {{ $h - 0.5 }}mm; overflow: hidden; background: #fff; margin: 14px auto; box-shadow: 0 2px 10px #0003; }
        .f { position: absolute; line-height: 1.25; overflow-wrap: anywhere; }
        @media print {
            body { background: #fff; }
            .no-print { display: none; }
            .sheet { margin: 0; box-shadow: none; }
        }
        @page { size: {{ $template->pageSize() }}; margin: 0; }
    </style>
</head>
<body>
<div class="no-print">
    <button onclick="window.print()">Cetak</button>
    <button onclick="window.close()">Tutup</button>
    <span style="font-size:12px;color:#475569;margin-left:10px">Kertas: {{ $mm($w) }} × {{ $mm($h) }} mm. Margin sudah diatur otomatis; di dialog cetak pilih ukuran kertas yang sama dan skala 100% (Actual size).</span>
</div>
<div class="sheet">
@foreach ($template->fieldsResolved() as $key => $f)
    @continue(! $f['on'])
    @php $text = trim((string) ($values[$key] ?? '')); @endphp
    @continue($text === '')
    <div class="f" style="left:{{ $f['x'] + $ox }}mm;top:{{ $f['y'] + $oy }}mm;width:{{ $f['w'] }}mm;font-size:{{ $f['size'] }}pt;{{ $f['bold'] ? 'font-weight:700;' : '' }}">@if ($template->with_captions && ! \App\Models\PrintTemplate::isStatic($key)){{ \App\Models\PrintTemplate::caption($key) }}: @endif{!! nl2br(e($text)) !!}</div>
@endforeach
</div>
</body>
</html>
