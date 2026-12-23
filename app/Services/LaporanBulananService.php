<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Absensi;
use App\Models\DanaTalang;
use App\Models\GaChecklist5s;
use App\Models\GaPemeliharaanFasilitas;
use App\Models\GaPengajuanInventaris;
use App\Models\KandidatJobMatching;
use App\Models\Karyawan;
use App\Models\KelengkapanAdministrasi;
use App\Models\KpiEvaluasi;
use App\Models\Lead;
use App\Models\LpjLaporan;
use App\Models\PembayaranPelatihan;
use App\Models\Pelanggaran;
use App\Models\Psikotes;
use App\Models\RfaItem;
use App\Models\RfaPengajuan;
use App\Models\Siswa;
use App\Models\SuggestionSystem;
use App\Models\SuratBiaya;
use App\Models\TandaJadi;
use App\Models\TodoHarian;
use App\Models\UjianSertifikasi;
use App\Support\AkademikOption;
use App\Support\GaOption;
use App\Support\KelengkapanOption;
use App\Support\LpjOption;
use App\Support\PsikotesOption;
use App\Support\RfaOption;
use App\Support\TandaJadiOption;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Laporan bulanan semua divisi.
 *
 * Tiap indikator dihitung dari data di sistem untuk satu bulan, lalu
 * dibandingkan dengan bulan sebelumnya. Indikator yang belum punya data di
 * sistem (mis. jumlah event promosi) tetap ditampilkan bernilai 0 dan diberi
 * tanda "belum tercatat di sistem", supaya kerangka laporannya lengkap.
 */
class LaporanBulananService
{
    /** @var Collection<int, array<string, mixed>>|null transaksi arus kas, dimuat sekali */
    private ?Collection $kas = null;

    public function __construct(private readonly ArusKasService $arusKas) {}

    /**
     * @return array<string, mixed>
     */
    public function susun(Carbon $bulan): array
    {
        $awal = $bulan->copy()->startOfMonth();
        $akhir = $bulan->copy()->endOfMonth();
        $lalu = [$awal->copy()->subMonthNoOverflow()->startOfMonth(), $awal->copy()->subMonthNoOverflow()->endOfMonth()];

        $divisi = collect($this->definisi())->map(function (array $d) use ($awal, $akhir, $lalu): array {
            $indikator = collect($d['indikator'])->map(function (array $i) use ($awal, $akhir, $lalu): array {
                $tercatat = $i['hitung'] !== null;
                $nilai = $tercatat ? (float) ($i['hitung'])($awal, $akhir) : 0.0;
                $sebelum = $tercatat ? (float) ($i['hitung'])(...$lalu) : 0.0;

                return [
                    'label' => $i['label'],
                    'format' => $i['format'],
                    'nilai' => round($nilai, 2),
                    'lalu' => round($sebelum, 2),
                    'perubahan' => $sebelum != 0.0 ? round(($nilai - $sebelum) / abs($sebelum) * 100, 1) : null,
                    'tercatat' => $tercatat,
                    'ket' => $i['ket'] ?? null,
                ];
            })->all();

            return [
                'kode' => $d['kode'],
                'nama' => $d['nama'],
                'icon' => $d['icon'],
                'indikator' => $indikator,
                'grafik' => collect($d['grafik'] ?? [])->map(fn (array $g): array => [
                    'judul' => $g['judul'],
                    'format' => $g['format'] ?? 'angka',
                    'items' => collect(($g['data'])($awal, $akhir))
                        ->map(fn ($v, $k): array => ['label' => (string) $k, 'jumlah' => round((float) $v, 2)])
                        ->filter(fn (array $r): bool => $r['jumlah'] > 0)
                        ->sortByDesc('jumlah')->take(8)->values()->all(),
                ])->all(),
            ];
        })->values();

        return [
            'periode' => $awal->format('Y-m'),
            'judul' => $awal->locale('id')->translatedFormat('F Y'),
            'judul_lalu' => $lalu[0]->locale('id')->translatedFormat('F Y'),
            'divisi' => $divisi->all(),
            'sorotan' => $this->sorotan($divisi),
            'tren' => $this->tren($awal),
        ];
    }

