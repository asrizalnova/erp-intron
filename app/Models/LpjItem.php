<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rincian realisasi per laporan LPJ.
 *
 * Asal data: sheet `LPJ_Item` di Apps Script.
 *
 * `bukti_file_url` menyimpan PATH di disk privat. Data impor portal lama
 * masih berisi tautan Google Drive; lihat buktiTautan().
 *
 * `nomor_invoice` opsional: tidak semua pengeluaran punya invoice, misalnya
 * parkir atau ongkos kirim kecil. Mewajibkannya cuma akan membuat orang
 * mengisi tanda hubung.
 */
class LpjItem extends Model
{
    protected $table = 'finance_lpj_item';

    protected $fillable = [
        'lpj_laporan_id',
        'keterangan',
        'nominal',
        'tanggal_penggunaan',
        'bukti_file_url',
        'bukti_file_nama',
        'jenis',
        'nomor_invoice',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'float',
            'tanggal_penggunaan' => 'date',
        ];
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(LpjLaporan::class, 'lpj_laporan_id');
    }

    public function punyaBukti(): bool
    {
        return filled($this->bukti_file_url);
    }

    public function namaBukti(): ?string
    {
        if (! $this->punyaBukti()) {
            return null;
        }

        return \App\Support\FilePreview::namaBukti($this->bukti_file_url, $this->bukti_file_nama);
    }

    /** Bukti dari portal lama masih berupa tautan (Google Drive), bukan path berkas. */
    public function buktiTautan(): bool
    {
        return \App\Support\FilePreview::tautan($this->bukti_file_url);
    }
}