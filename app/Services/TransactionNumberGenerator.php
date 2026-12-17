<?php

namespace App\Services;

use App\Models\DocumentSequence;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

final class TransactionNumberGenerator
{
    /**
     * Format: PREFIX/YY/MM/NNNNNN. Nomor urut direset tiap tahun
     * (ubah $period ke 'ym' untuk bulanan atau 'ALL' untuk terus berlanjut).
     */
    public function next(string $prefix = 'EXP', ?CarbonInterface $date = null): string
    {
        $date ??= now();
        $period = $date->format('y');

        return DB::transaction(function () use ($prefix, $date, $period) {
            DocumentSequence::firstOrCreate(
                ['prefix' => $prefix, 'period_key' => $period],
                ['last_number' => 0]
            );

            $seq = DocumentSequence::where(['prefix' => $prefix, 'period_key' => $period])
                ->lockForUpdate()
                ->firstOrFail();

            $seq->increment('last_number');

            return sprintf('%s/%s/%s/%06d', $prefix, $date->format('y'), $date->format('m'), $seq->last_number);
        });
    }
}
