<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Master kode dokumen untuk penomoran surat
 * Asal data: sheet `KodeDokumen_Penomoran` di Apps Script.
 */
class KodeDokumen extends Model
{

    protected $table = 'penomoran_kode_dokumen';

    protected $fillable = [
        'id',
        'kode',
        'nama',
        'status',
    ];
}
