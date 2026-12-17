<?php

use App\Enums\ShipmentStatus;
use App\Models\InvoiceConfirmation;
use App\Services\InvoiceConfirmationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(fn () => Make::seed());

it('posting mengunci kiriman dan menghitung total', function () {
    $m = Make::master();
    $a = Make::shipment($m, ['quantity' => 2, 'weight_kg' => 1.5]);
    $b = Make::shipment($m, ['quantity' => 1, 'weight_kg' => 2.0]);

    $conf = app(InvoiceConfirmationService::class)
        ->post($m['expedition']->id, [$a->id => 10000, $b->id => 15000], Make::admin()->id);

    expect($conf->confirmation_no)->toStartWith('INV/')
        ->and((int) $conf->total_packages)->toBe(3)
        ->and((float) $conf->total_weight)->toBe(3.5)
        ->and((float) $conf->total_amount)->toBe(25000.0)
        ->and($conf->items)->toHaveCount(2)
        ->and($a->fresh()->status)->toBe(ShipmentStatus::Confirmed)
        ->and($b->fresh()->status)->toBe(ShipmentStatus::Confirmed);
});

it('menolak posting kiriman yang sudah dikonfirmasi', function () {
    $m = Make::master();
    $a = Make::shipment($m);
    $svc = app(InvoiceConfirmationService::class);
    $svc->post($m['expedition']->id, [$a->id => 1000], Make::admin()->id);

    expect(fn () => $svc->post($m['expedition']->id, [$a->id => 1000], Make::admin()->id))
        ->toThrow(ValidationException::class);

    expect(InvoiceConfirmation::count())->toBe(1);
});

it('pembatalan mengembalikan status kiriman menjadi Terkirim', function () {
    $m = Make::master();
    $a = Make::shipment($m);
    $svc = app(InvoiceConfirmationService::class);
    $conf = $svc->post($m['expedition']->id, [$a->id => 1000], Make::admin()->id);

    $svc->cancel($conf);

    expect($a->fresh()->status)->toBe(ShipmentStatus::Sent)->and(InvoiceConfirmation::count())->toBe(0);
});

it('menambah kiriman ke daftar sementara hanya dengan No. Resi', function () {
    $m = Make::master();
    $a = Make::shipment($m, ['tracking_no' => 'RESI-1']);

    $this->actingAs(Make::admin())
        ->post('/invoice-confirmations/add', ['tracking_no' => 'RESI-1'])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('invoice_draft.ids', [$a->id])
        ->assertSessionHas('invoice_draft.expedition_id', $m['expedition']->id);
});

it('meminta pilihan bila resi yang sama ada di beberapa ekspedisi', function () {
    $m = Make::master();
    $jne = Make::expedition('E02', 'JNE');
    Make::shipment($m, ['tracking_no' => 'SAMA-1']);
    $b = Make::shipment($m, ['tracking_no' => 'SAMA-1', 'expedition_id' => $jne->id]);
    $this->actingAs(Make::admin());

    $this->post('/invoice-confirmations/add', ['tracking_no' => 'SAMA-1'])
        ->assertSessionHas('choices')
        ->assertSessionMissing('invoice_draft');

    $this->post('/invoice-confirmations/add', ['tracking_no' => 'SAMA-1', 'shipment_id' => $b->id])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('invoice_draft.ids', [$b->id])
        ->assertSessionHas('invoice_draft.expedition_id', $jne->id);
});

it('memakai ekspedisi daftar sementara bila resi sama ada di beberapa ekspedisi', function () {
    $m = Make::master();
    $jne = Make::expedition('E02', 'JNE');
    $first = Make::shipment($m, ['tracking_no' => 'AWAL-1']);
    $a = Make::shipment($m, ['tracking_no' => 'SAMA-1']);
    Make::shipment($m, ['tracking_no' => 'SAMA-1', 'expedition_id' => $jne->id]);

    $this->actingAs(Make::admin())
        ->withSession(['invoice_draft' => ['expedition_id' => $m['expedition']->id, 'ids' => [$first->id]]])
        ->post('/invoice-confirmations/add', ['tracking_no' => 'SAMA-1'])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('invoice_draft.ids', [$first->id, $a->id]);
});

