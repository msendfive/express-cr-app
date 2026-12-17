<?php

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(fn () => Make::seed());

it('menyimpan origin code dan ukuran kertas', function () {
    $this->actingAs(Make::admin())->put('/settings', ['origin_code' => 'jkt', 'default_paper' => 'A5'])
        ->assertRedirect(route('settings.general'));

    expect(Setting::get('origin_code'))->toBe('JKT')->and(Setting::get('default_paper'))->toBe('A5');
});

it('menolak ukuran kertas yang tidak dikenal', function () {
    $this->actingAs(Make::admin())->put('/settings', ['origin_code' => 'BDO', 'default_paper' => 'A0'])
        ->assertSessionHasErrors('default_paper');
});

it('formulir cetak memakai ukuran kertas dari pengaturan', function () {
    Setting::set('default_paper', 'A5');
    $s = Make::shipment(Make::master());

    $this->actingAs(Make::admin())->get("/shipments/{$s->id}/print/form")->assertOk()->assertSee('size: A5', false);
});
