<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Satu baris isian manual di laporan bulanan (pekerjaan yang tidak tercatat di sistem). */
class LaporanBulananIsian extends Model
{
    protected $table = 'laporan_bulanan_isian';

    protected $fillable = ['laporan_bulanan_id', 'kunci', 'label', 'nilai', 'satuan', 'urutan'];

    protected $casts = ['nilai' => 'float'];
}
