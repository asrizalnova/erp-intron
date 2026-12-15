<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Skema field Data Karyawan — salinan DATA_KARYAWAN_FIELD_SCHEMA (Config.gs).
 *
 * Form dan tabel dibangun DARI skema ini, bukan ditulis field per field.
 * Tiga puluh dua field dalam enam kelompok; menulisnya manual di PHP, di
 * FormRequest, dan lagi di Svelte berarti tiga tempat yang harus diingat
 * setiap kali HR minta satu kolom tambahan.
 *
 * Modul ini BERDIRI SENDIRI dari tabel `system_users`. Ini biodata dan data
 * kepegawaian seluruh karyawan LPK (NIK, NPWP, BPJS, rekening gaji), bukan
 * pengaturan akses aplikasi. Banyak karyawan tidak punya akun portal, dan
 * sebaliknya akun portal bisa dipegang orang yang bukan karyawan tetap.
 */
final class KaryawanOption
{
    public const AKTIF = 'Aktif';

    public const NONAKTIF = 'Nonaktif';

    /**
     * @return array<int, string>
     */
    public static function status(): array
    {
        return [self::AKTIF, self::NONAKTIF];
    }

    /**
     * @return array<string, string>
     */
    public static function warnaStatus(): array
    {
        return [
            self::AKTIF => 'green',
            self::NONAKTIF => 'slate',
        ];
    }

