<?php

declare(strict_types=1);

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Akademik\Concerns\PilihKelas;
use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\CatatanLaporan;
use App\Models\Kelas;
use App\Models\Nilai;
use App\Models\Pelanggaran;
use App\Models\Siswa;
use App\Models\TesKotoba;
use App\Models\UjianAkhir;
use App\Services\ActivityLogger;
use App\Support\AkademikOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Laporan bulanan siswa: ringkasan kehadiran, nilai checkpoint, tes kotoba,
 * ujian akhir & pelanggaran per bulan, plus catatan sensei & orang tua.
 * Dicetak sebagai PDF (satu halaman per siswa) untuk dibagikan ke orang tua.
 *
 * Satu laporan = satu siswa x satu bulan; `nomor_laporan` berisi bulannya (YYYY-MM).
 */
class LaporanSiswaController extends Controller
{
    use PilihKelas;

    private const MODULE = 'akademik-laporan';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $level = $this->levelTerpilih($request);
        $daftar = $this->daftarKelas($level);
        $kelas = $this->kelasTerpilih($request, $daftar);
        $bulan = $this->bulan($request);

        $siswa = $kelas ? $this->siswaKelas($kelas) : collect();
        $data = $kelas ? $this->kumpulkan($kelas, $siswa, $bulan) : collect();

