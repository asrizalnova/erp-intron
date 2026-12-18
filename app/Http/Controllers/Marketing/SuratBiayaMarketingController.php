<?php

declare(strict_types=1);

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Http\Resources\SuratBiayaResource;
use App\Models\SuratBiaya;
use App\Services\ActivityLogger;
use App\Support\SuratBiayaOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Surat Biaya (Marketing) — pengganti sisi Marketing di SuratBiaya.gs.
 *
 * Marketing mengunduh surat biaya yang sudah diterbitkan Finance,
 * menyampaikannya ke siswa, lalu menandainya terkirim.
 *
 * Draft Finance tidak pernah muncul di sini. Surat tanpa nomor belum sah
 * disampaikan, dan menampilkannya cuma mengundang Marketing mengirim dokumen
 * yang belum selesai.
 */
class SuratBiayaMarketingController extends Controller
{
    private const MODULE = 'marketing-surat-biaya';

    public function __construct(
        private readonly ActivityLogger $logger,
    ) {}

    public function index(Request $request): Response
    {
        $filters = [
            'cari' => $request->string('cari')->trim()->value(),
            'status' => $request->string('status')->value(),
            'batch' => $request->string('batch')->value(),
        ];

        $daftar = SuratBiaya::query()
            ->with('pengumuman')
            ->sudahTerbit()
            ->cari($filters['cari'])
            ->when($filters['status'], fn ($q, $v) => $q->where('status', $v))
            ->when($filters['batch'], fn ($q, $v) => $q->where('batch', $v))

            // Yang belum disampaikan di atas: itu daftar kerja Marketing.
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [SuratBiayaOption::TERBIT])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (SuratBiaya $s): array => SuratBiayaResource::make($s)->resolve());

        return Inertia::render('Marketing/SuratBiaya/Index', [
            'daftar' => $daftar,
            'filters' => $filters,

            'ringkasan' => [
                'perlu_dikirim' => SuratBiaya::query()->terbit()->count(),
                'terkirim' => SuratBiaya::query()->where('status', SuratBiayaOption::TERKIRIM)->count(),
            ],

            'opsi' => [
                'status' => [SuratBiayaOption::TERBIT, SuratBiayaOption::TERKIRIM],
                'warna_status' => SuratBiayaOption::warnaStatus(),
                'penjelasan' => SuratBiayaOption::penjelasanStatus(),
                'batch' => SuratBiaya::query()->sudahTerbit()->distinct()->pluck('batch')->filter()->sortDesc()->values(),
            ],
        ]);
    }

    /**
     * Tandai surat sudah disampaikan ke siswa.
     *
     * Satu arah saja: tidak ada aksi membatalkan tanda terkirim. Surat yang
     * sudah sampai ke siswa tidak bisa ditarik kembali, jadi mencatatnya
     * sebagai belum terkirim cuma membuat catatannya tidak lagi sesuai
     * kenyataan.
     */
    public function terkirim(Request $request, SuratBiaya $suratBiaya): RedirectResponse
    {
        if ($suratBiaya->draft()) {
            return back()->with('error', 'Surat ini masih draft Finance dan belum sah disampaikan.');
        }

        if ($suratBiaya->terkirim()) {
            return back()->with(
                'error',
                "Surat ini sudah ditandai terkirim oleh {$suratBiaya->terkirim_nama}.",
            );
        }

        $suratBiaya->update([
            'status' => SuratBiayaOption::TERKIRIM,
            'terkirim_oleh' => $request->user()->username,
            'terkirim_nama' => $request->user()->name,
            'tanggal_terkirim' => now(),
        ]);

        $this->logger->log(
            'updated',
            "Tandai surat biaya {$suratBiaya->nomor_surat} terkirim ke {$suratBiaya->label()}",
            self::MODULE,
            $suratBiaya,
        );

        return back()->with('success', "Surat {$suratBiaya->nomor_surat} ditandai sudah disampaikan ({$suratBiaya->label()}).");
    }
}