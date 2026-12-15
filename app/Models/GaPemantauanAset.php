<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pemantauan kondisi aset
 * Asal data: sheet `PemantauanAset_GA` di Apps Script.
 */
class GaPemantauanAset extends Model
{

    protected $table = 'ga_pemantauan_aset';

    protected $fillable = [
        'id',
        'tanggal',
        'aset_id',
        'kondisi',
        'catatan',
        'dicatat_oleh',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function aset(): BelongsTo
    {
        return $this->belongsTo(GaAset::class, 'aset_id');
    }
}
