<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Angka ke kata Bahasa Indonesia, untuk surat resmi.
 *
 *   Terbilang::rupiah(1500000) => "satu juta lima ratus ribu rupiah"
 */
final class Terbilang
{
    private const SATUAN = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

    public static function rupiah(float|int $nilai): string
    {
        return self::kata((int) round($nilai)).' rupiah';
    }

    public static function kata(int $n): string
    {
        if ($n < 0) {
            return 'minus '.self::kata(-$n);
        }

        if ($n === 0) {
            return 'nol';
        }

        return trim(preg_replace('/\s+/', ' ', self::susun($n)));
    }

    private static function susun(int $n): string
    {
        return match (true) {
            $n < 12 => self::SATUAN[$n],
            $n < 20 => self::susun($n - 10).' belas',
            $n < 100 => self::susun(intdiv($n, 10)).' puluh '.self::susun($n % 10),
            $n < 200 => 'seratus '.self::susun($n - 100),
            $n < 1000 => self::susun(intdiv($n, 100)).' ratus '.self::susun($n % 100),
            $n < 2000 => 'seribu '.self::susun($n - 1000),
            $n < 1_000_000 => self::susun(intdiv($n, 1000)).' ribu '.self::susun($n % 1000),
            $n < 1_000_000_000 => self::susun(intdiv($n, 1_000_000)).' juta '.self::susun($n % 1_000_000),
            $n < 1_000_000_000_000 => self::susun(intdiv($n, 1_000_000_000)).' miliar '.self::susun($n % 1_000_000_000),
            default => self::susun(intdiv($n, 1_000_000_000_000)).' triliun '.self::susun($n % 1_000_000_000_000),
        };
    }
}
