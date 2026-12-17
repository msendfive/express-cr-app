<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/** Untuk model master yang punya kolom is_active. */
trait HasActiveScope
{
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