    /**
     * Daftar bulan yang bisa dipilih: 24 bulan terakhir, terbaru di atas.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function pilihanPeriode(): array
    {
        return collect(range(0, 23))->map(function (int $i): array {
            $b = now()->startOfMonth()->subMonthsNoOverflow($i);

            return ['value' => $b->format('Y-m'), 'label' => $b->locale('id')->translatedFormat('F Y')];
        })->all();
    }

    /*
    |--------------------------------------------------------------------------
    | Definisi indikator per divisi
    |--------------------------------------------------------------------------
    | hitung: fn(Carbon $awal, Carbon $akhir): float, atau null = belum tercatat di sistem (0).
    */

    private function definisi(): array
    {
        $antara = fn ($q, string $kolom, Carbon $a, Carbon $b) => $q->whereBetween($kolom, [$a, $b]);

        return [
            [
                'kode' => 'MKT', 'nama' => 'Marketing', 'icon' => 'megaphone',
                'indikator' => [
                    $this->ind('Calon siswa baru', fn ($a, $b) => $antara(Lead::query(), 'tanggal_masuk', $a, $b)->count(), 'angka'),
                    $this->ind('Lulus psikotes', fn ($a, $b) => $antara(Psikotes::query()->where('hasil', PsikotesOption::LULUS), 'tanggal_psikotes', $a, $b)->count(), 'angka'),
                    $this->ind('Konversi calon siswa → lulus psikotes', fn ($a, $b) => $this->persen(
                        $antara(Psikotes::query()->where('hasil', PsikotesOption::LULUS), 'tanggal_psikotes', $a, $b)->count(),
                        $antara(Lead::query(), 'tanggal_masuk', $a, $b)->count(),
                    ), 'persen'),
                    $this->ind('Tanda Jadi terverifikasi', fn ($a, $b) => $antara(TandaJadi::query()->where('status', TandaJadiOption::TERVERIFIKASI), 'tanggal_verif', $a, $b)->count(), 'angka'),
                    $this->ind('Nominal Tanda Jadi terverifikasi', fn ($a, $b) => $antara(TandaJadi::query()->where('status', TandaJadiOption::TERVERIFIKASI), 'tanggal_verif', $a, $b)->sum('jumlah'), 'rupiah'),
                    $this->ind('Surat biaya disampaikan ke siswa', fn ($a, $b) => $antara(SuratBiaya::query(), 'tanggal_terkirim', $a, $b)->count(), 'angka'),
                    $this->ind('Event / kunjungan promosi', null, 'angka'),
                    $this->ind('Konten media sosial diunggah', null, 'angka'),
                ],
                'grafik' => [
                    ['judul' => 'Calon siswa baru per sumber', 'data' => fn ($a, $b) => $antara(Lead::query(), 'tanggal_masuk', $a, $b)
                        ->selectRaw("COALESCE(NULLIF(TRIM(sumber), ''), 'Belum diisi') AS l, COUNT(*) AS n")->groupBy('l')->pluck('n', 'l')],
                    ['judul' => 'Status calon siswa yang masuk bulan ini', 'data' => fn ($a, $b) => $antara(Lead::query(), 'tanggal_masuk', $a, $b)
                        ->selectRaw("COALESCE(NULLIF(TRIM(status), ''), 'Belum diisi') AS l, COUNT(*) AS n")->groupBy('l')->pluck('n', 'l')],
                ],
            ],
            [
                'kode' => 'HRD', 'nama' => 'HR', 'icon' => 'userCheck',
                'indikator' => [
                    $this->ind('Psikotes dilaksanakan', fn ($a, $b) => $antara(Psikotes::query(), 'tanggal_psikotes', $a, $b)->count(), 'angka'),
                    $this->ind('Lulus psikotes', fn ($a, $b) => $antara(Psikotes::query()->where('hasil', PsikotesOption::LULUS), 'tanggal_psikotes', $a, $b)->count(), 'angka'),
                    $this->ind('Tingkat kelulusan psikotes', fn ($a, $b) => $this->persen(
                        $antara(Psikotes::query()->where('hasil', PsikotesOption::LULUS), 'tanggal_psikotes', $a, $b)->count(),
                        $antara(Psikotes::query(), 'tanggal_psikotes', $a, $b)->count(),
                    ), 'persen'),
                    $this->ind('Karyawan aktif (akhir bulan)', fn ($a, $b) => Karyawan::query()
                        ->where(fn ($q) => $q->whereNull('tanggal_masuk')->orWhere('tanggal_masuk', '<=', $b))
                        ->where(fn ($q) => $q->whereNull('tanggal_resign')->orWhere('tanggal_resign', '>', $b))->count(), 'angka'),
                    $this->ind('Karyawan baru', fn ($a, $b) => $antara(Karyawan::query(), 'tanggal_masuk', $a, $b)->count(), 'angka'),
                    $this->ind('Karyawan resign', fn ($a, $b) => $antara(Karyawan::query(), 'tanggal_resign', $a, $b)->count(), 'angka'),
                    $this->ind('Kontrak karyawan berakhir', fn ($a, $b) => $antara(Karyawan::query(), 'tanggal_berakhir_status', $a, $b)->count(), 'angka'),
                    $this->ind('Pelatihan internal karyawan', null, 'angka'),
                ],
                'grafik' => [
                    ['judul' => 'Hasil psikotes', 'data' => fn ($a, $b) => $antara(Psikotes::query(), 'tanggal_psikotes', $a, $b)
                        ->selectRaw('hasil AS l, COUNT(*) AS n')->groupBy('l')->pluck('n', 'l')],
                ],
            ],
            [
                'kode' => 'ADM', 'nama' => 'Administrasi', 'icon' => 'folder',
                'indikator' => [
                    $this->ind('Dokumen siswa diterima', fn ($a, $b) => collect(array_keys(KelengkapanOption::DOKUMEN))
                        ->sum(fn ($k) => $antara(KelengkapanAdministrasi::query(), 'terima_'.$k, $a, $b)->count()), 'angka'),
                    $this->ind('Paspor siswa diterima', fn ($a, $b) => $antara(KelengkapanAdministrasi::query(), 'terima_paspor', $a, $b)->count(), 'angka'),
                    $this->ind('Ijazah dititipkan ke LPK', fn ($a, $b) => $antara(KelengkapanAdministrasi::query(), 'terima_ijazah', $a, $b)->count(), 'angka'),
                    $this->ind('Pengurusan dokumen eksternal', null, 'angka'),
                ],
                'grafik' => [
                    ['judul' => 'Dokumen diterima per jenis', 'data' => fn ($a, $b) => collect(KelengkapanOption::DOKUMEN)
                        ->mapWithKeys(fn ($label, $k) => [$label => $antara(KelengkapanAdministrasi::query(), 'terima_'.$k, $a, $b)->count()])],
                ],
            ],
            [
                'kode' => 'AKD', 'nama' => 'Akademik', 'icon' => 'graduation',
                'indikator' => [
                    $this->ind('Siswa mulai pelatihan', fn ($a, $b) => $antara(Siswa::query(), 'tanggal_masuk', $a, $b)->count(), 'angka'),
                    $this->ind('Tingkat kehadiran siswa', fn ($a, $b) => $this->persen(
                        $antara(Absensi::query()->whereIn('status', [AkademikOption::HADIR, AkademikOption::TERLAMBAT]), 'tanggal', $a, $b)->count(),
                        $antara(Absensi::query(), 'tanggal', $a, $b)->count(),
                    ), 'persen'),
                    $this->ind('Ujian JFT & SSW diikuti', fn ($a, $b) => $antara(UjianSertifikasi::query(), 'tanggal_ujian', $a, $b)->count(), 'angka'),
                    $this->ind('Lulus JFT Basic A2', fn ($a, $b) => $antara(UjianSertifikasi::query()->where('jenis_ujian', AkademikOption::JFT)->where('hasil', AkademikOption::SERT_LULUS), 'tanggal_ujian', $a, $b)->count(), 'angka'),
                    $this->ind('Lulus SSW', fn ($a, $b) => $antara(UjianSertifikasi::query()->where('jenis_ujian', AkademikOption::SSW)->where('hasil', AkademikOption::SERT_LULUS), 'tanggal_ujian', $a, $b)->count(), 'angka'),
                    $this->ind('Pelanggaran siswa', fn ($a, $b) => $antara(Pelanggaran::query(), 'tanggal', $a, $b)->count(), 'angka'),
                ],
                'grafik' => [
                    ['judul' => 'Absensi per status', 'data' => fn ($a, $b) => $antara(Absensi::query(), 'tanggal', $a, $b)
                        ->selectRaw('status AS l, COUNT(*) AS n')->groupBy('l')->pluck('n', 'l')],
                ],
            ],
            [
                'kode' => 'FIN', 'nama' => 'Finance', 'icon' => 'wallet',
                'indikator' => [
                    $this->ind('Dana masuk', fn ($a, $b) => $this->kas($a, $b)->where('tipe', ArusKasService::MASUK)->sum('jumlah'), 'rupiah'),
                    $this->ind('Dana keluar', fn ($a, $b) => $this->kas($a, $b)->where('tipe', ArusKasService::KELUAR)->sum('jumlah'), 'rupiah'),
                    $this->ind('Selisih kas (masuk − keluar)', fn ($a, $b) => $this->kas($a, $b)->where('tipe', ArusKasService::MASUK)->sum('jumlah')
                        - $this->kas($a, $b)->where('tipe', ArusKasService::KELUAR)->sum('jumlah'), 'rupiah'),
                    $this->ind('Pembayaran pelatihan diterima', fn ($a, $b) => $antara(PembayaranPelatihan::query(), 'created_at', $a, $b)->sum('jumlah_bayar'), 'rupiah'),
                    $this->ind('RFA diajukan', fn ($a, $b) => $antara(RfaPengajuan::query(), 'created_at', $a, $b)->count(), 'angka'),
                    $this->ind('RFA dicairkan', fn ($a, $b) => $antara(RfaPengajuan::query()->where('status', RfaOption::DANA_DICAIRKAN), 'tanggal_dicairkan', $a, $b)->count(), 'angka'),
                    $this->ind('Nominal RFA dicairkan', fn ($a, $b) => RfaItem::query()
                        ->join('finance_rfa_pengajuan', 'finance_rfa_pengajuan.id', '=', 'finance_rfa_item.rfa_pengajuan_id')
                        ->where('finance_rfa_pengajuan.status', RfaOption::DANA_DICAIRKAN)
                        ->whereBetween('finance_rfa_pengajuan.tanggal_dicairkan', [$a, $b])
                        ->sum(\Illuminate\Support\Facades\DB::raw('finance_rfa_item.harga_satuan * finance_rfa_item.qty')), 'rupiah'),
                    $this->ind('LPJ disetujui', fn ($a, $b) => $antara(LpjLaporan::query()->where('status', LpjOption::DISETUJUI), 'tanggal_finance_diproses', $a, $b)->count(), 'angka'),
                    $this->ind('Dana talang disalurkan', fn ($a, $b) => $antara(DanaTalang::query()->where('tipe', DanaTalang::TALANGAN), 'created_at', $a, $b)->sum('jumlah'), 'rupiah'),
                ],
                'grafik' => [
                    ['judul' => 'Dana masuk per sumber', 'format' => 'rupiah', 'data' => fn ($a, $b) => $this->kas($a, $b)->where('tipe', ArusKasService::MASUK)
                        ->groupBy('sumber_label')->map->sum('jumlah')],
                    ['judul' => 'Dana keluar per kategori', 'format' => 'rupiah', 'data' => fn ($a, $b) => $this->kas($a, $b)->where('tipe', ArusKasService::KELUAR)
                        ->groupBy(fn ($r) => $r['kategori'] ?: 'Lainnya')->map->sum('jumlah')],
                ],
            ],
            [
                'kode' => 'GA', 'nama' => 'General Affairs', 'icon' => 'wrench',
                'indikator' => [
                    $this->ind('Kerusakan fasilitas dilaporkan', fn ($a, $b) => $antara(GaPemeliharaanFasilitas::query(), 'tanggal_lapor', $a, $b)->count(), 'angka'),
                    $this->ind('Perbaikan selesai', fn ($a, $b) => $antara(GaPemeliharaanFasilitas::query()->where('status', GaOption::SELESAI), 'tanggal_selesai', $a, $b)->count(), 'angka'),
                    $this->ind('Biaya perbaikan', fn ($a, $b) => $antara(GaPemeliharaanFasilitas::query()->where('status', GaOption::SELESAI), 'tanggal_selesai', $a, $b)->sum('biaya'), 'rupiah'),
                    $this->ind('Pengajuan barang', fn ($a, $b) => $antara(GaPengajuanInventaris::query(), 'created_at', $a, $b)->count(), 'angka'),
                    $this->ind('Barang dibeli', fn ($a, $b) => $antara(GaPengajuanInventaris::query(), 'tanggal_dibeli', $a, $b)->count(), 'angka'),
                    $this->ind('Rata-rata skor 5S (1–5)', fn ($a, $b) => (float) ($antara(GaChecklist5s::query(), 'tanggal', $a, $b)
                        ->selectRaw('AVG((skor_seiri + skor_seiton + skor_seiso + skor_seiketsu + skor_shitsuke) / 5) AS r')->value('r') ?? 0), 'desimal'),
                ],
                'grafik' => [
                    ['judul' => 'Kerusakan per prioritas', 'data' => fn ($a, $b) => $antara(GaPemeliharaanFasilitas::query(), 'tanggal_lapor', $a, $b)
                        ->selectRaw('prioritas AS l, COUNT(*) AS n')->groupBy('l')->pluck('n', 'l')],
                ],
            ],
            [
                'kode' => 'JM', 'nama' => 'Job Matching', 'icon' => 'briefcase',
                'indikator' => [
                    $this->ind('Kandidat baru', fn ($a, $b) => $antara(KandidatJobMatching::query(), 'created_at', $a, $b)->count(), 'angka'),
                    $this->ind('Interview dengan perusahaan', fn ($a, $b) => $antara(KandidatJobMatching::query(), 'tanggal_interview', $a, $b)->count(), 'angka'),
                    $this->ind('CoE terbit', fn ($a, $b) => $antara(KandidatJobMatching::query(), 'tanggal_terbit_coe', $a, $b)->count(), 'angka'),
                    $this->ind('Visa terbit', fn ($a, $b) => $antara(KandidatJobMatching::query(), 'tanggal_terbit_visa', $a, $b)->count(), 'angka'),
                    $this->ind('Kandidat masuk Jepang', fn ($a, $b) => $antara(KandidatJobMatching::query(), 'tanggal_masuk_jepang', $a, $b)->count(), 'angka'),
                    $this->ind('Kunjungan / kerja sama perusahaan baru', null, 'angka'),
                ],
                'grafik' => [
                    ['judul' => 'Status kandidat (keseluruhan)', 'data' => fn ($a, $b) => KandidatJobMatching::query()
                        ->selectRaw("COALESCE(NULLIF(TRIM(status_kandidat), ''), 'Belum diisi') AS l, COUNT(*) AS n")->groupBy('l')->pluck('n', 'l')],
                ],
            ],
            [
                'kode' => 'UMUM', 'nama' => 'Kinerja & Produktivitas', 'icon' => 'chartLine',
                'indikator' => [
                    $this->ind('To-do selesai', fn ($a, $b) => $antara(TodoHarian::query()->where('status', 'Finish'), 'tanggal_selesai', $a, $b)->count(), 'angka'),
                    $this->ind('To-do dibuat', fn ($a, $b) => $antara(TodoHarian::query(), 'tanggal_dibuat', $a, $b)->count(), 'angka'),
                    $this->ind('Usulan Kaizen / Suggestion System', fn ($a, $b) => $antara(SuggestionSystem::query(), 'created_at', $a, $b)->count(), 'angka'),
                    $this->ind('KPI selesai dinilai', fn ($a, $b) => $antara(KpiEvaluasi::query()->tampil(), 'tanggal_pimpinan_diisi', $a, $b)->count(), 'angka'),
                ],
                'grafik' => [
                    ['judul' => 'Status to-do yang dibuat bulan ini', 'data' => fn ($a, $b) => $antara(TodoHarian::query(), 'tanggal_dibuat', $a, $b)
                        ->selectRaw('status AS l, COUNT(*) AS n')->groupBy('l')->pluck('n', 'l')],
                ],
            ],
        ];
    }

