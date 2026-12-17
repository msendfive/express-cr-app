<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(fn () => Make::seed());

it('menampilkan daftar pengiriman beserta total sesuai filter', function () {
    $m = Make::master();
    $s = Make::shipment($m, ['quantity' => 3, 'status' => 'sent']);

    $this->actingAs(Make::admin())->get('/shipments')->assertOk()->assertSee($s->transaction_no)->assertSee('Total paket');
    $this->actingAs(Make::admin())->get('/shipments?date_from=2000-01-01&date_to=2000-01-31')
        ->assertOk()->assertDontSee($s->transaction_no);
});

it('menyaring daftar pengiriman menurut status', function () {
    $m = Make::master();
    $sent = Make::shipment($m, ['status' => 'sent']);
    $draft = Make::shipment($m, ['status' => 'draft']);

    $this->actingAs(Make::admin())->get('/shipments?status=draft')
        ->assertOk()->assertSee($draft->transaction_no)->assertDontSee($sent->transaction_no);
});

it('mengekspor pengiriman ke Excel', function () {
    $m = Make::master();
    Make::shipment($m);

    $res = $this->actingAs(Make::admin())->get('/shipments?export=xlsx');

    $res->assertOk();
    expect($res->headers->get('content-type'))->toContain('spreadsheetml')
        ->and(substr($res->streamedContent(), 0, 2))->toBe('PK'); // berkas xlsx adalah zip
});

it('mengekspor pengiriman ke PDF', function () {
    $m = Make::master();
    Make::shipment($m);

    $res = $this->actingAs(Make::admin())->get('/shipments?export=pdf');

    $res->assertOk();
    expect($res->headers->get('content-type'))->toContain('application/pdf')
        ->and(substr($res->getContent(), 0, 4))->toBe('%PDF');
});

it('mengekspor konfirmasi tagihan ke Excel dan PDF', function () {
    $this->actingAs(Make::admin());

    $xlsx = $this->get('/invoice-confirmations?export=xlsx');
    $pdf = $this->get('/invoice-confirmations?export=pdf');

    expect(substr($xlsx->streamedContent(), 0, 2))->toBe('PK')
        ->and(substr($pdf->getContent(), 0, 4))->toBe('%PDF');
});

it('pengguna yang hanya boleh melihat daftar tidak boleh mengekspor', function () {
    $this->actingAs(Make::userWith(['shipments.view', 'invoices.view'], 'LIHAT1'));

    // Daftar tetap terbuka, tetapi tombol ekspor tidak tampil dan alamatnya ditolak.
    $this->get('/shipments')->assertOk()->assertDontSee('export=xlsx', false);
    $this->get('/invoice-confirmations')->assertOk()->assertDontSee('export=xlsx', false);

    $this->get('/shipments?export=xlsx')->assertForbidden();
    $this->get('/shipments?export=pdf')->assertForbidden();
    $this->get('/invoice-confirmations?export=xlsx')->assertForbidden();
    $this->get('/invoice-confirmations?export=pdf')->assertForbidden();
});

it('pengguna dengan izin ekspor dapat mengekspor dan melihat tombolnya', function () {
    $this->actingAs(Make::userWith(['shipments.view', 'shipments.export', 'invoices.view', 'invoices.export'], 'EKSPOR1'));

    $this->get('/shipments')->assertOk()->assertSee('export=xlsx', false);
    $this->get('/invoice-confirmations')->assertOk()->assertSee('export=xlsx', false);

    $this->get('/shipments?export=xlsx')->assertOk();
    $this->get('/shipments?export=pdf')->assertOk();
    $this->get('/invoice-confirmations?export=xlsx')->assertOk();
    $this->get('/invoice-confirmations?export=pdf')->assertOk();
});

it('izin ekspor pengiriman dan ekspor tagihan berdiri sendiri', function () {
    $this->actingAs(Make::userWith(['shipments.view', 'shipments.export', 'invoices.view'], 'EKSPOR2'));

    $this->get('/shipments?export=xlsx')->assertOk();
    $this->get('/invoice-confirmations?export=xlsx')->assertForbidden();
});

it('ekspor ditolak bagi pengguna yang tidak boleh melihat daftar', function () {
    $this->actingAs(Make::plain());

    $this->get('/shipments?export=xlsx')->assertForbidden();
    $this->get('/invoice-confirmations?export=pdf')->assertForbidden();
});
