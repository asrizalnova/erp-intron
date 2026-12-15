<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\TandaJadi;
use App\Support\TandaJadiOption;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TandaJadi
 */
class TandaJadiResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $lead = $this->whenLoaded('lead');

        return [
            'id' => $this->id,
            'lead_id' => $this->lead_id,
            'nama_calon' => $this->nama_calon,
            'batch' => $this->batch,

            // Nominal yang diajukan Marketing disimpan terpisah dari nominal
            // yang berlaku, supaya koreksi Finance tetap meninggalkan jejak
            // berapa yang semula diinput.
            'jumlah_diajukan' => round((float) $this->jumlah_diajukan, 2),
            'jumlah' => round((float) $this->jumlah, 2),
            'dikoreksi' => abs((float) $this->jumlah - (float) $this->jumlah_diajukan) >= 0.01,

            'tanggal_transfer' => $this->tanggal_transfer?->translatedFormat('d M Y'),
            'diinput_nama' => $this->diinput_nama,
            'diinput' => $this->created_at?->translatedFormat('d M Y H:i'),

            'status' => $this->status,
            'menunggu' => $this->menunggu(),
            'ditolak' => $this->ditolak(),

            'verif_nama' => $this->verif_nama,
            'tanggal_verif' => $this->tanggal_verif?->translatedFormat('d M Y H:i'),
            'catatan_finance' => $this->catatan_finance,

            'ada_bukti' => $this->punyaBukti(),
            'nama_file_bukti' => $this->nama_file_bukti,

            // Banyaknya baris ledger yang dibuat input ini. Lebih dari satu
            // berarti nominalnya melewati batas tahap dan terpecah.
            'jumlah_baris_ledger' => count($this->pembayaranIds()),

            'skema' => $lead?->skema_pembayaran,
            'lead_ada' => $lead !== null,

            'warna' => TandaJadiOption::warnaStatus()[$this->status] ?? 'slate',
        ];
    }
}