<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Laporan kerusakan & perbaikan fasilitas
 * Asal data: sheet `PemeliharaanFasilitas_GA` di Apps Script.
 */
class GaPemeliharaanFasilitas extends Model
{

    protected $table = 'ga_pemeliharaan_fasilitas';

    protected $fillable = [
        'id',
        'tanggal_lapor',
        'area_id',
        'aset_id',
        'deskripsi',
        'prioritas',
        'pelapor',
        'status',
        'tanggal_mulai',
        'tanggal_selesai',
        'catatan',
        'biaya',
        'dicatat_oleh',
    ];

    protected $casts = [
        'tanggal_lapor' => 'date',
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'biaya' => 'decimal:2',
    ];

    public function aset(): BelongsTo
    {
        return $this->belongsTo(GaAset::class, 'aset_id');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(GaArea::class, 'area_id');
    }
}
