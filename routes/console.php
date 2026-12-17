<?php

use App\Services\ExchangeRateUpdater;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('kurs:update', function (ExchangeRateUpdater $updater) {
    $failed = false;
    foreach ($updater->update() as $result) {
        $result['ok'] ? $this->info($result['message']) : $this->error($result['message']);
        $failed = $failed || ! $result['ok'];
    }

    return $failed ? 1 : 0;
})->purpose('Perbarui kurs bank (Bank Indonesia) dan kurs pajak (Kemenkeu)');

// Kurs BI berubah harian, kurs pajak berganti tiap minggu; dua kali sehari cukup untuk keduanya.
Schedule::command('kurs:update')->twiceDaily(9, 16)->withoutOverlapping();
