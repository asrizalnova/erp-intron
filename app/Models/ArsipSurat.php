<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Arsip surat yang pernah di-generate
 * Asal data: sheet `ArsipSurat_Log` di Apps Script.
 */
class ArsipSurat extends Model
{

    protected $table = 'penomoran_arsip_surat';

    protected $fillable = [
        'id',
        'jenis',
        'nomor',
        'batch',
        'tanggal_surat',
        'params',
        'file_id',
        'nama_file',
        'pembuat_username',
        'pembuat_nama',
    ];

    protected $casts = [
        'tanggal_surat' => 'date',
    ];
}
