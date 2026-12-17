<?php

use App\Models\{CompanyProfile, PrintTemplate, Sender, Shipment};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(fn () => Make::seed());

/** Data form Pengirim pribadi (tanpa perusahaan). */
function pribadi(array $over = []): array
{
    return array_merge([
        'code' => 'P01', 'name' => 'BUDI SANTOSO', 'is_personal' => '1', 'is_active' => '1',
        'address' => 'Jl. Melati No. 5', 'city' => 'Bandung', 'phone' => '0812-0000-1111',
    ], $over);
}

it('menyimpan pengirim pribadi tanpa perusahaan', function () {
    $this->actingAs(Make::admin())->post('/senders', pribadi())
        ->assertSessionHasNoErrors()->assertRedirect(route('senders.index'));

    $s = Sender::where('code', 'P01')->firstOrFail();
    expect($s->is_personal)->toBeTrue()
        ->and($s->company_id)->toBeNull()
        ->and($s->address)->toBe('Jl. Melati No. 5')
        ->and($s->company_name)->toBe('Pribadi');
});

it('mewajibkan alamat untuk pengirim pribadi', function () {
    $this->actingAs(Make::admin())->post('/senders', pribadi(['address' => '']))
        ->assertSessionHasErrors(['address']);

    expect(Sender::where('code', 'P01')->exists())->toBeFalse();
});

it('mengosongkan perusahaan bila pengirim ditandai pribadi', function () {
    $induk = CompanyProfile::induk();

    $this->actingAs(Make::admin())->post('/senders', pribadi(['company_id' => $induk->id]))
        ->assertSessionHasNoErrors();

    expect(Sender::where('code', 'P01')->first()->company_id)->toBeNull();
});

it('tetap mewajibkan perusahaan untuk pengirim bukan pribadi', function () {
    $this->actingAs(Make::admin())
        ->post('/senders', ['code' => 'S09', 'name' => 'BIASA', 'is_active' => '1'])
        ->assertSessionHasErrors(['company_id']);
});

it('mengembalikan pengirim ke perusahaan saat kotak pribadi tidak dicentang', function () {
    $induk = CompanyProfile::induk();
    $s = Sender::create(['code' => 'P02', 'name' => 'ANI', 'is_personal' => true, 'address' => 'Jl. A', 'is_active' => true]);

    $this->actingAs(Make::admin())
        ->put("/senders/{$s->id}", ['code' => 'P02', 'name' => 'ANI', 'company_id' => $induk->id, 'address' => 'sisa', 'is_active' => '1'])
        ->assertSessionHasNoErrors();

    $s->refresh();
    expect($s->is_personal)->toBeFalse()->and($s->company_id)->toBe($induk->id)->and($s->address)->toBeNull();
});

it('kiriman pengirim pribadi tidak memakai perusahaan induk', function () {
    $m = Make::master();
    $m['sender']->update(['is_personal' => true, 'address' => 'Jl. Melati 5', 'city' => 'Bandung', 'phone' => '0812']);
    $s = Make::shipment($m)->load('sender');

    expect($s->isPersonal())->toBeTrue()
        ->and($s->companyOrDefault())->toBeNull()
        ->and($s->companyLabel())->toBe('Pribadi');
});

it('mencetak kop dari data pengirim pribadi', function () {
    $m = Make::master();
    $m['sender']->update(['name' => 'BUDI SANTOSO', 'is_personal' => true, 'address' => 'Jl. Melati 5', 'city' => 'Bandung', 'phone' => '0812']);
    $s = Make::shipment($m)->load('sender');

    $v = PrintTemplate::values($s, $s->companyOrDefault(), 'BDO');

    expect($v['company_name'])->toBe('BUDI SANTOSO')
        ->and($v['company_address'])->toBe('Jl. Melati 5')
        ->and($v['company_city'])->toBe('Bandung')
        ->and($v['company_phone'])->toBe('0812')
        ->and($v['origin'])->toBe('BDO');
});

it('menyaring kiriman pribadi dan kiriman perusahaan', function () {
    $m = Make::master();
    $m['sender']->update(['company_id' => CompanyProfile::induk()->id]);
    $pribadi = Sender::create(['code' => 'P03', 'name' => 'CITRA', 'is_personal' => true, 'address' => 'Jl. C', 'is_active' => true]);

    $perusahaan = Make::shipment($m, ['tracking_no' => 'RESI-PT']);
    $pribadiShip = Make::shipment($m, ['sender_id' => $pribadi->id, 'tracking_no' => 'RESI-PRIBADI']);

    expect(Shipment::filter(['company_id' => 'personal'])->pluck('id')->all())->toBe([$pribadiShip->id])
        ->and(Shipment::filter(['company_id' => CompanyProfile::induk()->id])->pluck('id')->all())->toBe([$perusahaan->id]);

    $this->actingAs(Make::admin())
        ->get('/shipments?company_id=personal&date_from='.today()->subDay()->toDateString())
        ->assertOk()->assertSee('RESI-PRIBADI')->assertDontSee('RESI-PT');
});
