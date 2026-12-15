<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Master barang inventaris + stok
 * Asal data: sheet `MasterBarangInventaris_GA` di Apps Script.
 */
class GaBarangInventaris extends Model
{

    protected $table = 'ga_master_barang_inventaris';

    protected $fillable = [
        'id',
        'nama_barang',
        'kode_barang',
        'kategori',
        'satuan',
        'stok_saat_ini',
        'stok_minimum',
        'lokasi',
        'status',
    ];

    protected $casts = [
        'stok_saat_ini' => 'integer',
        'stok_minimum' => 'integer',
    ];

    /** Stok di bawah atau sama dengan batas minimum (batas 0 = tidak dipantau). */
    public function stokMenipis(): bool
    {
        return $this->stok_minimum > 0 && $this->stok_saat_ini <= $this->stok_minimum;
    }

    public function mutasi(): HasMany
    {
        return $this->hasMany(GaMutasiStok::class, 'barang_id');
    }

    public function ga_pengajuan_inventaris(): HasMany
    {
        return $this->hasMany(GaPengajuanInventaris::class, 'barang_id');
    }
}
