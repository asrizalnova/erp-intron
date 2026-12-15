<?php

declare(strict_types=1);

namespace App\Support;

/** Pilihan & aturan menu GA: inventaris, pengadaan, checklist 5S. */
final class GaOption
{
    public const AKTIF = 'Aktif';

    public const NONAKTIF = 'Nonaktif';

    public const MASUK = 'Masuk';

    public const KELUAR = 'Keluar';

    // Alur pengajuan pembelian.
    public const DIAJUKAN = 'Diajukan';

    public const DISETUJUI = 'Disetujui';

    public const DITOLAK = 'Ditolak';

    public const DIBELI = 'Dibeli';

    public const DITERIMA = 'Diterima';

    /** @return list<string> */
    public static function statusPengajuan(): array
    {
        return [self::DIAJUKAN, self::DISETUJUI, self::DITOLAK, self::DIBELI, self::DITERIMA];
    }

    /** @return array<string, string> */
    public static function warnaPengajuan(): array
    {
        return [self::DIAJUKAN => 'amber', self::DISETUJUI => 'sky', self::DITOLAK => 'red', self::DIBELI => 'brand', self::DITERIMA => 'green'];
    }

    // ----- Pemantauan aset -----
    public const KONDISI_BAIK = 'Baik';

    public const KONDISI_PERBAIKAN = 'Perlu perbaikan';

    public const KONDISI_RUSAK = 'Rusak';

    public const KONDISI_HILANG = 'Hilang';

    /** @return list<string> */
    public static function kondisiAset(): array
    {
        return [self::KONDISI_BAIK, self::KONDISI_PERBAIKAN, self::KONDISI_RUSAK, self::KONDISI_HILANG];
    }

    /** @return array<string, string> */
    public static function warnaKondisi(): array
    {
        return [self::KONDISI_BAIK => 'green', self::KONDISI_PERBAIKAN => 'amber', self::KONDISI_RUSAK => 'red', self::KONDISI_HILANG => 'slate'];
    }

    /** Aset dicek ulang kalau terakhir dicek lebih dari ini (hari), atau kondisinya bukan Baik. */
    public const ASET_INTERVAL_HARI = 90;

    // ----- Pemeliharaan fasilitas -----
    public const DILAPORKAN = 'Dilaporkan';

    public const DIKERJAKAN = 'Dikerjakan';

    public const SELESAI = 'Selesai';

    /** @return list<string> */
    public static function statusPemeliharaan(): array
    {
        return [self::DILAPORKAN, self::DIKERJAKAN, self::SELESAI];
    }

    /** @return array<string, string> */
    public static function warnaPemeliharaan(): array
    {
        return [self::DILAPORKAN => 'amber', self::DIKERJAKAN => 'sky', self::SELESAI => 'green'];
    }

    public const PRIORITAS = ['Tinggi', 'Sedang', 'Rendah'];

    /** @return array<string, string> */
    public static function warnaPrioritas(): array
    {
        return ['Tinggi' => 'red', 'Sedang' => 'amber', 'Rendah' => 'slate'];
    }

    /** 5S: kunci kolom => [nama Jepang (romaji), arti]. */
    public const LIMA_S = [
        'seiri' => ['Seiri', 'Ringkas — pisahkan & buang yang tidak perlu'],
        'seiton' => ['Seiton', 'Rapi — tiap barang punya tempat'],
        'seiso' => ['Seiso', 'Resik — bersih & bebas kotoran'],
        'seiketsu' => ['Seiketsu', 'Rawat — standar kebersihan dijaga'],
        'shitsuke' => ['Shitsuke', 'Rajin — jadi kebiasaan semua orang'],
    ];

    /** Arti skor 1-5. */
    public const SKOR = [1 => 'Sangat kurang', 2 => 'Kurang', 3 => 'Cukup', 4 => 'Baik', 5 => 'Sangat baik'];

    public const BAIK = 'Baik';

    public const CUKUP = 'Cukup';

    public const PERBAIKAN = 'Perlu perbaikan';

    /** Area yang tidak dicek lebih dari ini (hari) ditandai perlu dicek. */
    public const LIMA_S_INTERVAL_HARI = 30;

    /** Status dari rata-rata skor: >= 4 Baik, >= 3 Cukup, sisanya Perlu perbaikan. */
    public static function status5s(float $rata): string
    {
        return $rata >= 4 ? self::BAIK : ($rata >= 3 ? self::CUKUP : self::PERBAIKAN);
    }

    /** @return array<string, string> */
    public static function warna5s(): array
    {
        return [self::BAIK => 'green', self::CUKUP => 'amber', self::PERBAIKAN => 'red'];
    }
}
