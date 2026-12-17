<?php

use App\Models\{PrintTemplate, Shipment};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(fn () => Make::seed());

it('menyimpan dimensi barang dan menampilkannya sebagai P × L × T', function () {
    $m = Make::master();

    $this->actingAs(Make::admin())
        ->post('/shipments', Make::payload($m, ['length_cm' => 30, 'width_cm' => 20.5, 'height_cm' => 10]))
        ->assertRedirect();

    $s = Shipment::firstOrFail();
    expect($s->dimensionsLabel())->toBe('30 × 20,5 × 10 cm');

    $this->get(route('shipments.show', $s))->assertOk()->assertSee('30 × 20,5 × 10 cm');
});

it('dimensi boleh kosong semua, tetapi bila diisi sebagian ketiganya wajib', function () {
    $m = Make::master();
    $this->actingAs(Make::admin());

    $this->post('/shipments', Make::payload($m, ['tracking_no' => 'D1']))->assertRedirect();
    expect(Shipment::firstOrFail()->dimensionsLabel())->toBeNull();

    $this->post('/shipments', Make::payload($m, ['tracking_no' => 'D2', 'length_cm' => 30]))
        ->assertSessionHasErrors(['width_cm', 'height_cm']);
});

it('cetak memuat dimensi dan data lengkap penerima dari kontak', function () {
    $m = Make::master();
    $m['contact']->update(['province' => 'Jawa Barat', 'postal_code' => '40111', 'country' => 'Indonesia', 'fax' => '022-555']);
    $s = Make::shipment($m, ['length_cm' => 30, 'width_cm' => 20, 'height_cm' => 10])->load('sender', 'contact');

    $v = PrintTemplate::values($s, null, 'BDO');

    expect($v['dimensions'])->toBe('30 × 20 × 10 cm')
        ->and($v['recipient_city'])->toBe('Bandung')
        ->and($v['recipient_province'])->toBe('Jawa Barat')
        ->and($v['recipient_postal_code'])->toBe('40111')
        ->and($v['recipient_country'])->toBe('Indonesia')
        ->and($v['recipient_fax'])->toBe('022-555');

    // Isian baru untuk penerima mati bawaan; dimensi menyala bawaan di formulir saja.
    $form = PrintTemplate::blank('form')->fieldsResolved();
    expect($form['dimensions']['on'])->toBeTrue()
        ->and($form['recipient_city']['on'])->toBeFalse()
        ->and(PrintTemplate::blank('label')->fieldsResolved()['dimensions']['on'])->toBeFalse();

    $this->actingAs(Make::admin())->get("/shipments/{$s->id}/print/form")->assertOk()->assertSee('30 × 20 × 10 cm');
});

it('berat dicetak dengan 3 desimal di belakang koma', function () {
    $m = Make::master();
    $s = Make::shipment($m, ['weight_kg' => 1.5])->load('sender', 'contact');
    $big = Make::shipment($m, ['weight_kg' => 1234.5, 'tracking_no' => 'BERAT3'])->load('sender', 'contact');

    expect(PrintTemplate::values($s, null, 'BDO')['weight'])->toBe('1,500')
        ->and(PrintTemplate::values($big, null, 'BDO')['weight'])->toBe('1.234,500');
});
