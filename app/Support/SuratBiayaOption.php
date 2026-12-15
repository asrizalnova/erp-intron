<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Aturan tetap modul Surat Biaya.
 *
 * Nilai statusnya disalin dari SuratBiaya.gs.
 *
 * Alur suratnya tiga tahap, dan pembagiannya disengaja:
 *
 *   Draft   : Finance menyiapkan isinya, BELUM punya nomor surat.
 *   Terbit  : nomor surat terbit, isinya dibekukan, siap dikirim.
 *   Terkirim: Marketing sudah menyampaikan ke siswa.
 *
 * Nomor surat baru terbit di tahap kedua, bukan saat draft dibuat, karena
 * penomoran berjalan berurutan dan draft yang dihapus akan meninggalkan
 * lubang di urutan nomor yang tidak bisa dijelaskan ke auditor.
 */
final class SuratBiayaOption
{
    public const DRAFT = 'Draft';

    public const TERBIT = 'Terbit';

    public const TERKIRIM = 'Terkirim';

    /**
     * Kode dokumen untuk PenomoranService.
     *
     * Ganti kalau kode resmi di kantor berbeda.
     */
    public const KODE_DOKUMEN = 'SB';

    /**
     * Isi bawaan surat.
     *
     * Semuanya bisa diubah Finance di form sebelum surat diterbitkan. Yang
     * disimpan di baris surat adalah hasil akhirnya, bukan nilai bawaan ini,
     * supaya surat lama tidak ikut berubah saat bawaannya diganti.
     *
     * @return array<string, string>
     */
    public static function bawaan(): array
    {
        return [
            'bank' => 'Bank SMBC Indonesia',
            'nomor_rekening' => '01273001413',
            'nama_rekening' => 'PT Intron Global Indonesia',
            'penandatangan_nama' => 'Rianti Novitasari ',
            'penandatangan_jabatan' => 'Finance Staff',
            'tembusan' => 'Marketing, Akademik',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function status(): array
    {
        return [self::DRAFT, self::TERBIT, self::TERKIRIM];
    }

    /**
     * @return array<string, string>
     */
    public static function warnaStatus(): array
    {
        return [
            self::DRAFT => 'slate',
            self::TERBIT => 'sky',
            self::TERKIRIM => 'green',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function penjelasanStatus(): array
    {
        return [
            self::DRAFT => 'Masih disiapkan Finance, belum punya nomor surat dan belum bisa dikirim.',
            self::TERBIT => 'Nomor surat sudah terbit dan isinya dibekukan. Marketing bisa mengunduh dan menyampaikannya.',
            self::TERKIRIM => 'Marketing sudah menyampaikan surat ini ke siswa.',
        ];
    }
}