    private function ind(string $label, ?callable $hitung, string $format, ?string $ket = null): array
    {
        return ['label' => $label, 'hitung' => $hitung, 'format' => $format, 'ket' => $ket];
    }

    private function persen(int|float $a, int|float $b): float
    {
        return $b > 0 ? round($a / $b * 100, 1) : 0.0;
    }

    /** Transaksi arus kas di antara dua tanggal (dimuat sekali per laporan). */
    private function kas(Carbon $a, Carbon $b): Collection
    {
        $this->kas ??= $this->arusKas->semua();

        return $this->kas->filter(fn (array $r): bool => $r['waktu']->between($a, $b));
    }

    /**
     * Sorotan otomatis: perubahan terbesar dibanding bulan lalu (indikator yang tercatat).
     *
     * @return array<int, array<string, mixed>>
     */
    private function sorotan(Collection $divisi): array
    {
        return $divisi->flatMap(fn (array $d) => collect($d['indikator'])
            ->filter(fn ($i) => $i['tercatat'] && $i['perubahan'] !== null && $i['format'] !== 'persen' && ($i['nilai'] > 0 || $i['lalu'] > 0))
            ->map(fn ($i) => [...$i, 'divisi' => $d['nama']]))
            ->sortByDesc(fn ($i) => abs($i['perubahan']))
            ->take(6)->values()->all();
    }

    /**
     * Tren 6 bulan untuk indikator utama, berakhir di bulan laporan.
     *
     * @return array<int, array<string, mixed>>
     */
    private function tren(Carbon $awal): array
    {
        return collect(range(5, 0))->map(function (int $i) use ($awal): array {
            $a = $awal->copy()->subMonthsNoOverflow($i)->startOfMonth();
            $b = $a->copy()->endOfMonth();

            return [
                'bulan' => $a->format('Y-m'),
                'label' => $a->locale('id')->translatedFormat('M y'),
                'leads' => Lead::query()->whereBetween('tanggal_masuk', [$a, $b])->count(),
                'lulus' => Psikotes::query()->where('hasil', PsikotesOption::LULUS)->whereBetween('tanggal_psikotes', [$a, $b])->count(),
                'masuk' => (float) $this->kas($a, $b)->where('tipe', ArusKasService::MASUK)->sum('jumlah'),
                'keluar' => (float) $this->kas($a, $b)->where('tipe', ArusKasService::KELUAR)->sum('jumlah'),
            ];
        })->all();
    }
}
