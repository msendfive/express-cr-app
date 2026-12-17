<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    public const SUBJECTS = [
        'Shipment' => 'Pengiriman', 'Contact' => 'Kontak', 'Expedition' => 'Ekspedisi',
        'Sender' => 'Pengirim', 'Currency' => 'Mata Uang', 'User' => 'Pengguna',
        'CompanyProfile' => 'Perusahaan', 'InvoiceConfirmation' => 'Konfirmasi Tagihan',
    ];

    public const EVENTS = [
        'created' => 'Dibuat', 'updated' => 'Diubah', 'deleted' => 'Dihapus', 'posted' => 'Diposting',
        'canceled' => 'Dibatalkan', 'login' => 'Masuk', 'logout' => 'Keluar',
        'password_changed' => 'Ganti password', 'settings_updated' => 'Pengaturan',
    ];

    protected function casts(): array
    {
        return ['properties' => 'array', 'created_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function labelFor(Model $m): string
    {
        foreach (['transaction_no', 'confirmation_no', 'code', 'username', 'name'] as $k) {
            if (! empty($m->{$k})) {
                return (string) $m->{$k};
            }
        }

        return '#'.$m->getKey();
    }

    public static function subjectName(Model $m): string
    {
        return self::SUBJECTS[class_basename($m)] ?? class_basename($m);
    }

    /** Catat aktivitas. Dilewati saat seeder/tinker/artisan, tetap aktif saat pengujian. */
    public static function record(?Model $subject, string $event, string $description, array $properties = []): void
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return;
        }

        static::create([
            'user_id' => auth()->id(),
            'event' => $event,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'subject_label' => $subject ? self::labelFor($subject) : null,
            'description' => mb_substr($description, 0, 255),
            'properties' => $properties ?: null,
            'ip_address' => request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
