<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Master kode pelanggaran siswa + poin
 * Asal data: sheet `MasterPelanggaran` di Apps Script.
 */
class MasterPelanggaran extends Model
{
    protected $table = 'akademik_master_pelanggaran';

    protected $fillable = [
        'kode',
        'deskripsi',
        'poin',
    ];

    protected $casts = [
        'kode' => 'integer',
        'poin' => 'integer',
    ];
}
