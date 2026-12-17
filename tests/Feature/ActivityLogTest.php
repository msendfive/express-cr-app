<?php

use App\Models\{ActivityLog, Contact};
use App\Services\InvoiceConfirmationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(function () {
    Make::seed();
    ActivityLog::query()->delete(); // buang log bawaan proses seeding
});

it('mencatat pembuatan pengiriman beserta pelakunya', function () {
    $m = Make::master();
    $admin = Make::admin();

    $this->actingAs($admin)->post('/shipments', Make::payload($m));

    $log = ActivityLog::where('subject_type', 'Shipment')->where('event', 'created')->firstOrFail();
    expect($log->user_id)->toEqual($admin->id)->and($log->description)->toContain('EXP/');
});

it('mencatat nilai lama dan baru saat data master diubah', function () {
    $m = Make::master();

    $this->actingAs(Make::admin());
    $m['contact']->update(['city' => 'Jakarta']);

    $log = ActivityLog::where('subject_type', 'Contact')->where('event', 'updated')->firstOrFail();
    expect($log->properties['old']['city'])->toBe('Bandung')->and($log->properties['new']['city'])->toBe('Jakarta');
});

it('tidak pernah menyimpan password ke log', function () {
    $this->actingAs(Make::admin());
    $u = Make::eks();
    $u->update(['password' => 'rahasia-baru-1', 'name' => 'Nama Baru']);

    foreach (ActivityLog::where('subject_type', 'User')->get() as $log) {
        expect(json_encode($log->properties))->not->toContain('password')->not->toContain('rahasia-baru-1');
    }
});

it('mencatat login, posting, dan pembatalan konfirmasi', function () {
    $this->post('/login', ['username' => 'ADMIN', 'password' => 'password']);
    expect(ActivityLog::where('event', 'login')->count())->toBe(1);

    $m = Make::master();
    $a = Make::shipment($m);
    $svc = app(InvoiceConfirmationService::class);
    $conf = $svc->post($m['expedition']->id, [$a->id => 1000], Make::admin()->id);
    $svc->cancel($conf);

    expect(ActivityLog::where('event', 'posted')->count())->toBe(1)
        ->and(ActivityLog::where('event', 'canceled')->count())->toBe(1);
});

it('mencatat penggantian password', function () {
    $this->actingAs(Make::eks())->put('/profile/password', [
        'current_password' => 'password123', 'password' => 'baru-12345', 'password_confirmation' => 'baru-12345',
    ]);

    expect(ActivityLog::where('event', 'password_changed')->count())->toBe(1);
});

it('halaman log dapat disaring dan hanya untuk yang berhak', function () {
    $m = Make::master();
    $this->actingAs(Make::admin())->post('/shipments', Make::payload($m));

    $this->get('/activity-logs?event=created')->assertOk()->assertSee('EXP/');
    $this->get('/activity-logs?event=deleted')->assertOk()->assertDontSee('EXP/');

    $this->actingAs(Make::eks())->get('/activity-logs')->assertForbidden();
});
