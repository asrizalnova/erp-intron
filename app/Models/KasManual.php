<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Ledger transaksi kas manual (gaji, listrik, dst)
 * Asal data: sheet `KasManual_Finance` di Apps Script.
 */
class KasManual extends Model
{

    protected $table = 'finance_kas_manual';

    protected $fillable = [
        'id',
        'tanggal',
        'tipe',
        'kategori',
        'keterangan',
        'jumlah',
        'metode',
        'pic',
        'pihak_terkait',
        'nomor_invoice',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'jumlah' => 'decimal:2',
    ];
}
