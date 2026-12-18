<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Log surat pengumuman hasil psikotes
 * Asal data: sheet `SuratHasilPsikotes_Log` di Apps Script.
 */
class SuratHasilPsikotes extends Model
{

    protected $table = 'hr_surat_hasil_psikotes';

    protected $fillable = [
        'id',
        'nomor_surat',
        'batch',
        'tanggal_psikotes',
        'jumlah_lulus',
        'lead_ids',
        'tanggal_surat',
        'pembuat_username',
        'pembuat_nama',
    ];

    protected $casts = [
        'lead_ids' => 'array',
        'tanggal_psikotes' => 'date',
        'jumlah_lulus' => 'integer',
        'tanggal_surat' => 'date',
    ];

    public function surat_biaya(): HasMany
    {
        return $this->hasMany(SuratBiaya::class, 'surat_hasil_psikotes_id');
    }

    /** @return array<int, string> nama siswa di pengumuman ini, urut abjad */
    public function namaPeserta(): array
    {
        return Lead::query()->whereIn('id', (array) $this->lead_ids)->orderBy('nama_calon')->pluck('nama_calon')->all();
    }
}
