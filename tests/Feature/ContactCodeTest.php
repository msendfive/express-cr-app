<?php

use App\Models\Contact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(fn () => Make::seed());

function kontakBaru(array $over = []): array
{
    return array_merge(['code' => 'C77', 'name' => 'PT TUJUAN', 'area' => 'domestic', 'is_active' => 1], $over);
}

it('menerima Kode Tujuan sampai 20 karakter (data lama)', function () {
    $kode = str_repeat('A', 20);

    $this->actingAs(Make::admin())->post('/contacts', kontakBaru(['destination_code' => $kode]))
        ->assertSessionHasNoErrors();

    expect(Contact::where('code', 'C77')->value('destination_code'))->toBe($kode);
});

it('menolak Kode Tujuan lebih dari 20 karakter', function () {
    $this->actingAs(Make::admin())->post('/contacts', kontakBaru(['destination_code' => str_repeat('A', 21)]))
        ->assertSessionHasErrors('destination_code');

    expect(Contact::count())->toBe(0);
});

it('mengubah kontak lama yang Kode Tujuannya lebih dari 10 karakter', function () {
    $c = Contact::create([
        'code' => 'C78', 'name' => 'PT LAMA', 'address' => '-', 'area' => 'domestic',
        'destination_code' => 'TUJUAN-PANJANG-1', 'is_active' => true,
    ]);

    $this->actingAs(Make::admin())->put("/contacts/{$c->id}", kontakBaru(['code' => 'C78', 'destination_code' => 'TUJUAN-PANJANG-1']))
        ->assertSessionHasNoErrors();
});

it('menampilkan kolom Kontak (PIC) dan bisa mencarinya', function () {
    Contact::create(['code' => 'C80', 'name' => 'PT SATU', 'contact_name' => 'Ibu Reni', 'address' => '-', 'area' => 'domestic', 'is_active' => true]);
    Contact::create(['code' => 'C81', 'name' => 'PT DUA', 'contact_name' => 'Bpk. Andi', 'address' => '-', 'area' => 'domestic', 'is_active' => true]);

    $this->actingAs(Make::admin());

    $this->get('/contacts')->assertOk()->assertSee('KONTAK (PIC)')->assertSee('Ibu Reni')->assertSee('Bpk. Andi');

    $kode = $this->get('/contacts?q=reni')->assertOk()->viewData('rows')->pluck('code')->all();
    expect($kode)->toBe(['C80']);
});
