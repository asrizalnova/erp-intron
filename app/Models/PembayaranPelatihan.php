<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ledger pembayaran biaya pelatihan siswa.
 *
 * Asal data: sheet `Pembayaran_Finance`.
 *
 * Satu baris = satu potongan uang yang masuk ke SATU tahap tagihan. Satu kali
 * transfer bisa menghasilkan beberapa baris kalau nominalnya melewati batas
 * tahap, misalnya transfer yang melunasi Tanda Jadi dan menyisakan kelebihan
 * untuk Uang Seragam.
 *
 * Tidak ada kolom "sisa tagihan" atau "sudah lunas" di mana pun: keduanya
 * selalu dihitung ulang dari jumlah baris di sini. Angka ringkasan yang
 * disimpan akan cepat berbeda dari ledgernya, dan yang benar selalu ledger.
 */
class PembayaranPelatihan extends Model
{
    protected $table = 'finance_pembayaran_pelatihan';

    protected $fillable = [
        'lead_id',
        'nama_calon',
        'jenis_pembayaran',
        'jumlah_bayar',
        'metode_bayar',
        'catatan',
        'pic',
    ];

    protected function casts(): array
    {
        return ['jumlah_bayar' => 'float'];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function scopeMilikLead(Builder $query, int $leadId): Builder
    {
        return $query->where('lead_id', $leadId);
    }
}