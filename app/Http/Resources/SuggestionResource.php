<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\SuggestionSystem;
use App\Services\PermissionService;
use App\Support\SuggestionOption;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SuggestionSystem
 */
class SuggestionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();

        $pemilik = mb_strtolower((string) $user?->username) === mb_strtolower((string) $this->username);

        // HR yang memegang aksi approve pada menu ini juga boleh menyentuh
        // bukti, karena foto sebelum dan setelah sering dikirim lewat HR.
        $peninjau = app(PermissionService::class)->allows($user, 'suggestion-system', 'approve');

        return [
            'id' => $this->id,
            'no_registrasi_ss' => $this->no_registrasi_ss,
            'kriteria_ss' => $this->kriteria_ss,
            'username' => $this->username,
            'nama_pengaju' => $this->nama_pengaju,
            'jabatan_pengaju' => $this->jabatan_pengaju,
            'judul_ss' => $this->judul_ss,
            'keterangan_hasil' => $this->keterangan_hasil,
            'status_reward' => $this->status_reward,
            'catatan_hr' => $this->catatan_hr,
            'sudah_dinilai' => $this->sudahDinilai(),
            'terpilih' => $this->status_reward === SuggestionOption::TERPILIH_REWARD,

            'tgl_efektif' => $this->tgl_efektif?->format('Y-m-d'),
            'tgl_efektif_tampil' => $this->tgl_efektif?->translatedFormat('d M Y'),
            'diajukan' => $this->created_at?->translatedFormat('d M Y'),

            'bukti' => [
                'sebelum' => [
                    'ada' => filled($this->bukti_sebelum_url),
                    'nama' => $this->namaBukti('sebelum'),
                ],
                'setelah' => [
                    'ada' => filled($this->bukti_setelah_url),
                    'nama' => $this->namaBukti('setelah'),
                ],
            ],

            // Dihitung di server supaya tombol tidak pernah muncul untuk aksi
            // yang akan ditolak.
            'boleh_ubah' => $pemilik && $this->bisaDiubah(),
            'boleh_bukti' => $pemilik || $peninjau,
        ];
    }
}