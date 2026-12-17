<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class InvoiceConfirmation extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'confirmed_date' => 'date',
            'posted_at' => 'datetime',
            'total_weight' => 'decimal:3',
            'total_amount' => 'decimal:2',
        ];
    }

    public function items(): HasMany { return $this->hasMany(InvoiceConfirmationItem::class); }
    public function expedition(): BelongsTo { return $this->belongsTo(Expedition::class); }
    public function poster(): BelongsTo { return $this->belongsTo(User::class, 'posted_by'); }
}
