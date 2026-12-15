<?php

declare(strict_types=1);

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Akademik\Concerns\PilihKelas;
use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Services\ActivityLogger;
use App\Support\AkademikOption;
use App\Support\Excel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Absensi harian per kelas: sensei memilih kelas & tanggal, lalu mengisi
 * kehadiran semua siswanya sekaligus. Dilengkapi rekap kehadiran per siswa.
 */
class AbsensiController extends Controller
{
    use PilihKelas;

    private const MODULE = 'akademik-absensi';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $level = $this->levelTerpilih($request);
        $daftar = $this->daftarKelas($level);
        $kelas = $this->kelasTerpilih($request, $daftar);
        [$dari, $hingga] = $this->rentang($request);
        $hariIni = now()->toDateString();
        $tanggal = $this->tanggalValid($request->string('tanggal')->value()) ?? $hariIni;

        $siswa = $kelas ? $this->siswaKelas($kelas) : collect();
        $semua = $kelas ? Absensi::query()->where('kelas_id', $kelas->id)->get() : collect();
        $hari = $semua->filter(fn (Absensi $a) => $a->tanggal?->toDateString() === $tanggal)->keyBy('siswa_id');

        // Rekap & riwayat hanya dalam rentang tanggal filter.
        $absensi = $semua->filter(fn (Absensi $a) => $this->dalamRentang($a->tanggal?->toDateString(), $dari, $hingga));
        $pertemuan = $absensi->map(fn (Absensi $a) => $a->tanggal?->toDateString())->filter()->unique();

