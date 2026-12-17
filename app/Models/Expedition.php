<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasActiveScope;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expedition extends Model
{
    use Auditable, HasActiveScope, LogsActivity;

    protected $guarded = ['id', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'payment_method' => PaymentMethod::class];
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    /**
     * Tautan ke halaman lacak resmi; {resi} pada templat diganti No. Resi.
     * Templat tanpa {resi} (halaman yang hanya punya kolom isian) dipakai apa adanya.
     * Null bila templat tidak valid atau No. Resi kosong.
     */
    public function trackingUrl(?string $trackingNo): ?string
    {
        $trackingNo = trim((string) $trackingNo);
        $template = (string) $this->tracking_url;

        if ($trackingNo === '' || ! preg_match('~^https?://~i', $template)) {
            return null;
        }

        return str_replace('{resi}', rawurlencode($trackingNo), $template);
    }

    /** True bila templat tidak memuat {resi}: No. Resi harus ditempel sendiri di halaman tujuan. */
    public function trackingNeedsPaste(): bool
    {
        return ! str_contains((string) $this->tracking_url, '{resi}');
    }
}
