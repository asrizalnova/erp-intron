<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\GaArea;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin GaArea
 */
class GaAreaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'nama_area' => $this->nama_area,
            'status' => $this->status,
            'is_aktif' => $this->status === 'Aktif',
            'dipakai' => $this->dipakai ?? 0,
        ];
    }
}
