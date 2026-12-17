<?php

use App\Models\Expedition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(fn () => Make::seed());

it('mengisi No. Resi ke templat URL pelacakan', function () {
    $e = new Expedition(['tracking_url' => 'https://contoh.test/track?resi={resi}']);

    expect($e->trackingUrl('AB 12/3'))->toBe('https://contoh.test/track?resi=AB%2012%2F3')
        ->and($e->trackingUrl(''))->toBeNull()
        ->and((new Expedition)->trackingUrl('123'))->toBeNull()
        ->and((new Expedition(['tracking_url' => 'ftp://contoh.test/{resi}']))->trackingUrl('123'))->toBeNull()
        ->and($e->trackingNeedsPaste())->toBeFalse();
});

it('memakai templat tanpa {resi} apa adanya dan menandainya perlu ditempel', function () {
    $e = new Expedition(['tracking_url' => 'https://tiki.id/id/track']);

    expect($e->trackingUrl('600027006068'))->toBe('https://tiki.id/id/track')
        ->and($e->trackingNeedsPaste())->toBeTrue()
        ->and($e->trackingUrl(' '))->toBeNull();
});

it('menyimpan URL pelacakan ekspedisi dan menolak yang bukan http/https', function () {
    $base = ['code' => 'TKI', 'name' => 'TIKI', 'payment_method' => 'credit'];

    $this->actingAs(Make::admin())->post(route('expeditions.store'), $base + ['tracking_url' => 'ftp://contoh.test/{resi}'])
        ->assertSessionHasErrors('tracking_url');

    $this->actingAs(Make::admin())->post(route('expeditions.store'), $base + ['tracking_url' => 'https://contoh.test/track?resi={resi}'])
        ->assertSessionHasNoErrors();

    expect(Expedition::where('code', 'TKI')->value('tracking_url'))->toBe('https://contoh.test/track?resi={resi}');
});
