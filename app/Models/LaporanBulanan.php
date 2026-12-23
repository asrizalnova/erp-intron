<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Laporan bulanan satu pengguna untuk satu periode (YYYY-MM). */
class LaporanBulanan extends Model
{
    protected $table = 'laporan_bulanan';

    protected $fillable = ['username', 'periode', 'pencapaian', 'kendala', 'rencana'];

    public function isian(): HasMany
    {
        return $this->hasMany(LaporanBulananIsian::class, 'laporan_bulanan_id')->orderBy('urutan')->orderBy('id');
    }
}
