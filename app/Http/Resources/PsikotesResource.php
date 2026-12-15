<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Psikotes;
use App\Support\PsikotesOption;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Psikotes
 */
class PsikotesResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lead_id' => $this->lead_id,
            'nama_calon' => $this->nama_calon,
            'kontak' => $this->kontak,
            'hasil' => $this->hasil,
            'lulus' => $this->hasil === PsikotesOption::LULUS,
            'catatan' => $this->catatan,
            'pic' => $this->pic,
            'tanggal_psikotes' => $this->tanggal_psikotes?->format('Y-m-d'),
            'tanggal_psikotes_tampil' => $this->tanggal_psikotes?->translatedFormat('d M Y'),
            'dicatat_pada' => $this->created_at?->translatedFormat('d M Y H:i'),

            // Catatan lama yang sudah ditimpa psikotes ulang tidak boleh
            // diedit, karena status lead mengikuti catatan terakhir saja.
            'bisa_diubah' => $this->catatanTerakhir(),
        ];
    }
}
