<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasActiveScope;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    use Auditable, HasActiveScope, LogsActivity;

    protected $guarded = ['id', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'bank_rate' => 'decimal:4', 'tax_rate' => 'decimal:4'];
    }
}
