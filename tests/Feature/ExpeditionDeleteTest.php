<?php
// Salin ke: tests/Feature/ExpeditionDeleteTest.php

use App\Models\Expedition;
use App\Models\Shipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(fn () => Make::seed());

it('menghapus ekspedisi yang hanya punya kiriman yang sudah dihapus (soft delete)', function () {
    $m = Make::master();
    $s = Make::shipment($m);
    $s->delete(); // soft delete: baris masih ada, FK masih menahan

    $this->actingAs(Make::admin())->delete(route('expeditions.destroy', $m['expedition']->id))
        ->assertSessionHasNoErrors();

    expect(Expedition::find($m['expedition']->id))->toBeNull()
        ->and(Shipment::withTrashed()->count())->toBe(0);
});

it('menolak menghapus ekspedisi yang masih punya kiriman aktif', function () {
    $m = Make::master();
    Make::shipment($m);

    $this->actingAs(Make::admin())->delete(route('expeditions.destroy', $m['expedition']->id))
        ->assertSessionHasErrors('delete');

    expect(Expedition::find($m['expedition']->id))->not->toBeNull();
});
