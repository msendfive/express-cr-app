<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(fn () => Make::seed());

it('admin membuat pengguna baru lengkap dengan grup', function () {
    $this->actingAs(Make::admin())->post('/users', [
        'username' => 'budi', 'name' => 'Budi', 'password' => 'rahasia123', 'is_active' => 1, 'role' => 'EKS',
    ])->assertRedirect(route('users.index'));

    $u = User::where('username', 'BUDI')->firstOrFail();
    expect($u->hasRole('EKS'))->toBeTrue()
        ->and(Hash::check('rahasia123', $u->password))->toBeTrue()
        ->and($u->is_active)->toBeTrue();
});

it('menolak username ganda dan password pendek', function () {
    $this->actingAs(Make::admin());

    $this->post('/users', ['username' => 'ADMIN', 'name' => 'Dobel', 'password' => 'rahasia123'])->assertSessionHasErrors('username');
    $this->post('/users', ['username' => 'BARU', 'name' => 'Baru', 'password' => 'pendek'])->assertSessionHasErrors('password');
});

it('admin tidak dapat menonaktifkan atau mengubah grup akunnya sendiri', function () {
    $admin = Make::admin();

    $this->actingAs($admin)->put("/users/{$admin->id}", ['username' => 'ADMIN', 'name' => 'Administrator']);

    $admin->refresh();
    expect($admin->is_active)->toBeTrue()->and($admin->hasRole('ADM'))->toBeTrue();
});

it('mengganti password pengguna lain lewat form ubah', function () {
    $eks = Make::eks();

    $this->actingAs(Make::admin())->put("/users/{$eks->id}", [
        'username' => 'EKS1', 'name' => 'User Ekspedisi', 'password' => 'baru-12345', 'is_active' => 1, 'role' => 'EKS',
    ])->assertRedirect(route('users.index'));

    expect(Hash::check('baru-12345', $eks->fresh()->password))->toBeTrue();
});

it('membuat grup baru dengan hak akses terpilih', function () {
    $this->actingAs(Make::admin())->post('/roles', ['name' => 'gudang', 'permissions' => ['shipments.view', 'shipments.print']])
        ->assertRedirect(route('roles.index'));

    $role = Role::findByName('GUDANG');
    expect($role->permissions->pluck('name')->sort()->values()->all())->toBe(['shipments.print', 'shipments.view']);
});

it('grup ADM dan EKS tidak dapat dihapus, grup terpakai juga tidak', function () {
    $this->actingAs(Make::admin());

    $this->delete('/roles/'.Role::findByName('ADM')->id)->assertSessionHasErrors('role');
    $this->delete('/roles/'.Role::findByName('EKS')->id)->assertSessionHasErrors('role');

    $baru = Role::create(['name' => 'TEMP', 'guard_name' => 'web']);
    Make::plain()->assignRole($baru);
    $this->delete("/roles/{$baru->id}")->assertSessionHasErrors('role');

    expect(Role::count())->toBe(3);
});

it('grup ADM selalu memegang seluruh hak akses walau form dikosongkan', function () {
    $adm = Role::findByName('ADM');
    $adm->revokePermissionTo('logs.view');

    $this->actingAs(Make::admin())->put("/roles/{$adm->id}", ['name' => 'ADM', 'permissions' => []]);

    expect($adm->fresh()->hasPermissionTo('logs.view'))->toBeTrue();
});

it('memberi hak apa pun pada modul otomatis menyertakan hak Lihat', function () {
    $this->actingAs(Make::admin())->post('/roles', ['name' => 'kasir', 'permissions' => ['shipments.print', 'templates.manage']])
        ->assertRedirect(route('roles.index'));

    expect(Role::findByName('KASIR')->permissions->pluck('name')->sort()->values()->all())
        ->toBe(['shipments.print', 'shipments.view', 'templates.manage', 'templates.view']);
});

it('nama izin yang tidak dikenal ditolak', function () {
    $this->actingAs(Make::admin())->post('/roles', ['name' => 'ngawur', 'permissions' => ['reports.view']])
        ->assertSessionHasErrors('permissions.0');
});

// ---- Penjagaan kenaikan hak

it('selain administrator tidak dapat memberikan grup ADM', function () {
    $actor = Make::userWith(['users.view', 'users.create', 'users.update'], 'MGR1');

    $this->actingAs($actor)->post('/users', [
        'username' => 'LICIK', 'name' => 'Licik', 'password' => 'rahasia123', 'is_active' => 1, 'role' => 'ADM',
    ])->assertSessionHasErrors('role');

    expect(User::where('username', 'LICIK')->exists())->toBeFalse();
});

it('selain administrator tidak dapat mengubah akun administrator', function () {
    $admin = Make::admin();
    $actor = Make::userWith(['users.view', 'users.update'], 'MGR2');

    $this->actingAs($actor)->get("/users/{$admin->id}/edit")->assertForbidden();
    $this->put("/users/{$admin->id}", ['username' => 'ADMIN', 'name' => 'Diretas', 'password' => 'diretas-123', 'is_active' => 1, 'role' => 'EKS'])
        ->assertForbidden();

    $admin->refresh();
    expect($admin->name)->toBe('Administrator')->and($admin->hasRole('ADM'))->toBeTrue();
});

