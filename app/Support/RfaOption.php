<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Aturan tetap modul RFA (Request for Application).
 *
 * Nilai status disalin apa adanya dari STATUS_RFA di Config.gs, karena data
 * lama di spreadsheet memakai teks persis ini.
 *
 * Alurnya dua tahap berurutan tapi BERCABANG saat ditolak:
 *
 *   Menunggu Finance --ACC--> Menunggu Direktur --Setuju--> Disetujui
 *          |                          |                        |
 *       Tolak                      Tolak                   Finance transfer
 *          v                          v                        v
 *   Ditolak Finance          Ditolak Direktur            Dana Dicairkan
 *
 * Karena bercabang, status tujuan ditulis eksplisit di tiap aksi, bukan
 * "status berikutnya di array". Urutan array ini cuma referensi.
 */
final class RfaOption
{
    /** Kode dokumen untuk nomor RFA, dipakai PenomoranService. */
    public const KODE_DOKUMEN = 'RFA';

    public const MODUL = 'RFA';

    public const MENUNGGU_FINANCE = 'Menunggu Finance';

    public const MENUNGGU_DIREKTUR = 'Menunggu Direktur';

    public const DISETUJUI = 'Disetujui';

    public const DITOLAK_FINANCE = 'Ditolak Finance';

    public const DITOLAK_DIREKTUR = 'Ditolak Direktur';

    public const DANA_DICAIRKAN = 'Dana Dicairkan';

    public const OPEX = 'OPEX';

    public const CAPEX = 'CAPEX';

    public const AKTIF = 'Aktif';

    /**
     * @return array<int, string>
     */
    public static function status(): array
    {
        return [
            self::MENUNGGU_FINANCE,
            self::MENUNGGU_DIREKTUR,
            self::DISETUJUI,
            self::DITOLAK_FINANCE,
            self::DITOLAK_DIREKTUR,
            self::DANA_DICAIRKAN,
        ];
    }

    /**
     * Status yang sudah final: tidak akan berubah lagi oleh siapa pun.
     *
     * Dana Dicairkan TIDAK termasuk, karena setelahnya masih ada LPJ.
     *
     * @return array<int, string>
     */
    public static function statusTerminal(): array
    {
        return [self::DITOLAK_FINANCE, self::DITOLAK_DIREKTUR];
    }

    /**
     * @return array<string, string>
     */
    public static function warnaStatus(): array
    {
        return [
            self::MENUNGGU_FINANCE => 'amber',
            self::MENUNGGU_DIREKTUR => 'sky',
            self::DISETUJUI => 'green',
            self::DITOLAK_FINANCE => 'red',
            self::DITOLAK_DIREKTUR => 'red',
            self::DANA_DICAIRKAN => 'green',
        ];
    }

    /**
     * Penjelasan tiap status untuk pemohon, supaya tidak perlu bertanya ke
     * Finance cuma untuk tahu posisi pengajuannya.
     *
     * @return array<string, string>
     */
    public static function penjelasanStatus(): array
    {
        return [
            self::MENUNGGU_FINANCE => 'Finance belum memeriksa. Selama masih di sini kamu bisa mengubah atau menghapus pengajuan ini.',
            self::MENUNGGU_DIREKTUR => 'Sudah lolos Finance, menunggu keputusan Direktur.',
            self::DISETUJUI => 'Disetujui Direktur. Menunggu Finance mentransfer dananya.',
            self::DITOLAK_FINANCE => 'Ditolak Finance. Ajukan baru kalau masih diperlukan.',
            self::DITOLAK_DIREKTUR => 'Ditolak Direktur. Ajukan baru kalau masih diperlukan.',
            self::DANA_DICAIRKAN => 'Dana sudah ditransfer. Kalau kategorinya perlu LPJ, laporkan penggunaannya di menu LPJ Saya.',
        ];
    }
}