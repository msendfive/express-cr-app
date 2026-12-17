<?php

namespace Database\Seeders;

use App\Models\{ActivityLog, CompanyProfile, Contact, Currency, Expedition, InvoiceConfirmation, Sender, Shipment, User};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * Log Aktivitas contoh. Saat seeding, aplikasi sengaja tidak mencatat log otomatis (konsol dilewati),
 * jadi halaman Log Aktivitas diisi di sini. Cakupan:
 *  - semua jenis kejadian: Dibuat, Diubah (dengan rincian lama → baru), Dihapus, Diposting, Dibatalkan,
 *    Masuk, Keluar, Ganti password, Pengaturan
 *  - semua jenis objek: Pengiriman, Kontak, Ekspedisi, Pengirim, Mata Uang, Pengguna, Perusahaan, Konfirmasi Tagihan
 *  - beberapa pengguna, rentang waktu 1 jam sampai 20 hari (filter bawaan halaman = 7 hari terakhir)
 *
 * Baris contoh ditandai alamat IP dokumentasi (192.0.2.x, tidak dipakai jaringan nyata);
 * hanya dibuat sekali. Subjek yang sudah tidak ada (mis. konfirmasi yang dibatalkan) dicatat lewat label saja.
 */
class DemoActivityLogSeeder extends Seeder
{
    private const IPS = ['192.0.2.10', '192.0.2.11'];

