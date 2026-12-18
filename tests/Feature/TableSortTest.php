<?php

use App\Models\{Contact, InvoiceConfirmation};
use App\Support\TableSort;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(fn () => Make::seed());

// ---------- Pengiriman ----------

it('mengurutkan pengiriman di seluruh data, bukan hanya halaman yang tampil', function () {
    $m = Make::master();
    $nama = collect(range(1, 20))->map(fn ($i) => sprintf('PENERIMA %02d', $i));
    // Dibuat acak supaya urutan awal (terbaru dulu) tidak kebetulan sama dengan urutan nama.
    $nama->shuffle()->each(fn ($n, $i) => Make::shipment($m, ['recipient_name' => $n, 'tracking_no' => 'R'.$i]));

    $this->actingAs(Make::admin());
    $names = fn (string $qs) => $this->get('/shipments?'.$qs)->assertOk()->viewData('shipments')->pluck('recipient_name')->all();

    expect($names('sort=recipient&dir=asc'))->toBe($nama->take(15)->all())
        ->and($names('sort=recipient&dir=asc&page=2'))->toBe($nama->slice(15)->values()->all())
        ->and($names('sort=recipient&dir=desc'))->toBe($nama->reverse()->take(15)->values()->all());
});

it('mengabaikan kolom urut yang tidak terdaftar dan memakai urutan awal', function () {
    $m = Make::master();
    Make::shipment($m, ['recipient_name' => 'B', 'tracking_no' => 'X1']);
    Make::shipment($m, ['recipient_name' => 'A', 'tracking_no' => 'X2']);
    $this->actingAs(Make::admin());

    foreach (['sort=password', 'sort[]=recipient', 'sort=recipient;drop table users', 'sort=recipient&dir=sideways'] as $qs) {
        $this->get('/shipments?'.$qs)->assertOk();
    }

    // Urutan awal: terbaru dulu, jadi "A" (dibuat belakangan) lebih dulu.
    expect($this->get('/shipments?sort=password')->viewData('shipments')->pluck('recipient_name')->all())->toBe(['A', 'B']);
});

it('semua kolom pengiriman bisa diurutkan naik dan turun tanpa galat SQL', function () {
    $m = Make::master();
    Make::shipment($m, ['tracking_no' => 'S1']);
    Make::shipment($m, ['delivery_mode' => 'direct', 'expedition_id' => null, 'tracking_no' => null]);
    $this->actingAs(Make::admin());

    foreach (['date', 'no', 'sender', 'company', 'recipient', 'expedition', 'tracking', 'status'] as $key) {
        foreach (['asc', 'desc'] as $dir) {
            $this->get("/shipments?sort={$key}&dir={$dir}")->assertOk();
        }
    }
});

it('mengurutkan kolom Ekspedisi menurut yang tampil, termasuk "Antar Langsung"', function () {
    $m = Make::master();                                  // ekspedisi TIKI
    $jne = Make::expedition('E02', 'JNE');
    Make::shipment($m, ['recipient_name' => '1', 'tracking_no' => 'A']);
    Make::shipment($m, ['recipient_name' => '2', 'tracking_no' => 'B', 'expedition_id' => $jne->id]);
    Make::shipment($m, ['recipient_name' => '3', 'delivery_mode' => 'direct', 'expedition_id' => null, 'tracking_no' => null]);

    $this->actingAs(Make::admin());
    $names = fn (string $dir) => $this->get("/shipments?sort=expedition&dir={$dir}")->viewData('shipments')->pluck('recipient_name')->all();

    expect($names('asc'))->toBe(['3', '2', '1'])          // Antar Langsung, JNE, TIKI
        ->and($names('desc'))->toBe(['1', '2', '3']);
});

it('mengurutkan kolom Status menurut labelnya (Draft, Terkirim, Terkonfirmasi)', function () {
    $m = Make::master();
    Make::shipment($m, ['status' => 'confirmed', 'tracking_no' => 'A']);
    Make::shipment($m, ['status' => 'draft', 'tracking_no' => 'B']);
    Make::shipment($m, ['status' => 'sent', 'tracking_no' => 'C']);

    $this->actingAs(Make::admin());
    $res = $this->get('/shipments?sort=status&dir=asc')->viewData('shipments');

    expect($res->map(fn ($s) => $s->status->value)->all())->toBe(['draft', 'sent', 'confirmed']);
});

it('urutan ikut ke halaman berikutnya dan formulir filter', function () {
    $m = Make::master();
    foreach (range(1, 16) as $i) {
        Make::shipment($m, ['recipient_name' => "P{$i}", 'tracking_no' => "R{$i}"]);
    }

    $res = $this->actingAs(Make::admin())->get('/shipments?sort=recipient&dir=desc')->assertOk();

    expect($res->viewData('shipments')->nextPageUrl())->toContain('sort=recipient')->toContain('dir=desc');
    $res->assertSee('name="sort" value="recipient"', false)->assertSee('name="dir" value="desc"', false);
});

