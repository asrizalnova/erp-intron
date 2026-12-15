<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Jabatan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Jabatan
 */
class JabatanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'nama' => $this->nama,
            'kode_jabatan' => $this->kode_jabatan,
            'status' => $this->status,
            'is_aktif' => $this->status === 'Aktif',
            'dipakai' => $this->dipakai ?? 0,
        ];
    }
}
