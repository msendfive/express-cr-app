<!doctype html><html lang="id"><head><meta charset="utf-8"><style>body{font-family:"DejaVu Sans",sans-serif;font-size:9px;color:#203047}h1{font-size:15px;margin:0 0 2px;color:#173b67}.sub{color:#738198;margin:0 0 10px}table{width:100%;border-collapse:collapse}th{background:#173b67;color:#fff;text-align:left;padding:5px 6px;font-size:8px}td{padding:4px 6px;border-bottom:1px solid #e4eaf2}.r{text-align:right}tfoot td{font-weight:bold;border-top:2px solid #173b67;border-bottom:0}.sum{margin:0 0 10px}.sum span{display:inline-block;margin-right:18px}</style></head><body>
<h1>Laporan Pengiriman</h1>
@php $multi = $rows->map(fn ($s) => $s->companyLabel())->filter()->unique()->count() > 1; @endphp
<p class="sub">{{ $company }} · Periode {{ \Carbon\Carbon::parse($f['date_from'])->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($f['date_to'])->format('d/m/Y') }} · Dicetak {{ now()->format('d/m/Y H:i') }}</p>
<div class="sum"><span>Pengiriman: <b>{{ number_format($totals->c) }}</b></span><span>Paket: <b>{{ number_format($totals->q) }}</b></span><span>Berat: <b>{{ number_format($totals->w, 3, ',', '.') }} KG</b></span></div>
<table>
<thead><tr><th>Tanggal</th><th>No. Transaksi</th><th>Pengirim</th>@if ($multi)<th>Perusahaan</th>@endif<th>Penerima</th><th>Ekspedisi</th><th>No. Resi</th><th class="r">Jml</th><th class="r">Berat (KG)</th><th>Status</th></tr></thead>
<tbody>
@foreach ($rows as $s)
<tr><td>{{ $s->transaction_date->format('d/m/Y') }}</td><td>{{ $s->transaction_no }}</td><td>{{ $s->sender?->name }}</td>@if ($multi)<td>{{ $s->companyLabel() }}</td>@endif<td>{{ $s->recipient_name }}</td><td>{{ $s->carrierName() }}</td><td>{{ $s->tracking_no ?? '-' }}</td><td class="r">{{ $s->quantity }}</td><td class="r">{{ number_format($s->weight_kg, 3, ',', '.') }}</td><td>{{ $s->status->label() }}</td></tr>
@endforeach
</tbody>
<tfoot><tr><td colspan="{{ $multi ? 7 : 6 }}">Total</td><td class="r">{{ number_format($totals->q) }}</td><td class="r">{{ number_format($totals->w, 3, ',', '.') }}</td><td></td></tr></tfoot>
</table></body></html>
