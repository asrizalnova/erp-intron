<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\SuratBiayaOption;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Surat pemberitahuan biaya pelatihan, SATU PER Surat Pengumuman Hasil
 * Psikotes dari HR (surat_hasil_psikotes_id), untuk siswa yang lulus di
 * pengumuman itu. Baris lama per siswa (lead_id) tetap terbaca.
 *
 * Asal data: sheet `SuratBiaya_Finance`.
 *
 * Rincian biayanya DISNAPSHOT ke `rincian_json` saat surat diterbitkan, tidak
 * dibaca ulang dari setelan biaya setiap kali surat dibuka. Surat yang sudah
 * dikirim ke siswa adalah dokumen, dan angkanya tidak boleh berubah hanya
 * karena Finance mengubah nominal yang berlaku bulan depan.
 *
 */
class SuratBiaya extends Model
{
    protected $table = 'finance_surat_biaya';

    protected $fillable = [
        'lead_id',
        'surat_hasil_psikotes_id',
        'nama_calon',
        'batch',
        'nomor_surat',
        'tanggal_surat',
        'skema_pembayaran',
        'total_biaya',
        'rincian_json',
        'bank',
        'nomor_rekening',
        'nama_rekening',
        'batas_bayar',
        'catatan',
        'penandatangan_nama',
        'penandatangan_jabatan',
        'tembusan',
        'status',
        'dibuat_oleh',
        'dibuat_nama',
        'terbit_oleh',
        'terbit_nama',
        'tanggal_terbit',
        'terkirim_oleh',
        'terkirim_nama',
        'tanggal_terkirim',
    ];

    protected function casts(): array
    {
        return [
            'total_biaya' => 'float',
            'tanggal_surat' => 'date',
            'batas_bayar' => 'date',
            'tanggal_terbit' => 'datetime',
            'tanggal_terkirim' => 'datetime',
            'rincian_json' => 'array',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function pengumuman(): BelongsTo
    {
        return $this->belongsTo(SuratHasilPsikotes::class, 'surat_hasil_psikotes_id');
    }

    /**
     * Nama siswa yang dicakup surat ini: dari pengumuman psikotesnya, atau
     * satu nama untuk surat lama per siswa.
     *
     * @return array<int, string>
     */
    public function peserta(): array
    {
        if ($this->pengumuman) {
            return $this->pengumuman->namaPeserta();
        }

        return array_values(array_filter([$this->nama_calon]));
    }

    /** Label singkat untuk daftar & email, mis. "Batch 1 - Februari 2027 · psikotes 26 Nov 2026". */
    public function label(): string
    {
        if ($p = $this->pengumuman) {
            return trim(($p->batch ?: 'Tanpa batch').($p->tanggal_psikotes ? ' · psikotes '.$p->tanggal_psikotes->locale('id')->translatedFormat('d M Y') : ''));
        }

        return (string) ($this->nama_calon ?: ($this->batch ?: 'Surat biaya'));
    }

    /*
    |--------------------------------------------------------------------------
    | Scope
    |--------------------------------------------------------------------------
    */

    public function scopeTerbit(Builder $query): Builder
    {
        return $query->where('status', SuratBiayaOption::TERBIT);
    }

    /** Surat yang sudah boleh dilihat Marketing: sudah bernomor. */
    public function scopeSudahTerbit(Builder $query): Builder
    {
        return $query->whereIn('status', [SuratBiayaOption::TERBIT, SuratBiayaOption::TERKIRIM]);
    }

    public function scopeCari(Builder $query, ?string $kata): Builder
    {
        if (blank($kata)) {
            return $query;
        }

        $like = '%'.$kata.'%';

        return $query->where(function (Builder $q) use ($like): void {
            $q->where('nama_calon', 'like', $like)
                ->orWhere('batch', 'like', $like)
                ->orWhere('nomor_surat', 'like', $like)
                ->orWhereHas('pengumuman', fn (Builder $p) => $p->where('nomor_surat', 'like', $like));
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Helper
    |--------------------------------------------------------------------------
    */

    public function draft(): bool
    {
        return $this->status === SuratBiayaOption::DRAFT;
    }

    public function terbit(): bool
    {
        return $this->status === SuratBiayaOption::TERBIT;
    }

    public function terkirim(): bool
    {
        return $this->status === SuratBiayaOption::TERKIRIM;
    }

    /** Draft masih boleh diubah; surat yang sudah bernomor tidak. */
    public function bolehDiubah(): bool
    {
        return $this->draft();
    }

    public function bolehDicetak(): bool
    {
        return ! $this->draft();
    }

    /**
     * Rincian biaya yang dibekukan saat surat diterbitkan.
     *
     * @return array<int, array{jenis: string, jumlah: float}>
     */
    public function rincian(): array
    {
        $tersimpan = $this->rincian_json;

        if (! is_array($tersimpan)) {
            return [];
        }

        return array_values(array_map(
            fn (array $b): array => [
                'jenis' => (string) ($b['jenis'] ?? ''),
                'jumlah' => (float) ($b['jumlah'] ?? 0),
            ],
            array_filter($tersimpan, 'is_array'),
        ));
    }

    /** Nama berkas unduhan, tanpa karakter yang bermasalah di nama file. */
    public function namaBerkas(): string
    {
        $nomor = str_replace(['/', '\\'], '-', (string) ($this->nomor_surat ?: 'draft'));

        return 'Surat-Biaya-'.$nomor.($this->nama_calon ? '-'.str_replace(' ', '-', (string) $this->nama_calon) : '').'.pdf';
    }
}