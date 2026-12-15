<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Riwayat keluar-masuk stok barang inventaris GA. */
class GaMutasiStok extends Model
{
    protected $table = 'ga_mutasi_stok';

    protected $fillable = [
        'barang_id',
        'tanggal',
        'jenis',
        'jumlah',
        'stok_sesudah',
        'keterangan',
        'pengajuan_id',
        'dicatat_oleh',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'jumlah' => 'integer',
        'stok_sesudah' => 'integer',
    ];

    public function barang(): BelongsTo
    {
        return $this->belongsTo(GaBarangInventaris::class, 'barang_id');
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(GaPengajuanInventaris::class, 'pengajuan_id');
    }
}
