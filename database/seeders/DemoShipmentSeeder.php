<?php

namespace Database\Seeders;

use App\Models\{Contact, Expedition, PrintLog, Sender, Shipment, User};
use App\Services\TransactionNumberGenerator;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Pengiriman contoh (kira-kira 60 hari ke belakang sampai hari ini). Cakupan:
 *  - status Draft dan Terkirim (status Terkonfirmasi datang dari DemoInvoiceSeeder)
 *  - via ekspedisi (5 ekspedisi, domestik dan internasional) dan ANTAR LANGSUNG (tanpa ekspedisi/resi)
 *  - pengirim induk, anak perusahaan, dan PRIBADI (filter perusahaan, laporan, kop cetak)
 *  - jenis barang Paket/Dokumen, catatan, berat dan jumlah beragam, tanggal hari ini sampai 2 bulan lalu
 *  - resi yang sama di dua ekspedisi (pilihan ekspedisi di Konfirmasi Tagihan)
 *  - satu kiriman terhapus (arsip) di ekspedisi nonaktif: dipakai menguji hapus ekspedisi
 *  - riwayat cetak (formulir/label/amplop)
 *
 * Hanya dibuat sekali (ditandai resi berawalan "DEMO-"); menjalankan ulang tidak menggandakan.
 */
class DemoShipmentSeeder extends Seeder
{
    public const MARK = 'DEMO-';

    public function run(TransactionNumberGenerator $numbers): void
    {
        if (Shipment::withTrashed()->where('tracking_no', 'like', self::MARK.'%')->exists()) {
            $this->command?->info('Pengiriman contoh sudah ada, dilewati.');

            return;
        }

        $admin = User::where('username', 'ADMIN')->firstOrFail();
        $eks = User::where('username', 'EKS1')->first() ?? $admin;

        $contacts = Contact::get()->keyBy('code');
        $senders = Sender::get()->keyBy('code');
        $expeditions = Expedition::get()->keyBy('code');
        $need = fn ($list, string $code, string $what) => $list[$code]
            ?? throw new RuntimeException("{$what} {$code} tidak ditemukan. Jalankan DemoMasterSeeder dulu.");

        // [hari lalu, kontak, ekspedisi (null = antar langsung), pengirim (null = bawaan kontak), status, jenis, keterangan, jumlah, kg, catatan]
        $plan = [
            [58, '000001', '001', null, 'sent', 'package', 'Sample kain / garmen', 2, 3.5, null],
            [52, '000002', '004', null, 'sent', 'package', 'Spare part mesin', 1, 12.0, 'Barang mudah pecah'],
            [47, '000003', '003', null, 'sent', 'document', 'Dokumen kontrak', 1, 0.3, null],
            [41, '000004', '002', null, 'sent', 'package', 'Kemasan produk', 4, 18.75, 'Hubungi penerima sebelum kirim'],
            [36, '000005', '005', null, 'sent', 'package', 'Sample garmen untuk ekspor', 2, 6.2, null],
            [33, '000009', '001', '006', 'sent', 'package', 'Bibit dan pupuk sample', 3, 9.5, null],
            [29, '000007', '002', null, 'sent', 'package', 'Katalog & brosur', 2, 4.0, 'Mohon kirim sebelum jam 15.00'],
            [26, '000002', null, null, 'sent', 'package', 'Barang dititip lewat travel', 1, 5.0, 'Antar langsung Bandung–Surabaya'],
            [22, '000008', '005', null, 'sent', 'document', 'Dokumen ekspor (invoice & packing list)', 1, 0.8, null],
            [19, '000003', '003', '007', 'sent', 'package', 'Suku cadang gudang', 2, 7.25, null],
            [16, '000010', '002', 'P01', 'sent', 'package', 'Kiriman pribadi', 1, 2.0, null],
            [13, '000001', '004', null, 'sent', 'document', 'Dokumen kontrak & invoice', 1, 0.4, 'Minta tanda terima bertanda tangan'],
            [11, '000007', null, 'P01', 'sent', 'package', 'Oleh-oleh keluarga', 1, 3.0, null],
            [9, '000002', '001', null, 'sent', 'package', 'Sample kain / garmen', 3, 8.75, null],
            [8, '000005', '005', '006', 'draft', 'package', 'Sample produk agro', 1, 4.5, 'Menunggu kemasan dari gudang'],
            [6, '000003', '003', null, 'sent', 'package', 'Spare part mesin', 1, 11.0, null],
            [5, '000004', null, null, 'draft', 'package', 'Barang diantar sopir perusahaan', 2, 14.0, 'Jadwal belum pasti'],
            [4, '000001', '002', null, 'sent', 'package', 'Kemasan produk', 5, 21.5, null],
            [3, '000008', '005', null, 'sent', 'document', 'Dokumen sertifikat asal', 1, 0.5, null],
            [3, '000002', '004', '007', 'draft', 'package', 'Katalog & brosur', 2, 3.25, null],
            [2, '000007', '001', null, 'sent', 'package', 'Sample kain / garmen', 1, 2.75, null],
            [2, '000001', '001', 'P01', 'sent', 'package', 'Kiriman pribadi', 1, 1.5, null],
            [1, '000003', null, '006', 'sent', 'package', 'Bibit sample antar langsung', 2, 6.0, null],
            [1, '000004', '003', null, 'draft', 'package', 'Kemasan produk', 3, 10.0, null],
            [0, '000002', '002', null, 'sent', 'package', 'Sample garmen', 2, 5.5, null],
            [0, '000001', '004', null, 'sent', 'document', 'Dokumen kontrak', 1, 0.3, null],
            [0, '000005', '005', null, 'draft', 'package', 'Sample produk untuk pameran', 4, 13.0, 'Sertakan packing list'],
            [0, '000007', null, null, 'sent', 'package', 'Barang diantar langsung', 1, 4.0, null],
            // Resi yang sama di dua ekspedisi (diizinkan): memunculkan pilihan di Konfirmasi Tagihan.
            [2, '000003', '001', null, 'sent', 'package', 'Resi kembar untuk uji pilihan ekspedisi', 1, 2.5, null, 'DUP-0001'],
            [2, '000004', '002', null, 'sent', 'package', 'Resi kembar untuk uji pilihan ekspedisi', 1, 2.5, null, 'DUP-0001'],
        ];

        // Dibuat dari yang paling lama supaya nomor transaksi berurutan mengikuti tanggal.
        usort($plan, fn ($a, $b) => $b[0] <=> $a[0]);

        foreach ($plan as $i => $row) {
            [$ago, $contactCode, $carrierCode, $senderCode, $status, $itemType, $detail, $qty, $kg, $note] = $row;
            $n = $i + 1;

            $contact = $need($contacts, $contactCode, 'Kontak');
            $carrier = $carrierCode ? $need($expeditions, $carrierCode, 'Ekspedisi') : null;
            $sender = $senderCode ? $need($senders, $senderCode, 'Pengirim') : ($contact->sender ?? $need($senders, '001', 'Pengirim'));
            $date = $ago === 0
                ? now()->subMinutes(15 * ($n % 8 + 1))
                : now()->subDays($ago)->setTime(8 + $n % 9, ($n * 7) % 60);
            $author = $n % 3 === 0 ? $eks : $admin;

            $shipment = $this->create($numbers, [
                'date' => $date, 'contact' => $contact, 'carrier' => $carrier, 'sender' => $sender,
                'tracking' => $carrier ? self::MARK.($row[10] ?? sprintf('%s-%04d', $carrier->code, $n)) : null,
                'status' => $status, 'item_type' => $itemType, 'detail' => $detail, 'qty' => $qty, 'kg' => $kg, 'note' => $note,
                'created_by' => $author->id, 'updated_by' => $n % 4 === 0 ? $admin->id : $author->id,
            ]);

            $this->printLogs($shipment, $n, $author);
        }

        // Kiriman terhapus (arsip) di ekspedisi nonaktif: tetap menahan ekspedisinya sampai dibersihkan lewat Hapus Ekspedisi.
        $pos = $expeditions['006'] ?? null;
        if ($pos) {
            $this->create($numbers, [
                'date' => now()->subDays(20), 'contact' => $need($contacts, '000001', 'Kontak'), 'carrier' => $pos,
                'sender' => $need($senders, '001', 'Pengirim'), 'tracking' => self::MARK.'006-ARSIP', 'status' => 'sent',
                'item_type' => 'package', 'detail' => 'Kiriman lama yang sudah dihapus', 'qty' => 1, 'kg' => 1.0, 'note' => null,
                'created_by' => $admin->id, 'updated_by' => $admin->id,
            ])->delete();
        }
    }

