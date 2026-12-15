<?php

declare(strict_types=1);

namespace App\Http\Controllers\Kpi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kpi\IndikatorRequest;
use App\Http\Resources\KpiIndikatorResource;
use App\Models\Jabatan;
use App\Models\KpiIndikator;
use App\Services\ActivityLogger;
use App\Support\KpiOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kelola Indikator KPI — bagian HR dari KPI.gs.
 *
 * Indikator disusun PER JABATAN, bukan per orang. Saat HR membuat evaluasi
 * untuk seseorang, indikator jabatannya yang aktif disalin jadi baris skor.
 * Jadi halaman ini yang menentukan isi form KPI semua orang.
 */
class IndikatorController extends Controller
{
    private const MODULE = 'kpi-indikator';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $jabatan = $request->string('jabatan')->value();

        $indikator = KpiIndikator::query()
            ->when($jabatan, fn ($q, $v) => $q->untukJabatan($v))
            ->tersusun()
            ->get()
            ->map(fn (KpiIndikator $i): array => KpiIndikatorResource::make($i)->resolve());

        return Inertia::render('Kpi/Indikator/Index', [
            'indikator' => $indikator,
            'filters' => ['jabatan' => $jabatan],

            // Rekap bobot per jenis, supaya HR langsung lihat kalau
            // susunannya belum pas 70/30. Hanya indikator aktif yang
            // dihitung, karena cuma itu yang akan ikut tersalin.
            'rekap' => $jabatan ? $this->rekapBobot($jabatan) : null,

            'opsi' => [
                'jabatan' => Jabatan::query()->orderBy('nama')->pluck('nama'),
                'jenis' => KpiOption::jenis(),
                'bobot_teknis' => KpiOption::BOBOT_TEKNIS_TOTAL,
                'bobot_personaliti' => KpiOption::BOBOT_PERSONALITI_TOTAL,
                'status' => [KpiIndikator::AKTIF, KpiIndikator::NONAKTIF],
            ],
        ]);
    }

    public function store(IndikatorRequest $request): RedirectResponse
    {
        $indikator = KpiIndikator::create([
            ...$request->validated(),
            'status' => KpiIndikator::AKTIF,
            'diubah_oleh' => $request->user()->username,
        ]);

        $this->logger->log('created', "Menambah indikator KPI {$indikator->area_fokus} ({$indikator->jabatan})", self::MODULE, $indikator);

        return back()->with('success', __('Indikator berhasil ditambahkan.'));
    }

    public function update(IndikatorRequest $request, KpiIndikator $indikator): RedirectResponse
    {
        $indikator->update([
            ...$request->validated(),
            'diubah_oleh' => $request->user()->username,
        ]);

        $this->logger->log('updated', "Mengubah indikator KPI {$indikator->area_fokus}", self::MODULE, $indikator);

        return back()->with('success', __('Indikator berhasil diperbarui.'));
    }

    public function toggleStatus(Request $request, KpiIndikator $indikator): RedirectResponse
    {
        $indikator->update([
            'status' => $indikator->status === KpiIndikator::AKTIF
                ? KpiIndikator::NONAKTIF
                : KpiIndikator::AKTIF,
            'diubah_oleh' => $request->user()->username,
        ]);

        $this->logger->log('updated', "Indikator {$indikator->area_fokus} jadi {$indikator->status}", self::MODULE, $indikator);

        return back()->with('success', __('Indikator sekarang :status.', ['status' => __($indikator->status)]));
    }

    /**
     * Hapus indikator.
     *
     * Evaluasi yang sudah berjalan tidak ikut rusak: kolom kpi_indikator_id
     * di kpi_skor memakai nullOnDelete, dan isi indikatornya sudah disalin
     * sebagai snapshot waktu evaluasi dibuat. Jadi riwayat penilaian tetap
     * utuh dan terbaca.
     */
    public function destroy(KpiIndikator $indikator): RedirectResponse
    {
        $nama = $indikator->area_fokus;
        $indikator->delete();

        $this->logger->log('deleted', "Menghapus indikator KPI {$nama}", self::MODULE, $indikator);

        return back()->with('success', __('Indikator :nama dihapus. Evaluasi yang sudah berjalan tidak terpengaruh.', ['nama' => $nama]));
    }

    /**
     * @return array<string, array{terpakai: float, target: int, pas: bool}>
     */
    private function rekapBobot(string $jabatan): array
    {
        $aktif = KpiIndikator::query()->untukJabatan($jabatan)->aktif()->get();

        $hitung = function (string $jenis, int $target) use ($aktif): array {
            $terpakai = (float) $aktif->where('jenis', $jenis)->sum('bobot');

            return [
                'terpakai' => round($terpakai, 2),
                'target' => $target,
                'pas' => abs($terpakai - $target) < 0.01,
            ];
        };

        return [
            KpiOption::TEKNIS => $hitung(KpiOption::TEKNIS, KpiOption::BOBOT_TEKNIS_TOTAL),
            KpiOption::PERSONALITI => $hitung(KpiOption::PERSONALITI, KpiOption::BOBOT_PERSONALITI_TOTAL),
        ];
    }
}