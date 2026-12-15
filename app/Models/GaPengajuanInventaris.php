<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pengajuan pembelian barang inventaris
 * Asal data: sheet `PengajuanInventaris_GA` di Apps Script.
 */
class GaPengajuanInventaris extends Model
{

    protected $table = 'ga_pengajuan_inventaris';

    protected $fillable = [
        'id',
        'barang_id',
        'nama_barang',
        'jumlah',
        'satuan',
        'estimasi_harga',
        'peminta',
        'keterangan',
        'status',
        'catatan_status',
        'tanggal_disetujui',
        'disetujui_oleh',
        'tanggal_dibeli',
        'tanggal_diterima',
        'dicatat_oleh',
    ];

    protected $casts = [
        'jumlah' => 'integer',
        'tanggal_disetujui' => 'date',
        'tanggal_dibeli' => 'date',
        'tanggal_diterima' => 'date',
        'estimasi_harga' => 'decimal:2',
    ];

    public function barang(): BelongsTo
    {
        return $this->belongsTo(GaBarangInventaris::class, 'barang_id');
    }
}
