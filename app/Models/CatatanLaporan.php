<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan sensei & orang tua per siswa per nomor laporan
 * Asal data: sheet `CatatanLaporan_Akademik` di Apps Script.
 */
class CatatanLaporan extends Model
{
    protected $table = 'akademik_catatan_laporan';
    protected $primaryKey = null;
    public $incrementing = false;

    protected $fillable = [
        'siswa_id',
        'nomor_laporan',
        'catatan_sensei',
        'catatan_orang_tua',
    ];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }
}