        return Inertia::render('Akademik/LaporanSiswa/Index', [
            'kelas' => $kelas ? $this->infoKelas($kelas) : null,
            'filter' => ['level' => $level, 'bulan' => $bulan],
            'bulan_label' => $this->labelBulan($bulan),
            'siswa' => $siswa->map(function (Siswa $s) use ($data): array {
                $d = $data->get($s->id);

                return [
                    'id' => $s->id,
                    'nama' => $s->nama_calon,
                    'status_pelatihan' => $s->status_pelatihan,
                    'hadir_bulan' => $d['hadir']['persen'],
                    'pertemuan_bulan' => $d['hadir']['pertemuan'],
                    'hadir_total' => $d['hadir_total'],
                    'rata_checkpoint' => $d['rata_checkpoint'],
                    'kotoba' => $d['kotoba']['total'],
                    'poin_pelanggaran' => $d['pelanggaran']->sum('poin'),
                    'catatan_sensei' => $d['catatan']?->catatan_sensei ?? '',
                    'catatan_orang_tua' => $d['catatan']?->catatan_orang_tua ?? '',
                ];
            })->values(),
            'opsi' => [
                'level' => AkademikOption::level(),
                'kelas' => $this->opsiKelas($daftar),
                'bulan' => $this->opsiBulan($kelas, $bulan),
                'kkm' => AkademikOption::KKM,
                'target_kotoba' => AkademikOption::KOTOBA_TARGET,
                'bulan_ini' => now()->format('Y-m'),
            ],
        ]);
    }

    /** Simpan catatan sensei & orang tua untuk laporan satu bulan. */
    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::exists('akademik_kelas', 'id')],
            'bulan' => ['required', 'date_format:Y-m'],
            'baris' => ['required', 'array', 'min:1'],
            'baris.*.siswa_id' => ['required', 'integer'],
            'baris.*.catatan_sensei' => ['nullable', 'string', 'max:2000'],
            'baris.*.catatan_orang_tua' => ['nullable', 'string', 'max:2000'],
        ], [
            'baris.*.catatan_sensei.max' => __('Catatan maksimal 2000 karakter.'),
            'baris.*.catatan_orang_tua.max' => __('Catatan maksimal 2000 karakter.'),
        ]);

        $kelas = Kelas::query()->findOrFail($data['kelas_id']);
        $milikKelas = Siswa::query()->where('kelas_id', $kelas->id)->pluck('id')->all();
        $n = 0;

        DB::transaction(function () use ($data, $milikKelas, &$n): void {
            foreach ($data['baris'] as $b) {
                $id = (int) $b['siswa_id'];
                if (! in_array($id, $milikKelas, true)) {
                    continue;
                }

                $kunci = ['siswa_id' => $id, 'nomor_laporan' => $data['bulan']];
                $sensei = trim((string) ($b['catatan_sensei'] ?? '')) ?: null;
                $ortu = trim((string) ($b['catatan_orang_tua'] ?? '')) ?: null;

                // Tabel berkunci gabungan (tanpa id), jadi pakai query langsung, bukan updateOrCreate.
                if ($sensei === null && $ortu === null) {
                    CatatanLaporan::query()->where($kunci)->delete();

                    continue;
                }

                CatatanLaporan::query()->upsert([[...$kunci, 'catatan_sensei' => $sensei, 'catatan_orang_tua' => $ortu]], ['siswa_id', 'nomor_laporan'], ['catatan_sensei', 'catatan_orang_tua']);
                $n++;
            }
        });

        $this->logger->log('updated', "Catatan laporan {$kelas->nama_kelas} {$data['bulan']}: {$n} siswa", self::MODULE, $kelas);

        return back()->with('success', __('Catatan laporan :bulan tersimpan (:n siswa).', ['bulan' => $this->labelBulan($data['bulan']), 'n' => $n]));
    }

    /** PDF laporan bulanan: satu siswa (?siswa=) atau semua siswa di kelas, satu halaman per siswa. */
    public function pdf(Request $request): HttpResponse|RedirectResponse
    {
        $kelas = Kelas::query()->find($request->integer('kelas'));
        if (! $kelas) {
            return back()->with('error', __('Pilih kelas dulu.'));
        }

        $bulan = $this->bulan($request);
        $siswa = $this->siswaKelas($kelas)
            ->when($request->integer('siswa'), fn ($c, $id) => $c->where('id', $id))
            ->values();
        if ($siswa->isEmpty()) {
            return back()->with('error', __('Belum ada siswa di kelas ini.'));
        }

        $data = $this->kumpulkan($kelas, $siswa, $bulan);
        $latin = fn ($v) => strtr((string) $v, AkademikOption::ROMAJI);

        $pdf = app('dompdf.wrapper')->loadView('laporan.laporan-siswa', [
            'kop' => 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents(public_path('images/kop-surat-intron.jpg'))),
            'bulan' => $this->labelBulan($bulan),
            'kelas' => ['nama' => $kelas->nama_kelas, 'level' => $latin($kelas->level), 'sensei' => $kelas->pengajar],
            'laporan' => $siswa->map(fn (Siswa $s) => ['nama' => $s->nama_calon, 'status' => $s->status_pelatihan, ...$data->get($s->id)])->all(),
            'aspek' => AkademikOption::ASPEK,
            'aspekUjian' => AkademikOption::UJIAN_ASPEK,
            'statusAbsensi' => AkademikOption::statusAbsensi(),
            'kkm' => AkademikOption::KKM,
            'targetKotoba' => AkademikOption::KOTOBA_TARGET,
            'latin' => $latin,
            'tanggalCetak' => now()->locale('id')->translatedFormat('d F Y'),
        ])->setPaper('a4')->output();

        $nama = $siswa->count() === 1 ? str($siswa->first()->nama_calon)->slug() : str($kelas->nama_kelas)->slug();
        $this->logger->log('exported', "Cetak laporan siswa {$kelas->nama_kelas} {$bulan} ({$siswa->count()} siswa)", self::MODULE, $kelas);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Laporan-'.$nama.'-'.$bulan.'.pdf"',
        ]);
    }

    /**
     * Semua angka laporan untuk siswa-siswa satu kelas di satu bulan.
     * Angka kumulatif (nilai, kotoba, kehadiran total) dihitung sampai akhir bulan itu.
     */
    private function kumpulkan(Kelas $kelas, Collection $siswa, string $bulan): Collection
    {
        $awal = Carbon::createFromFormat('Y-m-d', "{$bulan}-01")->toDateString();
        $akhir = Carbon::createFromFormat('Y-m-d', "{$bulan}-01")->endOfMonth()->toDateString();
        $sampai = fn ($tgl) => $tgl === null || $tgl <= $akhir;
        $dalam = fn ($tgl) => $tgl !== null && $tgl >= $awal && $tgl <= $akhir;

        $absensi = Absensi::query()->where('kelas_id', $kelas->id)->where('tanggal', '<=', $akhir)->get();
        $pertemuanBulan = $absensi->filter(fn ($a) => $dalam($a->tanggal?->toDateString()))->map(fn ($a) => $a->tanggal->toDateString())->unique()->count();
        $pertemuanTotal = $absensi->map(fn ($a) => $a->tanggal?->toDateString())->filter()->unique()->count();
        $nilai = Nilai::query()->where('kelas_id', $kelas->id)->get()->filter(fn ($n) => $sampai($n->tanggal_ujian?->toDateString()));
        $kotoba = TesKotoba::query()->where('kelas_id', $kelas->id)->get()->filter(fn ($t) => $sampai($t->tanggal?->toDateString()));
        $ujian = UjianAkhir::query()->where('kelas_id', $kelas->id)->get()->filter(fn ($u) => $sampai($u->tanggal_ujian?->toDateString()))->keyBy('siswa_id');
        $pelanggaran = Pelanggaran::query()->where('kelas_id', $kelas->id)->whereBetween('tanggal', [$awal, $akhir])->orderBy('tanggal')->get();
        $catatan = CatatanLaporan::query()->whereIn('siswa_id', $siswa->pluck('id'))->where('nomor_laporan', $bulan)->get()->keyBy('siswa_id');
        $urutanCp = AkademikOption::checkpoint();
        $hadir = fn ($c) => $c->filter(fn ($a) => AkademikOption::dihitungHadir((string) $a->status))->count();

        return $siswa->mapWithKeys(function (Siswa $s) use ($absensi, $dalam, $pertemuanBulan, $pertemuanTotal, $nilai, $kotoba, $ujian, $pelanggaran, $catatan, $urutanCp, $hadir): array {
            $abs = $absensi->where('siswa_id', $s->id);
            $absBulan = $abs->filter(fn ($a) => $dalam($a->tanggal?->toDateString()));

            $cp = $nilai->where('siswa_id', $s->id)
                ->sortBy(fn ($n) => ($i = array_search($n->checkpoint, $urutanCp, true)) === false ? 99 : $i)
                ->map(fn (Nilai $n) => [
                    'checkpoint' => $n->checkpoint,
                    'tanggal' => $n->tanggal_ujian?->format('d/m/Y'),
                    'baru' => $dalam($n->tanggal_ujian?->toDateString()),
                    'nilai' => collect(array_keys(AkademikOption::ASPEK))->mapWithKeys(fn ($a) => [$a => $n->{$a} !== null ? (float) $n->{$a} : null])->all(),
                    'rata' => $this->rata(collect(array_keys(AkademikOption::ASPEK))->map(fn ($a) => $n->{$a})),
                ])->values();
            $rataCp = $cp->pluck('rata')->filter(fn ($v) => $v !== null);

            $kt = $kotoba->where('siswa_id', $s->id);
            $u = $ujian->get($s->id);

            return [$s->id => [
                'hadir' => [
                    'pertemuan' => $pertemuanBulan,
                    'jumlah' => collect(AkademikOption::statusAbsensi())->mapWithKeys(fn ($st) => [$st => $absBulan->where('status', $st)->count()])->all(),
                    'persen' => $pertemuanBulan ? (int) round($hadir($absBulan) / $pertemuanBulan * 100) : null,
                ],
                'hadir_total' => $pertemuanTotal ? (int) round($hadir($abs) / $pertemuanTotal * 100) : null,
                'checkpoint' => $cp->all(),
                'rata_checkpoint' => $rataCp->isNotEmpty() ? round($rataCp->avg(), 1) : null,
                'kotoba' => [
                    'total' => round((float) $kt->sum(fn ($t) => (float) $t->nilai), 1),
                    'bulan_ini' => $kt->filter(fn ($t) => $dalam($t->tanggal?->toDateString()))
                        ->sortBy(fn ($t) => sprintf('%02d-%03d', array_search($t->level, AkademikOption::KOTOBA_BUKU, true) ?: 0, (int) $t->bab))
                        ->map(fn ($t) => ['tes' => "{$t->level} Bab {$t->bab}", 'tanggal' => $t->tanggal?->format('d/m/Y'), 'nilai' => (float) $t->nilai])->values()->all(),
                ],
                'ujian' => $u ? [
                    'tanggal' => $u->tanggal_ujian?->format('d/m/Y'),
                    'nilai' => collect(array_keys(AkademikOption::UJIAN_ASPEK))->mapWithKeys(fn ($a) => [$a => $u->{$a} !== null ? (float) $u->{$a} : null])->all(),
                    'rata' => $this->rata(collect(array_keys(AkademikOption::UJIAN_ASPEK))->map(fn ($a) => $u->{$a})),
                ] : null,
                'pelanggaran' => $pelanggaran->where('siswa_id', $s->id)->values()
                    ->map(fn ($p) => ['tanggal' => $p->tanggal?->format('d/m/Y'), 'kode' => $p->kode, 'deskripsi' => $p->deskripsi, 'poin' => (int) $p->poin]),
                'catatan' => $catatan->get($s->id),
            ]];
        });
    }

    private function rata(Collection $nilai): ?float
    {
        $isi = $nilai->filter(fn ($v) => $v !== null);

        return $isi->isNotEmpty() ? round($isi->avg(fn ($v) => (float) $v), 1) : null;
    }

    /** Bulan laporan (YYYY-MM); bawaan bulan ini, tidak boleh bulan yang akan datang. */
    private function bulan(Request $request): string
    {
        $b = $request->string('bulan')->value();

        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $b) && $b <= now()->format('Y-m') ? $b : now()->format('Y-m');
    }

    /** Pilihan bulan, terbaru dulu: dari bulan mulai kelas (atau 12 bulan terakhir) sampai bulan ini. */
    private function opsiBulan(?Kelas $kelas, string $terpilih): array
    {
        // Dibandingkan sebagai teks YYYY-MM supaya jam/menit tidak ikut berpengaruh.
        $mulai = $kelas?->tanggal_mulai ? Carbon::parse($kelas->tanggal_mulai)->format('Y-m') : now()->subMonths(11)->format('Y-m');
        $mulai = max(min($mulai, $terpilih), now()->subMonths(36)->format('Y-m')); // kelas yang belum mulai tetap punya bulan ini
        $opsi = [];

        for ($b = now()->startOfMonth(); $b->format('Y-m') >= $mulai; $b = $b->copy()->subMonth()) {
            $opsi[] = ['value' => $b->format('Y-m'), 'label' => $this->labelBulan($b->format('Y-m'))];
        }

        return $opsi;
    }

    private function labelBulan(string $bulan): string
    {
        return Carbon::createFromFormat('Y-m-d', "{$bulan}-01")->locale('id')->translatedFormat('F Y');
    }
}
