<?php

use App\Enums\DeliveryMode;
use App\Models\Shipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(fn () => Make::seed());

/** Data kiriman yang diantar sendiri: tanpa ekspedisi dan resi. */
function antarLangsung(array $over = []): array
{
    return ['delivery_mode' => 'direct', 'expedition_id' => null, 'tracking_no' => null] + $over;
}

it('menyimpan kiriman antar langsung tanpa ekspedisi dan resi', function () {
    $m = Make::master();

    $this->actingAs(Make::admin())->post('/shipments', Make::payload($m, antarLangsung()))
        ->assertSessionHasNoErrors()->assertRedirect(route('shipments.show', Shipment::firstOrFail()));

    $s = Shipment::firstOrFail();
    expect($s->delivery_mode)->toBe(DeliveryMode::Direct)
        ->and($s->isDirect())->toBeTrue()
        ->and($s->expedition_id)->toBeNull()
        ->and($s->tracking_no)->toBeNull()
        ->and($s->carrierName())->toBe('Antar Langsung');
});

it('mengosongkan ekspedisi dan resi pada antar langsung walau ikut terkirim', function () {
    $m = Make::master();

    $this->actingAs(Make::admin())
        ->post('/shipments', Make::payload($m, ['delivery_mode' => 'direct', 'tracking_no' => 'SISA-1']))
        ->assertSessionHasNoErrors();

    $s = Shipment::firstOrFail();
    expect($s->expedition_id)->toBeNull()->and($s->tracking_no)->toBeNull();
});

it('mengizinkan banyak kiriman antar langsung tanpa resi', function () {
    $m = Make::master();
    $this->actingAs(Make::admin());

    $this->post('/shipments', Make::payload($m, antarLangsung()))->assertSessionHasNoErrors();
    $this->post('/shipments', Make::payload($m, antarLangsung()))->assertSessionHasNoErrors();

    expect(Shipment::count())->toBe(2);
});

it('tetap mewajibkan ekspedisi dan resi untuk kiriman via ekspedisi', function () {
    $m = Make::master();

    $this->actingAs(Make::admin())
        ->post('/shipments', Make::payload($m, ['expedition_id' => null, 'tracking_no' => null]))
        ->assertSessionHasErrors(['expedition_id', 'tracking_no']);

    expect(Shipment::count())->toBe(0);
});

it('menolak cara kirim yang tidak dikenal', function () {
    $m = Make::master();

    $this->actingAs(Make::admin())->post('/shipments', Make::payload($m, ['delivery_mode' => 'kapal']))
        ->assertSessionHasErrors('delivery_mode');
});

it('mengubah kiriman ekspedisi menjadi antar langsung menghapus ekspedisi dan resi', function () {
    $m = Make::master();
    $s = Make::shipment($m, ['tracking_no' => 'ABC123']);

    $this->actingAs(Make::admin())->put("/shipments/{$s->id}", Make::payload($m, ['delivery_mode' => 'direct']))
        ->assertSessionHasNoErrors();

    $s->refresh();
    expect($s->isDirect())->toBeTrue()->and($s->expedition_id)->toBeNull()->and($s->tracking_no)->toBeNull();
});

it('menampilkan Antar Langsung di daftar dan bisa disaring', function () {
    $m = Make::master();
    Make::shipment($m, ['recipient_name' => 'PT VIA EKSPEDISI']);
    Make::shipment($m, antarLangsung(['recipient_name' => 'PT ANTAR SENDIRI']));

    $this->actingAs(Make::admin())->get('/shipments')
        ->assertOk()->assertSee('PT VIA EKSPEDISI')->assertSee('PT ANTAR SENDIRI')->assertSee('Antar Langsung');

    $this->get('/shipments?expedition_id=direct')
        ->assertOk()->assertSee('PT ANTAR SENDIRI')->assertDontSee('PT VIA EKSPEDISI');

    $this->get("/shipments?expedition_id={$m['expedition']->id}")
        ->assertOk()->assertSee('PT VIA EKSPEDISI')->assertDontSee('PT ANTAR SENDIRI');
});

it('detail kiriman antar langsung tampil tanpa tombol lacak', function () {
    $s = Make::shipment(Make::master(), antarLangsung());

    $this->actingAs(Make::admin())->get("/shipments/{$s->id}")
        ->assertOk()->assertSee('Antar Langsung')->assertDontSee('>Lacak<', false);
});

it('mengekspor laporan PDF yang memuat kiriman antar langsung', function () {
    Make::shipment(Make::master(), antarLangsung());

    $res = $this->actingAs(Make::admin())->get('/shipments?export=pdf')->assertOk();

    expect($res->headers->get('Content-Type'))->toContain('application/pdf');
});

it('mencetak formulir kiriman antar langsung dengan tata letak bawaan', function () {
    $s = Make::shipment(Make::master(), antarLangsung());

    // Label bawaan hanya memuat penerima dan pengirim, jadi isian Ekspedisi dicek di formulir.
    $this->actingAs(Make::admin())->get("/shipments/{$s->id}/print/form")
        ->assertOk()->assertSee('Antar Langsung');
});

it('tidak menambahkan kiriman antar langsung ke daftar sementara konfirmasi tagihan', function () {
    $s = Make::shipment(Make::master(), antarLangsung());

    $this->actingAs(Make::admin())->post('/invoice-confirmations/add', ['shipment_id' => $s->id])
        ->assertSessionHas('invoice_draft.ids', []);
});

it('dashboard tidak menghitung kiriman antar langsung sebagai belum dikonfirmasi', function () {
    $m = Make::master();
    Make::shipment($m, antarLangsung());
    Make::shipment($m, ['tracking_no' => 'A1']);

    $this->actingAs(Make::admin())->get('/dashboard')
        ->assertOk()->assertViewHas('unconfirmed', 1)->assertViewHas('confirmableMonth', 1)->assertViewHas('month', 2);
});
