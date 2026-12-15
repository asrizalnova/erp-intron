<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\RfaOption;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Master kategori biaya RFA (OPEX/CAPEX).
 *
 * Asal data: sheet `KategoriBiaya_RFA` di Apps Script.
 *
 * `perlu_lpj` menentukan apakah RFA berkategori ini wajib dilaporkan lewat
 * LPJ setelah dananya cair. Kolomnya varchar berisi "Ya"/"Tidak", bukan
 * boolean, karena begitulah data lamanya tersimpan.
 */
class RfaKategoriBiaya extends Model
{
    public const PERLU_LPJ = 'Ya';

    public const TIDAK_PERLU_LPJ = 'Tidak';

    protected $table = 'finance_kategori_biaya_rfa';

    protected $fillable = [
        'nama',
        'tipe',
        'status',
        'perlu_lpj',
    ];

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', RfaOption::AKTIF);
    }

    /**
     * Kategori lama bisa punya perlu_lpj kosong. Itu diperlakukan sebagai
     * "perlu LPJ", karena lebih aman menagih laporan yang ternyata tidak
     * wajib daripada melewatkan dana yang seharusnya dilaporkan.
     */
    public function perluLpj(): bool
    {
        return $this->perlu_lpj !== self::TIDAK_PERLU_LPJ;
    }
}