<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\SuggestionOption;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Suggestion System (Kaizen) karyawan.
 *
 * Asal data: sheet `SuggestionSystem_KPI` di Apps Script.
 *
 * Modul ini TIDAK berelasi ke Evaluasi KPI. Letaknya di grup KPI karena
 * sama-sama soal kinerja, tapi usulan Kaizen tidak menambah atau mengurangi
 * skor KPI siapa pun.
 *
 * `nama_pengaju` dan `jabatan_pengaju` adalah snapshot saat mengajukan, bukan
 * relasi. Usulan tahun lalu harus tetap terbaca atas nama jabatan yang dipegang
 * orang itu saat mengajukan, bukan jabatannya sekarang.
 *
 * Kolom `bukti_sebelum_url` dan `bukti_setelah_url` menyimpan PATH di disk
 * privat, bukan URL. Nama kolomnya warisan portal lama yang memakai Drive.
 */
class SuggestionSystem extends Model
{
    protected $table = 'kpi_suggestion_system';

    protected $fillable = [
        'tgl_efektif',
        'no_registrasi_ss',
        'kriteria_ss',
        'username',
        'nama_pengaju',
        'jabatan_pengaju',
        'judul_ss',
        'bukti_sebelum_url',
        'bukti_sebelum_nama',
        'bukti_setelah_url',
        'bukti_setelah_nama',
        'keterangan_hasil',
        'status_reward',
        'catatan_hr',
    ];

    protected function casts(): array
    {
        return [
            'tgl_efektif' => 'date',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Scope
    |--------------------------------------------------------------------------
    */

    public function scopeMilik(Builder $query, string $username): Builder
    {
        return $query->whereRaw('LOWER(username) = ?', [mb_strtolower($username)]);
    }

    public function scopeBelumDinilai(Builder $query): Builder
    {
        return $query->where('status_reward', SuggestionOption::BELUM_DINILAI);
    }

    public function scopeCari(Builder $query, ?string $kata): Builder
    {
        if (blank($kata)) {
            return $query;
        }

        $like = '%'.$kata.'%';

        return $query->where(function (Builder $q) use ($like): void {
            $q->where('judul_ss', 'like', $like)
                ->orWhere('nama_pengaju', 'like', $like)
                ->orWhere('no_registrasi_ss', 'like', $like);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Helper
    |--------------------------------------------------------------------------
    */

    public function sudahDinilai(): bool
    {
        return $this->status_reward !== SuggestionOption::BELUM_DINILAI;
    }

    /**
     * Pengaju masih boleh mengubah usulannya selama HR belum menilai. Setelah
     * dinilai, usulan jadi riwayat resmi: mengubah isinya akan membuat catatan
     * dan keputusan HR tidak lagi nyambung dengan apa yang dinilai.
     */
    public function bisaDiubah(): bool
    {
        return ! $this->sudahDinilai();
    }

    /**
     * @param  'sebelum'|'setelah'  $sisi
     */
    public function pathBukti(string $sisi): ?string
    {
        return $sisi === 'sebelum' ? $this->bukti_sebelum_url : $this->bukti_setelah_url;
    }

    /**
     * @param  'sebelum'|'setelah'  $sisi
     */
    public function namaBukti(string $sisi): ?string
    {
        $path = $this->pathBukti($sisi);

        if (blank($path)) {
            return null;
        }

        $nama = $sisi === 'sebelum' ? $this->bukti_sebelum_nama : $this->bukti_setelah_nama;

        return $nama ?: basename($path);
    }
}