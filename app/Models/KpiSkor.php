<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\KpiOption;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Skor satu indikator dalam satu evaluasi.
 *
 * Asal data: sheet `Skor_KPI`.
 *
 * Kolom `jenis`, `area_fokus`, `kpi_target`, dan `bobot` disalin dari
 * indikator saat evaluasi dibuat. Itu snapshot: kalau HR mengubah bobot
 * indikator tahun depan, evaluasi yang sudah berjalan tidak ikut berubah
 * nilainya.
 *
 * Kolom `bukti_file_url` menyimpan PATH berkas di disk privat, bukan URL.
 * Nama kolomnya warisan portal lama yang menyimpan tautan Google Drive.
 */
class KpiSkor extends Model
{
    public const BUKTI_DITERIMA = 'Ya';

    public const BUKTI_DITOLAK = 'Tidak';

    protected $table = 'kpi_skor';

    protected $fillable = [
        'kpi_evaluasi_id',
        'kpi_indikator_id',
        'jenis',
        'area_fokus',
        'kpi_target',
        'bobot',
        'realisasi',
        'skor_mandiri',
        'skor_atasan',
        'skor_pimpinan',
        'bukti_file_url',
        'bukti_file_nama',
        'bukti_diterima',
        'bukti_keterangan',
    ];

    protected function casts(): array
    {
        return [
            'bobot' => 'float',
            'skor_mandiri' => 'float',
            'skor_atasan' => 'float',
            'skor_pimpinan' => 'float',
        ];
    }

    public function evaluasi(): BelongsTo
    {
        return $this->belongsTo(KpiEvaluasi::class, 'kpi_evaluasi_id');
    }

    public function skorEfektif(): float
    {
        return KpiOption::skorEfektif($this->skor_mandiri, $this->skor_atasan, $this->skor_pimpinan);
    }

    /** Sumbangan indikator ini ke total persen. */
    public function kontribusi(): float
    {
        return ($this->skorEfektif() / KpiOption::SKOR_MAKS) * (float) $this->bobot;
    }

    public function punyaBukti(): bool
    {
        return filled($this->bukti_file_url);
    }

    /**
     * Nama berkas yang ditampilkan.
     *
     * Data lama hasil migrasi dari Google Drive bisa punya tautan tanpa nama
     * berkas, jadi ada cadangannya.
     */
    public function namaBukti(): ?string
    {
        if (! $this->punyaBukti()) {
            return null;
        }

        return \App\Support\FilePreview::namaBukti($this->bukti_file_url, $this->bukti_file_nama);
    }

    /**
     * Status bukti untuk ditampilkan: null kalau belum dinilai atasan.
     */
    public function buktiDiterima(): ?bool
    {
        return match ($this->bukti_diterima) {
            self::BUKTI_DITERIMA => true,
            self::BUKTI_DITOLAK => false,
            default => null,
        };
    }
}