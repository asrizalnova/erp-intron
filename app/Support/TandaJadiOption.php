<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Aturan tetap modul Tanda Jadi.
 *
 * Nilai status disalin apa adanya dari TandaJadi.gs.
 *
 * Dua jenis status yang berbeda dan sering tertukar:
 *
 *   status BARIS  (tersimpan di kolom `status`): Menunggu Verifikasi,
 *   Terverifikasi, Ditolak. Ini keadaan satu input Marketing.
 *
 *   status SISWA  (dihitung, tidak disimpan): Belum diinput, Menunggu
 *   verifikasi, Terverifikasi, Ditolak, Tercatat Finance. Ini yang dilihat
 *   Marketing di daftar siswa, diturunkan dari input terakhir siswa itu
 *   digabung dengan ledger pembayaran.
 */
final class TandaJadiOption
{
    /* Status baris. */
    public const MENUNGGU = 'Menunggu Verifikasi';

    public const TERVERIFIKASI = 'Terverifikasi';

    public const DITOLAK = 'Ditolak';

    /* Status siswa, hasil hitungan. */
    public const SISWA_BELUM = 'Belum diinput';

    public const SISWA_MENUNGGU = 'Menunggu verifikasi';

    public const SISWA_TERVERIFIKASI = 'Terverifikasi';

    public const SISWA_DITOLAK = 'Ditolak';

    /** Sudah ada uang Tanda Jadi di ledger tanpa input Marketing yang aktif. */
    public const SISWA_TERCATAT = 'Tercatat Finance';

    /* Aksi verifikasi Finance. */
    public const AKSI_SETUJU = 'setuju';

    public const AKSI_KOREKSI = 'koreksi';

    public const AKSI_TOLAK = 'tolak';

    /** Batas ukuran bukti transfer, dalam kilobyte. */
    public const MAKS_BUKTI_KB = 6144;

    /** @var array<int, string> */
    public const EKSTENSI_BUKTI = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

    /**
     * @return array<int, string>
     */
    public static function statusBaris(): array
    {
        return [self::MENUNGGU, self::TERVERIFIKASI, self::DITOLAK];
    }

    /**
     * @return array<int, string>
     */
    public static function aksi(): array
    {
        return [self::AKSI_SETUJU, self::AKSI_KOREKSI, self::AKSI_TOLAK];
    }

    /**
     * @return array<string, string>
     */
    public static function warnaStatus(): array
    {
        return [
            self::MENUNGGU => 'amber',
            self::TERVERIFIKASI => 'green',
            self::DITOLAK => 'red',

            self::SISWA_BELUM => 'slate',
            self::SISWA_MENUNGGU => 'amber',
            self::SISWA_DITOLAK => 'red',
            self::SISWA_TERCATAT => 'sky',
        ];
    }

    /**
     * Urutan tampil daftar Marketing: yang perlu dikerjakan di atas.
     *
     * @return array<string, int>
     */
    public static function urutanSiswa(): array
    {
        return [
            self::SISWA_BELUM => 0,
            self::SISWA_DITOLAK => 0,
            self::SISWA_MENUNGGU => 1,
            self::SISWA_TERVERIFIKASI => 2,
            self::SISWA_TERCATAT => 3,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function penjelasanSiswa(): array
    {
        return [
            self::SISWA_BELUM => 'Belum ada bukti transfer yang diinput.',
            self::SISWA_MENUNGGU => 'Sudah diinput, menunggu Finance memeriksa nominal dan buktinya.',
            self::SISWA_TERVERIFIKASI => 'Finance sudah memverifikasi pembayarannya.',
            self::SISWA_DITOLAK => 'Finance menolak input sebelumnya. Perbaiki buktinya lalu input ulang.',
            self::SISWA_TERCATAT => 'Pembayarannya sudah tercatat di ledger Finance lewat jalur lain, tanpa input Marketing.',
        ];
    }
}