it('menolak resi dari ekspedisi lain bila daftar sementara sudah berisi ekspedisi', function () {
    $m = Make::master();
    $jne = Make::expedition('E02', 'JNE');
    $a = Make::shipment($m, ['tracking_no' => 'TIKI-1']);
    Make::shipment($m, ['tracking_no' => 'JNE-1', 'expedition_id' => $jne->id]);

    $this->actingAs(Make::admin())
        ->withSession(['invoice_draft' => ['expedition_id' => $m['expedition']->id, 'ids' => [$a->id]]])
        ->post('/invoice-confirmations/add', ['tracking_no' => 'JNE-1'])
        ->assertSessionHasErrors('tracking_no')
        ->assertSessionHas('invoice_draft.ids', [$a->id]);
});

it('posting dari daftar sementara mengonfirmasi kiriman', function () {
    $m = Make::master();
    $a = Make::shipment($m, ['tracking_no' => 'RESI-1']);

    $this->actingAs(Make::admin())
        ->withSession(['invoice_draft' => ['expedition_id' => $m['expedition']->id, 'ids' => [$a->id]]])
        ->post('/invoice-confirmations', ['amount' => [$a->id => 5000]])
        ->assertRedirect();

    expect($a->fresh()->status)->toBe(ShipmentStatus::Confirmed)
        ->and((float) InvoiceConfirmation::first()->total_amount)->toBe(5000.0);
});

it('menolak resi yang tidak ditemukan atau sudah dikonfirmasi', function () {
    $m = Make::master();
    $a = Make::shipment($m, ['tracking_no' => 'DONE-1', 'status' => 'confirmed']);
    $this->actingAs(Make::admin());

    $this->post('/invoice-confirmations/add', ['tracking_no' => 'TIDAK-ADA'])
        ->assertSessionHasErrors('tracking_no');
    $this->post('/invoice-confirmations/add', ['tracking_no' => 'DONE-1'])
        ->assertSessionHasErrors('tracking_no');
});

/* ---------- Scan barcode & rekonsiliasi ---------- */

it('mencocokkan resi tanpa peka huruf besar-kecil dan mengabaikan karakter sisa scanner', function () {
    $m = Make::master();
    $a = Make::shipment($m, ['tracking_no' => 'Abc-123']);

    $this->actingAs(Make::admin())
        ->post('/invoice-confirmations/add', ['tracking_no' => "  abc-123\t"])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('invoice_draft.ids', [$a->id]);
});

it('mencatat resi tak dikenal, sudah dikonfirmasi, dan milik ekspedisi lain sebagai bermasalah', function () {
    $m = Make::master();
    $jne = Make::expedition('E02', 'JNE');
    $a = Make::shipment($m, ['tracking_no' => 'TIKI-1']);
    Make::shipment($m, ['tracking_no' => 'DONE-1', 'status' => 'confirmed']);
    Make::shipment($m, ['tracking_no' => 'JNE-1', 'expedition_id' => $jne->id]);

    $this->actingAs(Make::admin())
        ->withSession(['invoice_draft' => ['expedition_id' => $m['expedition']->id, 'ids' => [$a->id]]]);

    $this->post('/invoice-confirmations/add', ['tracking_no' => 'TIDAK-ADA'])->assertSessionHasErrors('tracking_no');
    $this->post('/invoice-confirmations/add', ['tracking_no' => 'DONE-1'])->assertSessionHasErrors('tracking_no');
    $this->post('/invoice-confirmations/add', ['tracking_no' => 'JNE-1'])->assertSessionHasErrors('tracking_no');

    $issues = collect(session('invoice_draft')['issues'])->pluck('reason', 'tracking_no');

    expect($issues->all())->toBe([
        'TIDAK-ADA' => 'Tidak ada di sistem',
        'DONE-1' => 'Sudah dikonfirmasi',
        'JNE-1' => 'Milik ekspedisi JNE',
    ]);
});

it('menghapus catatan bermasalah setelah resinya berhasil ditambahkan', function () {
    $m = Make::master();
    $this->actingAs(Make::admin());

    $this->post('/invoice-confirmations/add', ['tracking_no' => 'LATE-1'])->assertSessionHasErrors('tracking_no');
    expect(session('invoice_draft')['issues'])->toHaveCount(1);

    $a = Make::shipment($m, ['tracking_no' => 'LATE-1']);
    $this->post('/invoice-confirmations/add', ['tracking_no' => 'LATE-1'])->assertSessionHasNoErrors();

    expect(session('invoice_draft')['issues'])->toBe([])
        ->and(session('invoice_draft')['ids'])->toBe([$a->id]);
});

