<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat pendidikan karyawan
 * Asal data: sheet `RiwayatPendidikan_Karyawan` di Apps Script.
 */
class KaryawanRiwayatPendidikan extends Model
{

    protected $table = 'hr_karyawan_riwayat_pendidikan';

    protected $fillable = [
        'id',
        'karyawan_id',
        'jenjang_pendidikan',
        'nama_sekolah',
        'jurusan',
        'tahun_lulus',
        'keterangan',
    ];

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }
}
