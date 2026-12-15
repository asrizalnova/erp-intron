<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jurnal harian sensei per kelas
 * Asal data: sheet `LaporanHarian_Akademik` di Apps Script.
 */
class LaporanHarian extends Model
{

    protected $table = 'akademik_laporan_harian';

    protected $fillable = [
        'id',
        'tanggal',
        'kelas_id',
        'level',
        'nama_sensei',
        'materi',
        'kendala',
        'catatan',
        'dicatat_oleh',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }
}
