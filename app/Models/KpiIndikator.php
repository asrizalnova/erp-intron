<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\KpiOption;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Indikator KPI per jabatan, dikelola HR.
 *
 * Asal data: sheet `Indikator_KPI`.
 */
class KpiIndikator extends Model
{
    protected $table = 'kpi_indikator';

    protected $fillable = [
        'jabatan',
        'jenis',
        'area_fokus',
        'kpi_target',
        'bobot',
        'urutan',
        'status',
        'diubah_oleh',
    ];

    protected function casts(): array
    {
        return [
            'bobot' => 'float',
            'urutan' => 'integer',
        ];
    }

    public const AKTIF = 'Aktif';

    public const NONAKTIF = 'Nonaktif';

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', self::AKTIF);
    }

    public function scopeUntukJabatan(Builder $query, string $jabatan): Builder
    {
        return $query->where('jabatan', $jabatan);
    }

    public function scopeTersusun(Builder $query): Builder
    {
        // Teknis dulu baru Personaliti, mengikuti urutan form KPI aslinya.
        return $query->orderByRaw("FIELD(jenis, ?, ?)", [KpiOption::TEKNIS, KpiOption::PERSONALITI])
            ->orderBy('urutan')
            ->orderBy('area_fokus');
    }
}