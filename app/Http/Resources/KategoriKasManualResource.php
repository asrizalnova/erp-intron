<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\KategoriKasManual;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin KategoriKasManual
 */
class KategoriKasManualResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'nama' => $this->nama,
            'berlaku_untuk' => $this->berlaku_untuk,
            'status' => $this->status,
            'is_aktif' => $this->status === 'Aktif',
            'dipakai' => $this->dipakai ?? 0,
        ];
    }
}
