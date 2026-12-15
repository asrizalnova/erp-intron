<?php

declare(strict_types=1);

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Sensei;
use App\Models\Siswa;
use App\Services\SiswaAkademikOtomatis;
use App\Support\AkademikOption;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard Akademik — ringkasan siswa, kelas & sensei. Bila user yang login
 * terhubung ke data sensei, kelas yang ia ajar ditampilkan paling atas.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, SiswaAkademikOtomatis $otomatis): Response
    {
        $otomatis->sinkron();

        $siswa = Siswa::query()->with('kelas:id,nama_kelas')->get();
        $kelas = Kelas::query()->withCount([
            'siswa',
            'siswa as siswa_aktif_count' => fn ($q) => $q->where('status_pelatihan', AkademikOption::SISWA_PELATIHAN),
        ])->orderBy('urutan')->get();
        $sensei = Sensei::query()->get();

        $kelasAktif = $kelas->whereIn('status', [AkademikOption::KELAS_BERJALAN, AkademikOption::KELAS_PERSIAPAN])
            ->sortBy(fn ($k) => [$k->status === AkademikOption::KELAS_BERJALAN ? 0 : 1, $k->urutan])
            ->map(fn (Kelas $k): array => [...KelasController::baris($k), 'siswa' => $k->siswa_count, 'siswa_aktif' => $k->siswa_aktif_count])
            ->values();

        $saya = $sensei->firstWhere('login', $request->user()->username);

        return Inertia::render('Akademik/Dashboard', [
            'ringkasan' => [
                'siswa_pelatihan' => $siswa->where('status_pelatihan', AkademikOption::SISWA_PELATIHAN)->count(),
                'siswa_menunggu' => $siswa->where('status_pelatihan', AkademikOption::SISWA_MENUNGGU)->count(),
                'siswa_lulus' => $siswa->where('status_pelatihan', AkademikOption::SISWA_LULUS)->count(),
                'siswa_total' => $siswa->count(),
                'kelas_berjalan' => $kelas->where('status', AkademikOption::KELAS_BERJALAN)->count(),
                'kelas_persiapan' => $kelas->where('status', AkademikOption::KELAS_PERSIAPAN)->count(),
                'sensei_aktif' => $sensei->where('status', AkademikOption::SENSEI_AKTIF)->count(),
            ],
            'status_siswa' => $this->hitung($siswa, 'status_pelatihan', AkademikOption::statusSiswa()),
            'program' => $this->hitung($siswa, 'program'),
            'level_kelas' => $this->hitung($kelasAktif, 'level', AkademikOption::levelNilai()),
            'siswa_per_kelas' => $kelasAktif->map(fn ($k) => ['label' => $k['nama_kelas'], 'jumlah' => $k['siswa']])->values(),
            'beban_sensei' => $sensei->where('status', AkademikOption::SENSEI_AKTIF)
                ->map(fn (Sensei $s) => [
                    'label' => $s->nama_sensei,
                    'jumlah' => $kelasAktif->where('pengajar', $s->nama_sensei)->sum('siswa'),
                ])->sortByDesc('jumlah')->values(),
            'kelas_aktif' => $kelasAktif,
            'saya' => $saya ? [
                'nama' => $saya->nama_sensei,
                'kelas' => $kelasAktif->where('pengajar', $saya->nama_sensei)->values(),
            ] : null,
        ]);
    }

    /**
     * @param  list<string>  $urutan
     * @return Collection<int, array{label: string, jumlah: int}>
     */
    private function hitung(Collection $data, string $kolom, array $urutan = []): Collection
    {
        $hasil = $data->groupBy(fn ($r) => (string) (data_get($r, $kolom) ?: '-'))
            ->map(fn ($g, $k) => ['label' => (string) $k, 'jumlah' => $g->count()]);

        return $hasil->sortBy(fn ($r) => ($i = array_search($r['label'], $urutan, true)) === false ? 99 : $i)->values();
    }
}
