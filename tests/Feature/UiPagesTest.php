<?php

use App\Models\{CompanyProfile, Currency};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(fn () => Make::seed());

/** Uji asap: setiap halaman daftar, detail, dan form terbuka tanpa galat (komponen Blade bersama). */
it('semua halaman daftar, detail, dan form terbuka tanpa galat', function () {
    $m = Make::master();
    $s = Make::shipment($m);
    $induk = CompanyProfile::induk();
    $role = Role::firstOrFail();
    $admin = Make::admin();

    $urls = [
        '/dashboard', '/shipments', '/shipments/create', "/shipments/{$s->id}", "/shipments/{$s->id}/edit",
        '/invoice-confirmations', '/invoice-confirmations/create',
        '/expeditions', '/expeditions/create', "/expeditions/{$m['expedition']->id}", "/expeditions/{$m['expedition']->id}/edit",
        '/contacts', '/contacts/create', "/contacts/{$m['contact']->id}", "/contacts/{$m['contact']->id}/edit",
        '/senders', '/senders/create', "/senders/{$m['sender']->id}", "/senders/{$m['sender']->id}/edit",
        '/currencies', '/currencies/create',
        '/users', '/users/create', "/users/{$admin->id}", "/users/{$admin->id}/edit",
        '/roles', '/roles/create', "/roles/{$role->id}", "/roles/{$role->id}/edit",
        '/companies', '/companies/create', "/companies/{$induk->id}", "/companies/{$induk->id}/edit",
        '/settings', '/profile/password', '/print-templates', '/activity-logs',
    ];
    if ($currency = Currency::first()) {
        array_push($urls, "/currencies/{$currency->id}", "/currencies/{$currency->id}/edit");
    }

    $this->actingAs($admin);
    foreach ($urls as $url) {
        $this->get($url)->assertOk();
    }
});

it('detail master dikelompokkan per bagian', function () {
    $m = Make::master();

    $this->actingAs(Make::admin())->get("/contacts/{$m['contact']->id}")
        ->assertOk()->assertSee('Identitas')->assertSee('Alamat')->assertSee('Kontak');
});
