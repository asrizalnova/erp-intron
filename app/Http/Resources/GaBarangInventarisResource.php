<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\GaBarangInventaris;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin GaBarangInventaris
 */
class GaBarangInventarisResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'nama_barang' => $this->nama_barang,
            'satuan' => $this->satuan,
            'stok_saat_ini' => $this->stok_saat_ini,
            'stok_minimum' => $this->stok_minimum,
            'status' => $this->status,
            'is_aktif' => $this->status === 'Aktif',
            'dipakai' => $this->dipakai ?? 0,
        ];
    }
}
