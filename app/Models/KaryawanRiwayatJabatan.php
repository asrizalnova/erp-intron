<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat jabatan / mutasi karyawan
 * Asal data: sheet `RiwayatJabatan_Karyawan` di Apps Script.
 */
class KaryawanRiwayatJabatan extends Model
{

    protected $table = 'hr_karyawan_riwayat_jabatan';

    protected $fillable = [
        'id',
        'karyawan_id',
        'jabatan',
        'departemen',
        'tanggal_mulai',
        'tanggal_berakhir',
        'keterangan',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_berakhir' => 'date',
    ];

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }
}