    /** @param array<string, mixed> $a */
    private function create(TransactionNumberGenerator $numbers, array $a): Shipment
    {
        /** @var Contact $c */
        $c = $a['contact'];
        $carrier = $a['carrier'];

        return Shipment::unguarded(fn () => Shipment::create([
            'transaction_no' => $numbers->next('EXP', $a['date']),
            'transaction_date' => $a['date']->toDateString(),
            'service_type' => $c->area->value,
            'contact_id' => $c->id,
            'recipient_name' => $c->name,
            'recipient_address' => trim("{$c->address}, {$c->city}, {$c->country}", ', '),
            'recipient_phone' => $c->phone,
            'recipient_email' => $c->email,
            'recipient_contact' => $c->contact_name,
            'sender_id' => $a['sender']->id,
            'delivery_mode' => $carrier ? 'expedition' : 'direct',
            'expedition_id' => $carrier?->id,
            'tracking_no' => $a['tracking'],
            'payment_method' => $carrier ? $carrier->payment_method->value : 'cash',
            'item_type' => $a['item_type'],
            'item_detail' => $a['detail'],
            'quantity' => $a['qty'],
            'weight_kg' => $a['kg'],
            'note' => $a['note'],
            'status' => $a['status'],
            'created_by' => $a['created_by'],
            'updated_by' => $a['updated_by'],
            'created_at' => $a['date'],
            'updated_at' => $a['date'],
        ]));
    }

    /** Riwayat cetak: kiriman bukan draft dicetak 1-3 jenis dokumen. */
    private function printLogs(Shipment $shipment, int $n, User $by): void
    {
        if ($shipment->status->value === 'draft') {
            return;
        }

        foreach (array_slice(['label', 'form', 'envelope'], 0, 1 + $n % 3) as $k => $type) {
            PrintLog::create([
                'shipment_id' => $shipment->id, 'type' => $type, 'printed_by' => $by->id,
                'printed_at' => $shipment->created_at->copy()->addMinutes(5 + $k * 3),
            ]);
        }
    }
}
