<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Data contoh LENGKAP: satu set data yang menyentuh setiap fitur Express Web.
 * Jangan dijalankan di produksi (menolak sendiri bila APP_ENV=production).
 *
 *   php artisan db:seed --class=DemoSeeder
 *
 * Aman dijalankan berulang: data yang sudah ada tidak digandakan dan tidak ditimpa.
 * Untuk mulai bersih: php artisan migrate:fresh --seed (HAPUS SEMUA DATA, hanya di database pengembangan).
 *
 * Urutan penting (tiap tahap memakai data tahap sebelumnya):
 *   Core → Access → Master → Shipment → Invoice → PrintTemplate → ActivityLog
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('DemoSeeder tidak boleh dijalankan di produksi.');

            return;
        }

        $this->call([
            CoreSeeder::class,
            DemoAccessSeeder::class,
            DemoMasterSeeder::class,
            DemoShipmentSeeder::class,
            DemoInvoiceSeeder::class,
            PrintTemplateSeeder::class,
            DemoActivityLogSeeder::class,
        ]);

        $this->command?->info('Data contoh lengkap siap. Login: ADMIN / EKS1 / FIN1 / PRN1, password: password (OLD1 nonaktif).');
    }
}
