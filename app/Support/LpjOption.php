<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Aturan tetap modul LPJ (Laporan Pertanggungjawaban penggunaan dana RFA).
 *
 * Nilainya disalin apa adanya dari STATUS_LPJ dan JENIS_ITEM_LPJ di
 * Config.gs, karena data lama memakai teks persis ini.
 *
 * Beda penting dari RFA: LPJ cuma SATU tahap (Finance saja, tanpa
 * Direktur), dan "Ditolak Finance" BUKAN akhir. Pemohon boleh merevisi lalu
 * mengajukan ulang laporan yang sama, kembali ke Menunggu Review Finance.
 */
final class LpjOption
{
    public const MENUNGGU_REVIEW = 'Menunggu Review Finance';

    public const DISETUJUI = 'Disetujui';

    public const DITOLAK_FINANCE = 'Ditolak Finance';

    /**
     * Jenis baris laporan.
     *
     * Pengeluaran = dana benar-benar dibelanjakan.
     * Pengembalian = dana dikirim balik ke rekening perusahaan.
     *
     * Dipisah karena kalau pengembalian ikut dihitung sebagai pengeluaran,
     * dana cair akan terbaca habis terpakai padahal sebagiannya kembali.
     */
    public const PENGELUARAN = 'Pengeluaran';

    public const PENGEMBALIAN = 'Pengembalian';

    /**
     * @return array<int, string>
     */
    public static function status(): array
    {
        return [self::MENUNGGU_REVIEW, self::DISETUJUI, self::DITOLAK_FINANCE];
    }

    /**
     * @return array<int, string>
     */
    public static function jenis(): array
    {
        return [self::PENGELUARAN, self::PENGEMBALIAN];
    }

    /**
     * @return array<string, string>
     */
    public static function warnaStatus(): array
    {
        return [
            self::MENUNGGU_REVIEW => 'amber',
            self::DISETUJUI => 'green',
            self::DITOLAK_FINANCE => 'red',
        ];
    }
}