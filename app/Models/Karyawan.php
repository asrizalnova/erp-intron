<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\KaryawanOption;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Data induk karyawan LPK.
 *
 * Asal data: sheet `DataKaryawan_HR` di Apps Script.
 *
 * BERDIRI SENDIRI dari tabel `system_users`. Tabel ini biodata dan data
 * kepegawaian seluruh karyawan (NIK, NPWP, BPJS, rekening gaji), sedangkan
 * `system_users` mengatur siapa boleh membuka menu apa di portal. Banyak
 * karyawan tidak punya akun portal, dan satu akun portal bisa dipegang orang
 * yang bukan karyawan tetap. Menggabungkannya akan memaksa HR membuatkan akun
 * login hanya supaya datanya bisa dicatat.
 *
 * Kolom `status` (Aktif/Nonaktif) TIDAK diubah lewat form edit, melainkan
 * lewat aksi tersendiri. Menandai orang resign adalah keputusan, bukan
 * koreksi data, dan tidak boleh ikut berubah tanpa sengaja saat HR membetulkan
 * nomor telepon.
 */
class Karyawan extends Model
{
    protected $table = 'hr_data_karyawan';

    public function getFillable(): array
    {
        // Diturunkan dari skema supaya menambah satu field cukup disentuh di
        // satu tempat, bukan di sini dan di sana.
        return [...KaryawanOption::kunci(), 'status', 'dibuat_oleh', 'diperbarui_oleh'];
    }

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tanggal_masuk' => 'date',
            'tanggal_berakhir_status' => 'date',
            'tanggal_tanda_tangan_kontrak' => 'date',
            'tanggal_resign' => 'date',
            'tanggal_efektif_pajak' => 'date',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi
    |--------------------------------------------------------------------------
    */

    public function riwayatPelatihan(): HasMany
    {
        return $this->hasMany(KaryawanRiwayatPelatihan::class, 'karyawan_id');
    }

    public function riwayatPendidikan(): HasMany
    {
        return $this->hasMany(KaryawanRiwayatPendidikan::class, 'karyawan_id');
    }

    public function riwayatJabatan(): HasMany
    {
        return $this->hasMany(KaryawanRiwayatJabatan::class, 'karyawan_id');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(KaryawanDokumen::class, 'karyawan_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Scope
    |--------------------------------------------------------------------------
    */

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', KaryawanOption::AKTIF);
    }

    public function scopeCari(Builder $query, ?string $kata): Builder
    {
        if (blank($kata)) {
            return $query;
        }

        $like = '%'.$kata.'%';

        return $query->where(function (Builder $q) use ($like): void {
            $q->where('nama_depan', 'like', $like)
                ->orWhere('nama_belakang', 'like', $like)
                ->orWhere('nomor_induk', 'like', $like)
                ->orWhere('jabatan', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('nomor_ktp', 'like', $like);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Helper
    |--------------------------------------------------------------------------
    */

    /**
     * Nama lengkap, dengan nomor induk sebagai cadangan.
     *
     * Hanya nama depan yang wajib, jadi nama belakang bisa kosong. Kalau
     * keduanya kosong karena data lama yang belum rapi, nomor induk tetap
     * membuat barisnya bisa dikenali.
     */
    public function namaLengkap(): string
    {
        $nama = trim(($this->nama_depan ?? '').' '.($this->nama_belakang ?? ''));

        return $nama !== '' ? $nama : (string) $this->nomor_induk;
    }

    public function inisial(): string
    {
        $kata = preg_split('/\s+/', $this->namaLengkap(), -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];

        $hasil = mb_substr($kata[0], 0, 1);

        if (count($kata) > 1) {
            $hasil .= mb_substr($kata[count($kata) - 1], 0, 1);
        }

        return mb_strtoupper($hasil);
    }

    public function aktif(): bool
    {
        return $this->status === KaryawanOption::AKTIF;
    }

    /**
     * Usia dalam tahun, dihitung saat dibaca.
     *
     * Tidak disimpan sebagai kolom, karena angka yang disimpan akan salah
     * besok pagi dan tidak ada yang memperbaruinya.
     */
    public function usia(): ?int
    {
        return $this->tanggal_lahir?->age;
    }

    /**
     * Sisa hari sampai status kepegawaian berakhir.
     *
     * Negatif berarti sudah lewat. Dipakai menandai kontrak yang mendekati
     * habis, supaya HR tidak baru sadar setelah tanggalnya lewat.
     */
    public function sisaHariKontrak(): ?int
    {
        if ($this->tanggal_berakhir_status === null) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->tanggal_berakhir_status->startOfDay(), false);
    }
}