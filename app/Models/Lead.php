<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\MarketingOption;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Calon siswa hasil marketing.
 *
 * Asal data: sheet `Leads_Marketing` di portal Apps Script.
 *
 * Primary key menggunakan BIGINT AUTO_INCREMENT seperti tabel ERP lainnya.
 */
class Lead extends Model
{

    protected $table = 'marketing_leads';

    protected $fillable = [
        'tanggal_masuk',
        'nama_calon',
        'kontak',
        'sumber',
        'status',
        'pic',
        'catatan',
        'batch',
        'jenis_kelamin',
        'provinsi',
        'kota_kabupaten',
        'program',
        'skema_pembayaran',
        'biaya_pelatihan',
        'pendidikan_terakhir',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'datetime',
            'biaya_pelatihan' => 'decimal:2',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi
    |--------------------------------------------------------------------------
    */

    public function psikotes(): HasMany
    {
        return $this->hasMany(Psikotes::class, 'lead_id');
    }

    public function tandaJadi(): HasMany
    {
        return $this->hasMany(TandaJadi::class, 'lead_id');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(PembayaranPelatihan::class, 'lead_id');
    }

    public function danaTalang(): HasMany
    {
        return $this->hasMany(DanaTalang::class, 'lead_id');
    }

    public function suratBiaya(): HasMany
    {
        return $this->hasMany(SuratBiaya::class, 'lead_id');
    }

    public function kelengkapan(): HasOne
    {
        return $this->hasOne(KelengkapanAdministrasi::class, 'lead_id');
    }

    public function siswa(): HasOne
    {
        return $this->hasOne(Siswa::class, 'lead_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Helper
    |--------------------------------------------------------------------------
    */

    /**
     * Nama tabel turunan yang sudah punya data untuk lead ini.
     *
     * Dipakai untuk memblokir penghapusan permanen, meniru pengecekan di
     * hapusLeadMarketing (Marketing.gs). Calon siswa yang sudah pernah
     * dipsikotes atau membayar tidak boleh hilang dari riwayat; yang benar
     * adalah mengubah statusnya jadi "Tidak Lanjut".
     *
     * @return array<int, string>
     */
    public function riwayatTerkait(): array
    {
        $cek = [
            'Psikotes (HR)' => fn (): bool => $this->psikotes()->exists(),
            'Pembayaran (Finance)' => fn (): bool => $this->pembayaran()->exists(),
            'Dana Talang (Finance)' => fn (): bool => $this->danaTalang()->exists(),
            'Kelengkapan (Administrasi)' => fn (): bool => $this->kelengkapan()->exists(),
            'Siswa (Akademik)' => fn (): bool => $this->siswa()->exists(),
        ];

        $ada = [];

        foreach ($cek as $label => $punyaData) {
            if ($punyaData()) {
                $ada[] = $label;
            }
        }

        return $ada;
    }

    public function sudahLulusPsikotes(): bool
    {
        return $this->status === MarketingOption::STATUS_LULUS_PSIKOTES;
    }

    /*
    |--------------------------------------------------------------------------
    | Scope
    |--------------------------------------------------------------------------
    */

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        $like = '%'.$term.'%';

        return $query->where(function (Builder $q) use ($like): void {
            $q->where('nama_calon', 'like', $like)
                ->orWhere('kontak', 'like', $like)
                ->orWhere('kota_kabupaten', 'like', $like)
                ->orWhere('batch', 'like', $like);
        });
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        return blank($status) ? $query : $query->where('status', $status);
    }
}
