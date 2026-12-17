<?php
// Simpan sebagai: tests/Feature/UserDeleteTest.php  (buang "-v9" dari nama file)

use App\Models\{ActivityLog, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(fn () => Make::seed());

it('hanya grup ADM yang memegang izin hapus pengguna sejak awal', function () {
    expect(Role::findByName('ADM')->hasPermissionTo('users.delete'))->toBeTrue()
        ->and(Role::findByName('EKS')->hasPermissionTo('users.delete'))->toBeFalse();
});

it('admin menghapus pengguna yang belum punya riwayat, dan tercatat di log aktivitas', function () {
    $eks = Make::eks();

    $this->actingAs(Make::admin())->delete("/users/{$eks->id}")
        ->assertRedirect()->assertSessionHas('ok');

    expect(User::where('username', 'EKS1')->exists())->toBeFalse()
        ->and(DB::table('model_has_roles')->where('model_id', $eks->id)->exists())->toBeFalse()
        ->and(ActivityLog::where('event', 'deleted')->where('subject_label', 'EKS1')->exists())->toBeTrue();
});

it('pengguna tanpa izin hapus ditolak', function () {
    $mgr = Make::userWith(['users.view', 'users.update'], 'MGR1');
    $eks = Make::eks();

    $this->actingAs($mgr)->delete("/users/{$eks->id}")->assertForbidden();

    expect(User::where('username', 'EKS1')->exists())->toBeTrue();
});

it('akun yang sedang dipakai tidak dapat dihapus', function () {
    $admin = Make::admin();

    $this->actingAs($admin)->delete("/users/{$admin->id}")->assertSessionHasErrors('delete');

    expect(User::where('username', 'ADMIN')->exists())->toBeTrue();
});

it('selain administrator tidak dapat menghapus akun administrator', function () {
    $admin = Make::admin();
    $mgr = Make::userWith(['users.view', 'users.delete'], 'MGR2');

    $this->actingAs($mgr)->delete("/users/{$admin->id}")->assertForbidden();

    expect(User::where('username', 'ADMIN')->exists())->toBeTrue();
});

it('pengguna yang sudah tercatat di pengiriman tidak dihapus, disarankan dinonaktifkan', function () {
    $m = Make::master();
    $eks = Make::eks();

    // created_by terisi otomatis (Auditable) saat pengiriman dibuat oleh EKS1.
    $this->actingAs($eks);
    Make::shipment($m);

    $this->actingAs(Make::admin())->delete("/users/{$eks->id}")
        ->assertSessionHasErrors('delete');

    expect(User::where('username', 'EKS1')->exists())->toBeTrue();
});

it('tombol Hapus tampil hanya untuk pemegang izin dan tidak untuk akun sendiri', function () {
    // Hanya ADMIN yang ada: tidak ada akun lain untuk dihapus.
    $this->actingAs(Make::admin())->get('/users')->assertOk()->assertDontSee('Hapus pengguna ini?');

    Make::eks();
    $this->get('/users')->assertOk()->assertSee('Hapus pengguna ini?');

    $this->actingAs(Make::userWith(['users.view'], 'VIEW1'))->get('/users')
        ->assertOk()->assertDontSee('Hapus pengguna ini?');
});
