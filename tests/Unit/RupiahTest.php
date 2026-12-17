<?php

use App\Support\Rupiah;

it('menulis angka dalam format Rupiah Indonesia', function () {
    expect(Rupiah::format(12000))->toBe('Rp12.000,00')
        ->and(Rupiah::format('18056.0000'))->toBe('Rp18.056,00')
        ->and(Rupiah::format(1235000.5))->toBe('Rp1.235.000,50')
        ->and(Rupiah::format(-1500.5))->toBe('-Rp1.500,50')
        ->and(Rupiah::format(null))->toBe('Rp0,00')
        ->and(Rupiah::format(113.3933, 4))->toBe('Rp113,3933');
});

it('membuat terbilang Rupiah', function (float|int $amount, string $words) {
    expect(Rupiah::terbilang($amount))->toBe($words);
})->with([
    [0, 'Nol Rupiah'],
    [11, 'Sebelas Rupiah'],
    [15, 'Lima Belas Rupiah'],
    [21, 'Dua Puluh Satu Rupiah'],
    [111, 'Seratus Sebelas Rupiah'],
    [1000, 'Seribu Rupiah'],
    [1100, 'Seribu Seratus Rupiah'],
    [2000, 'Dua Ribu Rupiah'],
    [12000, 'Dua Belas Ribu Rupiah'],
    [100000, 'Seratus Ribu Rupiah'],
    [1235000, 'Satu Juta Dua Ratus Tiga Puluh Lima Ribu Rupiah'],
    [1001000, 'Satu Juta Seribu Rupiah'],
    [1000000000, 'Satu Miliar Rupiah'],
    [12345678, 'Dua Belas Juta Tiga Ratus Empat Puluh Lima Ribu Enam Ratus Tujuh Puluh Delapan Rupiah'],
    [2500.5, 'Dua Ribu Lima Ratus Rupiah Lima Puluh Sen'],
]);

it('menggabungkan angka dan terbilang', function () {
    expect(Rupiah::withWords(12000))->toBe('Rp12.000,00 (Dua Belas Ribu Rupiah)');
});
