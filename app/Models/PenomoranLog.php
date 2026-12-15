<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Log nomor dokumen yang sudah terpakai
 * Asal data: sheet `PenomoranLog` di Apps Script.
 */
class PenomoranLog extends Model
{

    protected $table = 'penomoran_log';

    protected $fillable = [
        'id',
        'nomor_lengkap',
        'kode_dokumen',
        'kode_jabatan',
        'kode_staf',
        'username',
        'nama',
        'divisi',
        'modul',
        'referensi_id',
    ];
}
