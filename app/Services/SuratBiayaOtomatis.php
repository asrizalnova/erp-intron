<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Lead;
use App\Models\SuratBiaya;
use App\Models\SuratHasilPsikotes;
use App\Support\SuratBiayaOption;
use Illuminate\Support\Facades\DB;

/**
 * Draft Surat Biaya dibuat otomatis, SATU PER Surat Pengumuman Hasil Psikotes
 * dari HR (sama seperti portal lama): satu batch bisa punya beberapa kali
 * psikotes, dan tiap pengumuman kelulusan mendapat satu surat biaya untuk
 * siswa-siswa yang lulus di dalamnya.
 *
 * - Pengumuman tanpa surat biaya -> dibuatkan draft (isi bawaan + rincian standar).
 * - Draft yang masih ada         -> rinciannya dihitung ulang dari Setelan Biaya terbaru.
 * - Draft lama per siswa (model sebelumnya) -> dihapus; yang sudah terbit tetap.
 *
 * Rincian di surat memakai biaya standar (Skema 1/2). Tagihan tiap siswa tetap
 * mengikuti skema siswa masing-masing di Pembayaran Pelatihan.
 */
class SuratBiayaOtomatis
{
    private const SISTEM = 'sistem';

    /** Skema yang biayanya dipakai di surat bersama. */
    private const SKEMA_SURAT = 'Skema 1';

    public function __construct(private readonly PembayaranService $pembayaran) {}

    public function sinkron(): void
    {
        DB::transaction(function (): void {
            // Draft model lama (satu per siswa) tidak dipakai lagi.
            SuratBiaya::query()
                ->where('status', SuratBiayaOption::DRAFT)
                ->whereNull('surat_hasil_psikotes_id')
                ->delete();

            $rincian = $this->rincianStandar();

            // Draft yang ada: segarkan rinciannya. Draft yang belum pernah diubah
            // Finance (masih milik "sistem") juga memakai rekening & penandatangan bawaan terbaru.
            SuratBiaya::query()
                ->where('status', SuratBiayaOption::DRAFT)
                ->with('pengumuman')
                ->get()
                ->each(fn (SuratBiaya $s) => $s->update([
                    ...$rincian,
                    'batch' => $s->pengumuman?->batch ?? $s->batch,
                    ...($s->dibuat_oleh === self::SISTEM ? $this->isiBawaan() : []),
                ]));

            // Pengumuman yang belum punya surat biaya sama sekali.
            SuratHasilPsikotes::query()
                ->whereDoesntHave('surat_biaya')
                ->get()
                ->each(fn (SuratHasilPsikotes $p) => SuratBiaya::create([
                    ...$rincian,
                    ...$this->isiBawaan(),
                    'surat_hasil_psikotes_id' => $p->id,
                    'batch' => $p->batch,
                    'tanggal_surat' => now()->toDateString(),
                    'status' => SuratBiayaOption::DRAFT,
                    'dibuat_oleh' => self::SISTEM,
                    'dibuat_nama' => 'Otomatis (Pengumuman Psikotes)',
                ]));
        });
    }

    /**
     * Rincian biaya standar untuk surat bersama, dari Setelan Biaya.
     *
     * @return array{rincian_json: array<int, array{jenis: string, jumlah: float}>, total_biaya: float}
     */
    public function rincianStandar(): array
    {
        $tangga = $this->pembayaran->tangga((new Lead)->forceFill(['skema_pembayaran' => self::SKEMA_SURAT]));

        return [
            'rincian_json' => array_map(fn (array $b): array => ['jenis' => $b['jenis'], 'jumlah' => round($b['jumlah'], 2)], $tangga),
            'total_biaya' => round((float) array_sum(array_column($tangga, 'jumlah')), 2),
        ];
    }

    /** @return array<string, string> */
    private function isiBawaan(): array
    {
        $b = SuratBiayaOption::bawaan();

        return array_map(fn ($v) => trim((string) $v), array_intersect_key($b, array_flip([
            'bank', 'nomor_rekening', 'nama_rekening', 'penandatangan_nama', 'penandatangan_jabatan', 'tembusan',
        ])));
    }
}
