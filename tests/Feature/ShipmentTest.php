<?php

use App\Models\Shipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(fn () => Make::seed());

it('menyimpan pengiriman dengan nomor transaksi otomatis dan kolom audit', function () {
    $m = Make::master();
    $admin = Make::admin();

    $this->actingAs($admin)->post('/shipments', Make::payload($m))->assertRedirect(route('shipments.show', Shipment::firstOrFail()));

    $s = Shipment::firstOrFail();
    expect($s->transaction_no)->toStartWith('EXP/'.now()->format('y/m').'/')
        ->and($s->created_by)->toEqual($admin->id)
        ->and($s->updated_by)->toEqual($admin->id);
});

it('menomori dua pengiriman berturut-turut tanpa duplikasi', function () {
    $m = Make::master();
    $this->actingAs(Make::admin());

    $this->post('/shipments', Make::payload($m, ['tracking_no' => 'A1']));
    $this->post('/shipments', Make::payload($m, ['tracking_no' => 'A2']));

    expect(Shipment::orderBy('id')->pluck('transaction_no')->all())
        ->toBe(['EXP/'.now()->format('y/m').'/000001', 'EXP/'.now()->format('y/m').'/000002']);
});

it('menolak No. Resi ganda pada ekspedisi yang sama', function () {
    $m = Make::master();
    Make::shipment($m, ['tracking_no' => 'ABC123']);

    $this->actingAs(Make::admin())->post('/shipments', Make::payload($m, ['tracking_no' => 'ABC123']))
        ->assertSessionHasErrors('tracking_no');

    expect(Shipment::count())->toBe(1);
});

it('mengizinkan No. Resi sama pada ekspedisi berbeda', function () {
    $m = Make::master();
    Make::shipment($m, ['tracking_no' => 'ABC123']);
    $jne = Make::expedition('E02', 'JNE');

    $this->actingAs(Make::admin())->post('/shipments', Make::payload($m, ['tracking_no' => 'ABC123', 'expedition_id' => $jne->id]))
        ->assertSessionHasNoErrors();

    expect(Shipment::count())->toBe(2);
});

it('menolak kontak, pengirim, atau ekspedisi nonaktif', function () {
    $m = Make::master();
    $m['expedition']->update(['is_active' => false]);

    $this->actingAs(Make::admin())->post('/shipments', Make::payload($m))->assertSessionHasErrors('expedition_id');
});

it('mengunci kiriman terkonfirmasi dari ubah dan hapus', function () {
    $m = Make::master();
    $s = Make::shipment($m, ['status' => 'confirmed']);
    $this->actingAs(Make::admin());

    $this->put("/shipments/{$s->id}", Make::payload($m, ['tracking_no' => $s->tracking_no]))->assertStatus(422);
    $this->delete("/shipments/{$s->id}")->assertSessionHasErrors('lock');

    expect(Shipment::count())->toBe(1);
});

it('menghapus lunak kiriman yang belum dikonfirmasi', function () {
    $m = Make::master();
    $s = Make::shipment($m);

    $this->actingAs(Make::admin())->delete("/shipments/{$s->id}")->assertSessionHasNoErrors();

    expect(Shipment::count())->toBe(0)->and(Shipment::withTrashed()->count())->toBe(1);
});

it('mengarahkan tamu ke halaman login', function () {
    $this->get('/shipments')->assertRedirect('/login');
});

it('form pengiriman baru tidak lagi punya tombol Simpan & Cetak', function () {
    Make::master();

    $this->actingAs(Make::admin())->get('/shipments/create')
        ->assertOk()->assertDontSee('Simpan &amp; Cetak', false)->assertSee('Batal');
});

it('pengguna tanpa izin lihat kembali ke daftar setelah menyimpan', function () {
    $m = Make::master();

    $this->actingAs(Make::userWith(['shipments.create'], 'CRT1'))
        ->post('/shipments', Make::payload($m))->assertRedirect(route('shipments.index'));
});

it('daftar pengiriman memakai menu Aksi dan menyembunyikan Ubah/Hapus pada kiriman terkonfirmasi', function () {
    $m = Make::master();
    Make::shipment($m, ['status' => 'sent', 'tracking_no' => 'SENT1']);
    Make::shipment($m, ['status' => 'confirmed', 'tracking_no' => 'LOCK1']);

    $html = $this->actingAs(Make::admin())->get('/shipments')->assertOk()->getContent();

    expect(substr_count($html, 'class="act-menu"'))->toBe(2)
        ->and(substr_count($html, '>Ubah</a>'))->toBe(1)
        ->and(substr_count($html, '>Hapus</button>'))->toBe(1);
});
