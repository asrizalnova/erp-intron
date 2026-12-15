<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\KpiIndikator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin KpiIndikator
 */
class KpiIndikatorResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'jabatan' => $this->jabatan,
            'jenis' => $this->jenis,
            'area_fokus' => $this->area_fokus,
            'kpi_target' => $this->kpi_target,
            'bobot' => (float) $this->bobot,
            'urutan' => $this->urutan,
            'status' => $this->status,
            'is_aktif' => $this->status === KpiIndikator::AKTIF,
            'diubah_oleh' => $this->diubah_oleh,
        ];
    }
}