<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Siswa pelatihan, berasal dari leads yang lulus psikotes
 * Asal data: sheet `Siswa_Akademik` di Apps Script.
 */
class Siswa extends Model
{

    protected $table = 'akademik_siswa';

    protected $fillable = [
        'id',
        'lead_id',
        'nama_calon',
        'kontak',
        'kelas_id',
        'status_pelatihan',
        'catatan',
        'pic',
        'tanggal_masuk',
        'program',
        'status_siswa',
    ];

    protected $casts = [
        'tanggal_masuk' => 'datetime',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class, 'siswa_id');
    }

    public function nilai(): HasMany
    {
        return $this->hasMany(Nilai::class, 'siswa_id');
    }

    public function tes_kotoba(): HasMany
    {
        return $this->hasMany(TesKotoba::class, 'siswa_id');
    }

    public function ujian_akhir(): HasMany
    {
        return $this->hasMany(UjianAkhir::class, 'siswa_id');
    }

    public function ujian_sertifikasi(): HasMany
    {
        return $this->hasMany(UjianSertifikasi::class, 'siswa_id');
    }

    public function catatan_laporan(): HasMany
    {
        return $this->hasMany(CatatanLaporan::class, 'siswa_id');
    }

    public function pelanggaran(): HasMany
    {
        return $this->hasMany(Pelanggaran::class, 'siswa_id');
    }

    public function kandidat_job_matching(): HasMany
    {
        return $this->hasMany(KandidatJobMatching::class, 'siswa_id');
    }
}
