<?php

namespace App\Http\Controllers\Master;

use App\Models\Currency;
use App\Services\ExchangeRateUpdater;
use Illuminate\Validation\Rule;

class CurrencyController extends MasterController
{
    protected function model(): string { return Currency::class; }
    protected function title(): string { return 'Mata Uang'; }
    protected function route(): string { return 'currencies'; }
    protected function perm(): string { return 'currencies'; }
    protected function columns(): array { return ['code' => 'Kode', 'name' => 'Nama', 'bank_rate' => 'Kurs Bank', 'tax_rate' => 'Kurs Pajak']; }
    protected function searchable(): array { return ['code', 'name']; }
    protected function formats(): array { return ['bank_rate' => 'rupiah', 'tax_rate' => 'rupiah']; }
    protected function extra(): ?string { return 'master.partials.currency-rates'; }

    protected function fields(): array
    {
        return [
            ['name' => 'code', 'group' => 'Mata uang', 'label' => 'Kode (3 huruf)', 'type' => 'text'],
            ['name' => 'name', 'group' => 'Mata uang', 'label' => 'Nama', 'type' => 'text'],
            ['name' => 'bank_rate', 'group' => 'Kurs', 'label' => 'Kurs Bank', 'type' => 'number'],
            ['name' => 'tax_rate', 'group' => 'Kurs', 'label' => 'Kurs Pajak', 'type' => 'number'],
            ['name' => 'is_active', 'group' => 'Status', 'label' => 'Aktif', 'type' => 'checkbox'],
        ];
    }

    protected function rules(?int $id): array
    {
        return [
            'code' => ['required', 'size:3', Rule::unique('currencies', 'code')->ignore($id)],
            'name' => ['required', 'max:60'],
            'bank_rate' => ['required', 'numeric', 'min:0'],
            'tax_rate' => ['required', 'numeric', 'min:0'],
        ];
    }

    /** Tombol "Perbarui Kurs Sekarang": ambil kurs BI dan kurs pajak Kemenkeu. */
    public function refresh(ExchangeRateUpdater $updater)
    {
        abort_unless(auth()->user()->can('currencies.refresh'), 403);
        set_time_limit(90);

        $done = [];
        $failed = [];
        foreach ($updater->update() as $result) {
            if ($result['ok']) {
                $done[] = $result['message'];
            } else {
                $failed[] = $result['message'];
            }
        }

        $back = back();
        if ($done) {
            $back->with('ok', implode(' ', $done));
        }
        if ($failed) {
            $back->withErrors(['rates' => implode(' ', $failed)]);
        }

        return $back;
    }
}
