<?php

namespace Database\Seeders;

use App\Enums\ShipmentStatus;
use App\Models\{Expedition, InvoiceConfirmation, Shipment, User};
use App\Services\InvoiceConfirmationService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Konfirmasi Tagihan contoh: 4 konfirmasi untuk 4 ekspedisi, tanggal dan pemosting berbeda.
 * Lewat service yang sama dengan layar aplikasi, jadi kiriman otomatis berstatus Terkonfirmasi (terkunci).
 *
 * Sengaja disisakan: kiriman "Terkirim" di tiap ekspedisi (untuk mencoba daftar sementara), resi kembar
 * DEMO-DUP-0001 (pilihan ekspedisi), dan kiriman Draft. Antar langsung tidak pernah ikut (tidak ada tagihan ekspedisi).
 *
 * Hanya dibuat sekali: dilewati bila sudah ada konfirmasi tagihan apa pun.
 */
class DemoInvoiceSeeder extends Seeder
{
    /** kode ekspedisi => jumlah kiriman yang dikonfirmasi */
    private const PLAN = ['001' => 3, '002' => 2, '003' => 2, '005' => 2];

    public function run(InvoiceConfirmationService $invoices): void
    {
        if (InvoiceConfirmation::exists()) {
            $this->command?->info('Konfirmasi tagihan sudah ada, dilewati.');

            return;
        }

        $admin = User::where('username', 'ADMIN')->firstOrFail();
        $fin = User::where('username', 'FIN1')->first() ?? $admin;

        $k = 0;
        foreach (self::PLAN as $code => $take) {
            $expedition = Expedition::where('code', $code)->first();
            if (! $expedition) {
                continue;
            }

            $rows = Shipment::where('expedition_id', $expedition->id)
                ->where('status', ShipmentStatus::Sent->value)
                ->where('tracking_no', 'not like', DemoShipmentSeeder::MARK.'DUP-%')
                ->orderBy('transaction_date')->orderBy('id')
                ->get();

            // Sisakan minimal satu kiriman "Terkirim" per ekspedisi.
            $picked = $rows->take(min($take, max(0, $rows->count() - 1)));
            if ($picked->isEmpty()) {
                continue;
            }

            $amounts = $picked->mapWithKeys(fn (Shipment $s) => [$s->id => $this->amount($s, $expedition)])->all();
            $by = $k++ % 2 === 0 ? $admin : $fin;

            $confirmation = $invoices->post($expedition->id, $amounts, $by->id);

            // Tanggal konfirmasi = sehari setelah kiriman terakhir di dalamnya (tidak melewati hari ini).
            $when = Carbon::parse($picked->max(fn (Shipment $s) => $s->transaction_date->toDateString()))->addDay();
            if ($when->isFuture()) {
                $when = now()->subHour();
            }

            $confirmation->forceFill([
                'confirmed_date' => $when->toDateString(),
                'posted_at' => $when->copy()->setTime(15, 30),
                'created_at' => $when->copy()->setTime(15, 30),
                'updated_at' => $when->copy()->setTime(15, 30),
            ])->save();
        }
    }

    /** Tagihan contoh: kira-kira Rp 36 per gram dibulatkan Rp 500, minimal Rp 15.000; DHL (internasional) 5x lipat. */
    private function amount(Shipment $s, Expedition $expedition): float
    {
        $amount = max(15000, round((float) $s->weight_kg * 18000 / 500) * 500);

        return $expedition->code === '005' ? $amount * 5 : $amount;
    }
}
