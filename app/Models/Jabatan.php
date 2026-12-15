<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Master jabatan + kode jabatan untuk penomoran dokumen
 * Asal data: sheet `MasterJabatan_HR` di Apps Script.
 */
class Jabatan extends Model
{

    protected $table = 'hr_master_jabatan';

    protected $fillable = [
        'id',
        'nama',
        'status',
        'kode_jabatan',
    ];
}
