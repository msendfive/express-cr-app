<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasActiveScope;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sender extends Model
{
    use Auditable, HasActiveScope, LogsActivity;

    protected $guarded = ['id', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_personal' => 'boolean'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(CompanyProfile::class, 'company_id');
    }

    /** Nama perusahaan untuk kolom daftar master; "Pribadi" untuk pengirim perseorangan. */
    protected function companyName(): Attribute
    {
        return Attribute::get(fn () => $this->is_personal ? Shipment::PERSONAL_LABEL : $this->company?->name);
    }

    /** Saring menurut perusahaan; nilai "personal" = hanya pengirim pribadi. */
    public function scopeOfCompany(Builder $q, int|string $v): Builder
    {
        return $v === Shipment::PERSONAL_LABEL_KEY
            ? $q->where('is_personal', true)
            : $q->where('company_id', $v);
    }
}
