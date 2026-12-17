<?php

use App\Models\Currency;
use App\Services\ExchangeRateUpdater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(fn () => Make::seed());

/** Tabel kurs transaksi BI: Mata Uang | Nilai | Kurs Jual | Kurs Beli | Grafik */
function biHtml(): string
{
    $rows = [
        ['AUD', '1,00', '12.803,83', '12.672,82'], ['EUR', '1,00', '20.399,73', '20.194,94'],
        ['JPY', '100,00', '11.570,10', '11.454,25'], ['SGD', '1,00', '14.265,68', '14.122,63'],
        ['USD', '1,00', '18.228,69', '18.047,31'], ['THB', '1,00', '541,39', '535,37'],
    ];
    $tr = collect($rows)->map(fn ($r) => "<tr><td>{$r[0]}</td><td>{$r[1]}</td><td>{$r[2]}</td><td>{$r[3]}</td><td></td></tr>")->implode('');

    return '<html><body><p>Update Terakhir 2 November 2026</p><table><tr><th>Mata Uang</th><th>Nilai</th><th>Kurs Jual</th><th>Kurs Beli</th><th>Grafik</th></tr>'.$tr.'</table></body></html>';
}

/** Tabel kurs pajak Kemenkeu: No | Mata Uang (KODE) | Nilai | Perubahan */
function taxHtml(): string
{
    $rows = [
        ['Dolar Amerika Serikat (USD) USD', '17.946,00'], ['Dolar Australia (AUD) AUD', '12.483,54'],
        ['Dolar Singapura (SGD) SGD', '14.004,96'], ['Yen Jepang (JPY) JPY', '11.339,33'],
        ['Euro Euro (EUR) EUR', '20.088,08'], ['Baht Thailand (THB) THB', '535,04'],
    ];
    $tr = collect($rows)->map(fn ($r, $i) => '<tr><td>'.($i + 1)."</td><td>{$r[0]}</td><td><img src=\"x.gif\"> {$r[1]}</td><td>1,00</td></tr>")->implode('');

    return '<html><body><h3>KMK Nomor 50/MK/EF.2/2026</h3><p>Tanggal berlaku: 21 Oktober 2026 - 27 Oktober 2026</p><table>'.$tr.'</table><p>Catatan: untuk JPY, nilai rupiah ditampilkan per 100 yen.</p></body></html>';
}

function fakeSources(?int $biStatus = 200): void
{
    Http::fake([
        'www.bi.go.id/*' => Http::response($biStatus === 200 ? biHtml() : 'error', $biStatus),
        'fiskal.kemenkeu.go.id/*' => Http::response(taxHtml()),
    ]);
}

it('mengisi kurs bank (kurs tengah BI) dan kurs pajak per 1 satuan', function () {
    fakeSources();

    $result = app(ExchangeRateUpdater::class)->update();

    expect($result['bank']['ok'])->toBeTrue()->and($result['tax']['ok'])->toBeTrue();

    $usd = Currency::where('code', 'USD')->first();
    expect((float) $usd->bank_rate)->toBe(18138.0)
        ->and((float) $usd->tax_rate)->toBe(17946.0);

    $jpy = Currency::where('code', 'JPY')->first();
    expect((float) $jpy->bank_rate)->toEqualWithDelta(115.1217, 0.0002)
        ->and((float) $jpy->tax_rate)->toEqualWithDelta(113.3933, 0.0001);

    expect((float) Currency::where('code', 'IDR')->value('bank_rate'))->toBe(1.0);
});

it('tidak mengubah data bila salah satu sumber gagal', function () {
    fakeSources(500);

    $result = app(ExchangeRateUpdater::class)->update();

    expect($result['bank']['ok'])->toBeFalse()
        ->and($result['tax']['ok'])->toBeTrue()
        ->and((float) Currency::where('code', 'USD')->value('bank_rate'))->toBe(0.0)
        ->and((float) Currency::where('code', 'USD')->value('tax_rate'))->toBe(17946.0);
});

it('menolak halaman yang tabelnya tidak ditemukan', function () {
    Http::fake(['*' => Http::response('<html><body>Halaman berubah</body></html>')]);

    $result = app(ExchangeRateUpdater::class)->update();

    expect($result['bank']['ok'])->toBeFalse()->and($result['tax']['ok'])->toBeFalse()
        ->and((float) Currency::where('code', 'USD')->value('bank_rate'))->toBe(0.0);
});

it('tombol Perbarui Kurs hanya untuk yang berhak mengubah mata uang', function () {
    fakeSources();

    $this->actingAs(Make::eks())->post(route('currencies.refresh'))->assertForbidden();

    $this->actingAs(Make::admin())->post(route('currencies.refresh'))
        ->assertRedirect()->assertSessionHas('ok');

    expect((float) Currency::where('code', 'USD')->value('bank_rate'))->toBe(18138.0);
});
