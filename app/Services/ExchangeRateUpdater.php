<?php

namespace App\Services;

use App\Models\{Currency, Setting};
use Closure;
use DOMDocument;
use DOMXPath;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Mengambil kurs dari halaman resmi lalu menyimpannya ke master Mata Uang
 * (Rupiah per 1 satuan mata uang):
 *  - Kurs Bank  : kurs transaksi Bank Indonesia, dipakai kurs tengah = (kurs jual + kurs beli) / 2
 *  - Kurs Pajak : KMK Menteri Keuangan (berlaku mingguan, Rabu–Selasa)
 * Tiap sumber berdiri sendiri: bila salah satu gagal, data lama tidak diubah dan sumber lain tetap diproses.
 */
final class ExchangeRateUpdater
{
    public const BANK_URL = 'https://www.bi.go.id/id/statistik/informasi-kurs/transaksi-bi/default.aspx';
    public const TAX_URL = 'https://fiskal.kemenkeu.go.id/informasi-publik/kurs-pajak';

    /** @return array{bank: array{ok: bool, message: string, changed: int}, tax: array{ok: bool, message: string, changed: int}} */
    public function update(): array
    {
        return [
            'bank' => $this->run('bank', 'Kurs bank (Bank Indonesia)', 'bank_rate', fn () => $this->bank()),
            'tax' => $this->run('tax', 'Kurs pajak (Kemenkeu)', 'tax_rate', fn () => $this->tax()),
        ];
    }

    private function run(string $key, string $label, string $column, Closure $fetch): array
    {
        try {
            ['rates' => $rates, 'info' => $info] = $fetch();
            [$changed, $matched, $missing] = $this->apply($column, $rates);

            Setting::set("rates.{$key}.updated_at", now()->toIso8601String());
            Setting::set("rates.{$key}.info", $info);
            Setting::set("rates.{$key}.error", '');

            $message = "{$label}: {$matched} mata uang dicek, {$changed} berubah ({$info}).";
            if ($missing) {
                $message .= ' Tidak ada di sumber: '.implode(', ', $missing).'.';
            }

            return ['ok' => true, 'message' => $message, 'changed' => $changed];
        } catch (Throwable $e) {
            $reason = $this->reason($e);
            Setting::set("rates.{$key}.error", $reason);

            return ['ok' => false, 'message' => "{$label} gagal diperbarui: {$reason}", 'changed' => 0];
        }
    }

    /** @param array<string, float> $rates kode => Rupiah per 1 satuan */
    private function apply(string $column, array $rates): array
    {
        $changed = $matched = 0;
        $missing = [];

        foreach (Currency::active()->where('code', '!=', 'IDR')->orderBy('code')->get() as $currency) {
            $rate = $rates[$currency->code] ?? null;
            if ($rate === null) {
                $missing[] = $currency->code;

                continue;
            }

            $matched++;
            $currency->{$column} = round($rate, 4);
            if ($currency->isDirty($column)) {
                $currency->save();
                $changed++;
            }
        }

        return [$changed, $matched, $missing];
    }

    /** @return array{rates: array<string, float>, info: string} */
    private function bank(): array
    {
        $xp = $this->page(self::BANK_URL);

        // Kolom: Mata Uang | Nilai (satuan) | Kurs Jual | Kurs Beli | Grafik
        $rates = [];
        foreach ($this->rows($xp) as $c) {
            if (count($c) < 4 || ! preg_match('/^[A-Z]{3}$/', $c[0])) {
                continue;
            }
            $unit = $this->number($c[1]) ?: 1.0;
            $sell = $this->number($c[2]);
            $buy = $this->number($c[3]);
            if (! $sell || ! $buy) {
                continue;
            }
            $rates[$c[0]] ??= (($sell + $buy) / 2) / $unit;
        }
        $this->guard($rates);

        $date = $this->find($xp, '/Update Terakhir\s+(\d{1,2}\s+\p{L}+\s+\d{4})/u');

        return ['rates' => $rates, 'info' => 'kurs tengah'.($date ? ", update BI {$date}" : '')];
    }

