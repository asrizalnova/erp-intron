<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Aturan kelengkapan dokumen siswa.
 *
 * Disalin dari Administrasi.gs. Logika "lengkap atau belum" ditaruh di sini,
 * bukan disebar di controller dan Svelte, supaya cuma ada satu tempat yang
 * menentukan artinya. Akademik dan Dashboard nanti memakai aturan yang sama.
 */
final class KelengkapanOption
{
    public const TITIP_YA = 'Ya';

    public const TITIP_TIDAK = 'Tidak';

    /** Tujuh dokumen yang didata. Urutannya dipakai juga di tampilan. */
    public const DOKUMEN = [
        'ktp' => 'KTP',
        'kk' => 'KK',
        'akte_lahir' => 'Akte Lahir',
        'ijazah' => 'Ijazah',
        'pas_foto' => 'Pas Foto',
        'skck' => 'SKCK',
        'paspor' => 'Paspor',
    ];

    /** Lima dokumen yang menentukan status "Lengkap". SKCK dan Paspor opsional. */
    public const WAJIB = ['ktp', 'kk', 'akte_lahir', 'ijazah', 'pas_foto'];

    /**
     * Penitipan ijazah yang berlaku.
     *
     * Kolomnya bisa 'Ya', 'Tidak', atau kosong (belum dipilih). Untuk baris
     * lama yang dibuat sebelum kolom ini ada, kosong tapi tanggal terima
     * ijazah sudah terisi berarti ijazahnya memang dititipkan.
     */
    public static function titipEfektif(?string $titip, mixed $terimaIjazah): string
    {
        $t = trim((string) $titip);

        if ($t === self::TITIP_YA || $t === self::TITIP_TIDAK) {
            return $t;
        }

        return filled($terimaIjazah) ? self::TITIP_YA : '';
    }

    /**
     * Dokumen wajib yang berlaku untuk satu siswa.
     *
     * Kalau ijazahnya TIDAK dititipkan ke LPK, ijazah tidak ikut dihitung
     * sebagai syarat lengkap. Tanpa aturan ini, siswa yang memang memilih
     * menyimpan ijazahnya sendiri tidak akan pernah bisa berstatus lengkap.
     *
     * @return array<int, string>
     */
    public static function wajibEfektif(string $titipEfektif): array
    {
        if ($titipEfektif === self::TITIP_TIDAK) {
            return array_values(array_diff(self::WAJIB, ['ijazah']));
        }

        return self::WAJIB;
    }

    /**
     * Hitung status kelengkapan satu siswa.
     *
     * @param  array<string, mixed>  $terima  kunci: nama dokumen, isi: tanggal diterima atau null
     * @return array{titip: string, wajib: array<int, string>, jumlah: int, total: int, lengkap: bool}
     */
    public static function status(array $terima, ?string $titip): array
    {
        $titipEfektif = self::titipEfektif($titip, $terima['ijazah'] ?? null);
        $wajib = self::wajibEfektif($titipEfektif);

        $jumlah = count(array_filter(
            $wajib,
            static fn (string $item): bool => filled($terima[$item] ?? null),
        ));

        return [
            'titip' => $titipEfektif,
            'wajib' => $wajib,
            'jumlah' => $jumlah,
            'total' => count($wajib),
            'lengkap' => $jumlah === count($wajib),
        ];
    }

    /** @return array<int, string> */
    public static function statusPerkawinan(): array
    {
        return ['Belum Menikah', 'Menikah', 'Cerai Hidup', 'Cerai Mati'];
    }

    /** @return array<int, string> */
    public static function golonganDarah(): array
    {
        return ['A', 'B', 'AB', 'O'];
    }

    /** @return array<int, string> */
    public static function jenisSekolah(): array
    {
        return ['SMP', 'SMA', 'SMK', 'MA', 'D1', 'D2', 'D3', 'D4', 'S1', 'S2'];
    }
}