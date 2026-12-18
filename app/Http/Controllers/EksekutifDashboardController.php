<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\GaBarangInventaris;
use App\Models\GaPemeliharaanFasilitas;
use App\Models\Karyawan;
use App\Models\KandidatJobMatching;
use App\Models\Lead;
use App\Models\LpjLaporan;
use App\Models\Psikotes;
use App\Models\RfaPengajuan;
use App\Models\Siswa;
use App\Models\SuratBiaya;
use App\Models\TandaJadi;
use App\Models\UjianSertifikasi;
use App\Services\ArusKasService;
use App\Support\AkademikOption;
use App\Support\GaOption;
use App\Support\KaryawanOption;
use App\Support\LpjOption;
use App\Support\MarketingOption;
use App\Support\PsikotesOption;
use App\Support\RfaOption;
use App\Support\SuratBiayaOption;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard Eksekutif (Direktur & Manajer): pemantauan semua divisi dalam satu
 * layar. Hanya ringkasan; detailnya tetap di dashboard masing-masing divisi.
 */
class EksekutifDashboardController extends Controller
{
    public function __invoke(ArusKasService $arusKas): Response
    {
        $mulai = now()->startOfMonth()->subMonths(11);

        return Inertia::render('Eksekutif/Dashboard', [
            'perhatian' => $this->perhatian(),
            'marketing' => $this->marketing($mulai),
            'finance' => $this->finance($arusKas, $mulai),
            'hr' => $this->hr($mulai),
            'akademik' => $this->akademik(),
            'jobmatching' => $this->jobMatching(),
            'ga' => $this->ga(),
        ]);
    }

    /** Antrean yang menunggu keputusan/tindakan, lintas divisi. */
    private function perhatian(): array
    {
        return [
            ['label' => 'RFA menunggu persetujuan Direktur', 'jumlah' => RfaPengajuan::query()->where('status', RfaOption::MENUNGGU_DIREKTUR)->count(), 'url' => '/rfa/direktur', 'menu' => 'rfa-direktur', 'icon' => 'signature'],
            ['label' => 'RFA disetujui, dana belum cair', 'jumlah' => RfaPengajuan::query()->where('status', RfaOption::DISETUJUI)->count(), 'url' => '/rfa/review', 'menu' => 'rfa-finance', 'icon' => 'wallet'],
            ['label' => 'LPJ menunggu review Finance', 'jumlah' => LpjLaporan::query()->where('status', LpjOption::MENUNGGU_REVIEW)->count(), 'url' => '/lpj/review', 'menu' => 'lpj-finance', 'icon' => 'clipboard'],
            ['label' => 'Tanda Jadi menunggu verifikasi', 'jumlah' => TandaJadi::query()->menunggu()->count(), 'url' => '/finance/tanda-jadi', 'menu' => 'finance-tanda-jadi', 'icon' => 'fileCheck'],
            ['label' => 'Surat Biaya belum terbit', 'jumlah' => SuratBiaya::query()->where('status', SuratBiayaOption::DRAFT)->count(), 'url' => '/finance/surat-biaya', 'menu' => 'finance-surat-biaya', 'icon' => 'invoice'],
            ['label' => 'Kerusakan fasilitas mendesak', 'jumlah' => GaPemeliharaanFasilitas::query()->whereNotIn('status', [GaOption::SELESAI])->where('prioritas', 'Tinggi')->count(), 'url' => '/ga/pemeliharaan', 'menu' => 'ga-pemeliharaan', 'icon' => 'alert'],
        ];
    }

    private function marketing(Carbon $mulai): array
    {
        $data = Lead::query()
            ->where('tanggal_masuk', '>=', $mulai)
            ->selectRaw("DATE_FORMAT(tanggal_masuk, '%Y-%m') AS bln, COUNT(*) AS jumlah")
            ->groupBy('bln')->pluck('jumlah', 'bln');

        return [
            'total' => Lead::query()->count(),
            'bulan_ini' => Lead::query()->where('tanggal_masuk', '>=', now()->startOfMonth())->count(),
            'lulus' => Lead::query()->where('status', MarketingOption::STATUS_LULUS_PSIKOTES)->count(),
            'sumber' => Lead::query()
                ->selectRaw("COALESCE(NULLIF(TRIM(sumber), ''), 'Belum diisi') AS label, COUNT(*) AS jumlah")
                ->groupBy('label')->orderByDesc('jumlah')->get()
                ->map(fn ($r): array => ['label' => (string) $r->label, 'jumlah' => (int) $r->jumlah])->all(),
            'status' => Lead::query()
                ->selectRaw("COALESCE(NULLIF(TRIM(status), ''), 'Belum diisi') AS label, COUNT(*) AS jumlah")
                ->groupBy('label')->orderByDesc('jumlah')->get()
                ->map(fn ($r): array => ['label' => (string) $r->label, 'jumlah' => (int) $r->jumlah])->all(),
            'tren' => $this->bulanan($mulai, fn (string $k) => ['jumlah' => (int) ($data[$k] ?? 0)]),
        ];
    }

