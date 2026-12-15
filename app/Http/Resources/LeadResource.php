<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Lead;
use App\Support\MarketingOption;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Lead
 */
class LeadResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama_calon' => $this->nama_calon,
            'kontak' => $this->kontak,
            'sumber' => $this->sumber,
            'status' => $this->status,
            'pic' => $this->pic,
            'catatan' => $this->catatan,
            'batch' => $this->batch,
            'jenis_kelamin' => $this->jenis_kelamin,
            'provinsi' => $this->provinsi,
            'kota_kabupaten' => $this->kota_kabupaten,
            'program' => $this->program,
            'skema_pembayaran' => $this->skema_pembayaran,
            'biaya_pelatihan' => $this->biaya_pelatihan,
            'pendidikan_terakhir' => $this->pendidikan_terakhir,
            'tanggal_masuk' => $this->tanggal_masuk?->format('Y-m-d'),
            'tanggal_masuk_tampil' => $this->tanggal_masuk?->translatedFormat('d M Y'),

            // Dipakai frontend untuk mengunci pilihan status di form.
            'status_terkunci' => $this->status === MarketingOption::STATUS_LULUS_PSIKOTES,

            // Bagian batch dipecah lagi supaya form bisa menampilkannya
            // sebagai tiga input terpisah seperti di portal lama.
            'batch_bagian' => $this->pecahBatch(),
        ];
    }

    /**
     * "Batch 3 - Oktober 2026" menjadi nomor, bulan, dan tahun.
     *
     * @return array{nomor: int|null, bulan: string|null, tahun: int|null}
     */
    private function pecahBatch(): array
    {
        $kosong = ['nomor' => null, 'bulan' => null, 'tahun' => null];

        if (blank($this->batch) || ! preg_match('/^Batch\s+(\d+)\s*-\s*(\w+)\s+(\d{4})$/u', (string) $this->batch, $cocok)) {
            return $kosong;
        }

        return [
            'nomor' => (int) $cocok[1],
            'bulan' => $cocok[2],
            'tahun' => (int) $cocok[3],
        ];
    }
}
