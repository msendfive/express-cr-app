@php
    $items = $state['items'];
    $issues = $state['issues'];
    $missing = $state['missing'];
    $nMissing = $state['missing_total'];
@endphp
@if ($items->isNotEmpty() || $issues)
    <div class="panel" style="margin-top:20px">
        <div class="section-head"><div><h3>Rekonsiliasi</h3><p>Cocokkan resi di tagihan ekspedisi dengan data di sistem.</p></div></div>
        <div class="btn-row" style="gap:8px;flex-wrap:wrap;margin-bottom:14px">
            <span class="status-pill">Cocok: {{ $items->count() }}</span>
            <span class="status-pill {{ $issues ? 'red' : 'gray' }}">Bermasalah: {{ count($issues) }}</span>
            <span class="status-pill {{ $nMissing ? 'pending' : 'gray' }}">Belum muncul di tagihan: {{ $nMissing }}</span>
        </div>

        @if ($issues)
            <form method="POST" action="{{ route('invoice-confirmations.issues.clear') }}" data-ajax style="margin-bottom:18px">
                @csrf @method('DELETE')
                <h4 style="margin:0 0 8px">Ada di tagihan, tetapi bermasalah di sistem</h4>
                <div class="table-wrap cards-wrap">
                    <table class="table-cards">
                        <thead><tr><th>NO. RESI</th><th>MASALAH</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($issues as $i)
                            <tr>
                                <td class="doc-id" data-label="No. Resi">{{ $i['tracking_no'] }}</td>
                                <td class="card-full" data-label="Masalah">{{ $i['reason'] }}</td>
                                <td class="card-actions"><div class="row-actions"><button type="submit" name="tracking_no" value="{{ $i['tracking_no'] }}" class="link danger">Abaikan</button></div></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="hint">Perbaiki datanya di Pengiriman Barang lalu scan ulang, atau abaikan bila memang tidak perlu. <button type="submit" class="link danger">Abaikan semua</button></div>
            </form>
        @endif

        @if ($nMissing)
            <form method="POST" action="{{ route('invoice-confirmations.add') }}" data-ajax>
                @csrf
                <h4 style="margin:0 0 8px">Ada di sistem (Terkirim), belum muncul di tagihan</h4>
                <div class="table-wrap cards-wrap">
                    <table class="table-cards">
                        <thead><tr><th>TANGGAL</th><th>NO. RESI</th><th>NO. TRANSAKSI</th><th>PENERIMA</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($missing as $m)
                            <tr>
                                <td data-label="Tanggal">{{ $m->transaction_date->format('d/m/Y') }}</td>
                                <td class="doc-id" data-label="No. Resi">{{ $m->tracking_no }}</td>
                                <td data-label="No. Transaksi">{{ $m->transaction_no }}</td>
                                <td class="client" data-label="Penerima">{{ $m->recipient_name }}</td>
                                <td class="card-actions"><div class="row-actions"><button type="submit" name="shipment_id" value="{{ $m->id }}" class="link">Tambah</button></div></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="hint">Kiriman Terkirim dari ekspedisi ini pada rentang tanggal resi yang sudah dipindai. Bisa jadi salah tagih atau lupa ikut ditagihkan.@if ($nMissing > $missing->count()) Menampilkan {{ $missing->count() }} dari {{ $nMissing }}.@endif</div>
            </form>
        @endif

        @if (! $issues && ! $nMissing)
            <div class="hint">Semua resi yang dipindai cocok dan tidak ada kiriman Terkirim yang terlewat.</div>
        @endif
    </div>
@endif
