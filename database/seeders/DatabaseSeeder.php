<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Pintu masuk `php artisan db:seed` dan `php artisan migrate --seed`.
 *
 *  - CoreSeeder : data wajib (izin, grup ADM/EKS, akun ADMIN, mata uang, pengaturan, perusahaan induk). Aman di produksi.
 *  - DemoSeeder : data contoh lengkap untuk semua fitur. Hanya dijalankan di lingkungan local.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CoreSeeder::class);

        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }
}
