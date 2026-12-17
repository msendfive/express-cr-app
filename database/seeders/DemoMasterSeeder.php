<?php

namespace Database\Seeders;

use App\Models\{CompanyProfile, Contact, Currency, Expedition, Sender, Setting, User};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * Data master contoh. Cakupan:
 *  - Perusahaan: induk + anak aktif (kode asal sendiri / mengikuti Pengaturan) + anak nonaktif
 *  - Pengaturan: kode asal, kertas bawaan, keterangan pembaruan kurs (berhasil dan gagal)
 *  - Mata Uang: kurs terisi, satu nonaktif
 *  - Pengirim: induk, anak, PRIBADI (tanpa perusahaan, bawa alamat sendiri), nonaktif
 *  - Ekspedisi: URL lacak dua jenis ({resi} dan tempel manual), tanpa URL, mata uang USD, nonaktif
 *  - Kontak: domestik, internasional, tanpa pengirim, nonaktif
 *
 * Aman diulang: memakai firstOrCreate, kolom induk yang sudah Anda isi tidak ditimpa.
 */
class DemoMasterSeeder extends Seeder
{
    private ?int $adminId = null;

    public function run(): void
    {
        $this->adminId = User::where('username', 'ADMIN')->value('id');

        $this->settings();
        $companies = $this->companies();
        $this->currencies();
        $this->senders($companies);
        $this->expeditions();
        $this->contacts();
    }

    /** Buat bila belum ada (kunci pencarian $key); created_by/updated_by diisi ADMIN agar kolom audit terisi. */
    private function make(string $model, array $key, array $values): Model
    {
        return Model::unguarded(fn () => $model::firstOrCreate($key, $values + [
            'created_by' => $this->adminId, 'updated_by' => $this->adminId,
        ]));
    }

    /** Isi hanya kolom yang masih kosong, supaya perubahan manual tidak tertimpa. */
    private function fillBlank(Model $model, array $data): void
    {
        $model->forceFill(collect($data)->filter(fn ($value, $key) => blank($model->getAttribute($key)))->all());

        if ($model->isDirty()) {
            $model->save();
        }
    }

