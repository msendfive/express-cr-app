<?php

namespace App\Models;

use App\Enums\Area;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasActiveScope;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contact extends Model
{
    use Auditable, HasActiveScope, LogsActivity;

    protected $guarded = ['id', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'area' => Area::class];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(Sender::class);
    }
}
