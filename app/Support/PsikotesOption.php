<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Nilai sah dan aturan status untuk psikotes.
 *
 * Disalin dari HR.gs. Pemetaan hasil ke status lead ditaruh di sini, bukan
 * disebar di controller, supaya cuma ada satu tempat yang menentukan arti
 * "Lulus" bagi perjalanan calon siswa.
 */
final class PsikotesOption
{
    public const LULUS = 'Lulus';

    public const TIDAK_LULUS = 'Tidak Lulus';

    /** Status lead yang membuatnya muncul di antrian psikotes. */
    public const STATUS_ANTRIAN = 'Siap Psikotes';

    /** @return array<int, string> */
    public static function hasil(): array
    {
        return [self::LULUS, self::TIDAK_LULUS];
    }

    /**
     * Status yang harus dipasang ke lead berdasarkan hasil psikotes.
     */
    public static function statusLeadDari(string $hasil): string
    {
        return $hasil === self::LULUS
            ? MarketingOption::STATUS_LULUS_PSIKOTES
            : 'Tidak Lanjut';
    }
}
