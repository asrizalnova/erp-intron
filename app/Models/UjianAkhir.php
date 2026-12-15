<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Nilai ujian akhir pelatihan
 * Asal data: sheet `UjianAkhir_Akademik` di Apps Script.
 */
class UjianAkhir extends Model
{

    protected $table = 'akademik_ujian_akhir';

    protected $fillable = [
        'id',
        'kelas_id',
        'siswa_id',
        'tanggal_ujian',
        'moji_goi',
        'kaiwa_hyougen',
        'dokkai',
        'choukai',
        'pewawancara',
        'persen_absensi',
        'catatan',
        'dicatat_oleh',
    ];

    protected $casts = [
        'tanggal_ujian' => 'date',
        'moji_goi' => 'decimal:2',
        'kaiwa_hyougen' => 'decimal:2',
        'dokkai' => 'decimal:2',
        'choukai' => 'decimal:2',
        'persen_absensi' => 'decimal:2',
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
