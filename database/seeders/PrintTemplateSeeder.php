<?php

namespace Database\Seeders;

use App\Models\{Expedition, PrintTemplate};
use Illuminate\Database\Seeder;

/**
 * Template Cetak contoh. Cakupan semua lapisan:
 *  - DEFAULT semua ekspedisi (expedition_id NULL): Formulir REX 230 x 100 mm, Label 100 x 50 mm.
 *    Amplop sengaja tidak diatur: ekspedisi tanpa template memakai tata letak bawaan aplikasi.
 *  - Per ekspedisi (mengalahkan default): Formulir TIKI, Label JNE A5 (dengan judul isian + geser), Amplop J&T.
 *  - ANTAR LANGSUNG (tanpa ekspedisi, for_direct): Formulir dan Label khusus kiriman tanpa ekspedisi.
 *
 * Posisi REX/TIKI diukur dari hasil scan formulir (tepi kiri kertas = x 0, tepi atas = y 0) dan bisa meleset 1-2 mm:
 * koreksi lewat "Geser semua" di menu Template Cetak. Gambar latar pratinjau (background_path) tidak diisi:
 * unggah sendiri pindaian formulir lewat editor.
 *
 * Aman dijalankan kapan saja, juga di data asli: template yang SUDAH ADA tidak pernah ditimpa
 * (firstOrCreate). Untuk memulai ulang satu template, hapus dulu lewat tombol "Kembalikan" di aplikasi.
 *
 *   php artisan db:seed --class=PrintTemplateSeeder
 */
class PrintTemplateSeeder extends Seeder
{
    /** Formulir REX / J&S Form 021: kunci => [x mm, y mm, lebar mm, font pt, tebal]. */
    private const REX_FORM = [
        'origin' => [96.5, 3.9, 14, 10, false],
        'destination_code' => [96.5, 11.2, 14, 10, false],
        'expedition_account_no' => [42.3, 18.2, 41, 10, false], // tidak ada di katalog isian: diabaikan
        'company_name' => [17.3, 26.7, 66, 10, true],
        'company_address' => [17.3, 31.2, 66, 9, false],
        'company_city' => [17.3, 39.8, 66, 9, false],
        'company_phone' => [30.9, 52.0, 52, 9, false],
        'sender' => [115.5, 83.0, 25, 8, false],
        'recipient_name' => [86.8, 21.7, 66, 10, true],
        'recipient_contact' => [86.8, 26.4, 66, 9, false],
        'recipient_address' => [86.8, 30.6, 66, 9, false],
        'recipient_phone' => [99.4, 50.4, 54, 10, false],
        'quantity' => [53.1, 61.4, 30, 10, false],
        'weight' => [53.1, 65.5, 30, 10, false],
        'item_detail' => [87.2, 67.1, 41, 9, false],
    ];

    /** Consignment Note TIKI (lebar 210 mm): kunci => [x mm, y mm, lebar mm, font pt, tebal]. */
    private const TIKI_FORM = [
        'tracking_no' => [143.9, 7.4, 55.3, 18, true],
        'recipient_name' => [19.9, 21.0, 70.6, 10, false],
        'recipient_address' => [19.9, 25.2, 70.6, 10, false],
        'recipient_contact' => [21.9, 41.2, 33.2, 10, false],
        'recipient_phone' => [55.1, 41.2, 33.2, 10, false],
        'sender' => [101.5, 25.5, 60.9, 10, false],
        'company_address' => [101.5, 29.9, 60.9, 10, false],
        'company_city' => [101.5, 34.3, 60.9, 10, false],
        'company_phone' => [109.3, 41.2, 52.6, 10, false],
        'origin' => [167.9, 35.7, 22.1, 10, false],
        'quantity' => [15.2, 55.7, 16.6, 11, false],
        'weight' => [36.0, 55.7, 16.6, 11, false],
        'item_type' => [53.1, 64.2, 16.0, 10, false],
        'item_detail' => [69.1, 64.2, 24.0, 10, false],
        'date' => [183.2, 88.5, 22.1, 9, false],
    ];

    public function run(): void
    {
        // 1. Default semua ekspedisi
        $this->template(null, 'form', false, [
            'paper' => 'Custom', 'orientation' => 'landscape', 'width_mm' => 230, 'height_mm' => 100,
        ], self::REX_FORM);
        $this->template(null, 'label', false, PrintTemplate::blank('label')->only(['paper', 'orientation', 'width_mm', 'height_mm']));

        // 2. Per ekspedisi
        if ($tiki = $this->expedition('TIKI')) {
            $this->template($tiki->id, 'form', false, [
                'paper' => 'Custom', 'orientation' => 'landscape', 'width_mm' => 210, 'height_mm' => 103,
            ], self::TIKI_FORM);
        }
        if ($jne = $this->expedition('JNE')) {
            $this->template($jne->id, 'label', false, [
                'paper' => 'A5', 'orientation' => 'landscape', 'offset_x' => 1.5, 'offset_y' => -1.0, 'with_captions' => true,
            ]);
        }
        if ($jnt = $this->expedition('J&T')) {
            $this->template($jnt->id, 'envelope', false, [
                'paper' => 'Custom', 'orientation' => 'landscape', 'width_mm' => 230, 'height_mm' => 110,
            ]);
        }

        // 3. Antar Langsung (tanpa ekspedisi)
        $this->template(null, 'form', true, ['paper' => 'A5', 'orientation' => 'landscape', 'with_captions' => true]);
        $this->template(null, 'label', true, [
            'paper' => 'Custom', 'orientation' => 'portrait', 'width_mm' => 100, 'height_mm' => 50,
        ], extra: ['expedition' => [56, 2.5, 40, 8, true]]);

        $this->command?->info('Template Cetak contoh siap (default, per ekspedisi, antar langsung).');
    }

    private function expedition(string $namePrefix): ?Expedition
    {
        $expedition = Expedition::whereLike('name', $namePrefix.'%')->first();

        if (! $expedition) {
            $this->command?->warn("Ekspedisi {$namePrefix} tidak ditemukan, template-nya dilewati.");
        }

        return $expedition;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, array>|null  $positions  tanpa nilai = tata letak bawaan; dengan nilai = hanya isian yang tercantum menyala
     * @param  array<string, array>  $extra  isian tambahan yang dinyalakan di atas tata letak bawaan
     */
    private function template(?int $expeditionId, string $type, bool $forDirect, array $attributes, ?array $positions = null, array $extra = []): void
    {
        $fields = [];
        foreach (PrintTemplate::layout($type) as $key => [$x, $y, $w, $size, $bold, $defaultOn]) {
            $p = $positions[$key] ?? $extra[$key] ?? null;

            $fields[$key] = $p
                ? ['on' => true, 'x' => $p[0], 'y' => $p[1], 'w' => $p[2], 'size' => $p[3], 'bold' => $p[4]]
                : ['on' => $positions === null ? $defaultOn : false, 'x' => $x, 'y' => $y, 'w' => $w, 'size' => $size, 'bold' => $bold];
        }

        PrintTemplate::firstOrCreate(
            ['expedition_id' => $expeditionId, 'for_direct' => $forDirect, 'type' => $type],
            $attributes + ['offset_x' => 0, 'offset_y' => 0, 'with_captions' => false, 'fields' => $fields],
        );
    }
}
