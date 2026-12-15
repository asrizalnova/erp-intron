<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Daftar nilai sah untuk modul Marketing.
 *
 * Disalin dari konstanta di Config.gs portal Apps Script. Ditaruh sebagai
 * constant PHP, bukan enum MySQL, supaya menambah pilihan baru cukup mengubah
 * file ini tanpa ALTER TABLE. Portal lama juga memakai pola yang sama.
 */
final class MarketingOption
{
    /**
     * Status perjalanan calon siswa.
     *
     * STATUS_LULUS_PSIKOTES sengaja dipisah: status itu TIDAK BOLEH diset
     * manual dari Marketing. Satu-satunya yang berhak menetapkannya adalah
     * HR lewat pencatatan hasil psikotes. Kalau Marketing bisa menyetelnya
     * sendiri, Finance dan Administrasi akan menagih serta memproses siswa
     * yang sebenarnya belum pernah dipsikotes.
     */
    public const STATUS_LULUS_PSIKOTES = 'Lulus Psikotes';

    /** Status awal calon siswa baru. Status "Baru" sudah dihapus (digabung ke Dihubungi). */
    public const STATUS_AWAL = 'Dihubungi';

    /** @return array<int, string> */
    public static function status(): array
    {
        return ['Dihubungi', 'Siap Psikotes', self::STATUS_LULUS_PSIKOTES, 'Tidak Lanjut', 'Tolak'];
    }

    /**
     * Status yang boleh dipilih sendiri oleh Marketing.
     *
     * @return array<int, string>
     */
    public static function statusManual(): array
    {
        return array_values(array_diff(self::status(), [self::STATUS_LULUS_PSIKOTES]));
    }

    /** @return array<int, string> */
    public static function program(): array
    {
        return ['TG', 'GJ'];
    }

    /** @return array<int, string> */
    public static function skemaPembayaran(): array
    {
        return ['Skema 1', 'Skema 2', 'Skema 3'];
    }

    public const SKEMA_DEFAULT = 'Skema 2';

    /** @return array<int, string> */
    public static function pendidikan(): array
    {
        return ['SMP', 'SMA', 'SMK', 'S1', 'S2', 'S3'];
    }

    /** @return array<int, string> */
    public static function jenisKelamin(): array
    {
        return ['Laki-laki', 'Perempuan'];
    }

    /** @return array<int, string> */
    public static function bulan(): array
    {
        return [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
    }

    public const BATCH_NOMOR_MIN = 1;

    public const BATCH_NOMOR_MAKS = 100;

    /** Sumber bawaan yang tidak boleh diubah, dinonaktifkan, atau dihapus. */
    public const SUMBER_DEFAULT = 'Lainnya';

    /**
     * Susun label batch dari tiga bagian, atau null bila ketiganya kosong.
     *
     * Mengikuti _komposeBatch_ di Marketing.gs: boleh kosong semua, tapi
     * tidak boleh diisi sebagian.
     *
     * @throws \InvalidArgumentException
     */
    public static function susunBatch(?int $nomor, ?string $bulan, ?int $tahun): ?string
    {
        $terisi = array_filter([$nomor, $bulan, $tahun], static fn ($v): bool => filled($v));

        if ($terisi === []) {
            return null;
        }

        if (count($terisi) < 3) {
            throw new \InvalidArgumentException('Nomor, bulan, dan tahun batch harus diisi semua atau dikosongkan semua.');
        }

        return "Batch {$nomor} - {$bulan} {$tahun}";
    }
}