    private function finance(ArusKasService $arusKas, Carbon $mulai): array
    {
        $semua = $arusKas->semua();
        $masuk = $semua->where('tipe', ArusKasService::MASUK);
        $keluar = $semua->where('tipe', ArusKasService::KELUAR);

        $perBulan = fn (Collection $c) => $c->filter(fn ($r) => $r['waktu'] >= $mulai)
            ->groupBy(fn ($r) => $r['waktu']->format('Y-m'))->map->sum('jumlah');
        $m = $perBulan($masuk);
        $k = $perBulan($keluar);

        return [
            'masuk' => (float) $masuk->sum('jumlah'),
            'keluar' => (float) $keluar->sum('jumlah'),
            'saldo' => (float) ($masuk->sum('jumlah') - $keluar->sum('jumlah')),
            'komposisi' => $masuk->groupBy('sumber_label')
                ->map(fn ($g, $l) => ['label' => (string) $l, 'jumlah' => (float) $g->sum('jumlah')])
                ->sortByDesc('jumlah')->values()->all(),
            'tren' => $this->bulanan($mulai, fn (string $b) => ['masuk' => (float) ($m[$b] ?? 0), 'keluar' => (float) ($k[$b] ?? 0)]),
        ];
    }

    private function hr(Carbon $mulai): array
    {
        $data = Psikotes::query()
            ->where('tanggal_psikotes', '>=', $mulai)
            ->selectRaw("DATE_FORMAT(tanggal_psikotes, '%Y-%m') AS bln, COUNT(*) AS jumlah, SUM(hasil = ?) AS lulus", [PsikotesOption::LULUS])
            ->groupBy('bln')->get()->keyBy('bln');

        return [
            'karyawan_aktif' => Karyawan::query()->where('status', KaryawanOption::AKTIF)->count(),
            'antrean' => Lead::query()->where('status', PsikotesOption::STATUS_ANTRIAN)->count(),
            'diuji' => Psikotes::query()->count(),
            'lulus' => Psikotes::query()->where('hasil', PsikotesOption::LULUS)->count(),
            'tren' => $this->bulanan($mulai, fn (string $b) => ['jumlah' => (int) ($data[$b]->jumlah ?? 0), 'lulus' => (int) ($data[$b]->lulus ?? 0)]),
        ];
    }

    private function akademik(): array
    {
        $lulus = UjianSertifikasi::lulusPerSiswa();

        return [
            'siswa' => Siswa::query()->count(),
            'pelatihan' => Siswa::query()->where('status_pelatihan', AkademikOption::SISWA_PELATIHAN)->count(),
            'lulus_jft' => $lulus->where('jft', true)->count(),
            'lulus_ssw' => $lulus->where('ssw', true)->count(),
            'ssw_per_bidang' => UjianSertifikasi::query()
                ->where('jenis_ujian', AkademikOption::SSW)->where('hasil', AkademikOption::SERT_LULUS)
                ->whereNotNull('bidang_ssw')->where('bidang_ssw', '!=', '')
                ->selectRaw('bidang_ssw AS label, COUNT(DISTINCT siswa_id) AS jumlah')
                ->groupBy('label')->orderByDesc('jumlah')->get()
                ->map(fn ($r): array => ['label' => (string) $r->label, 'jumlah' => (int) $r->jumlah])->all(),
        ];
    }

    private function jobMatching(): array
    {
        return [
            'total' => KandidatJobMatching::query()->count(),
            'status' => KandidatJobMatching::query()
                ->selectRaw("COALESCE(NULLIF(TRIM(status_kandidat), ''), 'Belum diisi') AS label, COUNT(*) AS jumlah")
                ->groupBy('label')->orderByDesc('jumlah')->get()
                ->map(fn ($r): array => ['label' => (string) $r->label, 'jumlah' => (int) $r->jumlah])->all(),
        ];
    }

    private function ga(): array
    {
        $terbuka = GaPemeliharaanFasilitas::query()->whereNotIn('status', [GaOption::SELESAI]);

        return [
            'kerusakan_terbuka' => (clone $terbuka)->count(),
            'mendesak' => (clone $terbuka)->where('prioritas', 'Tinggi')->count(),
            'stok_menipis' => GaBarangInventaris::query()->where('status', GaOption::AKTIF)
                ->where('stok_minimum', '>', 0)->whereColumn('stok_saat_ini', '<=', 'stok_minimum')->count(),
            'biaya_bulan_ini' => (float) GaPemeliharaanFasilitas::query()->where('status', GaOption::SELESAI)
                ->where('tanggal_selesai', '>=', now()->startOfMonth())->sum('biaya'),
        ];
    }

    /**
     * 12 bulan terakhir, berurutan.
     *
     * @param  callable(string): array<string, int|float>  $isi
     * @return array<int, array<string, mixed>>
     */
    private function bulanan(Carbon $mulai, callable $isi): array
    {
        return collect(range(0, 11))->map(function (int $i) use ($mulai, $isi): array {
            $bln = $mulai->copy()->addMonths($i);

            return ['bulan' => $bln->format('Y-m'), 'label' => $bln->translatedFormat('M y'), ...$isi($bln->format('Y-m'))];
        })->all();
    }
}
