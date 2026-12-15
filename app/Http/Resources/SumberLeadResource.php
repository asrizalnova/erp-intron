<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\SumberLead;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SumberLead
 */
class SumberLeadResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'status' => $this->status,
            'is_aktif' => $this->status === SumberLead::AKTIF,

            // Sumber bawaan "Lainnya" tidak bisa diubah, dinonaktifkan,
            // atau dihapus. Frontend memakai ini untuk mematikan tombolnya.
            'terkunci' => $this->terkunci(),

            // Jumlah lead yang memakai sumber ini. Dipakai untuk memperingatkan
            // sebelum menghapus, dan untuk melihat sumber mana yang produktif.
            'dipakai' => $this->dipakai ?? 0,
        ];
    }
}
