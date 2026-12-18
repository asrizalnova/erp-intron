<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\SuratBiaya;
use App\Support\SuratBiayaOption;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SuratBiaya
 */
class SuratBiayaResource extends JsonResource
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
            'batch' => $this->batch,
            'skema' => $this->skema_pembayaran,

            // Surat per pengumuman psikotes: label (batch · tanggal psikotes),
            // nomor pengumuman HR, dan daftar siswa yang lulus di dalamnya.
            'penerima' => $this->label(),
            'nomor_pengumuman' => $this->pengumuman?->nomor_surat,
            'peserta' => $this->peserta(),

            'nomor_surat' => $this->nomor_surat,
            'tanggal_surat' => $this->tanggal_surat?->translatedFormat('d M Y'),
            'tanggal_surat_input' => $this->tanggal_surat?->format('Y-m-d'),
            'batas_bayar' => $this->batas_bayar?->translatedFormat('d M Y'),
            'batas_bayar_input' => $this->batas_bayar?->format('Y-m-d'),

            'total_biaya' => round((float) $this->total_biaya, 2),
            'rincian' => $this->rincian(),

            'bank' => $this->bank,
            'nomor_rekening' => $this->nomor_rekening,
            'nama_rekening' => $this->nama_rekening,

            'penandatangan_nama' => $this->penandatangan_nama,
            'penandatangan_jabatan' => $this->penandatangan_jabatan,
            'tembusan' => $this->tembusan,
            'catatan' => $this->catatan,

            'status' => $this->status,
            'draft' => $this->draft(),
            'boleh_diubah' => $this->bolehDiubah(),
            'boleh_dicetak' => $this->bolehDicetak(),
            'boleh_ditandai_terkirim' => $this->terbit(),

            'dibuat_nama' => $this->dibuat_nama,
            'terbit_nama' => $this->terbit_nama,
            'tanggal_terbit' => $this->tanggal_terbit?->translatedFormat('d M Y H:i'),
            'terkirim_nama' => $this->terkirim_nama,
            'tanggal_terkirim' => $this->tanggal_terkirim?->translatedFormat('d M Y H:i'),

            // Surat yang siswanya sudah dihapus tetap ditampilkan, karena
            // dokumennya sudah beredar. Front-end memakai ini untuk
            // menyembunyikan aksi yang butuh data siswa. Kalau relasinya
            // tidak di-eager-load, dianggap ada supaya tidak memicu query
            // satu per baris hanya untuk menghitung ini.
            'lead_ada' => $this->relationLoaded('lead') ? $this->lead !== null : true,

            'warna' => SuratBiayaOption::warnaStatus()[$this->status] ?? 'slate',
        ];
    }
}