<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceConfirmationItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function confirmation(): BelongsTo { return $this->belongsTo(InvoiceConfirmation::class, 'invoice_confirmation_id'); }
    public function shipment(): BelongsTo { return $this->belongsTo(Shipment::class)->withTrashed(); }
}