    private function settings(): void
    {
        Setting::firstOrCreate(['key' => 'origin_code'], ['value' => 'BDO']);
        Setting::firstOrCreate(['key' => 'default_paper'], ['value' => 'A4']);

        // Keterangan pembaruan kurs (biasanya diisi tombol "Perbarui Kurs Sekarang"), tampil di halaman Mata Uang.
        $info = [
            'rates.bank.updated_at' => now()->subHours(6)->toIso8601String(),
            'rates.bank.info' => 'Kurs tengah transaksi Bank Indonesia (data contoh)',
            'rates.bank.error' => '',
            'rates.tax.updated_at' => now()->subDays(3)->toIso8601String(),
            'rates.tax.info' => 'KMK Menteri Keuangan minggu berjalan (data contoh)',
            'rates.tax.error' => 'Halaman kurs pajak tidak dapat dibuka (contoh pesan gagal)',
        ];
        foreach ($info as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    /** @return array<string, CompanyProfile> kunci: parent, GAS, AKL, PKL */
    private function companies(): array
    {
        $parent = CompanyProfile::induk();

        $this->fillBlank($parent, [
            'code' => 'GAP', 'contact_person' => 'Budi Santoso',
            'address' => 'Jl. Soekarno-Hatta No. 123', 'city' => 'Bandung', 'province' => 'Jawa Barat',
            'country' => 'Indonesia', 'postal_code' => '40286', 'phone' => '022-7300123', 'fax' => '022-7300124',
            'email' => 'info@gajahangkasa.example', 'website' => 'www.gajahangkasa.example',
            'npwp' => '01.234.567.8-423.000', 'nppkp' => 'S-123/PKP/KPP.0423/2020', 'pkp_date' => '2020-01-15',
        ]);

        $children = [
            // Anak aktif dengan kode asal sendiri (kop & kode asal cetak mengikuti perusahaan ini).
            'GAS' => [
                'name' => 'PT. Gajah Agro Sentosa', 'contact_person' => 'Ani Wijaya', 'address' => 'Jl. Raya Cibabat No. 8',
                'city' => 'Cimahi', 'province' => 'Jawa Barat', 'country' => 'Indonesia', 'postal_code' => '40513',
                'phone' => '022-6650001', 'email' => 'info@gajahagro.example', 'origin_code' => 'CMI', 'is_active' => true,
            ],
            // Anak aktif tanpa kode asal: memakai kode asal bawaan di Pengaturan.
            'AKL' => [
                'name' => 'CV. Angkasa Logistik', 'contact_person' => 'Budi Gunawan', 'address' => 'Jl. Gudang Selatan No. 21',
                'city' => 'Bandung', 'province' => 'Jawa Barat', 'country' => 'Indonesia', 'postal_code' => '40285',
                'phone' => '022-7300555', 'email' => 'gudang@angkasalogistik.example', 'origin_code' => null, 'is_active' => true,
            ],
            // Anak nonaktif: tidak muncul sebagai pilihan baru.
            'PKL' => [
                'name' => 'PT. Perkasa Kencana Lama', 'contact_person' => null, 'address' => 'Jl. Lama No. 1',
                'city' => 'Bandung', 'province' => 'Jawa Barat', 'country' => 'Indonesia', 'postal_code' => '40111',
                'phone' => null, 'email' => null, 'origin_code' => null, 'is_active' => false,
            ],
        ];

        $out = ['parent' => $parent];
        foreach ($children as $code => $attrs) {
            $out[$code] = CompanyProfile::firstOrCreate(['name' => $attrs['name']], $attrs + ['code' => $code, 'is_parent' => false]);
        }

        return $out;
    }

    private function currencies(): void
    {
        // Rupiah per 1 satuan (kurs pajak sedikit di bawah kurs bank).
        $rates = ['USD' => 16250, 'EUR' => 17600, 'SGD' => 12100, 'JPY' => 108, 'AUD' => 10700];

        foreach (Currency::whereIn('code', array_keys($rates))->get() as $currency) {
            if ((float) $currency->bank_rate === 0.0) {
                $currency->forceFill([
                    'bank_rate' => $rates[$currency->code], 'tax_rate' => $rates[$currency->code] - 50,
                    'created_by' => $currency->created_by ?? $this->adminId, 'updated_by' => $this->adminId,
                ])->save();
            }
        }

        // Mata uang nonaktif.
        $this->make(Currency::class, ['code' => 'MYR'], [
            'name' => 'Ringgit Malaysia', 'bank_rate' => 3450, 'tax_rate' => 3400, 'is_active' => false,
        ]);
    }

    /** @param array<string, CompanyProfile> $companies */
    private function senders(array $companies): void
    {
        $rows = [
            ['001', 'NAMA/MKT', 'parent'], ['002', 'FILLY/MKT', 'parent'], ['003', 'NELLY/MKT', 'parent'], ['004', 'SUKSES/MKT', 'parent'],
            ['006', 'ANI/PRODUKSI', 'GAS'], ['007', 'BUDI/GUDANG', 'AKL'],
        ];

        foreach ($rows as [$code, $name, $company]) {
            $this->make(Sender::class, ['code' => $code], [
                'name' => $name, 'is_active' => true, 'company_id' => $companies[$company]->id,
            ]);
        }

        // Nonaktif: tidak bisa dipilih di pengiriman baru.
        $this->make(Sender::class, ['code' => '005'], [
            'name' => 'LAMA/MKT', 'is_active' => false, 'company_id' => $companies['parent']->id,
        ]);

        // Pribadi: perseorangan tanpa perusahaan, membawa alamat/telepon sendiri sebagai kop cetak.
        $this->make(Sender::class, ['code' => 'P01'], [
            'name' => 'HENDRA WIJAYA', 'is_active' => true, 'company_id' => null, 'is_personal' => true,
            'address' => 'Jl. Melati No. 5', 'city' => 'Cimahi', 'phone' => '0812-0000-1111',
        ]);
    }

    private function expeditions(): void
    {
        $idr = Currency::where('code', 'IDR')->value('id');
        $usd = Currency::where('code', 'USD')->value('id');

        $common = ['city' => 'Bandung', 'province' => 'Jawa Barat', 'country' => 'Indonesia', 'currency_id' => $idr, 'is_active' => true];

        $rows = [
            // URL tanpa {resi}: No. Resi disalin otomatis saat Lacak diklik, lalu ditempel (Ctrl+V).
            '001' => ['name' => 'TIKI', 'account_no' => 'ACC-TIKI-001', 'contact_name' => 'Rina (CS TIKI)', 'address' => 'Jl. Asia Afrika No. 55', 'postal_code' => '40111', 'phone' => '022-1111111', 'fax' => '022-1111112', 'email' => 'cs@tiki.example', 'website' => 'www.tiki.example', 'tracking_url' => 'https://tiki.id/id/track', 'payment_method' => 'credit'],
            '002' => ['name' => 'JNE', 'account_no' => 'ACC-JNE-002', 'contact_name' => 'Andi (CS JNE)', 'address' => 'Jl. Braga No. 12', 'postal_code' => '40111', 'phone' => '022-2222222', 'fax' => '022-2222223', 'email' => 'cs@jne.example', 'website' => 'www.jne.example', 'tracking_url' => 'https://www.jne.co.id/id/tracking/trace', 'payment_method' => 'credit'],
            '003' => ['name' => 'J&T', 'account_no' => 'ACC-JNT-003', 'contact_name' => 'Dewi (CS J&T)', 'address' => 'Jl. Buah Batu No. 301', 'postal_code' => '40265', 'phone' => '022-3333333', 'fax' => '022-3333334', 'email' => 'cs@jnt.example', 'website' => 'www.jnt.example', 'tracking_url' => 'https://jet.co.id/index/query/gzquery.html', 'payment_method' => 'cash'],
            // Tanpa URL lacak: tombol Lacak tidak muncul.
            '004' => ['name' => 'SICEPAT', 'account_no' => 'ACC-SCP-004', 'contact_name' => 'Joko (CS SiCepat)', 'address' => 'Jl. Cihampelas No. 77', 'postal_code' => '40131', 'phone' => '022-4444444', 'fax' => '022-4444445', 'email' => 'cs@sicepat.example', 'website' => 'www.sicepat.example', 'tracking_url' => null, 'payment_method' => 'credit'],
            // URL dengan {resi}: langsung membuka halaman hasil lacak. Mata uang USD untuk kiriman internasional.
            '005' => ['name' => 'DHL', 'account_no' => 'ACC-DHL-005', 'contact_name' => 'Maya (Account DHL)', 'address' => 'Jl. Gatot Subroto Kav. 5', 'city' => 'Jakarta', 'province' => 'DKI Jakarta', 'postal_code' => '12930', 'phone' => '021-5555555', 'fax' => '021-5555556', 'email' => 'id.support@dhl.example', 'website' => 'www.dhl.example', 'tracking_url' => 'https://www.dhl.com/id-en/home/tracking.html?tracking-id={resi}', 'currency_id' => $usd, 'payment_method' => 'credit'],
            // Nonaktif: tidak bisa dipilih di pengiriman baru.
            '006' => ['name' => 'POS INDONESIA', 'account_no' => 'ACC-POS-006', 'contact_name' => 'Hendra', 'address' => 'Jl. Banda No. 30', 'postal_code' => '40115', 'phone' => '022-6666666', 'fax' => '022-6666667', 'email' => 'cs@pos.example', 'website' => 'www.pos.example', 'tracking_url' => 'https://www.posindonesia.co.id/id/tracking', 'payment_method' => 'cash', 'is_active' => false],
        ];

        foreach ($rows as $code => $attrs) {
            $this->make(Expedition::class, ['code' => $code], $attrs + $common);
        }
    }

    private function contacts(): void
    {
        $sender = fn (?string $code) => $code ? Sender::where('code', $code)->value('id') : null;

        $rows = [
            ['000001', 'JKT', 'BPK. WAWAN', 'Wawan', 'Jl. Sudirman No. 10', 'Jakarta', 'DKI Jakarta', 'Indonesia', '10110', '081200000001', '021-5550011', 'wawan@contoh.example', 'www.wawan.example', '001', 'domestic', true],
            ['000002', 'SBY', 'YANI TEXTILE', 'Ibu Yani', 'Jl. Tunjungan No. 25', 'Surabaya', 'Jawa Timur', 'Indonesia', '60275', '031-5550002', '031-5550012', 'yani@yanitextile.example', 'www.yanitextile.example', '004', 'domestic', true],
            ['000003', 'SMG', 'DWI ABADI', 'Dwi', 'Jl. Pemuda No. 7', 'Semarang', 'Jawa Tengah', 'Indonesia', '50241', '024-5550003', '024-5550013', 'dwi@dwiabadi.example', 'www.dwiabadi.example', '003', 'domestic', true],
            ['000004', 'MDN', 'CV. MAJU JAYA', 'Pak Budi', 'Jl. Gatot Subroto No. 88', 'Medan', 'Sumatera Utara', 'Indonesia', '20112', '061-5550004', '061-5550014', 'budi@majujaya.example', 'www.majujaya.example', '002', 'domestic', true],
            ['000005', 'SIN', 'ABC TRADING PTE LTD', 'Mr. Tan', '12 Robinson Road', 'Singapore', null, 'Singapore', '068914', '+65 5550005', '+65 5550015', 'tan@abctrading.example', 'www.abctrading.example', '001', 'international', true],
            // Nonaktif: tidak bisa dipilih di pengiriman baru.
            ['000006', 'BDG', 'PT. SUMBER REZEKI', 'Pak Hasan', 'Jl. Kopo No. 90', 'Bandung', 'Jawa Barat', 'Indonesia', '40228', '022-5550016', '022-5550017', 'hasan@sumberrezeki.example', 'www.sumberrezeki.example', '001', 'domestic', false],
            // Tanpa pengirim bawaan.
            ['000007', 'MLG', 'TOKO BERKAH MALANG', 'Ibu Siti', 'Jl. Ijen No. 14', 'Malang', 'Jawa Timur', 'Indonesia', '65119', '0341-5550018', null, 'siti@berkah.example', null, null, 'domestic', true],
            ['000008', 'LAX', 'GLOBAL IMPORTS LLC', 'Ms. Carter', '500 Market Street, Suite 12', 'Los Angeles', 'California', 'United States', '90012', '+1 213 555 0100', '+1 213 555 0101', 'carter@globalimports.example', 'www.globalimports.example', '001', 'international', true],
            // Kontak milik pengirim anak perusahaan dan pengirim pribadi.
            ['000009', 'BGR', 'PT. TANI MAKMUR', 'Pak Teguh', 'Jl. Pajajaran No. 45', 'Bogor', 'Jawa Barat', 'Indonesia', '16143', '0251-5550019', null, 'teguh@tanimakmur.example', null, '006', 'domestic', true],
            ['000010', 'YOG', 'IBU RATNA', 'Ratna', 'Jl. Malioboro No. 3', 'Yogyakarta', 'DI Yogyakarta', 'Indonesia', '55213', '0274-5550020', null, null, null, 'P01', 'domestic', true],
        ];

        foreach ($rows as [$code, $dest, $name, $pic, $address, $city, $province, $country, $postal, $phone, $fax, $email, $website, $senderCode, $area, $active]) {
            $this->make(Contact::class, ['code' => $code], [
                'destination_code' => $dest, 'name' => $name, 'contact_name' => $pic, 'address' => $address,
                'city' => $city, 'province' => $province, 'country' => $country, 'postal_code' => $postal,
                'phone' => $phone, 'fax' => $fax, 'email' => $email, 'website' => $website,
                'sender_id' => $sender($senderCode), 'area' => $area, 'is_active' => $active,
            ]);
        }
    }
}
