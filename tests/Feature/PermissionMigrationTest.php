<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\{Permission, Role};
use Spatie\Permission\PermissionRegistrar;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(fn () => Make::seed());

/** Jalankan migration pemecah hak akses di atas data bergaya basis data lama. */
function runPermissionMigration(): void
{
    static $migration = null;
    $migration ??= require database_path('migrations/2026_11_13_000001_expand_permissions.php');
    $migration->up();
    app(PermissionRegistrar::class)->forgetCachedPermissions();
}

/** Grup yang memegang izin gaya lama saja. */
function legacyRole(string $name, array $legacy): Role
{
    $role = Role::create(['name' => $name, 'guard_name' => 'web']);
    foreach ($legacy as $perm) {
        $role->givePermissionTo(Permission::findOrCreate($perm, 'web'));
    }

    return $role;
}

it('pemegang users.manage mendapat semua izin pengguna dan grup, lalu izin lama dihapus', function () {
    $role = legacyRole('LAMA1', ['users.manage']);

    runPermissionMigration();

    $role = $role->fresh();
    foreach (['users.view', 'users.create', 'users.update', 'roles.view', 'roles.create', 'roles.update', 'roles.delete'] as $p) {
        expect($role->hasPermissionTo($p))->toBeTrue($p);
    }
    expect(Permission::where('name', 'users.manage')->exists())->toBeFalse();
});

it('pemegang settings.manage tetap bisa membuka profil perusahaan dan template cetak', function () {
    $role = legacyRole('LAMA2', ['settings.manage']);

    runPermissionMigration();

    $role = $role->fresh();
    foreach (['settings.manage', 'company.manage', 'templates.view', 'templates.manage'] as $p) {
        expect($role->hasPermissionTo($p))->toBeTrue($p);
    }
});

it('ekspor dan perbarui kurs mengikuti izin lama yang setara', function () {
    $lihat = legacyRole('LAMA3', ['shipments.view', 'invoices.view']);
    $kurs = legacyRole('LAMA4', ['currencies.view', 'currencies.update']);

    runPermissionMigration();

    expect($lihat->fresh()->hasPermissionTo('shipments.export'))->toBeTrue()
        ->and($lihat->fresh()->hasPermissionTo('invoices.export'))->toBeTrue()
        ->and($kurs->fresh()->hasPermissionTo('currencies.refresh'))->toBeTrue();
});

it('grup yang tidak punya izin lama tidak mendapat izin baru', function () {
    $role = legacyRole('LAMA5', ['contacts.view']);

    runPermissionMigration();

    $role = $role->fresh();
    foreach (['users.view', 'roles.view', 'company.manage', 'templates.view', 'shipments.export', 'currencies.refresh'] as $p) {
        expect($role->hasPermissionTo($p))->toBeFalse($p);
    }
});

it('grup EKS mendapat izin template cetak dan ADM tetap memegang semuanya', function () {
    Role::findByName('EKS')->revokePermissionTo(['templates.view', 'templates.manage']);
    Role::findByName('ADM')->revokePermissionTo('templates.manage');

    runPermissionMigration();

    expect(Role::findByName('EKS')->hasPermissionTo('templates.manage'))->toBeTrue()
        ->and(Role::findByName('ADM')->hasPermissionTo('templates.manage'))->toBeTrue();
});

it('migration aman dijalankan dua kali', function () {
    $role = legacyRole('LAMA6', ['users.manage']);

    runPermissionMigration();
    $sesudahPertama = $role->fresh()->permissions->pluck('name')->sort()->values()->all();
    $jumlahIzin = Permission::count();

    runPermissionMigration();

    expect($role->fresh()->permissions->pluck('name')->sort()->values()->all())->toBe($sesudahPertama)
        ->and(Permission::count())->toBe($jumlahIzin);
});
