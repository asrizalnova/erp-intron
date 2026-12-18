<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Pilihan baku modul Akademik (kelas, sensei, siswa). Disimpan sebagai teks
 * biasa, jadi menambah pilihan cukup mengubah daftar di sini.
 */
final class AkademikOption
{
    // Status kelas
    public const KELAS_PERSIAPAN = 'Persiapan';

    public const KELAS_BERJALAN = 'Berjalan';

    public const KELAS_SELESAI = 'Selesai';

    public const KELAS_BATAL = 'Batal';

    // Status sensei
    public const SENSEI_AKTIF = 'Aktif';

    public const SENSEI_NONAKTIF = 'Nonaktif';

    // Status pelatihan siswa
    public const SISWA_MENUNGGU = 'Menunggu Kelas';

    public const SISWA_PELATIHAN = 'Pelatihan';

    public const SISWA_CUTI = 'Cuti';

    public const SISWA_LULUS = 'Lulus Pelatihan';

    public const SISWA_KELUAR = 'Keluar';

    // Absensi harian
    public const HADIR = 'Hadir';

    public const TERLAMBAT = 'Terlambat';

    public const IZIN = 'Izin';

    public const SAKIT = 'Sakit';

    public const ALPA = 'Alpa';

    /** Kriteria ketuntasan minimal nilai checkpoint. */
    public const KKM = 75;

    /** @return list<string> */
    public static function statusAbsensi(): array
    {
        return [self::HADIR, self::TERLAMBAT, self::IZIN, self::SAKIT, self::ALPA];
    }

    /** Status yang dihitung sebagai masuk kelas. */
    public static function dihitungHadir(string $status): bool
    {
        return in_array($status, [self::HADIR, self::TERLAMBAT], true);
    }

    /** Tes kotoba: buku いろどり, 18 bab per buku, lulus kalau total poin mencapai target. */
    public const KOTOBA_BUKU = ['入門', '初級1', '初級2'];

    public const KOTOBA_BAB = 18;

    public const KOTOBA_TARGET = 300;

    /** Ujian akhir: empat aspek (kolom tabel => label, tanpa huruf Jepang supaya aman di PDF). */
    public const UJIAN_ASPEK = [
        'moji_goi' => 'Moji Goi (Huruf & Kosakata)',
        'kaiwa_hyougen' => 'Kaiwa Hyougen (Percakapan)',
        'dokkai' => 'Dokkai (Bacaan)',
        'choukai' => 'Choukai (Mendengar)',
    ];

    /** Syarat lulus ujian akhir: rata-rata ≥ KKM dan kehadiran ≥ persen ini. */
    public const UJIAN_MIN_HADIR = 80;

    public const UJIAN_LULUS = 'Lulus';

    public const UJIAN_TIDAK_LULUS = 'Tidak Lulus';

    public const UJIAN_BELUM_LENGKAP = 'Belum lengkap';

    public const UJIAN_BELUM = 'Belum diuji';

    /** @return list<string> */
    public static function statusUjian(): array
    {
        return [self::UJIAN_LULUS, self::UJIAN_TIDAK_LULUS, self::UJIAN_BELUM_LENGKAP, self::UJIAN_BELUM];
    }

    /** Ujian sertifikasi (gerbang Job Matching): JFT Basic A2 & tes keterampilan SSW. */
    public const JFT = 'JFT Basic A2';

    public const SSW = 'SSW';

    /** Skor JFT-Basic 10–250, lulus (setara A2) mulai 200. */
    public const JFT_SKOR_MAKS = 250;

    public const JFT_LULUS = 200;

    public const SERT_TERJADWAL = 'Terjadwal';

    public const SERT_LULUS = 'Lulus';

    public const SERT_TIDAK_LULUS = 'Tidak Lulus';

    public const SERT_TIDAK_HADIR = 'Tidak Hadir';

    /** @return list<string> */
    public static function hasilSertifikasi(): array
    {
        return [self::SERT_TERJADWAL, self::SERT_LULUS, self::SERT_TIDAK_LULUS, self::SERT_TIDAK_HADIR];
    }

