<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Nilai checkpoint per siswa
 * Asal data: sheet `Nilai_Akademik` di Apps Script.
 */
class Nilai extends Model
{

    protected $table = 'akademik_nilai';

    protected $fillable = [
        'id',
        'kelas_id',
        'siswa_id',
        'checkpoint',
        'tanggal_ujian',
        'huruf_kosakata',
        'ekspresi',
        'bacaan',
        'mendengar',
        'percakapan',
        'dicatat_oleh',
    ];

    protected $casts = [
        'tanggal_ujian' => 'date',
        'huruf_kosakata' => 'decimal:2',
        'ekspresi' => 'decimal:2',
        'bacaan' => 'decimal:2',
        'mendengar' => 'decimal:2',
        'percakapan' => 'decimal:2',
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
