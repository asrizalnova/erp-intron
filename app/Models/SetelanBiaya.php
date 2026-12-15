<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\PembayaranOption;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Nominal biaya yang berlaku untuk SEMUA siswa.
 *
 * Asal data: sheet `SetelanBiaya_Finance`.
 *
 * Bentuknya kunci-nilai, bukan satu baris berkolom banyak, supaya menambah
 * jenis biaya baru tidak perlu migration. Primary key-nya `kunci`, bukan id
 * auto increment.
 *
 * Tiga kunci inti (TandaJadi, UangSeragam, BiayaKeberangkatan) punya aturan
 * tetap di PembayaranService. Baris lain adalah BIAYA TAMBAHAN buatan Finance:
 * punya `nama` dan `skema` (dipisah koma) dan masuk tangga tagihan siswa
 * yang skemanya cocok.
 *
 * Beda dari `marketing_leads.biaya_pelatihan` yang nominalnya PER SISWA
 * karena bisa dinegosiasikan satu per satu.
 */
class SetelanBiaya extends Model
{
    protected $table = 'finance_setelan_biaya';

    protected $primaryKey = 'kunci';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['kunci', 'nama', 'nilai', 'nilai_skema', 'diupdate_oleh'];

    protected function casts(): array
    {
        return ['nilai' => 'float', 'nilai_skema' => 'array'];
    }

    public function scopeTambahan(Builder $query): Builder
    {
        return $query->whereNotIn('kunci', array_keys(PembayaranOption::setelanCadangan()));
    }

    /** Harga untuk satu skema, null kalau biaya ini tidak berlaku di skema itu. */
    public function nilaiUntuk(string $skema): ?float
    {
        $peta = $this->nilai_skema ?? [];

        return array_key_exists($skema, $peta) ? (float) $peta[$skema] : null;
    }
}