it('selain administrator hanya dapat memberi izin yang ia pegang sendiri', function () {
    $actor = Make::userWith(['roles.view', 'roles.create', 'shipments.view'], 'MGR3');

    $this->actingAs($actor)->post('/roles', [
        'name' => 'baru', 'permissions' => ['shipments.view', 'shipments.print', 'users.create', 'roles.delete'],
    ])->assertRedirect(route('roles.index'));

    expect(Role::findByName('BARU')->permissions->pluck('name')->all())->toBe(['shipments.view']);
});

it('mengubah grup tidak mencabut izin yang tidak dipegang pengubahnya', function () {
    $eks = Role::findByName('EKS');
    $actor = Make::userWith(['roles.view', 'roles.update', 'dashboard.view'], 'MGR4');

    // Pengubah tidak memegang invoices.create, templates.manage, dan shipments.*; semuanya harus tetap ada.
    $this->actingAs($actor)->put("/roles/{$eks->id}", ['name' => 'EKS', 'permissions' => []])
        ->assertRedirect(route('roles.index'));

    $eks = $eks->fresh();
    expect($eks->hasPermissionTo('invoices.create'))->toBeTrue()
        ->and($eks->hasPermissionTo('templates.manage'))->toBeTrue()
        ->and($eks->hasPermissionTo('shipments.view'))->toBeTrue()
        ->and($eks->hasPermissionTo('dashboard.view'))->toBeFalse(); // yang ia pegang boleh dicabut
});

// ---- Satu pengguna = satu grup

it('pengguna baru wajib memilih satu grup', function () {
    $this->actingAs(Make::admin())
        ->post('/users', ['username' => 'TANPA', 'name' => 'Tanpa Grup', 'password' => 'rahasia123', 'is_active' => 1])
        ->assertSessionHasErrors('role');

    expect(User::where('username', 'TANPA')->exists())->toBeFalse();
});

it('menolak lebih dari satu grup sekaligus', function () {
    Role::create(['name' => 'FIN', 'guard_name' => 'web']);

    $this->actingAs(Make::admin())->post('/users', [
        'username' => 'RANGKAP', 'name' => 'Rangkap', 'password' => 'rahasia123', 'is_active' => 1, 'role' => ['EKS', 'FIN'],
    ])->assertSessionHasErrors('role');

    expect(User::where('username', 'RANGKAP')->exists())->toBeFalse();
});

it('kiriman lama berbentuk roles[] tidak lagi memberi grup', function () {
    $this->actingAs(Make::admin())->post('/users', [
        'username' => 'LAMA', 'name' => 'Lama', 'password' => 'rahasia123', 'is_active' => 1, 'roles' => ['EKS', 'ADM'],
    ])->assertSessionHasErrors('role');

    expect(User::where('username', 'LAMA')->exists())->toBeFalse();
});

it('memilih grup baru menggantikan grup lama, bukan menambah', function () {
    $fin = Role::create(['name' => 'FIN', 'guard_name' => 'web']);
    $eks = Make::eks();

    $this->actingAs(Make::admin())->put("/users/{$eks->id}", [
        'username' => 'EKS1', 'name' => 'User Ekspedisi', 'is_active' => 1, 'role' => 'FIN',
    ])->assertRedirect(route('users.index'));

    expect($eks->fresh()->roles->pluck('name')->all())->toBe(['FIN']);
});

it('pengguna lama dengan banyak grup wajib memilih satu grup saat diubah', function () {
    $fin = Role::create(['name' => 'FIN', 'guard_name' => 'web']);
    $u = Make::eks();
    $u->assignRole($fin);   // dua grup: EKS dan FIN

    $admin = $this->actingAs(Make::admin());

    // Tanpa memilih grup, simpan ditolak dan grup lama tidak berubah.
    $admin->put("/users/{$u->id}", ['username' => 'EKS1', 'name' => 'User Ekspedisi', 'is_active' => 1])
        ->assertSessionHasErrors('role');
    expect($u->fresh()->roles)->toHaveCount(2);

    $admin->put("/users/{$u->id}", ['username' => 'EKS1', 'name' => 'User Ekspedisi', 'is_active' => 1, 'role' => 'EKS'])
        ->assertRedirect(route('users.index'));
    expect($u->fresh()->roles->pluck('name')->all())->toBe(['EKS']);
});

it('form pengguna memakai pilihan satu grup, dan daftar menandai yang masih banyak grup', function () {
    $fin = Role::create(['name' => 'FIN', 'guard_name' => 'web']);
    $u = Make::eks();
    $u->assignRole($fin);

    $this->actingAs(Make::admin());

    $this->get('/users/create')->assertOk()->assertSee('type="radio"', false)->assertDontSee('name="roles[]"', false);
    $this->get("/users/{$u->id}/edit")->assertOk()->assertSee('masih memegang 2 grup');
    $this->get('/users')->assertOk()->assertSee('Banyak grup')->assertSee('1 pengguna masih memegang lebih dari satu grup');

    $u->syncRoles(['EKS']);
    $this->get('/users')->assertOk()->assertDontSee('Banyak grup');
});
