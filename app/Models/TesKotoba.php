<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Nilai tes kotoba per level & bab
 * Asal data: sheet `TesKotoba_Akademik` di Apps Script.
 */
class TesKotoba extends Model
{

    protected $table = 'akademik_tes_kotoba';

    protected $fillable = [
        'id',
        'kelas_id',
        'level',
        'bab',
        'siswa_id',
        'tanggal',
        'nilai',
        'dicatat_oleh',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'nilai' => 'decimal:2',
    ];

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }
}
