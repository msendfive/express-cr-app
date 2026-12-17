<?php

use App\Services\TransactionNumberGenerator;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('membuat nomor berurutan berformat PREFIX/YY/MM/NNNNNN', function () {
    $gen = app(TransactionNumberGenerator::class);
    $d = Carbon::create(2026, 10, 29);

    expect($gen->next('EXP', $d))->toBe('EXP/26/10/000001')
        ->and($gen->next('EXP', $d))->toBe('EXP/26/10/000002')
        ->and($gen->next('INV', $d))->toBe('INV/26/10/000001');
});

it('melanjutkan nomor lintas bulan dalam tahun yang sama', function () {
    $gen = app(TransactionNumberGenerator::class);

    $gen->next('EXP', Carbon::create(2026, 10, 1));

    expect($gen->next('EXP', Carbon::create(2026, 11, 2)))->toBe('EXP/26/11/000002');
});

it('mereset urutan saat tahun berganti', function () {
    $gen = app(TransactionNumberGenerator::class);

    $gen->next('EXP', Carbon::create(2026, 12, 31));

    expect($gen->next('EXP', Carbon::create(2027, 1, 1)))->toBe('EXP/27/01/000001');
});
