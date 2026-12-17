<?php

namespace App\Support;

/** Penulisan Rupiah: Rp12.000,00 dan terbilangnya (Dua Belas Ribu Rupiah). */
final class Rupiah
{
    private const WORDS = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

    /** Rp12.000,00 — nilai negatif ditulis -Rp12.000,00. */
    public static function format(float|int|string|null $amount, int $decimals = 2): string
    {
        $n = (float) $amount;
        $text = 'Rp'.number_format(abs($n), $decimals, ',', '.');

        return ($n < 0 && round(abs($n), $decimals) > 0 ? '-' : '').$text;
    }

    /** Dua Belas Ribu Rupiah — sen (bila ada) ditulis setelah kata Rupiah. */
    public static function terbilang(float|int|string|null $amount): string
    {
        $n = (float) $amount;
        [$whole, $cents] = array_map('intval', explode('.', number_format(abs($n), 2, '.', '')));

        $words = ($whole === 0 ? 'nol' : self::say($whole)).' rupiah';
        if ($cents > 0) {
            $words .= ' '.self::say($cents).' sen';
        }
        if ($n < 0 && ($whole > 0 || $cents > 0)) {
            $words = 'minus '.$words;
        }

        return mb_convert_case($words, MB_CASE_TITLE, 'UTF-8');
    }

    /** Rp12.000,00 (Dua Belas Ribu Rupiah) */
    public static function withWords(float|int|string|null $amount): string
    {
        return self::format($amount).' ('.self::terbilang($amount).')';
    }

    private static function say(int $n): string
    {
        if ($n < 12) {
            return self::WORDS[$n];
        }
        if ($n < 20) {
            return self::WORDS[$n - 10].' belas';
        }
        if ($n < 100) {
            return self::WORDS[intdiv($n, 10)].' puluh'.($n % 10 ? ' '.self::WORDS[$n % 10] : '');
        }
        if ($n < 200) {
            return 'seratus'.($n > 100 ? ' '.self::say($n - 100) : '');
        }
        if ($n < 1000) {
            return self::WORDS[intdiv($n, 100)].' ratus'.($n % 100 ? ' '.self::say($n % 100) : '');
        }
        if ($n < 2000) {
            return 'seribu'.($n > 1000 ? ' '.self::say($n - 1000) : '');
        }

        foreach ([1_000_000_000_000 => 'triliun', 1_000_000_000 => 'miliar', 1_000_000 => 'juta', 1_000 => 'ribu'] as $size => $name) {
            if ($n >= $size) {
                return self::say(intdiv($n, $size)).' '.$name.($n % $size ? ' '.self::say($n % $size) : '');
            }
        }

        return (string) $n;
    }
}
