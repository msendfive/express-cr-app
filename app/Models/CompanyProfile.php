<?php

namespace App\Models;

use App\Models\Concerns\HasActiveScope;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Satu baris = satu perusahaan (induk atau anak). Tepat satu yang bertanda is_parent. */
class CompanyProfile extends Model
{
    use HasActiveScope, LogsActivity;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_parent' => 'boolean', 'is_active' => 'boolean'];
    }

    public function senders(): HasMany
    {
        return $this->hasMany(Sender::class, 'company_id');
    }

    /** Perusahaan induk; bila belum ada yang bertanda induk, pakai yang pertama dibuat. */
    public static function induk(): ?self
    {
        return static::where('is_parent', true)->first() ?? static::orderBy('id')->first();
    }

    /** Kode asal milik perusahaan ini; kosong = pakai kode asal bawaan di Pengaturan. */
    public function originCode(): ?string
    {
        return $this->origin_code ?: Setting::get('origin_code');
    }
}
