<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Berkas karyawan (KTP, ijazah, kontrak, dst)
 * Asal data: sheet `Dokumen_Karyawan` di Apps Script.
 */
class KaryawanDokumen extends Model
{

    protected $table = 'hr_karyawan_dokumen';

    protected $fillable = [
        'id',
        'karyawan_id',
        'jenis_dokumen',
        'file_url',
        'file_nama',
        'keterangan',
        'diunggah_oleh',
    ];

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }
}
