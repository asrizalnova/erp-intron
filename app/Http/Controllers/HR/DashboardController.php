<?php

declare(strict_types=1);

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Karyawan;
use App\Models\Lead;
use App\Models\Psikotes;
use App\Support\KaryawanOption;
use App\Support\PsikotesOption;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard HR — grafik psikotes calon siswa dan data karyawan, plus hal yang
 * perlu ditindaklanjuti (antrean psikotes, kontrak hampir habis, ulang tahun).
 */
class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $karyawan = Karyawan::query()->get();
        $aktif = $karyawan->where('status', KaryawanOption::AKTIF);

        $diuji = Psikotes::query()->count();
        $lulus = Psikotes::query()->where('hasil', PsikotesOption::LULUS)->count();

        $hariIni = now()->startOfDay();

        $kontrak = $aktif
            ->filter(fn (Karyawan $k) => $k->tanggal_berakhir_status && Carbon::parse($k->tanggal_berakhir_status)->between($hariIni, $hariIni->copy()->addDays(60)))
            ->sortBy('tanggal_berakhir_status')
            ->map(fn (Karyawan $k): array => [
                'id' => $k->id,
                'nama' => $this->nama($k),
                'jabatan' => $k->jabatan,
                'status' => $k->status_kepegawaian,
                'tanggal' => Carbon::parse($k->tanggal_berakhir_status)->locale('id')->translatedFormat('d M Y'),
                'sisa_hari' => (int) $hariIni->diffInDays(Carbon::parse($k->tanggal_berakhir_status)),
            ])->values();

        $ulangTahun = $aktif
            ->filter(fn (Karyawan $k) => $k->tanggal_lahir && Carbon::parse($k->tanggal_lahir)->month === now()->month)
            ->sortBy(fn (Karyawan $k) => Carbon::parse($k->tanggal_lahir)->day)
            ->map(fn (Karyawan $k): array => [
                'id' => $k->id,
                'nama' => $this->nama($k),
                'jabatan' => $k->jabatan,
                'tanggal' => Carbon::parse($k->tanggal_lahir)->locale('id')->translatedFormat('d F'),
                // usia yang dirayakan bulan ini
                'usia' => now()->year - Carbon::parse($k->tanggal_lahir)->year,
            ])->values();

        return Inertia::render('HR/Dashboard', [
            'ringkasan' => [
                'karyawan_aktif' => $aktif->count(),
                'karyawan_total' => $karyawan->count(),
                'masuk_tahun_ini' => $karyawan->filter(fn ($k) => $k->tanggal_masuk && Carbon::parse($k->tanggal_masuk)->year === now()->year)->count(),
                'antrean_psikotes' => Lead::query()->where('status', PsikotesOption::STATUS_ANTRIAN)->count(),
                'diuji' => $diuji,
                'lulus' => $lulus,
                'persen_lulus' => $diuji > 0 ? round($lulus / $diuji * 100, 1) : 0,
                'kontrak_30' => $kontrak->where('sisa_hari', '<=', 30)->count(),
            ],

            'tren_psikotes' => $this->trenPsikotes(),

            'hasil_psikotes' => Psikotes::query()
                ->selectRaw('hasil AS label, COUNT(*) AS jumlah')->groupBy('hasil')->orderByDesc('jumlah')->get()
                ->map(fn ($r): array => ['label' => (string) $r->label, 'jumlah' => (int) $r->jumlah]),

            'departemen' => $this->hitung($aktif, 'departemen', 8),
            'jabatan' => $this->hitung($aktif, 'jabatan', 8),
            'kepegawaian' => $this->hitung($aktif, 'status_kepegawaian'),
            'jenis_kelamin' => $this->hitung($aktif, 'jenis_kelamin'),
            'status_karyawan' => $this->hitung($karyawan, 'status'),

            'kontrak' => $kontrak,
            'ulang_tahun' => $ulangTahun,
            'bulan_ini' => now()->locale('id')->translatedFormat('F'),
        ]);
    }

    /** @return array<int, array{bulan: string, label: string, jumlah: int, lulus: int}> */
    private function trenPsikotes(): array
    {
        $mulai = now()->startOfMonth()->subMonths(11);

        $data = Psikotes::query()
            ->where('tanggal_psikotes', '>=', $mulai)
            ->selectRaw("DATE_FORMAT(tanggal_psikotes, '%Y-%m') AS bln, COUNT(*) AS jumlah, SUM(hasil = ?) AS lulus", [PsikotesOption::LULUS])
            ->groupBy('bln')->get()->keyBy('bln');

        return collect(range(0, 11))->map(function (int $i) use ($mulai, $data): array {
            $bln = $mulai->copy()->addMonths($i);
            $r = $data->get($bln->format('Y-m'));

            return [
                'bulan' => $bln->format('Y-m'),
                'label' => $bln->locale('id')->translatedFormat('M y'),
                'jumlah' => (int) ($r->jumlah ?? 0),
                'lulus' => (int) ($r->lulus ?? 0),
            ];
        })->all();
    }

    /** @return Collection<int, array{label: string, jumlah: int}> */
    private function hitung(Collection $data, string $kolom, ?int $batas = null): Collection
    {
        $hasil = $data->groupBy(fn ($k) => filled($k->{$kolom}) ? (string) $k->{$kolom} : 'Belum diisi')
            ->map(fn (Collection $g, $label): array => ['label' => (string) $label, 'jumlah' => $g->count()])
            ->sortByDesc('jumlah')->values();

        return $batas ? $hasil->take($batas)->values() : $hasil;
    }

    private function nama(Karyawan $k): string
    {
        return trim($k->nama_depan.' '.$k->nama_belakang);
    }
}
