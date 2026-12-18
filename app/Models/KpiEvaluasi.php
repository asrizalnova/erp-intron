<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\KpiOption;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu periode evaluasi KPI untuk satu karyawan.
 *
 * Asal data: sheet `Evaluasi_KPI` di portal Apps Script.
 *
 * `atasan_username`, `jabatan`, dan `nama_karyawan` adalah SNAPSHOT saat
 * evaluasi dibuat, bukan lookup langsung ke tabel users. Itu disengaja dan
 * penting: kalau HR mengganti atasan seorang staf di tengah siklus, orang
 * yang sedang menilai tahap Atasan harus tetap bisa menyelesaikannya, dan
 * atasan baru tidak boleh otomatis dapat akses ke evaluasi lama yang bukan
 * tanggung jawabnya.
 */
class KpiEvaluasi extends Model
{
    protected $table = 'kpi_evaluasi';

    protected $fillable = [
        'username',
        'nama_karyawan',
        'jabatan',
        'periode',
        'nomor_dokumen',
        'atasan_username',
        'status',
        'dibuat_oleh',
        'tanggal_mandiri_diisi',
        'tanggal_atasan_diisi',
        'tanggal_pimpinan_diisi',
        'diselesaikan_oleh',
        'batas_mandiri',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mandiri_diisi' => 'datetime',
            'tanggal_atasan_diisi' => 'datetime',
            'tanggal_pimpinan_diisi' => 'datetime',
            'batas_mandiri' => 'datetime',
        ];
    }

    /** Masih di tahap Mandiri dan batas waktunya sudah lewat. */
    public function lewatBatasMandiri(): bool
    {
        return $this->status === KpiOption::MENUNGGU_MANDIRI
            && $this->batas_mandiri !== null
            && $this->batas_mandiri->isPast();
    }

    public function skor(): HasMany
    {
        return $this->hasMany(KpiSkor::class, 'kpi_evaluasi_id');
    }

    /**
     * Hitung total persen, pecahan per jenis, dan kategorinya.
     *
     * Murni dari baris skor yang sudah dimuat, tanpa query tambahan, supaya
     * aman dipanggil di dalam perulangan setelah eager load.
     *
     * @return array{total: float, teknis: float, personaliti: float, kategori: string, multiplier: float}
     */
    public function hitung(): array
    {
        $total = $teknis = $personaliti = 0.0;

        foreach ($this->skor as $baris) {
            $kontribusi = $baris->kontribusi();
            $total += $kontribusi;

            if ($baris->jenis === KpiOption::TEKNIS) {
                $teknis += $kontribusi;
            } else {
                $personaliti += $kontribusi;
            }
        }

        $kategori = KpiOption::kategoriDari($total);

        return [
            'total' => round($total, 2),
            'teknis' => round($teknis, 2),
            'personaliti' => round($personaliti, 2),
            'kategori' => $kategori['status'],
            'multiplier' => $kategori['multiplier'],
        ];
    }

    public function scopeMilik(Builder $query, string $username): Builder
    {
        return $query->whereRaw('LOWER(username) = ?', [mb_strtolower($username)]);
    }

    /** Evaluasi yang menunggu penilaian dari seorang atasan tertentu. */
    public function scopeMenungguAtasan(Builder $query, string $username): Builder
    {
        return $query->where('status', KpiOption::MENUNGGU_ATASAN)
            ->whereRaw('LOWER(atasan_username) = ?', [mb_strtolower($username)]);
    }

    /**
     * Sembunyikan KPI milik pengguna yang ditandai "Sembunyikan dari KPI" oleh
     * Superadmin (mis. Manajer): tidak muncul di penilaian, daftar, resume, dan badge.
     */
    public function scopeTampil(Builder $query): Builder
    {
        return $query->whereNotIn('username', User::query()->where('tanpa_kpi', true)->select('username'));
    }

    public function scopeMenungguPimpinan(Builder $query): Builder
    {
        return $query->where('status', KpiOption::MENUNGGU_PIMPINAN);
    }
}