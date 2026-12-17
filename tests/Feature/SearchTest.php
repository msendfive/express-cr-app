<?php

use App\Models\CompanyProfile;
use App\Services\InvoiceConfirmationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(fn () => Make::seed());

it('mencari perusahaan berdasarkan nama atau kota', function () {
    CompanyProfile::create(['name' => 'PT. Anak Sejahtera', 'city' => 'Surabaya', 'origin_code' => 'SUB', 'is_active' => true]);

    $this->actingAs(Make::admin())->get('/companies?q=Sejahtera')
        ->assertOk()->assertSee('PT. Anak Sejahtera');
    $this->actingAs(Make::admin())->get('/companies?q=Surabaya')
        ->assertOk()->assertSee('PT. Anak Sejahtera');
    $this->actingAs(Make::admin())->get('/companies?q=tidak-ada-xyz')
        ->assertOk()->assertDontSee('PT. Anak Sejahtera')->assertSee('Tidak ada perusahaan yang cocok.');
});

it('mencari grup berdasarkan nama', function () {
    $this->actingAs(Make::admin())->get('/roles?q=EKS')->assertOk()->assertSee('EKS');
    $this->actingAs(Make::admin())->get('/roles?q=tidak-ada-xyz')->assertOk()->assertSee('Tidak ada grup yang cocok.');
});

it('mencari konfirmasi tagihan berdasarkan No. Konfirmasi dan No. Resi', function () {
    $m = Make::master();
    $a = Make::shipment($m, ['tracking_no' => 'RESI-CARI-123']);
    $conf = app(InvoiceConfirmationService::class)->post($m['expedition']->id, [$a->id => 10000], Make::admin()->id);

    $this->actingAs(Make::admin())->get('/invoice-confirmations?q=RESI-CARI-123')
        ->assertOk()->assertSee($conf->confirmation_no);
    $this->actingAs(Make::admin())->get('/invoice-confirmations?q='.$conf->confirmation_no)
        ->assertOk()->assertSee($conf->confirmation_no);
    $this->actingAs(Make::admin())->get('/invoice-confirmations?q=tidak-ada-xyz')
        ->assertOk()->assertDontSee($conf->confirmation_no);
});
