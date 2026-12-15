<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Pilihan tetap modul Suggestion System (Kaizen).
 *
 * Nilainya disalin apa adanya dari SUGGESTION_SYSTEM_KRITERIA_SARAN dan
 * SUGGESTION_SYSTEM_STATUS_REWARD di Config.gs, karena data lama di
 * spreadsheet memakai teks persis ini.
 */
final class SuggestionOption
{
    /** Kode dokumen untuk nomor registrasi, dipakai PenomoranService. */
    public const KODE_DOKUMEN = 'DSS';

    public const MODUL = 'SuggestionSystem';

    /* Kriteria QCDSME, standar Kaizen. */
    public const QUALITY = 'Quality';

    public const COST = 'Cost';

    public const DELIVERY = 'Delivery';

    public const SAFETY = 'Safety';

    public const MORALE = 'Morale';

    public const ENVIRONMENT = 'Environment';

    /* Status penilaian HR. */
    public const BELUM_DINILAI = 'Belum Dinilai';

    public const TIDAK_TERPILIH = 'Tidak Terpilih';

    public const TERPILIH_REWARD = 'Terpilih Reward';

    /**
     * @return array<int, string>
     */
    public static function kriteria(): array
    {
        return [
            self::QUALITY,
            self::COST,
            self::DELIVERY,
            self::SAFETY,
            self::MORALE,
            self::ENVIRONMENT,
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function statusReward(): array
    {
        return [
            self::BELUM_DINILAI,
            self::TIDAK_TERPILIH,
            self::TERPILIH_REWARD,
        ];
    }

    /**
     * Penjelasan singkat tiap kriteria, ditampilkan di form supaya pengaju
     * tidak asal pilih.
     *
     * @return array<string, string>
     */
    public static function penjelasanKriteria(): array
    {
        return [
            self::QUALITY => 'Mutu hasil kerja, mengurangi kesalahan atau cacat.',
            self::COST => 'Menekan biaya atau pemborosan.',
            self::DELIVERY => 'Mempercepat proses atau ketepatan waktu.',
            self::SAFETY => 'Keselamatan dan keamanan kerja.',
            self::MORALE => 'Semangat kerja dan suasana tim.',
            self::ENVIRONMENT => 'Kerapian, kebersihan, dan lingkungan kerja.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function warnaStatus(): array
    {
        return [
            self::BELUM_DINILAI => 'slate',
            self::TIDAK_TERPILIH => 'amber',
            self::TERPILIH_REWARD => 'green',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function warnaKriteria(): array
    {
        return [
            self::QUALITY => 'sky',
            self::COST => 'amber',
            self::DELIVERY => 'brand',
            self::SAFETY => 'red',
            self::MORALE => 'green',
            self::ENVIRONMENT => 'slate',
        ];
    }
}