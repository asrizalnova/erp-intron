<?php

declare(strict_types=1);

namespace App\Http\Controllers\Administrasi;

use App\Http\Controllers\Controller;
use App\Http\Resources\KelengkapanResource;
use App\Models\Lead;
use App\Support\KelengkapanOption;
use App\Support\MarketingOption;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard Administrasi: kelengkapan dokumen siswa yang sudah Lulus Psikotes.
 * Hitungannya memakai aturan yang sama dengan menu Kelengkapan Data Siswa
 * (KelengkapanResource), jadi angkanya selalu cocok.
 */
class DashboardController extends Controller
{
    /** Paspor dianggap perlu diperhatikan kalau habis dalam 6 bulan ke depan. */
    private const BULAN_PASPOR = 6;

    public function __invoke(Request $request): Response
    {
        $leads = Lead::query()
            ->where('status', MarketingOption::STATUS_LULUS_PSIKOTES)
            ->with('kelengkapan')
            ->orderBy('nama_calon')
            ->get();

        $baris = $leads->map(fn (Lead $l): array => KelengkapanResource::make($l)->resolve($request));

        $lengkap = $baris->filter(fn ($r) => $r['kelengkapan']['lengkap']);
        $belumDidata = $baris->reject(fn ($r) => $r['sudah_didata']);
        $belumLengkap = $baris->filter(fn ($r) => $r['sudah_didata'] && ! $r['kelengkapan']['lengkap']);
        $total = $baris->count();

        $batasPaspor = now()->addMonths(self::BULAN_PASPOR)->endOfDay();
        $paspor = $leads
            ->filter(fn (Lead $l) => $l->kelengkapan?->tanggal_expired_paspor && $l->kelengkapan->tanggal_expired_paspor->lte($batasPaspor))
            ->sortBy(fn (Lead $l) => $l->kelengkapan->tanggal_expired_paspor)
            ->map(fn (Lead $l): array => [
                'nama' => $l->nama_calon,
                'batch' => $l->batch,
                'tanggal' => $l->kelengkapan->tanggal_expired_paspor->locale('id')->translatedFormat('d M Y'),
                'lewat' => $l->kelengkapan->tanggal_expired_paspor->isPast(),
            ])->values();

        return Inertia::render('Administrasi/Dashboard', [
            'ringkasan' => [
                'total' => $total,
                'lengkap' => $lengkap->count(),
                'belum_lengkap' => $belumLengkap->count(),
                'belum_didata' => $belumDidata->count(),
                'persen' => $total > 0 ? round($lengkap->count() / $total * 100, 1) : 0,
                'titip_ijazah' => $baris->where('kelengkapan.titip', KelengkapanOption::TITIP_YA)->count(),
                'paspor' => $paspor->count(),
            ],

            'status' => [
                ['label' => 'Lengkap', 'jumlah' => $lengkap->count()],
                ['label' => 'Belum lengkap', 'jumlah' => $belumLengkap->count()],
                ['label' => 'Belum didata', 'jumlah' => $belumDidata->count()],
            ],

            // Berapa siswa yang dokumennya sudah diterima, per jenis dokumen.
            'dokumen' => collect(KelengkapanOption::DOKUMEN)
                ->map(fn (string $label, string $kunci): array => [
                    'label' => $label.(in_array($kunci, KelengkapanOption::WAJIB, true) ? '' : ' (opsional)'),
                    'jumlah' => $baris->filter(fn ($r) => $r['kelengkapan']['terima'][$kunci] ?? false)->count(),
                ])->values(),

            // Siswa yang SUDAH lengkap per batch.
            'per_batch' => $baris->groupBy(fn ($r) => $r['batch'] ?: 'Tanpa batch')
                ->map(fn ($g, $batch): array => [
                    'label' => (string) $batch,
                    'jumlah' => $g->filter(fn ($r) => $r['kelengkapan']['lengkap'])->count(),
                    'total' => $g->count(),
                ])->sortByDesc('total')->values(),

            // Daftar kerja: siswa yang belum lengkap beserta dokumen wajib yang kurang.
            'kurang' => $baris->reject(fn ($r) => $r['kelengkapan']['lengkap'])
                ->map(fn ($r): array => [
                    'id' => $r['lead_id'],
                    'nama' => $r['nama_calon'],
                    'batch' => $r['batch'],
                    'didata' => $r['sudah_didata'],
                    'kurang' => collect($r['kelengkapan']['wajib'])
                        ->reject(fn ($k) => $r['kelengkapan']['terima'][$k] ?? false)
                        ->map(fn ($k) => KelengkapanOption::DOKUMEN[$k] ?? $k)->values(),
                ])
                ->sortByDesc(fn ($r) => count($r['kurang']))->take(12)->values(),

            'paspor' => $paspor->take(8),
            'bulan_paspor' => self::BULAN_PASPOR,
        ]);
    }
}
