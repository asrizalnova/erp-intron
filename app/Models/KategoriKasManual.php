<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Master kategori transaksi kas manual
 * Asal data: sheet `KategoriKasManual_Finance` di Apps Script.
 */
class KategoriKasManual extends Model
{

    protected $table = 'finance_kategori_kas_manual';

    protected $fillable = [
        'id',
        'nama',
        'berlaku_untuk',
        'status',
    ];
}
