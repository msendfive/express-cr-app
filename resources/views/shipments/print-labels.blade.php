@php
    [$w, $h] = $template->dimensions();        // ukuran satu label
    [$sw, $sh] = $template->sheetDimensions(); // ukuran satu halaman cetak
    $per = $template->perSheet();
    $skip = min(max((int) $start, 1), $per) - 1; // sel yang dilewati di halaman pertama (kertas bekas pakai)
    $count = count($items);
    $pages = (int) ceil(($skip + $count) / $per);
    $ox = $template->offset_x;
    $oy = $template->offset_y;
    $fields = $template->fieldsResolved();
    $mm = fn ($n) => rtrim(rtrim(number_format($n, 1, ',', ''), '0'), ',');
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Cetak label - {{ $title }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; margin: 0; color: #000; background: #e5e7eb; }
        .no-print { padding: 10px 14px; background: #f1f5f9; border-bottom: 1px solid #cbd5e1; }
        .page { position: relative; width: {{ $sw }}mm; height: {{ $sh - 0.5 }}mm; overflow: hidden; background: #fff; margin: 14px auto; box-shadow: 0 2px 10px #0003; }
        .cell { position: absolute; overflow: hidden; outline: 1px dashed #94a3b8; outline-offset: -1px; }
        .f { position: absolute; line-height: 1.25; overflow-wrap: anywhere; }
        @media print {
            body { background: #fff; }
            .no-print { display: none; }
            .page { margin: 0; box-shadow: none; }
            .page + .page { break-before: page; }
            .cell { outline: none; }
            .ghost { display: none; }
        }
        @page { size: {{ $template->pageSize() }}; margin: 0; }
    </style>
</head>
<body>
<div class="no-print">
    <button onclick="window.print()">Cetak</button>
    <button onclick="window.close()">Tutup</button>
    <span style="font-size:12px;color:#475569;margin-left:10px">
        @if ($template->isGrid())
            Lembar: {{ $mm($sw) }} × {{ $mm($sh) }} mm ({{ $template->cols() }} kolom × {{ $template->rows() }} baris, label {{ $mm($w) }} × {{ $mm($h) }} mm).
            {{ $count }} label di {{ $pages }} halaman, mulai dari label ke-{{ $skip + 1 }}.
        @else
            Kertas: {{ $mm($w) }} × {{ $mm($h) }} mm. {{ $count }} label, satu per halaman.
        @endif
        Margin sudah diatur otomatis; di dialog cetak pilih ukuran kertas yang sama dan skala 100% (Actual size). Garis putus-putus hanya tampil di layar.
    </span>
</div>
@for ($p = 0; $p < $pages; $p++)
<div class="page">
    @for ($slot = 0; $slot < $per; $slot++)
        @php
            $n = $p * $per + $slot - $skip; // urutan pengiriman yang mengisi sel ini
            [$cx, $cy] = $template->cellOrigin($slot);
            $pos = 'left:'.($cx + $ox).'mm;top:'.($cy + $oy).'mm;width:'.$w.'mm;height:'.$h.'mm';
        @endphp
        @if ($n < 0 || $n >= $count)
            <div class="cell ghost" style="{{ $pos }}"></div>
            @continue
        @endif
        @php $values = $items[$n]['values']; @endphp
        <div class="cell" style="{{ $pos }}">
        @foreach ($fields as $key => $f)
            @continue(! $f['on'])
            @php $text = trim((string) ($values[$key] ?? '')); @endphp
            @continue($text === '')
            <div class="f" style="left:{{ $f['x'] }}mm;top:{{ $f['y'] }}mm;width:{{ $f['w'] }}mm;font-size:{{ $f['size'] }}pt;{{ $f['bold'] ? 'font-weight:700;' : '' }}">@if ($template->with_captions && ! \App\Models\PrintTemplate::isStatic($key)){{ \App\Models\PrintTemplate::caption($key) }}: @endif{!! nl2br(e($text)) !!}</div>
        @endforeach
        </div>
    @endfor
</div>
@endfor
</body>
</html>
