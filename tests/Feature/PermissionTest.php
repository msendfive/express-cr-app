<?php

use App\Models\{PrintTemplate, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(fn () => Make::seed());

/** Isian minimal yang lolos validasi simpan template cetak. */
function templatePayload(string $type = 'form'): array
{
    $fields = [];
    foreach (array_keys(PrintTemplate::layout($type)) as $key) {
        $fields[$key] = ['on' => 1, 'x' => 10, 'y' => 10, 'w' => 50, 'size' => 10];
    }

    return ['paper' => 'A4', 'orientation' => 'portrait', 'offset_x' => 0, 'offset_y' => 0, 'fields' => $fields];
}

it('grup EKS dapat membuka transaksi dan template cetak tetapi tidak pengelolaan', function () {
    Make::expedition();
    $this->actingAs(Make::eks());

    $this->get('/shipments')->assertOk();
    $this->get('/invoice-confirmations')->assertOk();
    $this->get('/print-templates')->assertOk();
    $this->get('/users')->assertForbidden();
    $this->get('/roles')->assertForbidden();
    $this->get('/settings')->assertForbidden();
    $this->get('/companies')->assertForbidden();
    $this->get('/activity-logs')->assertForbidden();
});

it('pengguna tanpa grup ditolak di semua modul', function () {
    $this->actingAs(Make::plain());

    foreach (['/dashboard', '/shipments', '/invoice-confirmations', '/contacts', '/print-templates'] as $url) {
        $this->get($url)->assertForbidden();
    }
});

it('administrator dapat membuka semua halaman pengelolaan', function () {
    Make::expedition();
    $this->actingAs(Make::admin());

    foreach (['/dashboard', '/users', '/roles', '/settings', '/companies', '/print-templates', '/activity-logs'] as $url) {
        $this->get($url)->assertOk();
    }
});

it('akun nonaktif tidak bisa masuk', function () {
    $u = Make::eks();
    $u->update(['is_active' => false]);

    $this->post('/login', ['username' => 'EKS1', 'password' => 'password123'])->assertSessionHasErrors('username');
    $this->assertGuest();
});

it('akun yang dinonaktifkan saat sedang login langsung kehilangan akses', function () {
    $u = Make::eks();
    $this->actingAs($u)->get('/shipments')->assertOk();

    $u->update(['is_active' => false]);

    $this->get('/shipments')->assertRedirectToRoute('login');
    $this->assertGuest();
});

// ---- Template cetak: lihat dan atur dipisah

it('template cetak: izin lihat tidak cukup untuk menyimpan atau mengembalikan', function () {
    $e = Make::expedition();
    $this->actingAs(Make::userWith(['templates.view'], 'TPL1'));

    $this->get('/print-templates')->assertOk()->assertDontSee('Simpan template');
    $this->put("/print-templates/{$e->id}/form", templatePayload())->assertForbidden();
    $this->delete("/print-templates/{$e->id}/form")->assertForbidden();

    expect(PrintTemplate::where('expedition_id', $e->id)->exists())->toBeFalse();
});

it('template cetak: izin atur dapat menyimpan dan mengembalikan ke bawaan', function () {
    $e = Make::expedition();
    $this->actingAs(Make::userWith(['templates.view', 'templates.manage'], 'TPL2'));

    $this->get('/print-templates')->assertOk()->assertSee('Simpan template');

    $this->put("/print-templates/{$e->id}/form", templatePayload())->assertRedirect();
    expect(PrintTemplate::where('expedition_id', $e->id)->where('type', 'form')->exists())->toBeTrue();

    $this->delete("/print-templates/{$e->id}/form")->assertRedirect();
    expect(PrintTemplate::where('expedition_id', $e->id)->where('type', 'form')->exists())->toBeFalse();
});

it('template cetak: pengguna tanpa izin ditolak membuka maupun menyimpan', function () {
    $e = Make::expedition();
    // settings.manage dulu membuka template cetak; sekarang tidak lagi.
    $this->actingAs(Make::userWith(['settings.manage', 'company.manage'], 'TPL3'));

    $this->get('/print-templates')->assertForbidden();
    $this->put("/print-templates/{$e->id}/form", templatePayload())->assertForbidden();
});

// ---- Perusahaan dan pengaturan umum dipisah

it('perusahaan dan pengaturan umum punya izin masing-masing', function () {
    $this->actingAs(Make::userWith(['settings.manage'], 'SET1'));
    $this->get('/settings')->assertOk();
    $this->get('/companies')->assertForbidden();

    $this->actingAs(Make::userWith(['company.manage'], 'SET2'));
    $this->get('/companies')->assertOk();
    $this->get('/settings')->assertForbidden();
});

// ---- Pengguna dan grup dipisah per aksi

it('pengguna: izin lihat saja tidak boleh membuat atau mengubah akun', function () {
    $target = Make::eks();
    $this->actingAs(Make::userWith(['users.view'], 'USR1'));

    $this->get('/users')->assertOk()->assertDontSee('Pengguna Baru');
    $this->get("/users/{$target->id}")->assertOk();

    $this->get('/users/create')->assertForbidden();
    $this->post('/users', ['username' => 'BARU', 'name' => 'Baru', 'password' => 'rahasia123'])->assertForbidden();
    $this->get("/users/{$target->id}/edit")->assertForbidden();
    $this->put("/users/{$target->id}", ['username' => 'EKS1', 'name' => 'X', 'role' => 'EKS'])->assertForbidden();
});

it('grup: izin lihat saja tidak boleh membuat, mengubah, atau menghapus grup', function () {
    $eks = \Spatie\Permission\Models\Role::findByName('EKS');
    $this->actingAs(Make::userWith(['roles.view'], 'ROL1'));

    $this->get('/roles')->assertOk()->assertDontSee('Grup Baru');
    $this->get("/roles/{$eks->id}")->assertOk();

    $this->get('/roles/create')->assertForbidden();
    $this->post('/roles', ['name' => 'baru'])->assertForbidden();
    $this->get("/roles/{$eks->id}/edit")->assertForbidden();
    $this->put("/roles/{$eks->id}", ['name' => 'EKS', 'permissions' => []])->assertForbidden();
    $this->delete("/roles/{$eks->id}")->assertForbidden();
});

// ---- Mata uang: perbarui kurs punya izin sendiri

it('izin ubah mata uang tidak lagi cukup untuk memperbarui kurs', function () {
    $this->actingAs(Make::userWith(['currencies.view', 'currencies.update'], 'KURS1'));

    $this->post(route('currencies.refresh'))->assertForbidden();
});
