<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rincian item per pengajuan RFA.
 *
 * Asal data: sheet `RFA_Item` di Apps Script.
 *
 * Subtotal TIDAK disimpan sebagai kolom, selalu dihitung dari harga kali
 * qty. Satu angka, satu sumber.
 */
class RfaItem extends Model
{
    protected $table = 'finance_rfa_item';

    protected $fillable = [
        'rfa_pengajuan_id',
        'nama_item',
        'merek_material',
        'harga_satuan',
        'qty',
        'tanggal_penggunaan',
    ];

    protected function casts(): array
    {
        return [
            'harga_satuan' => 'float',
            'qty' => 'integer',
            'tanggal_penggunaan' => 'date',
        ];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(RfaPengajuan::class, 'rfa_pengajuan_id');
    }

    public function subtotal(): float
    {
        return (float) $this->harga_satuan * (int) $this->qty;
    }
}