    /** @return array{rates: array<string, float>, info: string} */
    private function tax(): array
    {
        $xp = $this->page(self::TAX_URL);
        $per100 = (bool) preg_match('/JPY[^.]*per\s*100\s*yen/iu', $this->text($xp));

        // Kolom: No | Mata Uang (KODE) | Nilai | Perubahan
        $rates = [];
        foreach ($this->rows($xp) as $c) {
            if (count($c) < 3 || ! preg_match('/\(([A-Z]{3})\)/', $c[1], $m)) {
                continue;
            }
            $value = $this->number($c[2]);
            if (! $value) {
                continue;
            }
            if ($m[1] === 'JPY' && ($per100 || $value > 1000)) {
                $value /= 100; // sumber menulis Yen per 100
            }
            $rates[$m[1]] ??= $value;
        }
        $this->guard($rates);

        $kmk = $this->find($xp, '/KMK\s+Nomor\s*(\d+\/[A-Za-z0-9.]+\/[A-Za-z0-9.]+\/\d{4})/u');
        $period = $this->find($xp, '/Tanggal berlaku:\s*(\d{1,2}\s+\p{L}+\s+\d{4}\s*-\s*\d{1,2}\s+\p{L}+\s+\d{4})/u');
        $info = trim(($kmk ? "KMK {$kmk}" : 'KMK').($period ? ", berlaku {$period}" : ''));

        return ['rates' => $rates, 'info' => $info];
    }

    private function guard(array $rates): void
    {
        if (count($rates) < 5) {
            throw new RuntimeException('tabel kurs tidak ditemukan di halaman sumber (tampilan situsnya mungkin berubah).');
        }
    }

    private function page(string $url): DOMXPath
    {
        $html = Http::withHeaders([
            'User-Agent' => 'Mozilla/5.0 (compatible; ExpressApp/1.0)',
            'Accept' => 'text/html,application/xhtml+xml',
            'Accept-Language' => 'id-ID,id;q=0.9',
        ])->connectTimeout(5)->timeout(10)->retry(2, 500)->get($url)->body();

        $doc = new DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();

        return new DOMXPath($doc);
    }

    /** @return list<list<string>> teks sel <td> tiap baris tabel */
    private function rows(DOMXPath $xp): array
    {
        $out = [];
        foreach ($xp->query('//tr') as $tr) {
            $cells = [];
            foreach ($xp->query('./td', $tr) as $td) {
                $cells[] = $this->clean($td->textContent);
            }
            if ($cells) {
                $out[] = $cells;
            }
        }

        return $out;
    }

    private function text(DOMXPath $xp): string
    {
        return $this->clean($xp->document->textContent);
    }

    private function find(DOMXPath $xp, string $pattern): ?string
    {
        return preg_match($pattern, $this->text($xp), $m) ? trim($m[1]) : null;
    }

    private function clean(string $s): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', str_replace("\xC2\xA0", ' ', $s)));
    }

    /** "18.228,69" => 18228.69 (format angka Indonesia). */
    private function number(string $s): ?float
    {
        if (! preg_match('/\d[\d.]*(?:,\d+)?/', $s, $m)) {
            return null;
        }

        return (float) str_replace(',', '.', str_replace('.', '', $m[0]));
    }

    private function reason(Throwable $e): string
    {
        $m = $e->getMessage();

        if (str_contains($m, 'cURL error 60') || str_contains($m, 'SSL certificate')) {
            return 'sertifikat SSL tidak dikenali server ini (cURL error 60). Atur curl.cainfo di php.ini ke file cacert.pem.';
        }
        if ($e instanceof ConnectionException) {
            return 'tidak dapat terhubung ke situs sumber, periksa koneksi internet server.';
        }

        return mb_strimwidth($m, 0, 160, '…');
    }
}