// ---------- Tautan judul kolom ----------

it('judul kolom bergantian naik, turun, lalu kembali ke urutan awal', function () {
    $columns = ['nama' => fn () => null];
    $url = fn (array $query) => TableSort::from(Request::create('/shipments', 'GET', $query + ['page' => 3, 'q' => 'abc']), $columns)->url('nama');

    expect($url([]))->toContain('sort=nama')->toContain('dir=asc')->toContain('q=abc')->not->toContain('page=')
        ->and($url(['sort' => 'nama', 'dir' => 'asc']))->toContain('dir=desc')
        ->and($url(['sort' => 'nama', 'dir' => 'desc']))->not->toContain('sort=')->not->toContain('dir=')->toContain('q=abc');
});

// ---------- Kontak ----------

it('mengurutkan kontak di seluruh data dan menaruh sel kosong di bawah', function () {
    $kota = collect(range(1, 18))->map(fn ($i) => sprintf('KOTA %02d', $i));
    $kota->shuffle()->each(fn ($k, $i) => Contact::create([
        'code' => sprintf('C%02d', $i), 'name' => 'PT '.$i, 'address' => '-', 'city' => $k, 'area' => 'domestic', 'is_active' => true,
    ]));
    Contact::create(['code' => 'C99', 'name' => 'PT TANPA KOTA', 'address' => '-', 'city' => null, 'area' => 'domestic', 'is_active' => true]);

    $this->actingAs(Make::admin());
    $cities = fn (string $qs) => $this->get('/contacts?'.$qs)->assertOk()->viewData('rows')->pluck('city')->all();

    expect($cities('sort=city&dir=asc'))->toBe($kota->take(15)->all())
        ->and($cities('sort=city&dir=asc&page=2'))->toBe([...$kota->slice(15)->values()->all(), null])
        ->and($cities('sort=city&dir=desc'))->toBe($kota->reverse()->take(15)->values()->all());
});

it('semua kolom kontak bisa diurutkan, dan master lain tetap tampil seperti biasa', function () {
    Make::master();
    $this->actingAs(Make::admin());

    foreach (['code', 'destination_code', 'name', 'contact_name', 'city', 'phone', 'is_active'] as $key) {
        foreach (['asc', 'desc'] as $dir) {
            $this->get("/contacts?sort={$key}&dir={$dir}")->assertOk();
        }
    }

    foreach (['/senders', '/expeditions', '/currencies'] as $url) {
        $this->get($url)->assertOk();
    }
});

// ---------- Konfirmasi tagihan ----------

it('mengurutkan hasil konfirmasi tagihan di seluruh data', function () {
    $m = Make::master();
    $total = collect(range(1, 17))->map(fn ($i) => $i * 1000);
    $total->shuffle()->each(fn ($t, $i) => InvoiceConfirmation::create([
        'confirmation_no' => sprintf('INV/26/12/%06d', $i + 1), 'confirmed_date' => today()->toDateString(),
        'expedition_id' => $m['expedition']->id, 'total_packages' => 1, 'total_weight' => 1, 'total_amount' => $t,
    ]));

    $this->actingAs(Make::admin());
    $amounts = fn (string $qs) => $this->get('/invoice-confirmations?'.$qs)->assertOk()
        ->viewData('rows')->map(fn ($c) => (int) $c->total_amount)->all();

    expect($amounts('sort=amount&dir=asc'))->toBe($total->take(15)->all())
        ->and($amounts('sort=amount&dir=asc&page=2'))->toBe($total->slice(15)->values()->all())
        ->and($amounts('sort=amount&dir=desc'))->toBe($total->reverse()->take(15)->values()->all());
});

it('semua kolom konfirmasi tagihan bisa diurutkan naik dan turun tanpa galat SQL', function () {
    $m = Make::master();
    InvoiceConfirmation::create([
        'confirmation_no' => 'INV/26/12/000001', 'confirmed_date' => today()->toDateString(),
        'expedition_id' => $m['expedition']->id, 'total_packages' => 2, 'total_weight' => 3, 'total_amount' => 5000,
    ]);
    $this->actingAs(Make::admin());

    foreach (['no', 'date', 'expedition', 'items', 'packages', 'weight', 'amount'] as $key) {
        foreach (['asc', 'desc'] as $dir) {
            $this->get("/invoice-confirmations?sort={$key}&dir={$dir}")->assertOk();
        }
    }
});
