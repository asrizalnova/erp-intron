<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Master area kantor
 * Asal data: sheet `MasterArea_GA` di Apps Script.
 */
class GaArea extends Model
{

    protected $table = 'ga_master_area';

    protected $fillable = [
        'id',
        'nama_area',
        'deskripsi',
        'status',
    ];

    public function ga_aset(): HasMany
    {
        return $this->hasMany(GaAset::class, 'area_id');
    }

    public function ga_checklist_5s(): HasMany
    {
        return $this->hasMany(GaChecklist5s::class, 'area_id');
    }

    public function ga_pemeliharaan_fasilitas(): HasMany
    {
        return $this->hasMany(GaPemeliharaanFasilitas::class, 'area_id');
    }
}
