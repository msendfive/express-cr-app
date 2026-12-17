<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;

trait LogsActivity
{
    private const IGNORED = ['password', 'remember_token', 'created_at', 'updated_at', 'deleted_at', 'created_by', 'updated_by', 'last_login_at'];

    public static function bootLogsActivity(): void
    {
        static::created(function ($m) {
            ActivityLog::record($m, 'created', ActivityLog::subjectName($m).' '.ActivityLog::labelFor($m).' dibuat', [
                'attributes' => collect($m->getAttributes())->except(self::IGNORED)->all(),
            ]);
        });

        static::updated(function ($m) {
            $new = collect($m->getChanges())->except(self::IGNORED);
            if ($new->isEmpty()) {
                return;
            }
            $old = $new->mapWithKeys(fn ($v, $k) => [$k => $m->getOriginal($k)]);

            ActivityLog::record($m, 'updated', ActivityLog::subjectName($m).' '.ActivityLog::labelFor($m).' diubah', [
                'old' => $old->all(), 'new' => $new->all(),
            ]);
        });

        static::deleted(function ($m) {
            ActivityLog::record($m, 'deleted', ActivityLog::subjectName($m).' '.ActivityLog::labelFor($m).' dihapus');
        });
    }
}
