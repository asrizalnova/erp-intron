<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\KpiEvaluasi;
use App\Models\KpiSkor;
use App\Support\KpiOption;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin KpiEvaluasi
 */
class KpiEvaluasiResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $hitung = $this->hitung();
        $user = $request->user();
        $username = mb_strtolower((string) $user?->username);
        $superadmin = (bool) $user?->isSuperAdmin();
        $pimpinan = (bool) $user?->bolehNilaiPimpinanKpi();

        $pemilik = $username === mb_strtolower((string) $this->username);
        $atasan = $username === mb_strtolower((string) $this->atasan_username);
        $selesai = $this->status === KpiOption::SELESAI;

        return [
            'id' => $this->id,
            'username' => $this->username,
            'nama_karyawan' => $this->nama_karyawan,
            'jabatan' => $this->jabatan,
            'periode' => $this->periode,
            'nomor_dokumen' => $this->nomor_dokumen,
            'atasan_username' => $this->atasan_username,
            'status' => $this->status,
            'selesai' => $selesai,

            'tanggal_mandiri' => $this->tanggal_mandiri_diisi?->translatedFormat('d M Y'),
            'tanggal_atasan' => $this->tanggal_atasan_diisi?->translatedFormat('d M Y'),
            'tanggal_pimpinan' => $this->tanggal_pimpinan_diisi?->translatedFormat('d M Y'),

            'batas_mandiri' => $this->batas_mandiri?->translatedFormat('d M Y H:i'),
            'batas_mandiri_iso' => $this->batas_mandiri?->format('Y-m-d\TH:i'),
            'lewat_batas_mandiri' => $this->lewatBatasMandiri(),

            'total_persen' => $hitung['total'],
            'teknis_persen' => $hitung['teknis'],
            'personaliti_persen' => $hitung['personaliti'],
            'kategori' => $hitung['kategori'],
            'multiplier' => $hitung['multiplier'],

            // Dihitung di server, bukan ditebak di frontend, supaya tombol
            // submit tidak pernah muncul untuk orang yang akan ditolak.
            'boleh_isi' => match ($this->status) {
                KpiOption::MENUNGGU_MANDIRI => $pemilik && ! $this->lewatBatasMandiri(),
                KpiOption::MENUNGGU_ATASAN => $superadmin || $atasan,
                KpiOption::MENUNGGU_PIMPINAN => $pimpinan,
                default => false,
            },

            // Tahap Mandiri boleh menulis realisasi; tahap lain hanya menilai.
            'isi_realisasi' => $this->status === KpiOption::MENUNGGU_MANDIRI,

            // Bukti bisa diganti pemiliknya sampai evaluasi Selesai, bukan cuma
            // di tahap Mandiri, supaya bukti yang ditolak atasan masih bisa
            // diunggah ulang.
            'boleh_unggah_bukti' => $pemilik && ! $selesai,

            'boleh_nilai_bukti' => match ($this->status) {
                KpiOption::MENUNGGU_ATASAN => $superadmin || $atasan,
                KpiOption::MENUNGGU_PIMPINAN => $pimpinan,
                default => false,
            },

            'indikator' => $this->skor->map(fn (KpiSkor $s): array => [
                'id' => $s->id,
                'jenis' => $s->jenis,
                'area_fokus' => $s->area_fokus,
                'kpi_target' => $s->kpi_target,
                'bobot' => (float) $s->bobot,
                'realisasi' => $s->realisasi,
                'skor_mandiri' => $s->skor_mandiri,
                'skor_atasan' => $s->skor_atasan,
                'skor_pimpinan' => $s->skor_pimpinan,
                'skor_efektif' => $s->skorEfektif(),
                'kontribusi' => round($s->kontribusi(), 2),

                'punya_bukti' => $s->punyaBukti(),
                'bukti_nama' => $s->namaBukti(),
                'bukti_diterima' => $s->buktiDiterima(),
                'bukti_keterangan' => $s->bukti_keterangan,
            ])->all(),
        ];
    }
}