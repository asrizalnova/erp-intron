<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Lead;
use App\Models\Siswa;
use App\Support\AkademikOption;
use App\Support\MarketingOption;

/**
 * Siswa Akademik diambil otomatis dari calon siswa yang Lulus Psikotes (HR),
 * jadi tidak ada input siswa satu per satu.
 *
 * - Lulus Psikotes tanpa data siswa -> dibuatkan, status "Menunggu Kelas".
 * - Data siswa yang ada             -> nama, kontak & program ikut data terbaru.
 * - Tidak lagi Lulus Psikotes       -> dihapus, tapi hanya kalau belum masuk
 *                                      kelas (yang sudah berjalan tetap disimpan).
 */
class SiswaAkademikOtomatis
{
    public function sinkron(): void
    {
        $lulus = Lead::query()
            ->where('status', MarketingOption::STATUS_LULUS_PSIKOTES)
            ->get(['id', 'nama_calon', 'kontak', 'program', 'pic'])
            ->keyBy('id');

        $ada = Siswa::query()->whereNotNull('lead_id')->get()->keyBy('lead_id');

        foreach ($lulus as $id => $lead) {
            $siswa = $ada->get($id);
            $isi = ['nama_calon' => $lead->nama_calon, 'kontak' => $lead->kontak, 'program' => $lead->program];

            if (! $siswa) {
                Siswa::create([
                    ...$isi,
                    'lead_id' => $id,
                    'pic' => $lead->pic,
                    'status_pelatihan' => AkademikOption::SISWA_MENUNGGU,
                    'tanggal_masuk' => now(),
                ]);
            } elseif (array_diff_assoc(array_map('strval', $isi), array_map('strval', $siswa->only(array_keys($isi))))) {
                $siswa->update($isi);
            }
        }

        $ada->filter(fn (Siswa $s, $leadId) => ! $lulus->has($leadId)
            && ! $s->kelas_id
            && $s->status_pelatihan === AkademikOption::SISWA_MENUNGGU)
            ->each(fn (Siswa $s) => $s->delete());
    }
}
