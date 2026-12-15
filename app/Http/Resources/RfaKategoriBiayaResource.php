<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\RfaKategoriBiaya;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin RfaKategoriBiaya
 */
class RfaKategoriBiayaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'nama' => $this->nama,
            'tipe' => $this->tipe,
            'perlu_lpj' => $this->perlu_lpj,
            'status' => $this->status,
            'is_aktif' => $this->status === 'Aktif',
            'dipakai' => $this->dipakai ?? 0,
        ];
    }
}