    /**
     * Satu-satunya sumber kebenaran daftar field.
     *
     * - key    : nama kolom di tabel hr_data_karyawan
     * - label  : judul yang dilihat HR
     * - tipe   : text | select | date | email | textarea
     * - grup   : pengelompokan di form dan halaman detail
     * - wajib  : divalidasi server, ditandai bintang di form
     * - opsi   : pilihan untuk tipe select
     * - bebas  : select yang boleh diisi nilai di luar daftar
     *
     * @return array<int, array<string, mixed>>
     */
    public static function skema(): array
    {
        return [
            // ---- Data Pribadi ----
            ['key' => 'nomor_induk', 'label' => 'ID Karyawan', 'tipe' => 'text', 'grup' => 'Data Pribadi', 'wajib' => true],
            ['key' => 'nama_depan', 'label' => 'Nama Depan', 'tipe' => 'text', 'grup' => 'Data Pribadi', 'wajib' => true],
            ['key' => 'nama_belakang', 'label' => 'Nama Belakang', 'tipe' => 'text', 'grup' => 'Data Pribadi'],
            ['key' => 'jenis_kelamin', 'label' => 'Jenis Kelamin', 'tipe' => 'select', 'grup' => 'Data Pribadi', 'opsi' => ['Laki-laki', 'Perempuan']],
            ['key' => 'tempat_lahir', 'label' => 'Tempat Lahir', 'tipe' => 'text', 'grup' => 'Data Pribadi'],

            // Kolomnya NOT NULL di tabel dan tanggal tidak bisa diisi string
            // kosong, jadi ini wajib sampai kolomnya dibuat nullable.
            ['key' => 'tanggal_lahir', 'label' => 'Tanggal Lahir', 'tipe' => 'date', 'grup' => 'Data Pribadi', 'wajib' => true],

            ['key' => 'warga_negara', 'label' => 'Warga Negara', 'tipe' => 'select', 'grup' => 'Data Pribadi', 'opsi' => ['Indonesia'], 'bebas' => true],
            ['key' => 'agama', 'label' => 'Agama', 'tipe' => 'select', 'grup' => 'Data Pribadi', 'opsi' => ['Islam', 'Kristen Protestan', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'], 'bebas' => true],
            ['key' => 'status_pernikahan', 'label' => 'Status Pernikahan', 'tipe' => 'select', 'grup' => 'Data Pribadi', 'opsi' => ['Belum Menikah', 'Menikah', 'Cerai'], 'bebas' => true],
            ['key' => 'nomor_ktp', 'label' => 'Nomor KTP (NIK)', 'tipe' => 'text', 'grup' => 'Data Pribadi'],

            // ---- Kontak & Alamat ----
            ['key' => 'email', 'label' => 'Email', 'tipe' => 'email', 'grup' => 'Kontak & Alamat'],
            ['key' => 'no_telepon', 'label' => 'No. Telepon', 'tipe' => 'text', 'grup' => 'Kontak & Alamat'],
            ['key' => 'alamat_domisili', 'label' => 'Alamat Domisili', 'tipe' => 'textarea', 'grup' => 'Kontak & Alamat'],

            // ---- Kepegawaian ----
            ['key' => 'jabatan', 'label' => 'Jabatan', 'tipe' => 'text', 'grup' => 'Kepegawaian', 'wajib' => true],
            ['key' => 'departemen', 'label' => 'Departemen / Organisasi', 'tipe' => 'select', 'grup' => 'Kepegawaian', 'opsi' => ['Human Resources Development Department', 'Marketing', 'Finance', 'Leading all departments'], 'bebas' => true],
            ['key' => 'job_level', 'label' => 'Job Level', 'tipe' => 'select', 'grup' => 'Kepegawaian', 'opsi' => ['Staff', 'Managerial'], 'bebas' => true],
            ['key' => 'grade', 'label' => 'Grade', 'tipe' => 'text', 'grup' => 'Kepegawaian'],
            ['key' => 'class', 'label' => 'Class', 'tipe' => 'text', 'grup' => 'Kepegawaian'],
            ['key' => 'status_kepegawaian', 'label' => 'Status Kepegawaian', 'tipe' => 'select', 'grup' => 'Kepegawaian', 'opsi' => ['PKWT - Contract (Probation/Pelatihan)', 'PKWT - Contract'], 'bebas' => true],
            ['key' => 'jadwal_kerja', 'label' => 'Jadwal Kerja', 'tipe' => 'text', 'grup' => 'Kepegawaian'],
            // 'format' => 'dmy': diketik dan ditampilkan sebagai dd/mm/yyyy, bukan date picker browser.
            ['key' => 'tanggal_masuk', 'label' => 'Tanggal Masuk', 'tipe' => 'date', 'grup' => 'Kepegawaian', 'format' => 'dmy'],
            ['key' => 'tanggal_berakhir_status', 'label' => 'Tanggal Berakhir Status', 'tipe' => 'date', 'grup' => 'Kepegawaian', 'format' => 'dmy'],
            ['key' => 'tanggal_tanda_tangan_kontrak', 'label' => 'Tanggal Tanda Tangan Kontrak', 'tipe' => 'date', 'grup' => 'Kepegawaian'],
            ['key' => 'tanggal_resign', 'label' => 'Tanggal Resign', 'tipe' => 'date', 'grup' => 'Kepegawaian'],

            // ---- Pajak ----
            ['key' => 'npwp', 'label' => 'NPWP', 'tipe' => 'text', 'grup' => 'Pajak'],
            ['key' => 'tanggal_efektif_pajak', 'label' => 'Tanggal Efektif Pajak', 'tipe' => 'date', 'grup' => 'Pajak'],
            ['key' => 'status_ptkp', 'label' => 'Status PTKP', 'tipe' => 'select', 'grup' => 'Pajak', 'opsi' => ['TK/0', 'TK/1', 'TK/2', 'TK/3', 'K/0', 'K/1', 'K/2', 'K/3'], 'bebas' => true],

            // ---- Perbankan ----
            ['key' => 'nama_bank', 'label' => 'Nama Bank', 'tipe' => 'select', 'grup' => 'Perbankan', 'opsi' => ['BCA', 'Mandiri', 'BNI', 'BRI', 'CIMB Niaga'], 'bebas' => true],

            // Nomor rekening sengaja tetap teks, bukan angka: nol di depan
            // umum di nomor rekening dan harus tetap utuh.
            ['key' => 'nomor_rekening', 'label' => 'Nomor Rekening', 'tipe' => 'text', 'grup' => 'Perbankan'],

            ['key' => 'nama_pemilik_rekening', 'label' => 'Nama Pemilik Rekening', 'tipe' => 'text', 'grup' => 'Perbankan'],

            // ---- BPJS ----
            ['key' => 'bpjs_ketenagakerjaan', 'label' => 'BPJS Ketenagakerjaan', 'tipe' => 'text', 'grup' => 'BPJS'],
            ['key' => 'bpjs_kesehatan', 'label' => 'BPJS Kesehatan', 'tipe' => 'text', 'grup' => 'BPJS'],
        ];
    }

    /**
     * Urutan kelompok di form dan halaman detail.
     *
     * @return array<int, string>
     */
    public static function grup(): array
    {
        return ['Data Pribadi', 'Kontak & Alamat', 'Kepegawaian', 'Pajak', 'Perbankan', 'BPJS'];
    }

    /**
     * @return array<int, string>
     */
    public static function kunci(): array
    {
        return array_column(self::skema(), 'key');
    }

    /**
     * Kolom bertipe tanggal, dipakai untuk mengubah string kosong jadi null
     * sebelum disimpan.
     *
     * @return array<int, string>
     */
    public static function kunciTanggal(): array
    {
        return array_column(
            array_filter(self::skema(), fn (array $f): bool => $f['tipe'] === 'date'),
            'key',
        );
    }

    /**
     * Kolom teks yang NOT NULL di tabel padahal boleh kosong menurut skema.
     *
     * Nilainya diisi string kosong, bukan null, supaya penyimpanan tidak
     * gagal selama kolomnya belum dibuat nullable.
     *
     * @return array<int, string>
     */
    public static function teksWajibIsi(): array
    {
        return [
            'nama_belakang', 'jenis_kelamin', 'tempat_lahir', 'warga_negara',
            'agama', 'status_pernikahan', 'nomor_ktp', 'email', 'no_telepon',
            'alamat_domisili', 'departemen', 'nama_bank', 'nomor_rekening',
            'nama_pemilik_rekening',
        ];
    }
}