<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kelas / batch pelatihan
 * Asal data: sheet `Kelas_Akademik` di Apps Script.
 */
class Kelas extends Model
{

    protected $table = 'akademik_kelas';

    protected $fillable = [
        'id',
        'nama_kelas',
        'tanggal_mulai',
        'tanggal_selesai_rencana',
        'pengajar',
        'status',
        'catatan',
        'pic',
        'level',
        'urutan',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai_rencana' => 'date',
        'urutan' => 'integer',
    ];

    public function siswa(): HasMany
    {
        return $this->hasMany(Siswa::class, 'kelas_id');
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class, 'kelas_id');
    }

    public function nilai(): HasMany
    {
        return $this->hasMany(Nilai::class, 'kelas_id');
    }

    public function tes_kotoba(): HasMany
    {
        return $this->hasMany(TesKotoba::class, 'kelas_id');
    }

    public function ujian_akhir(): HasMany
    {
        return $this->hasMany(UjianAkhir::class, 'kelas_id');
    }

    public function laporan_harian(): HasMany
    {
        return $this->hasMany(LaporanHarian::class, 'kelas_id');
    }

    public function pelanggaran(): HasMany
    {
        return $this->hasMany(Pelanggaran::class, 'kelas_id');
    }
}
