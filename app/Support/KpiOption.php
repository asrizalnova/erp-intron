<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Aturan dan rubrik KPI.
 *
 * Disalin dari Config.gs dan KPI.gs portal Apps Script. Rumusnya sendiri
 * berasal dari template Excel milik user, jadi jangan "dirapikan" tanpa
 * konfirmasi: skor maksimal teoretis memang 100%, sehingga kategori
 * Outstanding dan Exceeds Expectations praktis tidak akan pernah tercapai.
 * Itu sudah disadari dan disengaja, bukan bug.
 */
final class KpiOption
{
    public const SKOR_MIN = 1;

    public const SKOR_MAKS = 5;

    public const TEKNIS = 'Teknis';

    public const PERSONALITI = 'Personaliti';

    /** Total bobot per jenis, dipakai untuk memvalidasi susunan indikator. */
    public const BOBOT_TEKNIS_TOTAL = 70;

    public const BOBOT_PERSONALITI_TOTAL = 30;

    /*
     * Status evaluasi BERURUTAN dan bertingkat, bukan papan bebas-pindah
     * seperti To Do. Tahap berikutnya baru terbuka setelah tahap sebelumnya
     * disubmit lengkap.
     */
    public const MENUNGGU_MANDIRI = 'Menunggu Mandiri';

    public const MENUNGGU_ATASAN = 'Menunggu Atasan';

    public const MENUNGGU_PIMPINAN = 'Menunggu Pimpinan';

    public const SELESAI = 'Selesai';

    /** @return array<int, string> */
    public static function status(): array
    {
        return [self::MENUNGGU_MANDIRI, self::MENUNGGU_ATASAN, self::MENUNGGU_PIMPINAN, self::SELESAI];
    }

    /** @return array<int, string> */
    public static function jenis(): array
    {
        return [self::TEKNIS, self::PERSONALITI];
    }

    /**
     * Status setelah satu tahap disubmit.
     *
     * Ditaruh di sini, bukan disebar di controller, supaya urutan tahapnya
     * cuma didefinisikan di satu tempat.
     */
    public static function statusBerikutnya(string $sekarang): string
    {
        return match ($sekarang) {
            self::MENUNGGU_MANDIRI => self::MENUNGGU_ATASAN,
            self::MENUNGGU_ATASAN => self::MENUNGGU_PIMPINAN,
            self::MENUNGGU_PIMPINAN => self::SELESAI,
            default => $sekarang,
        };
    }

    /**
     * Rubrik kategori hasil akhir, diurutkan dari ambang TERTINGGI.
     *
     * `multiplier` ada di template Excel aslinya tapi TIDAK dipakai
     * menghitung apa pun. Disimpan supaya bisa ditampilkan sebagai
     * referensi saja.
     *
     * @return array<int, array{min: int, status: string, multiplier: float}>
     */
    public static function rubrik(): array
    {
        return [
            ['min' => 120, 'status' => 'Outstanding', 'multiplier' => 1.2],
            ['min' => 100, 'status' => 'Exceeds Expectations', 'multiplier' => 1.1],
            ['min' => 80, 'status' => 'Meets Expectations', 'multiplier' => 1.0],
            ['min' => 60, 'status' => 'Needs Improvement', 'multiplier' => 0.8],
            ['min' => 0, 'status' => 'Unsatisfactory', 'multiplier' => 0.6],
        ];
    }

    /** @return array{min: int, status: string, multiplier: float} */
    public static function kategoriDari(float $totalPersen): array
    {
        foreach (self::rubrik() as $baris) {
            if ($totalPersen >= $baris['min']) {
                return $baris;
            }
        }

        return self::rubrik()[array_key_last(self::rubrik())];
    }

    /**
     * Skor yang dipakai menghitung, dari tahap paling berwenang.
     *
     * Pimpinan menang atas Atasan, Atasan menang atas Mandiri. Kalau belum
     * ada satu pun, dianggap 0. Ketiga skor mentah tetap dikirim ke UI,
     * jadi aturan ini gampang diubah jadi rata-rata kalau suatu saat perlu.
     */
    public static function skorEfektif(?float $mandiri, ?float $atasan, ?float $pimpinan): float
    {
        return $pimpinan ?? $atasan ?? $mandiri ?? 0.0;
    }

    /** @return array<string, string> */
    public static function warnaStatus(): array
    {
        return [
            self::MENUNGGU_MANDIRI => 'slate',
            self::MENUNGGU_ATASAN => 'amber',
            self::MENUNGGU_PIMPINAN => 'sky',
            self::SELESAI => 'green',
        ];
    }
}