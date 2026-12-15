<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Poin reward LPK mitra
 * Asal data: sheet `LpkRewardEvents_JobMatching` di Apps Script.
 */
class LpkRewardEvents extends Model
{

    protected $table = 'jobmatching_lpk_reward_events';

    protected $fillable = [
        'id',
        'tanggal',
        'nama_lpk',
        'nama_kandidat',
        'jenis',
        'poin',
        'keterangan',
        'dicatat_oleh',
        'job',
        'kandidat_id',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'poin' => 'decimal:2',
    ];

    public function kandidat(): BelongsTo
    {
        return $this->belongsTo(KandidatJobMatching::class, 'kandidat_id');
    }
}
