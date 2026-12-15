<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat pelatihan karyawan
 * Asal data: sheet `RiwayatPelatihan_Karyawan` di Apps Script.
 */
class KaryawanRiwayatPelatihan extends Model
{

    protected $table = 'hr_karyawan_riwayat_pelatihan';

    protected $fillable = [
        'id',
        'karyawan_id',
        'nama_pelatihan',
        'penyelenggara',
        'tanggal_mulai',
        'tanggal_selesai',
        'keterangan',
        'sertifikat_url',
        'sertifikat_nama',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
    ];

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }
}