    public function run(): void
    {
        if (ActivityLog::whereIn('ip_address', self::IPS)->exists()) {
            $this->command?->info('Log aktivitas contoh sudah ada, dilewati.');

            return;
        }

        $admin = User::where('username', 'ADMIN')->firstOrFail();
        $eks = User::where('username', 'EKS1')->first() ?? $admin;
        $fin = User::where('username', 'FIN1')->first() ?? $admin;

        $draft = Shipment::where('status', 'draft')->orderBy('id')->first();
        $archived = Shipment::onlyTrashed()->orderBy('id')->first();
        $confirmation = InvoiceConfirmation::latest('id')->first();
        $contact = Contact::where('code', '000008')->first();
        $expedition = Expedition::where('code', '005')->first();
        $sender = Sender::where('code', 'P01')->first();
        $usd = Currency::where('code', 'USD')->first();
        $child = CompanyProfile::where('is_parent', false)->where('is_active', true)->orderBy('id')->first();
        $newUser = User::where('username', 'PRN1')->first();

        $at = fn (int $daysAgo, int $hour, int $minute = 0) => now()->subDays($daysAgo)->setTime($hour, $minute);
        $ghost = fn (string $type, string $label) => ['type' => $type, 'label' => $label];

        // [waktu, pengguna, kejadian, subjek (Model | ['type','label'] | null), keterangan, rincian]
        $rows = [
            [$at(20, 9), $admin, 'settings_updated', null, 'Pengaturan diubah', ['origin_code' => 'BDO', 'default_paper' => 'A4']],
            [$at(10, 9), $admin, 'login', null, 'Administrator masuk', []],
            [$at(6, 8, 1), $admin, 'login', null, 'Administrator masuk', []],
            [$at(6, 8, 20), $admin, 'created', $contact, 'Kontak '.$contact?->code.' dibuat', ['attributes' => ['code' => '000008', 'name' => 'GLOBAL IMPORTS LLC', 'area' => 'international']]],
            [$at(6, 8, 35), $admin, 'created', $expedition, 'Ekspedisi '.$expedition?->code.' dibuat', ['attributes' => ['code' => '005', 'name' => 'DHL', 'payment_method' => 'credit']]],
            [$at(6, 9), $admin, 'created', $sender, 'Pengirim '.$sender?->code.' dibuat', ['attributes' => ['code' => 'P01', 'name' => 'HENDRA WIJAYA', 'is_personal' => true]]],
            [$at(5, 9, 5), $eks, 'login', null, 'Rudi Hartono masuk', []],
            [$at(5, 9, 40), $eks, 'created', $draft, 'Pengiriman '.$draft?->transaction_no.' dibuat', ['attributes' => ['tracking_no' => $draft?->tracking_no, 'status' => 'draft', 'quantity' => 1]]],
            [$at(5, 10, 10), $eks, 'updated', $draft, 'Pengiriman '.$draft?->transaction_no.' diubah', ['old' => ['status' => 'draft', 'quantity' => 1], 'new' => ['status' => 'sent', 'quantity' => 2]]],
            [$at(5, 11), $eks, 'updated', $contact, 'Kontak '.$contact?->code.' diubah', ['old' => ['phone' => '+1 213 555 0100'], 'new' => ['phone' => '+1 213 555 0199']]],
            [$at(4, 14), $admin, 'settings_updated', null, 'Pengaturan diubah', ['origin_code' => 'BDO', 'default_paper' => 'A4']],
            [$at(4, 14, 30), $admin, 'settings_updated', null, 'Template cetak Label JNE disimpan', ['expedition' => '002', 'type' => 'label']],
            [$at(4, 15), $admin, 'updated', $usd, 'Mata Uang '.$usd?->code.' diubah', ['old' => ['bank_rate' => '16200.0000', 'tax_rate' => '16150.0000'], 'new' => ['bank_rate' => '16250.0000', 'tax_rate' => '16200.0000']]],
            [$at(4, 15, 30), $admin, 'created', $child, 'Perusahaan '.$child?->name.' dibuat', ['attributes' => ['name' => $child?->name, 'is_parent' => false]]],
            [$at(4, 16), $admin, 'updated', $child, 'Perusahaan '.$child?->name.' diubah', ['old' => ['origin_code' => null], 'new' => ['origin_code' => $child?->origin_code]]],
            [$at(3, 11, 15), $fin, 'login', null, 'Sari Keuangan masuk', []],
            [$at(3, 11, 45), $fin, 'posted', $confirmation, 'Konfirmasi tagihan '.$confirmation?->confirmation_no.' diposting', ['total_amount' => $confirmation?->total_amount]],
            [$at(3, 16), $fin, 'canceled', $ghost('InvoiceConfirmation', 'INV/26/11/000099'), 'Konfirmasi tagihan INV/26/11/000099 dibatalkan', []],
            [$at(2, 9), $admin, 'created', $newUser, 'Pengguna '.$newUser?->username.' dibuat', ['attributes' => ['username' => 'PRN1', 'name' => $newUser?->name, 'is_active' => true]]],
            [$at(2, 9, 20), $admin, 'updated', $eks, 'Pengguna '.$eks->username.' diubah', ['old' => ['is_active' => false], 'new' => ['is_active' => true]]],
            [$at(2, 16, 20), $eks, 'deleted', $archived, 'Pengiriman '.$archived?->transaction_no.' dihapus', []],
            [$at(1, 9), $eks, 'password_changed', null, 'Rudi Hartono mengganti password', []],
            [$at(1, 10), $admin, 'deleted', $ghost('Sender', '008'), 'Pengirim 008 dihapus', []],
            [$at(1, 17, 5), $eks, 'logout', null, 'Rudi Hartono keluar', []],
            [now()->subHour(), $admin, 'logout', null, 'Administrator keluar', []],
        ];

        foreach ($rows as $k => [$when, $user, $event, $subject, $description, $properties]) {
            $isModel = $subject instanceof Model;

            ActivityLog::create([
                'user_id' => $user->id,
                'event' => $event,
                'subject_type' => $isModel ? class_basename($subject) : ($subject['type'] ?? null),
                'subject_id' => $isModel ? $subject->getKey() : null,
                'subject_label' => $isModel ? ActivityLog::labelFor($subject) : ($subject['label'] ?? null),
                'description' => mb_substr($description, 0, 255),
                'properties' => $properties ?: null,
                'ip_address' => self::IPS[$k % 2],
                'created_at' => $when,
            ]);
        }
    }
}