    /** 16 bidang SSW, mengikuti daftar portal lama (supaya data lama & grafik per bidang cocok). */
    public const BIDANG_SSW = [
        'Keperawatan (Kaigo)', 'Pembersihan Gedung', 'Industri Suku Cadang & Mesin', 'Manufaktur Mesin Industri',
        'Kelistrikan & Elektronik', 'Konstruksi', 'Pembuatan Kapal & Mesin Kapal', 'Perawatan & Perbaikan Mobil',
        'Aviasi', 'Perhotelan/Akomodasi', 'Pertanian', 'Perikanan & Akuakultur',
        'Manufaktur Makanan & Minuman', 'Restoran/Jasa Makanan', 'Manufaktur Produk Kertas & Karet', 'Percetakan & Pengemasan',
    ];


    /** Nama level dalam romaji, untuk PDF (font PDF tidak punya huruf Jepang). */
    public const ROMAJI = [
        '入門' => 'Nyuumon', '初級1' => 'Shokyuu 1', '初級2' => 'Shokyuu 2', '初級' => 'Shokyuu', '中級' => 'Chuukyuu', '上級' => 'Joukyuu',
    ];

    /** @return list<string> */
    public static function checkpoint(): array
    {
        return array_map(fn (int $i): string => "Checkpoint {$i}", range(1, 10));
    }

    /** Aspek nilai checkpoint: kolom tabel => label. */
    public const ASPEK = [
        'huruf_kosakata' => 'Huruf & Kosakata',
        'ekspresi' => 'Ekspresi',
        'bacaan' => 'Bacaan',
        'mendengar' => 'Mendengar',
        'percakapan' => 'Percakapan',
    ];

    /** @return list<array{value: string, label: string}> */
    public static function level(): array
    {
        return [
            ['value' => '入門', 'label' => '入門 (Nyuumon / Pengantar)'],
            ['value' => '初級', 'label' => '初級 (Shokyuu / Dasar)'],
            ['value' => '中級', 'label' => '中級 (Chuukyuu / Menengah)'],
            ['value' => '上級', 'label' => '上級 (Joukyuu / Lanjut)'],
        ];
    }

    /** @return list<string> */
    public static function levelNilai(): array
    {
        return array_column(self::level(), 'value');
    }

    /** @return list<string> */
    public static function statusKelas(): array
    {
        return [self::KELAS_PERSIAPAN, self::KELAS_BERJALAN, self::KELAS_SELESAI, self::KELAS_BATAL];
    }

    /** @return list<string> */
    public static function statusSensei(): array
    {
        return [self::SENSEI_AKTIF, self::SENSEI_NONAKTIF];
    }

    /** @return list<string> */
    public static function statusSiswa(): array
    {
        return [self::SISWA_MENUNGGU, self::SISWA_PELATIHAN, self::SISWA_CUTI, self::SISWA_LULUS, self::SISWA_KELUAR];
    }

    /** Warna badge per status (dipakai di semua halaman akademik). */
    public static function warna(): array
    {
        return [
            self::KELAS_PERSIAPAN => 'amber',
            self::KELAS_BERJALAN => 'green',
            self::KELAS_SELESAI => 'sky',
            self::KELAS_BATAL => 'slate',
            self::SENSEI_AKTIF => 'green',
            self::SENSEI_NONAKTIF => 'slate',
            self::SISWA_MENUNGGU => 'amber',
            self::SISWA_PELATIHAN => 'green',
            self::SISWA_CUTI => 'sky',
            self::SISWA_LULUS => 'green',
            self::SISWA_KELUAR => 'red',
            self::HADIR => 'green',
            self::TERLAMBAT => 'amber',
            self::IZIN => 'sky',
            self::SAKIT => 'brand',
            self::ALPA => 'red',
        ];
    }

    /** @param list<string> $nilai @return list<array{value: string, label: string}> */
    public static function opsi(array $nilai): array
    {
        return array_map(fn (string $v): array => ['value' => $v, 'label' => $v], $nilai);
    }
}
