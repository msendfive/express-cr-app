<?php

namespace Database\Seeders;

use App\Models\{CompanyProfile, Currency, Setting, User};
use App\Support\Permissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\{Permission, Role};
use Spatie\Permission\PermissionRegistrar;

/**
 * Data WAJIB agar aplikasi bisa dipakai. Aman dijalankan berulang dan aman di produksi:
 * hanya membuat yang belum ada, tidak menimpa pengaturan yang sudah diubah.
 *
 *   php artisan db:seed --class=CoreSeeder
 *
 * Dipakai juga oleh tes lewat tests/Support/Make::seed().
 */
class CoreSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Daftar izin ada di App\Support\Permissions (satu sumber untuk seeder, migration, dan layar grup).
        Permissions::install();

        // ADM = Administrator (selalu semua hak, termasuk izin yang baru ditambahkan).
        Role::findOrCreate('ADM', 'web')->syncPermissions(Permission::all());

        // EKS = Ekspedisi (transaksi + template cetak; master hanya lihat, kontak boleh diubah).
        // Hak akses hanya diisi saat grup dibuat, agar pengaturan manual tidak ditimpa tiap seeding.
        $eks = Role::findOrCreate('EKS', 'web');
        if ($eks->wasRecentlyCreated) {
            $eks->syncPermissions(Permissions::EKS_DEFAULT);
        }

        $admin = User::firstOrCreate(
            ['username' => 'ADMIN'],
            ['name' => 'Administrator', 'password' => 'password', 'is_active' => true]
        );
        $admin->assignRole('ADM');

        if ($admin->wasRecentlyCreated && app()->isProduction()) {
            $this->command?->warn('Akun ADMIN memakai password bawaan "password". Segera ganti setelah login pertama!');
        }

        foreach ([['AUD', 'Dolar Australia'], ['EUR', 'Euro'], ['IDR', 'Rupiah'], ['JPY', 'Yen Jepang'], ['SGD', 'Dolar Singapura'], ['USD', 'Dolar Amerika']] as [$code, $name]) {
            Currency::firstOrCreate(['code' => $code], [
                'name' => $name, 'bank_rate' => $code === 'IDR' ? 1 : 0, 'tax_rate' => $code === 'IDR' ? 1 : 0,
            ]);
        }

        Setting::firstOrCreate(['key' => 'origin_code'], ['value' => 'BDO']);

        // Tepat satu perusahaan induk: dibuat hanya bila belum ada yang bertanda induk.
        if (! CompanyProfile::where('is_parent', true)->exists()) {
            CompanyProfile::create(['name' => 'PT. Gajah Angkasa Perkasa', 'is_parent' => true]);
        }
    }
}
