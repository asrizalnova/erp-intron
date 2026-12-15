<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Invoice & pembayaran job matching, 1 baris per kandidat
 * Asal data: sheet `Pembayaran_JobMatching` di Apps Script.
 */
class PembayaranJobMatching extends Model
{

    protected $table = 'jobmatching_pembayaran';

    protected $fillable = [
        'id',
        'kandidat_id',
        'tanggal_invoice',
        'tanggal_dibayar',
        'catatan',
        'diupdate_oleh',
    ];

    protected $casts = [
        'tanggal_invoice' => 'date',
        'tanggal_dibayar' => 'date',
    ];

    public function kandidat(): BelongsTo
    {
        return $this->belongsTo(KandidatJobMatching::class, 'kandidat_id');
    }
}
