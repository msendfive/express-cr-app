<?php

use App\Models\{CompanyProfile, Sender, Setting};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(fn () => Make::seed());

/** Anak perusahaan + satu Pengirim di tiap perusahaan, lengkap dengan master pendukung. */
function twoCompanies(): array
{
    $induk = CompanyProfile::induk();
    $anak = CompanyProfile::create(['name' => 'PT. Anak Sejahtera', 'origin_code' => 'JKT', 'is_active' => true]);

    $m = Make::master();
    $m['sender']->update(['company_id' => $induk->id]);
    $senderAnak = Sender::create(['code' => 'S02', 'name' => 'ANAK/MKT', 'is_active' => true, 'company_id' => $anak->id]);

    return [$induk, $anak, $m, $senderAnak];
}

it('menambah anak perusahaan tanpa mengubah induk', function () {
    $induk = CompanyProfile::induk();

    $this->actingAs(Make::admin())->post('/companies', ['name' => 'PT. Anak Baru', 'city' => 'Bandung', 'origin_code' => 'bdo'])
        ->assertRedirect(route('companies.index'))->assertSessionHasNoErrors();

    $anak = CompanyProfile::where('name', 'PT. Anak Baru')->firstOrFail();
    expect($anak->is_parent)->toBeFalse()
        ->and($anak->is_active)->toBeFalse()   // kotak "Aktif" tidak dicentang pada permintaan ini
        ->and($anak->origin_code)->toBe('BDO')
        ->and(CompanyProfile::induk()->id)->toBe($induk->id);
});

it('hanya satu perusahaan yang menjadi induk', function () {
    $anak = CompanyProfile::create(['name' => 'PT. Anak', 'is_active' => true]);

    $this->actingAs(Make::admin())->put("/companies/{$anak->id}", ['name' => 'PT. Anak', 'is_parent' => '1'])
        ->assertRedirect(route('companies.index'));

    expect(CompanyProfile::where('is_parent', true)->count())->toBe(1)
        ->and(CompanyProfile::induk()->id)->toBe($anak->id);
});

it('menolak nama perusahaan kosong, ganda, dan e-mail tidak valid', function () {
    $this->actingAs(Make::admin());

    $this->post('/companies', ['name' => '', 'email' => 'bukan-email'])->assertSessionHasErrors(['name', 'email']);
    $this->post('/companies', ['name' => CompanyProfile::induk()->name])->assertSessionHasErrors('name');
});

it('perusahaan induk dan perusahaan yang masih dipakai Pengirim tidak bisa dihapus', function () {
    [$induk, $anak] = twoCompanies();
    $this->actingAs(Make::admin());

    $this->delete("/companies/{$induk->id}")->assertSessionHasErrors('delete');
    $this->delete("/companies/{$anak->id}")->assertSessionHasErrors('delete');   // dipakai ANAK/MKT

    Sender::where('company_id', $anak->id)->delete();
    $this->delete("/companies/{$anak->id}")->assertSessionHasNoErrors();
    expect(CompanyProfile::find($anak->id))->toBeNull();
});

it('Pengirim wajib memilih perusahaan', function () {
    $this->actingAs(Make::admin());

    $this->post('/senders', ['code' => 'S09', 'name' => 'BARU/MKT'])->assertSessionHasErrors('company_id');

    $this->post('/senders', ['code' => 'S09', 'name' => 'BARU/MKT', 'company_id' => CompanyProfile::induk()->id])
        ->assertSessionHasNoErrors();
    expect(Sender::where('code', 'S09')->value('company_id'))->toBe(CompanyProfile::induk()->id);
});

it('kop cetak mengikuti perusahaan milik Pengirim', function () {
    [, $anak, $m, $senderAnak] = twoCompanies();
    $anak->update(['address' => 'Jl. Anak No. 7']);

    $s = Make::shipment($m, ['sender_id' => $senderAnak->id]);

    $this->actingAs(Make::admin())->get("/shipments/{$s->id}/print/form")
        ->assertOk()->assertSee('PT. Anak Sejahtera')->assertSee('JKT');
});

it('kode asal memakai pengaturan bawaan bila perusahaan belum punya kode sendiri', function () {
    Setting::set('origin_code', 'BDO');
    [$induk, $anak, $m] = twoCompanies();
    $s = Make::shipment($m);   // Pengirim milik induk (kode asal induk kosong)

    expect($induk->fresh()->originCode())->toBe('BDO')->and($anak->originCode())->toBe('JKT');

    $this->actingAs(Make::admin())->get("/shipments/{$s->id}/print/form")->assertOk()->assertSee('BDO');
});

it('daftar pengiriman bisa disaring per perusahaan', function () {
    [, $anak, $m, $senderAnak] = twoCompanies();
    $a = Make::shipment($m);                                        // induk
    $b = Make::shipment($m, ['sender_id' => $senderAnak->id]);      // anak

    $this->actingAs(Make::admin())->get("/shipments?company_id={$anak->id}")
        ->assertOk()->assertSee($b->transaction_no)->assertDontSee($a->transaction_no);
});

it('ekspor pengiriman per perusahaan tetap berjalan', function () {
    [, $anak, $m, $senderAnak] = twoCompanies();
    Make::shipment($m, ['sender_id' => $senderAnak->id]);

    $this->actingAs(Make::admin());
    $xlsx = $this->get("/shipments?company_id={$anak->id}&export=xlsx");
    $pdf = $this->get("/shipments?company_id={$anak->id}&export=pdf");

    expect(substr($xlsx->streamedContent(), 0, 2))->toBe('PK')->and(substr($pdf->getContent(), 0, 4))->toBe('%PDF');
});

it('konfirmasi tagihan bisa disaring per perusahaan', function () {
    [, $anak, $m, $senderAnak] = twoCompanies();
    Make::shipment($m, ['sender_id' => $senderAnak->id, 'tracking_no' => 'ANAK1']);

    $this->actingAs(Make::admin());
    $this->get("/invoice-confirmations?company_id={$anak->id}")->assertOk();
    $this->get("/invoice-confirmations?company_id={$anak->id}&export=xlsx")->assertOk();
    $this->get("/invoice-confirmations?company_id={$anak->id}&export=pdf")->assertOk();
});

it('tautan lama profil perusahaan diarahkan ke daftar perusahaan', function () {
    $this->actingAs(Make::admin())->get('/settings/company')->assertRedirect('/companies');
});

it('menampilkan detail perusahaan beserta Pengirim yang terhubung', function () {
    [, $anak] = twoCompanies();

    $this->actingAs(Make::admin());
    $this->get("/companies/{$anak->id}")->assertOk()->assertSee('PT. Anak Sejahtera')->assertSee('ANAK/MKT');
    $this->get('/companies')->assertOk()->assertSee(route('companies.show', $anak), false);
});

it('detail perusahaan butuh izin kelola perusahaan', function () {
    $anak = CompanyProfile::create(['name' => 'PT. Tanpa Izin', 'is_active' => true]);

    $this->actingAs(Make::userWith(['settings.manage'], 'DET1'))->get("/companies/{$anak->id}")->assertForbidden();
});
