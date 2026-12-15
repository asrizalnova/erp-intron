<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Checklist 5S per area
 * Asal data: sheet `Checklist5S_GA` di Apps Script.
 */
class GaChecklist5s extends Model
{

    protected $table = 'ga_checklist_5s';

    protected $fillable = [
        'id',
        'tanggal',
        'area_id',
        'skor_seiri',
        'skor_seiton',
        'skor_seiso',
        'skor_seiketsu',
        'skor_shitsuke',
        'catatan',
        'dicatat_oleh',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'skor_seiri' => 'integer',
        'skor_seiton' => 'integer',
        'skor_seiso' => 'integer',
        'skor_seiketsu' => 'integer',
        'skor_shitsuke' => 'integer',
    ];

    /** Rata-rata skor 5S (1-5), 1 desimal. */
    public function rataRata(): float
    {
        return round(collect(array_keys(\App\Support\GaOption::LIMA_S))->avg(fn ($s) => (int) $this->{'skor_'.$s}), 1);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(GaArea::class, 'area_id');
    }
}
