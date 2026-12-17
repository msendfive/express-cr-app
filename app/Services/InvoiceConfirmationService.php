<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Models\ActivityLog;
use App\Models\InvoiceConfirmation;
use App\Models\Shipment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class InvoiceConfirmationService
{
    public function __construct(private TransactionNumberGenerator $numbers) {}

    /** @param array<int, float|string> $amounts  [shipment_id => harga] */
    public function post(int $expeditionId, array $amounts, int $userId): InvoiceConfirmation
    {
        return DB::transaction(function () use ($expeditionId, $amounts, $userId) {
            $ids = array_keys($amounts);

            $shipments = Shipment::where('expedition_id', $expeditionId)
                ->whereIn('id', $ids)
                ->where('status', '!=', ShipmentStatus::Confirmed->value)
                ->lockForUpdate()
                ->get();

            if ($shipments->isEmpty() || $shipments->count() !== count($ids)) {
                throw ValidationException::withMessages([
                    'tracking_no' => 'Sebagian kiriman sudah dikonfirmasi atau tidak ditemukan. Muat ulang daftar.',
                ]);
            }

            $conf = InvoiceConfirmation::create([
                'confirmation_no' => $this->numbers->next('INV'),
                'confirmed_date' => today(),
                'expedition_id' => $expeditionId,
                'total_packages' => $shipments->sum('quantity'),
                'total_weight' => $shipments->sum('weight_kg'),
                'total_amount' => collect($amounts)->sum(fn ($a) => (float) $a),
                'posted_at' => now(),
                'posted_by' => $userId,
            ]);

            foreach ($shipments as $s) {
                $conf->items()->create([
                    'shipment_id' => $s->id,
                    'tracking_no' => $s->tracking_no,
                    'amount' => (float) ($amounts[$s->id] ?? 0),
                ]);
                $s->update(['status' => ShipmentStatus::Confirmed]);
            }

            ActivityLog::record($conf, 'posted', "Konfirmasi tagihan {$conf->confirmation_no} diposting ({$shipments->count()} kiriman)", [
                'total_amount' => $conf->total_amount, 'tracking_nos' => $shipments->pluck('tracking_no')->all(),
            ]);

            return $conf;
        });
    }

    /** Batalkan konfirmasi: kiriman kembali berstatus Terkirim. */
    public function cancel(InvoiceConfirmation $conf): void
    {
        DB::transaction(function () use ($conf) {
            ActivityLog::record($conf, 'canceled', "Konfirmasi tagihan {$conf->confirmation_no} dibatalkan");
            $ids = $conf->items()->pluck('shipment_id');

            Shipment::whereIn('id', $ids)->get()
                ->each(fn (Shipment $s) => $s->update(['status' => ShipmentStatus::Sent]));

            $conf->items()->delete();
            $conf->delete();
        });
    }
}
