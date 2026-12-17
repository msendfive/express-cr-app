<?php

namespace App\Models;

use App\Enums\{DeliveryMode, ItemType, PaymentMethod, ServiceType, ShipmentStatus};
use App\Models\Concerns\Auditable;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne};
use Illuminate\Database\Eloquent\SoftDeletes;

class Shipment extends Model
{
    use Auditable, LogsActivity, SoftDeletes;

    /** Nama pembawa untuk kiriman yang diantar sendiri (tanpa ekspedisi). */
    public const DIRECT_LABEL = 'Antar Langsung';

    /** Teks untuk kiriman dari pengirim perseorangan, dan nilai filter perusahaannya. */
    public const PERSONAL_LABEL = 'Pribadi';
    public const PERSONAL_LABEL_KEY = 'personal';

    protected $guarded = ['id', 'transaction_no', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'weight_kg' => 'decimal:3',
            'length_cm' => 'decimal:2',
            'width_cm' => 'decimal:2',
            'height_cm' => 'decimal:2',
            'status' => ShipmentStatus::class,
            'service_type' => ServiceType::class,
            'delivery_mode' => DeliveryMode::class,
            'payment_method' => PaymentMethod::class,
            'item_type' => ItemType::class,
        ];
    }

    public function contact(): BelongsTo { return $this->belongsTo(Contact::class); }
    public function sender(): BelongsTo { return $this->belongsTo(Sender::class); }
    public function expedition(): BelongsTo { return $this->belongsTo(Expedition::class); }
    public function printLogs(): HasMany { return $this->hasMany(PrintLog::class); }
    public function invoiceItem(): HasOne { return $this->hasOne(InvoiceConfirmationItem::class); }

    /** Perusahaan pengirim kiriman ini (lewat Pengirim); null untuk pengirim pribadi; belum punya perusahaan = induk. */
    public function companyOrDefault(): ?CompanyProfile
    {
        if ($this->isPersonal()) {
            return null;
        }

        return $this->sender?->company ?? CompanyProfile::induk();
    }

    /** Dikirim atas nama perseorangan (pengirimnya bertanda pribadi), bukan perusahaan. */
    public function isPersonal(): bool
    {
        return (bool) $this->sender?->is_personal;
    }

    /** Nama perusahaan untuk daftar/laporan, atau "Pribadi". */
    public function companyLabel(): ?string
    {
        return $this->isPersonal() ? self::PERSONAL_LABEL : $this->sender?->company?->name;
    }

    /** Diantar sendiri oleh perusahaan: tanpa ekspedisi dan tanpa resi. */
    public function isDirect(): bool
    {
        return $this->delivery_mode === DeliveryMode::Direct;
    }

    /** Nama ekspedisi, atau "Antar Langsung" bila diantar sendiri. */
    public function carrierName(): ?string
    {
        return $this->isDirect() ? self::DIRECT_LABEL : $this->expedition?->name;
    }

    /** Dimensi barang "P × L × T cm" (tanpa nol di belakang koma), atau null bila belum diisi lengkap. */
    public function dimensionsLabel(): ?string
    {
        $parts = [$this->length_cm, $this->width_cm, $this->height_cm];

        if (in_array(null, $parts, true)) {
            return null;
        }

        $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', ''), '0'), ',');

        return implode(' × ', array_map($fmt, $parts)).' cm';
    }

    public function isLocked(): bool
    {
        return $this->status === ShipmentStatus::Confirmed;
    }

    public function scopeFilter(Builder $q, array $f): Builder
    {
        return $q
            ->when($f['date_from'] ?? null, fn ($q, $v) => $q->whereDate('transaction_date', '>=', $v))
            ->when($f['date_to'] ?? null, fn ($q, $v) => $q->whereDate('transaction_date', '<=', $v))
            // Nilai "direct" = hanya kiriman antar langsung; angka = id ekspedisi.
            ->when($f['expedition_id'] ?? null, fn ($q, $v) => $v === 'direct'
                ? $q->where('delivery_mode', DeliveryMode::Direct->value)
                : $q->where('expedition_id', $v))
            ->when($f['sender_id'] ?? null, fn ($q, $v) => $q->where('sender_id', $v))
            ->when($f['company_id'] ?? null, fn ($q, $v) => $q->whereHas('sender', fn ($s) => $s->ofCompany($v)))
            ->when($f['service_type'] ?? null, fn ($q, $v) => $q->where('service_type', $v))
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w
                ->whereLike('transaction_no', "%{$term}%")
                ->orWhereLike('tracking_no', "%{$term}%")
                ->orWhereLike('recipient_name', "%{$term}%")));
    }
}
