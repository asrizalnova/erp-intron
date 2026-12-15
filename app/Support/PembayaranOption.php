<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Aturan tetap pembayaran biaya pelatihan siswa.
 *
 * Nilainya disalin apa adanya dari Finance.gs dan Config.gs, karena data lama
 * di spreadsheet memakai teks persis ini.
 *
 * Tagihan satu siswa dipecah jadi beberapa TAHAP berurutan, dan tahap mana
 * yang berlaku ditentukan skema pembayarannya. Setiap uang masuk dialokasikan
 * dari tahap paling awal yang belum lunas, bukan dipilih manual, supaya
 * urutannya tidak bisa dilompati dan sisa tagihan selalu bisa dihitung ulang
 * dari ledger.
 */
final class PembayaranOption
{
    /* Tahap tagihan. */
    public const TANDA_JADI = 'Tanda Jadi';

    public const UANG_SERAGAM = 'Uang Seragam';

    public const SISA_BIAYA_PELATIHAN = 'Sisa Biaya Pelatihan';

    public const BIAYA_KEBERANGKATAN = 'Biaya Keberangkatan';

    /* Kunci baris di tabel finance_setelan_biaya. */
    public const KUNCI_TANDA_JADI = 'TandaJadi';

    public const KUNCI_UANG_SERAGAM = 'UangSeragam';

    public const KUNCI_BIAYA_KEBERANGKATAN = 'BiayaKeberangkatan';

    public const METODE_TRANSFER = 'Transfer Bank';

    /** @return array<int, string> */
    public static function skema(): array
    {
        return ['Skema 1', 'Skema 2', 'Skema 3'];
    }

    /** @return array<int, string> */
    public static function metode(): array
    {
        return [self::METODE_TRANSFER, 'Tunai', 'Potong Gaji'];
    }

    /**
     * Nilai cadangan kalau barisnya belum ada di tabel setelan.
     *
     * Angkanya sama dengan default di Config.gs. Dipakai supaya modul yang
     * bergantung pada setelan tidak mati total hanya karena Finance belum
     * sempat mengisi, tapi Finance tetap diingatkan di layar.
     *
     * @return array<string, float>
     */
    public static function setelanCadangan(): array
    {
        return [
            self::KUNCI_TANDA_JADI => 500000.0,
            self::KUNCI_UANG_SERAGAM => 0.0,
            self::KUNCI_BIAYA_KEBERANGKATAN => 0.0,
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function jenis(): array
    {
        return [
            self::TANDA_JADI,
            self::UANG_SERAGAM,
            self::SISA_BIAYA_PELATIHAN,
            self::BIAYA_KEBERANGKATAN,
        ];
    }
}