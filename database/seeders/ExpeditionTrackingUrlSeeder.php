<?php

namespace Database\Seeders;

use App\Models\Expedition;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Mengisi URL Pelacakan (tombol "Lacak") untuk ekspedisi yang dikenali dari namanya.
 * Alat untuk DATA ASLI, bukan bagian DemoSeeder: aman dijalankan kapan saja karena hanya
 * mengisi yang masih kosong dan tidak menimpa URL buatan Anda.
 *
 *   php artisan db:seed --class=ExpeditionTrackingUrlSeeder
 *
 * URL tanpa {resi} = halaman yang hanya punya kolom isian: No. Resi disalin otomatis saat Lacak diklik,
 * lalu ditempel (Ctrl+V). Halaman resmi bisa berubah; bila tombol Lacak membuka halaman yang salah,
 * ubah di Data Master › Ekspedisi.
 */
class ExpeditionTrackingUrlSeeder extends Seeder
{
    /** kata kunci pada nama ekspedisi (huruf kecil) => URL pelacakan */
    private const URLS = [
        'tiki' => 'https://tiki.id/id/track',
        'jne' => 'https://www.jne.co.id/id/tracking/trace',
        'j&t' => 'https://jet.co.id/index/query/gzquery.html',
        'sicepat' => 'https://www.sicepat.com/checkAwb',
        'dhl' => 'https://www.dhl.com/id-en/home/tracking.html?tracking-id={resi}',
        'pos' => 'https://www.posindonesia.co.id/id/tracking',
    ];

    /** URL contoh dari versi lama yang boleh diganti. */
    private const OUTDATED = ['https://jet.co.id/track'];

    public function run(): void
    {
        $updated = 0;

        foreach (Expedition::orderBy('code')->get() as $expedition) {
            $url = $this->urlFor($expedition->name);
            $current = (string) $expedition->tracking_url;

            if ($url && ($current === '' || in_array($current, self::OUTDATED, true))) {
                $expedition->update(['tracking_url' => $url]);
                $updated++;
            }
        }

        $this->command?->info("URL pelacakan diisi untuk {$updated} ekspedisi.");
    }

    private function urlFor(string $name): ?string
    {
        $name = Str::lower($name);

        foreach (self::URLS as $keyword => $url) {
            if (str_contains($name, $keyword)) {
                return $url;
            }
        }

        return null;
    }
}