it('membalas JSON berisi potongan HTML untuk scan beruntun', function () {
    $m = Make::master();
    Make::shipment($m, ['tracking_no' => 'RESI-1', 'recipient_name' => 'PT SCAN']);
    $this->actingAs(Make::admin());

    $this->postJson('/invoice-confirmations/add', ['tracking_no' => 'RESI-1'])
        ->assertOk()
        ->assertJsonPath('status', 'added')
        ->assertJsonStructure(['message', 'html' => ['list', 'recon', 'choices']])
        ->assertSee('PT SCAN', false);

    $this->postJson('/invoice-confirmations/add', ['tracking_no' => 'RESI-1'])
        ->assertOk()->assertJsonPath('status', 'duplicate');

    $this->postJson('/invoice-confirmations/add', ['tracking_no' => 'NOPE'])
        ->assertOk()->assertJsonPath('status', 'issue');
});

it('menampilkan kiriman Terkirim yang belum di-scan sebagai belum muncul di tagihan', function () {
    $m = Make::master();
    $jne = Make::expedition('E02', 'JNE');
    $first = Make::shipment($m, ['tracking_no' => 'AWAL-1', 'transaction_date' => today()->subDays(3)->toDateString()]);
    Make::shipment($m, ['tracking_no' => 'TERLEWAT-1', 'transaction_date' => today()->subDays(2)->toDateString()]);
    $last = Make::shipment($m, ['tracking_no' => 'AKHIR-1', 'transaction_date' => today()->subDay()->toDateString()]);
    Make::shipment($m, ['tracking_no' => 'DILUAR-1', 'transaction_date' => today()->subDays(10)->toDateString()]);
    Make::shipment($m, ['tracking_no' => 'LAIN-1', 'transaction_date' => today()->subDays(2)->toDateString(), 'expedition_id' => $jne->id]);
    Make::shipment($m, ['tracking_no' => 'SUDAH-1', 'transaction_date' => today()->subDays(2)->toDateString(), 'status' => 'confirmed']);

    $this->actingAs(Make::admin())
        ->withSession(['invoice_draft' => ['expedition_id' => $m['expedition']->id, 'ids' => [$first->id, $last->id]]])
        ->get('/invoice-confirmations/create')
        ->assertOk()
        ->assertSee('Belum muncul di tagihan: 1')
        ->assertSee('TERLEWAT-1')
        ->assertDontSee('DILUAR-1')
        ->assertDontSee('LAIN-1')
        ->assertDontSee('SUDAH-1');
});

it('menambah kiriman dari daftar belum muncul hanya dengan shipment_id', function () {
    $m = Make::master();
    $a = Make::shipment($m, ['tracking_no' => 'RESI-1']);

    $this->actingAs(Make::admin())
        ->post('/invoice-confirmations/add', ['shipment_id' => $a->id])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('invoice_draft.ids', [$a->id])
        ->assertSessionHas('invoice_draft.expedition_id', $m['expedition']->id);
});

it('mengabaikan resi bermasalah satu per satu atau semuanya', function () {
    Make::master();
    $this->actingAs(Make::admin());

    $this->post('/invoice-confirmations/add', ['tracking_no' => 'X-1']);
    $this->post('/invoice-confirmations/add', ['tracking_no' => 'X-2']);
    expect(session('invoice_draft')['issues'])->toHaveCount(2);

    $this->delete('/invoice-confirmations/issues', ['tracking_no' => 'X-1'])->assertRedirect();
    expect(array_column(session('invoice_draft')['issues'], 'tracking_no'))->toBe(['X-2']);

    $this->delete('/invoice-confirmations/issues')->assertRedirect();
    expect(session('invoice_draft')['issues'])->toBe([]);
});

it('mengosongkan daftar sementara juga menghapus catatan bermasalah', function () {
    Make::master();
    $this->actingAs(Make::admin());

    $this->post('/invoice-confirmations/add', ['tracking_no' => 'X-1']);
    $this->delete('/invoice-confirmations/draft')->assertRedirect();

    expect(session('invoice_draft'))->toBeNull();
});
