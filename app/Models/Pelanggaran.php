<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan pelanggaran siswa
 * Asal data: sheet `Pelanggaran_Akademik` di Apps Script.
 */
class Pelanggaran extends Model
{

    protected $table = 'akademik_pelanggaran';

    protected $fillable = [
        'id',
        'tanggal',
        'kelas_id',
        'siswa_id',
        'kode',
        'deskripsi',
        'poin',
        'catatan',
        'dicatat_oleh',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'poin' => 'integer',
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
