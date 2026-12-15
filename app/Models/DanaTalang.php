<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ledger dana talangan LPK per siswa
 * Asal data: sheet `DanaTalang_Finance` di Apps Script.
 */
class DanaTalang extends Model
{
    /** Dana yang dikeluarkan LPK untuk siswa. */
    public const TALANGAN = 'Talangan';

    /** Siswa mengembalikan dana talangan. */
    public const PELUNASAN = 'Pelunasan';

    /** @return array<int, string> */
    public static function tipe(): array
    {
        return [self::TALANGAN, self::PELUNASAN];
    }

    protected $table = 'finance_dana_talang';

    protected $fillable = [
        'id',
        'lead_id',
        'nama_calon',
        'tipe',
        'jumlah',
        'metode',
        'keterangan',
        'pic',
    ];

    protected $casts = [
        'jumlah' => 'decimal:2',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }
}
