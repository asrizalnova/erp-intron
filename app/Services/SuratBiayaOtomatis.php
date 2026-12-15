<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Lead;
use App\Models\SuratBiaya;
use App\Support\MarketingOption;
use App\Support\SuratBiayaOption;

/**
 * Draft Surat Biaya dibuat otomatis untuk siswa Lulus Psikotes, jadi Finance
 * tidak perlu membuatnya satu per satu.
 *
 * - Siswa lulus tanpa surat  -> dibuatkan draft (isi bawaan + tangga tagihan).
 * - Draft yang masih ada     -> rinciannya dihitung ulang dari setelan biaya
 *                               dan data siswa terbaru.
 * - Siswa tidak lulus lagi   -> draft-nya dihapus (yang sudah terbit tetap).
 */
class SuratBiayaOtomatis
{
    private const SISTEM = 'sistem';

    public function __construct(private readonly PembayaranService $pembayaran) {}

    /** Sinkronkan satu siswa, atau semua bila $lead null. */
    public function sinkron(?Lead $lead = null): void
    {
        $setelan = $this->pembayaran->setelan();

        // Draft milik siswa yang tidak lagi Lulus Psikotes.
        SuratBiaya::query()
            ->where('status', SuratBiayaOption::DRAFT)
            ->when($lead, fn ($q) => $q->where('lead_id', $lead->id))
            ->whereHas('lead', fn ($q) => $q->where('status', '!=', MarketingOption::STATUS_LULUS_PSIKOTES))
            ->delete();

        // Draft yang ada: segarkan rincian biayanya. Draft yang belum pernah
        // diubah Finance (masih milik "sistem") juga ikut memakai rekening &
        // penandatangan bawaan terbaru dari SuratBiayaOption::bawaan().
        SuratBiaya::query()
            ->with('lead')
            ->where('status', SuratBiayaOption::DRAFT)
            ->when($lead, fn ($q) => $q->where('lead_id', $lead->id))
            ->get()
            ->each(fn (SuratBiaya $s) => $s->lead && $s->update([
                ...$this->rincian($s->lead, $setelan),
                'nama_calon' => $s->lead->nama_calon,
                'batch' => $s->lead->batch,
                'skema_pembayaran' => $s->lead->skema_pembayaran,
                ...($s->dibuat_oleh === self::SISTEM ? $this->isiBawaan() : []),
            ]));

        // Siswa lulus yang belum punya surat sama sekali.
        Lead::query()
            ->where('status', MarketingOption::STATUS_LULUS_PSIKOTES)
            ->when($lead, fn ($q) => $q->whereKey($lead->id))
            ->whereDoesntHave('suratBiaya')
            ->get()
            ->each(function (Lead $l) use ($setelan): void {
                SuratBiaya::create([
                    ...$this->rincian($l, $setelan),
                    ...$this->isiBawaan(),
                    'lead_id' => $l->id,
                    'nama_calon' => $l->nama_calon,
                    'batch' => $l->batch,
                    'skema_pembayaran' => $l->skema_pembayaran,
                    'tanggal_surat' => now()->toDateString(),
                    'status' => SuratBiayaOption::DRAFT,
                    'dibuat_oleh' => self::SISTEM,
                    'dibuat_nama' => 'Otomatis (Lulus Psikotes)',
                ]);
            });
    }

    /** @return array<string, string> */
    private function isiBawaan(): array
    {
        $b = SuratBiayaOption::bawaan();

        return array_map(fn ($v) => trim((string) $v), array_intersect_key($b, array_flip([
            'bank', 'nomor_rekening', 'nama_rekening', 'penandatangan_nama', 'penandatangan_jabatan', 'tembusan',
        ])));
    }

    /**
     * @param  array<string, float>|null  $setelan
     * @return array{rincian_json: array<int, array{jenis: string, jumlah: float}>, total_biaya: float}
     */
    public function rincian(Lead $lead, ?array $setelan = null): array
    {
        $tangga = $this->pembayaran->tangga($lead, $setelan);

        return [
            'rincian_json' => array_map(fn (array $b): array => ['jenis' => $b['jenis'], 'jumlah' => round($b['jumlah'], 2)], $tangga),
            'total_biaya' => round((float) array_sum(array_column($tangga, 'jumlah')), 2),
        ];
    }
}
