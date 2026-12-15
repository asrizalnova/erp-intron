<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\AkademikOption;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ujian JFT Basic A2 & SSW, gerbang ke Job Matching
 * Asal data: sheet `UjianSertifikasi_Akademik` di Apps Script.
 */
class UjianSertifikasi extends Model
{

    protected $table = 'akademik_ujian_sertifikasi';

    protected $fillable = [
        'id',
        'siswa_id',
        'lead_id',
        'nama_siswa',
        'kontak',
        'jenis_ujian',
        'bidang_ssw',
        'tanggal_ujian',
        'hasil',
        'poin',
        'id_prometric',
        'password_prometric',
        'catatan',
        'pic',
    ];

    protected $casts = [
        'tanggal_ujian' => 'date',
        'poin' => 'decimal:2',
    ];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    /**
     * Status lulus per siswa: [siswa_id => ['jft' => bool, 'ssw' => bool]].
     * Riwayat bersifat tambah-terus, jadi cukup ada satu baris LULUS per jenis.
     *
     * @param  iterable<int>|null  $siswaIds  null = semua siswa
     * @return \Illuminate\Support\Collection<int, array{jft: bool, ssw: bool}>
     */
    public static function lulusPerSiswa(?iterable $siswaIds = null): \Illuminate\Support\Collection
    {
        return static::query()
            ->where('hasil', AkademikOption::SERT_LULUS)
            ->when($siswaIds !== null, fn ($q) => $q->whereIn('siswa_id', collect($siswaIds)->all()))
            ->get(['siswa_id', 'jenis_ujian'])
            ->groupBy('siswa_id')
            ->map(fn ($baris) => [
                'jft' => $baris->contains('jenis_ujian', AkademikOption::JFT),
                'ssw' => $baris->contains('jenis_ujian', AkademikOption::SSW),
            ]);
    }

    /** Siap Job Matching: Program GJ selalu siap; Program TG harus lulus JFT Basic A2 dan SSW. */
    public static function siapJobMatching(?string $program, ?array $lulus): bool
    {
        return $program === 'GJ' || (($lulus['jft'] ?? false) && ($lulus['ssw'] ?? false));
    }
}
