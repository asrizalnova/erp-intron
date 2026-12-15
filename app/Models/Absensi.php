<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Absensi harian per siswa per kelas
 * Asal data: sheet `Absensi_Akademik` di Apps Script.
 */
class Absensi extends Model
{

    protected $table = 'akademik_absensi';

    protected $fillable = [
        'id',
        'tanggal',
        'kelas_id',
        'siswa_id',
        'status',
        'keterangan',
        'dicatat_oleh',
    ];

    protected $casts = [
        'tanggal' => 'date',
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
