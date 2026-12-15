<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\TodoHarian;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TodoHarian
 */
class TodoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'judul_tugas' => $this->judul_tugas,
            'status' => $this->status,
            'selesai' => $this->selesai(),
            'divisi' => $this->divisi,
            'username' => $this->username,
            'nama_staf' => $this->nama_staf,
            'tanggal_dibuat' => $this->tanggal_dibuat?->format('Y-m-d'),
            'tanggal_dibuat_tampil' => $this->tanggal_dibuat?->translatedFormat('d M Y'),
            'tanggal_selesai_tampil' => $this->tanggal_selesai?->translatedFormat('d M Y'),

            // Dihitung ulang tiap permintaan, tidak disimpan sebagai kolom.
            'hari_berjalan' => $this->selesai() ? null : $this->hariBerjalan(),
        ];
    }
}