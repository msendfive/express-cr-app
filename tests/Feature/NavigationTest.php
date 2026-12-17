<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(fn () => Make::seed());

/** Ambil HTML sidebar saja dari halaman dashboard. */
function sidebarHtml(): string
{
    $html = test()->get('/dashboard')->assertOk()->getContent();
    preg_match('/<nav class="nav".*?<\/nav>/s', $html, $m);

    return $m[0] ?? '';
}

it('sidebar hanya punya satu menu untuk Pengiriman Barang dan Konfirmasi Tagihan', function () {
    $this->actingAs(Make::admin());
    $nav = sidebarHtml();

    expect($nav)->toContain('Pengiriman Barang')->toContain('Konfirmasi Tagihan');

    foreach (['Daftar Pengiriman', 'Hasil Konfirmasi Tagihan', 'Laporan Pengiriman', 'Laporan Tagihan', 'DATA & LAPORAN'] as $lama) {
        expect($nav)->not->toContain($lama);
    }
});

it('halaman pengiriman dan tagihan memuat daftar, rekap, dan tombol ekspor dalam satu halaman', function () {
    $this->actingAs(Make::admin());

    foreach (['/shipments', '/invoice-confirmations'] as $url) {
        $this->get($url)->assertOk()
            ->assertDontSee('section-tabs', false)
            ->assertSee('export=xlsx', false)
            ->assertSee('export=pdf', false);
    }
});

it('tautan laporan lama diarahkan ke halaman gabungan', function () {
    $this->actingAs(Make::admin());

    $this->get('/reports/shipments')->assertRedirect('/shipments');
    $this->get('/reports/invoice-confirmations')->assertRedirect('/invoice-confirmations');
});
