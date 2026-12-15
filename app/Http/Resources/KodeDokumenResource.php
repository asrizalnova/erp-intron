<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\KodeDokumen;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin KodeDokumen
 */
class KodeDokumenResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'kode' => $this->kode,
            'nama' => $this->nama,
            'status' => $this->status,
            'is_aktif' => $this->status === 'Aktif',
            'dipakai' => $this->dipakai ?? 0,
        ];
    }
}
