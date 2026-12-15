<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Counter nomor dokumen per kode per bulan per tahun
 * Asal data: sheet `PenomoranCounter` di Apps Script.
 */
class PenomoranCounter extends Model
{

    protected $table = 'penomoran_counter';

    protected $fillable = [
        'id',
        'kode_dokumen',
        'bulan',
        'tahun',
        'counter_terakhir',
    ];

    protected $casts = [
        'counter_terakhir' => 'integer',
    ];
}