        return Inertia::render('Akademik/Absensi/Index', [
            'kelas' => $kelas ? $this->infoKelas($kelas) : null,
            'filter' => ['level' => $level, 'dari' => $dari, 'hingga' => $hingga],
            'tanggal' => $tanggal,
            'tanggal_label' => Carbon::parse($tanggal)->locale('id')->translatedFormat('l, d F Y'),
            'sudah_diisi' => $hari->isNotEmpty(),

            'siswa' => $siswa->map(fn (Siswa $s): array => [
                'id' => $s->id,
                'nama' => $s->nama_calon,
                'status_pelatihan' => $s->status_pelatihan,
                'status' => $hari->get($s->id)?->status ?? '',
                'keterangan' => $hari->get($s->id)?->keterangan ?? '',
            ])->values(),

            'rekap' => $siswa->map(function (Siswa $s) use ($absensi, $pertemuan): array {
                $milik = $absensi->where('siswa_id', $s->id);
                $hadir = $milik->filter(fn (Absensi $a) => AkademikOption::dihitungHadir((string) $a->status))->count();

                return [
                    'id' => $s->id,
                    'nama' => $s->nama_calon,
                    'jumlah' => collect(AkademikOption::statusAbsensi())->mapWithKeys(fn ($st) => [$st => $milik->where('status', $st)->count()]),
                    'persen' => $pertemuan->count() ? (int) round($hadir / $pertemuan->count() * 100) : null,
                ];
            })->values(),

            // Tanggal yang sudah tercatat, terbaru dulu, untuk lompat cepat.
            'riwayat' => $absensi->groupBy(fn (Absensi $a) => $a->tanggal?->toDateString())
                ->map(fn ($g, $tgl) => [
                    'tanggal' => $tgl,
                    'label' => Carbon::parse($tgl)->locale('id')->translatedFormat('D, d M'),
                    'hadir' => $g->filter(fn ($a) => AkademikOption::dihitungHadir((string) $a->status))->count(),
                    'total' => $g->count(),
                ])->sortKeysDesc()->values()->take(30),

            'pertemuan' => $pertemuan->count(),
            'opsi' => [
                'kelas' => $this->opsiKelas($daftar),
                'level' => AkademikOption::level(),
                'status' => AkademikOption::statusAbsensi(),
                'warna' => AkademikOption::warna(),
                'hari_ini' => $hariIni,
            ],
        ]);
    }

    /**
     * Simpan absensi satu tanggal untuk satu kelas. Siswa yang statusnya
     * dikosongkan dihapus absensinya untuk tanggal itu.
     */
    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::exists('akademik_kelas', 'id')],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'baris' => ['required', 'array', 'min:1'],
            'baris.*.siswa_id' => ['required', 'integer'],
            'baris.*.status' => ['nullable', Rule::in(AkademikOption::statusAbsensi())],
            'baris.*.keterangan' => ['nullable', 'string', 'max:500'],
        ], ['baris.required' => __('Kelas ini belum punya siswa.')]);

        if ($data['tanggal'] > now()->toDateString()) {
            return back()->withErrors(['tanggal' => __('Absensi tidak bisa diisi untuk tanggal yang akan datang.')]);
        }

        $kelas = Kelas::query()->findOrFail($data['kelas_id']);
        $milikKelas = Siswa::query()->where('kelas_id', $kelas->id)->pluck('id')->all();
        $oleh = $request->user()->name;
        $terisi = 0;

        DB::transaction(function () use ($data, $kelas, $milikKelas, $oleh, &$terisi): void {
            foreach ($data['baris'] as $b) {
                if (! in_array((int) $b['siswa_id'], $milikKelas, true)) {
                    continue; // siswa sudah pindah kelas sejak halaman dibuka
                }

                $kunci = ['kelas_id' => $kelas->id, 'siswa_id' => (int) $b['siswa_id'], 'tanggal' => $data['tanggal']];

                if (! filled($b['status'] ?? null)) {
                    Absensi::query()->where($kunci)->delete();

                    continue;
                }

                Absensi::query()->updateOrCreate($kunci, [
                    'status' => $b['status'],
                    'keterangan' => ($b['keterangan'] ?? null) ?: null,
                    'dicatat_oleh' => $oleh,
                ]);
                $terisi++;
            }
        });

        $this->logger->log('updated', "Absensi {$kelas->nama_kelas} {$data['tanggal']}: {$terisi} siswa", self::MODULE, $kelas);

        return back()->with('success', __('Absensi :kelas tanggal :tgl tersimpan (:n siswa).', [
            'kelas' => $kelas->nama_kelas,
            'tgl' => Carbon::parse($data['tanggal'])->locale('id')->translatedFormat('d M Y'),
            'n' => $terisi,
        ]));
    }

    /** Hapus seluruh absensi satu tanggal (mis. salah tanggal). */
    public function hapus(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::exists('akademik_kelas', 'id')],
            'tanggal' => ['required', 'date_format:Y-m-d'],
        ]);

        $kelas = Kelas::query()->findOrFail($data['kelas_id']);
        $n = Absensi::query()->where('kelas_id', $kelas->id)->whereDate('tanggal', $data['tanggal'])->delete();

        $this->logger->log('deleted', "Hapus absensi {$kelas->nama_kelas} {$data['tanggal']} ({$n} baris)", self::MODULE, $kelas);

        return back()->with('success', __('Absensi tanggal :tgl dihapus.', ['tgl' => Carbon::parse($data['tanggal'])->locale('id')->translatedFormat('d M Y')]));
    }

    /** Excel rekap kehadiran sesuai filter: satu sheet per kelas, siswa x tanggal + jumlah per status. */
    public function ekspor(Request $request): HttpResponse
    {
        return $this->unduhExcel($request, ...$this->rekap($request, true));
    }

    /** PDF rekap kehadiran sesuai filter (level, kelas, rentang tanggal), satu tabel per kelas. */
    public function pdf(Request $request): HttpResponse
    {
        return $this->unduhPdf($request, ...$this->rekap($request, false));
    }

    /**
     * Data rekap bersama untuk Excel & PDF. Excel juga memuat kolom per
     * tanggal (H/T/I/S/A); di PDF tidak, supaya tabel tetap muat di kertas.
     *
     * @return array{0: string, 1: list<string>, 2: list<array>, 3: string}
     */
    private function rekap(Request $request, bool $perTanggal): array
    {
        [$dari, $hingga] = $this->rentang($request);
        $status = AkademikOption::statusAbsensi();
        $daftar = $this->kelasPdf($request);

        $bagian = $daftar->map(function (Kelas $k) use ($dari, $hingga, $status, $perTanggal): array {
            $absensi = Absensi::query()->where('kelas_id', $k->id)->orderBy('tanggal')->get()
                ->filter(fn (Absensi $a) => $this->dalamRentang($a->tanggal?->toDateString(), $dari, $hingga));
            $tanggal = $absensi->map(fn ($a) => $a->tanggal?->toDateString())->filter()->unique()->values();
            $pertemuan = $tanggal->count();
            $kolomTanggal = $perTanggal ? $tanggal : collect();

            return [
                'judul' => $k->nama_kelas,
                'sub' => "Level {$k->level} · Sensei {$k->pengajar} · Status kelas {$k->status} · {$pertemuan} pertemuan",
                'kolom' => ['No', 'Nama Siswa', ...$kolomTanggal->map(fn ($t) => Carbon::parse($t)->format('d/m'))->all(), ...$status, '% Hadir'],
                'baris' => $this->siswaKelas($k)->values()->map(function (Siswa $s, int $i) use ($absensi, $status, $pertemuan, $kolomTanggal): array {
                    $milik = $absensi->where('siswa_id', $s->id)->keyBy(fn ($a) => $a->tanggal?->toDateString());
                    $hadir = $milik->filter(fn ($a) => AkademikOption::dihitungHadir((string) $a->status))->count();

                    return [
                        $i + 1, $s->nama_calon,
                        ...$kolomTanggal->map(fn ($t) => mb_substr((string) ($milik->get($t)?->status ?? '-'), 0, 1))->all(),
                        ...array_map(fn ($st) => $milik->where('status', $st)->count(), $status),
                        $pertemuan ? round($hadir / $pertemuan * 100).'%' : '-',
                    ];
                })->all(),
                'catatan' => ($perTanggal ? 'H = Hadir, T = Terlambat, I = Izin, S = Sakit, A = Alpa. ' : '').'Terlambat dihitung hadir. % Hadir = (Hadir + Terlambat) / jumlah pertemuan.',
            ];
        })->all();

        $level = $this->levelTerpilih($request);
        $kelas = $daftar->count() === 1 && $request->integer('kelas') ? $daftar->first()->nama_kelas : null;

        return ['Rekap Absensi', [
            $level ? "Level {$level}" : 'Semua level',
            $kelas ? "Kelas {$kelas}" : 'Semua kelas',
            $this->labelRentang($dari, $hingga),
        ], $bagian, 'Rekap-Absensi'];
    }

    private function tanggalValid(string $v): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && $v <= now()->toDateString() ? $v : null;
    }
}
