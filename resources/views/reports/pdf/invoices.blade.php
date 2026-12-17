<!doctype html><html lang="id"><head><meta charset="utf-8"><style>body{font-family:"DejaVu Sans",sans-serif;font-size:9px;color:#203047}h1{font-size:15px;margin:0 0 2px;color:#173b67}.sub{color:#738198;margin:0 0 10px}table{width:100%;border-collapse:collapse}th{background:#173b67;color:#fff;text-align:left;padding:5px 6px;font-size:8px}td{padding:4px 6px;border-bottom:1px solid #e4eaf2}.r{text-align:right}tfoot td{font-weight:bold;border-top:2px solid #173b67;border-bottom:0}.sum{margin:0 0 10px}.sum span{display:inline-block;margin-right:18px}</style></head><body>
<h1>Laporan Konfirmasi Tagihan</h1>
<p class="sub">{{ $company }} · Periode {{ \Carbon\Carbon::parse($f['date_from'])->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($f['date_to'])->format('d/m/Y') }} · Dicetak {{ now()->format('d/m/Y H:i') }}</p>
<div class="sum"><span>Konfirmasi: <b>{{ number_format($totals['count']) }}</b></span><span>Paket: <b>{{ number_format($totals['packages']) }}</b></span><span>Berat: <b>{{ number_format($totals['weight'], 3, ',', '.') }} KG</b></span><span>Total harga: <b>{{ \App\Support\Rupiah::format($totals['amount']) }}</b></span></div>
<table>
<thead><tr><th>No. Konfirmasi</th><th>Tanggal</th><th>Ekspedisi</th><th>No. Resi</th><th>Penerima</th><th class="r">Berat (KG)</th><th class="r">Harga</th></tr></thead>
<tbody>
@foreach ($rows as $c)
@foreach ($c->items as $i)
<tr><td>{{ $loop->first ? $c->confirmation_no : '' }}</td><td>{{ $loop->first ? $c->confirmed_date->format('d/m/Y') : '' }}</td><td>{{ $loop->first ? $c->expedition?->name : '' }}</td><td>{{ $i->tracking_no }}</td><td>{{ $i->shipment?->recipient_name }}</td><td class="r">{{ number_format($i->shipment?->weight_kg ?? 0, 3, ',', '.') }}</td><td class="r">{{ \App\Support\Rupiah::format($i->amount) }}</td></tr>
@endforeach
<tr><td colspan="5" class="r"><b>Subtotal {{ $c->confirmation_no }}</b></td><td class="r"><b>{{ number_format($c->total_weight, 3, ',', '.') }}</b></td><td class="r"><b>{{ \App\Support\Rupiah::format($c->total_amount) }}</b></td></tr>
@endforeach
</tbody>
<tfoot><tr><td colspan="5">Total keseluruhan</td><td class="r">{{ number_format($totals['weight'], 3, ',', '.') }}</td><td class="r">{{ \App\Support\Rupiah::format($totals['amount']) }}</td></tr></tfoot>
</table>
<p style="margin-top:10px"><b>Terbilang:</b> <i>{{ \App\Support\Rupiah::terbilang($totals['amount']) }}</i></p>
</body></html>
