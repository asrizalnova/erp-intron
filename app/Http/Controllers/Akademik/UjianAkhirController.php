<?php

declare(strict_types=1);

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Akademik\Concerns\PilihKelas;
use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Sensei;
use App\Models\Siswa;
use App\Models\UjianAkhir;
use App\Services\ActivityLogger;
use App\Support\AkademikOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Ujian akhir pelatihan per kelas: empat aspek (0–100), pewawancara, dan
 * persentase kehadiran dari menu Absensi. Lulus kalau keempat aspek terisi,
 * rata-ratanya ≥ KKM, dan kehadiran ≥ UJIAN_MIN_HADIR. Siswa yang lulus
 * bisa dicetakkan sertifikat.
 */
class UjianAkhirController extends Controller
{
    use PilihKelas;

    private const MODULE = 'akademik-ujian';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $level = $this->levelTerpilih($request);
        $daftar = $this->daftarKelas($level);
        $kelas = $this->kelasTerpilih($request, $daftar);
        $status = $this->statusTerpilih($request);
        [$dari, $hingga] = $this->rentang($request);

        $ujian = $kelas ? UjianAkhir::query()->where('kelas_id', $kelas->id)->get()->keyBy('siswa_id') : collect();
        $hadir = $kelas ? $this->kehadiran($kelas) : collect();
        $siswa = $kelas ? $this->saring($this->siswaKelas($kelas), $ujian, $hadir, $status, $dari, $hingga) : collect();
        $pertama = $ujian->first(fn ($u) => $u->tanggal_ujian !== null);

        return Inertia::render('Akademik/UjianAkhir/Index', [
            'kelas' => $kelas ? $this->infoKelas($kelas) : null,
            'filter' => ['level' => $level, 'status' => $status, 'dari' => $dari, 'hingga' => $hingga],
            'tanggal_ujian' => $pertama?->tanggal_ujian?->format('Y-m-d') ?? '',
            'pewawancara' => $pertama?->pewawancara ?? '',

            'siswa' => $siswa->map(function (Siswa $s) use ($ujian, $hadir): array {
                $u = $ujian->get($s->id);

                return [
                    'id' => $s->id,
                    'ujian_id' => $u?->id,
                    'nama' => $s->nama_calon,
                    'status_pelatihan' => $s->status_pelatihan,
                    'nilai' => collect(array_keys(AkademikOption::UJIAN_ASPEK))->mapWithKeys(fn ($a) => [$a => $u?->{$a} !== null ? (string) (float) $u->{$a} : ''])->all(),
                    'catatan' => $u?->catatan ?? '',
                    'hadir' => $hadir->get($s->id),
                    'tanggal' => $u?->tanggal_ujian?->format('d/m/Y'),
                    'status' => $this->statusUjian($u, $hadir->get($s->id)),
                ];
            })->values(),

            'opsi' => [
                'level' => AkademikOption::level(),
                'kelas' => $this->opsiKelas($daftar),
                'status' => AkademikOption::opsi(AkademikOption::statusUjian()),
                'aspek' => AkademikOption::UJIAN_ASPEK,
                'kkm' => AkademikOption::KKM,
                'min_hadir' => AkademikOption::UJIAN_MIN_HADIR,
                'sensei' => AkademikOption::opsi(Sensei::query()->where('status', AkademikOption::SENSEI_AKTIF)->orderBy('nama_sensei')->pluck('nama_sensei')->all()),
                'sensei_saya' => Sensei::query()->where('login', $request->user()->username)->value('nama_sensei') ?? '',
                'hari_ini' => now()->toDateString(),
            ],
        ]);
    }

    /** Simpan nilai ujian akhir satu kelas. Siswa yang nilai & catatannya kosong semua dihapus ujiannya. */
    public function simpan(Request $request): RedirectResponse
    {
        $aspek = array_keys(AkademikOption::UJIAN_ASPEK);
        $aturan = [
            'kelas_id' => ['required', 'integer', Rule::exists('akademik_kelas', 'id')],
            'tanggal_ujian' => ['required', 'date_format:Y-m-d', function ($attr, $value, $gagal): void {
                if ((string) $value > now()->toDateString()) {
                    $gagal(__('Tanggal ujian tidak boleh di masa depan.'));
                }
            }],
            'pewawancara' => ['nullable', 'string', 'max:150'],
            'baris' => ['required', 'array', 'min:1'],
            'baris.*.siswa_id' => ['required', 'integer'],
            'baris.*.catatan' => ['nullable', 'string', 'max:500'],
        ];
        foreach ($aspek as $a) {
            $aturan["baris.*.nilai.{$a}"] = ['nullable', 'numeric', 'min:0', 'max:100'];
        }

        $data = $request->validate($aturan, [
            'baris.required' => __('Kelas ini belum punya siswa.'),
            'baris.*.nilai.*.numeric' => __('Nilai harus berupa angka.'),
            'baris.*.nilai.*.min' => __('Nilai minimal 0.'),
            'baris.*.nilai.*.max' => __('Nilai maksimal 100.'),
            'baris.*.catatan.max' => __('Catatan maksimal 500 karakter.'),
        ], ['tanggal_ujian' => 'tanggal ujian']);

        $kelas = Kelas::query()->findOrFail($data['kelas_id']);
        $milikKelas = Siswa::query()->where('kelas_id', $kelas->id)->pluck('id')->all();
        $hadir = $this->kehadiran($kelas);
        $oleh = $request->user()->name;
        $terisi = 0;

        DB::transaction(function () use ($data, $aspek, $kelas, $milikKelas, $hadir, $oleh, &$terisi): void {
            foreach ($data['baris'] as $b) {
                $id = (int) $b['siswa_id'];
                if (! in_array($id, $milikKelas, true)) {
                    continue;
                }

                $isi = collect($aspek)->mapWithKeys(fn ($a) => [$a => filled($b['nilai'][$a] ?? null) ? round((float) $b['nilai'][$a], 2) : null]);
                $catatan = trim((string) ($b['catatan'] ?? '')) ?: null;
                $kunci = ['kelas_id' => $kelas->id, 'siswa_id' => $id];

                if ($isi->filter(fn ($v) => $v !== null)->isEmpty() && $catatan === null) {
                    UjianAkhir::query()->where($kunci)->delete();

                    continue;
                }

                UjianAkhir::query()->updateOrCreate($kunci, [
                    ...$isi->all(),
                    'tanggal_ujian' => $data['tanggal_ujian'],
                    'pewawancara' => ($data['pewawancara'] ?? null) ?: null,
                    'persen_absensi' => $hadir->get($id),
                    'catatan' => $catatan,
                    'dicatat_oleh' => $oleh,
                ]);
                $terisi++;
            }
        });

        $this->logger->log('updated', "Ujian akhir {$kelas->nama_kelas}: {$terisi} siswa", self::MODULE, $kelas);

        return back()->with('success', __('Ujian akhir :kelas tersimpan (:n siswa).', ['kelas' => $kelas->nama_kelas, 'n' => $terisi]));
    }

    /** Sertifikat kelulusan (PDF) untuk satu siswa yang lulus ujian akhir. */
    public function sertifikat(Request $request, UjianAkhir $ujian): HttpResponse|RedirectResponse
    {
        $kelas = $ujian->kelas;
        $siswa = $ujian->siswa;
        $hadir = $this->kehadiran($kelas)->get($siswa->id);

        if ($this->statusUjian($ujian, $hadir) !== AkademikOption::UJIAN_LULUS) {
            return back()->with('error', __('Sertifikat hanya untuk siswa yang lulus ujian akhir.'));
        }

        $pdf = app('dompdf.wrapper')->loadView('surat.sertifikat-ujian', [
            'logo' => 'data:image/png;base64,'.base64_encode((string) file_get_contents(public_path('images/logo-iga.png'))),
            'nomor' => sprintf('%03d/SERT-UA/LPK-IGA/%s', $ujian->id, $ujian->tanggal_ujian?->format('m/Y') ?? now()->format('m/Y')),
            'nama' => $siswa->nama_calon,
            'kelas' => $kelas->nama_kelas,
            'level' => strtr((string) $kelas->level, AkademikOption::ROMAJI),
            'tanggal' => $ujian->tanggal_ujian?->locale('id')->translatedFormat('d F Y'),
            'nilai' => collect(AkademikOption::UJIAN_ASPEK)->map(fn ($label, $a) => ['label' => $label, 'nilai' => (float) $ujian->{$a}])->values()->all(),
            'rata' => $this->rataRata($ujian),
            'hadir' => $hadir,
            'sensei' => $kelas->pengajar,
        ])->setPaper('a4', 'landscape')->output();

        $this->logger->log('exported', "Cetak sertifikat ujian akhir {$siswa->nama_calon} ({$kelas->nama_kelas})", self::MODULE, $ujian);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Sertifikat-'.str($siswa->nama_calon)->slug().'.pdf"',
        ]);
    }

    public function ekspor(Request $request): HttpResponse
    {
        return $this->unduhExcel($request, ...$this->rekap($request));
    }

    public function pdf(Request $request): HttpResponse
    {
        return $this->unduhPdf($request, ...$this->rekap($request));
    }

    /** Data rekap ujian akhir sesuai filter, untuk Excel & PDF. */
    private function rekap(Request $request): array
    {
        $status = $this->statusTerpilih($request);
        [$dari, $hingga] = $this->rentang($request);
        $daftar = $this->kelasPdf($request);
        $kkm = AkademikOption::KKM;
        $minHadir = AkademikOption::UJIAN_MIN_HADIR;

        $bagian = $daftar->map(function (Kelas $k) use ($status, $dari, $hingga, $kkm, $minHadir): array {
            $ujian = UjianAkhir::query()->where('kelas_id', $k->id)->get()->keyBy('siswa_id');
            $hadir = $this->kehadiran($k);
            $siswa = $this->saring($this->siswaKelas($k), $ujian, $hadir, $status, $dari, $hingga)->values();

            return [
                'judul' => $k->nama_kelas,
                'sub' => "Level {$k->level} · Sensei {$k->pengajar} · Status kelas {$k->status}",
                'kolom' => ['No', 'Nama Siswa', 'Tanggal Ujian', ...array_values(AkademikOption::UJIAN_ASPEK), 'Rata-rata', '% Hadir', 'Pewawancara', 'Keterangan'],
                'baris' => $siswa->map(function (Siswa $s, int $i) use ($ujian, $hadir): array {
                    $u = $ujian->get($s->id);
                    $h = $hadir->get($s->id);

                    return [
                        $i + 1, $s->nama_calon, $u?->tanggal_ujian?->format('d/m/Y') ?? '-',
                        ...array_map(fn ($a) => $u?->{$a} !== null ? (float) $u->{$a} : '-', array_keys(AkademikOption::UJIAN_ASPEK)),
                        $this->rataRata($u) ?? '-', $h === null ? '-' : $h.'%', $u?->pewawancara ?: '-', $this->statusUjian($u, $h),
                    ];
                })->all(),
                'catatan' => "Lulus kalau keempat aspek terisi, rata-rata >= {$kkm}, dan kehadiran >= {$minHadir}%.",
            ];
        })->all();

        $level = $this->levelTerpilih($request);
        $kelas = $daftar->count() === 1 && $request->integer('kelas') ? $daftar->first()->nama_kelas : null;

        return ['Rekap Ujian Akhir', [
            $level ? "Level {$level}" : 'Semua level',
            $kelas ? "Kelas {$kelas}" : 'Semua kelas',
            $status ? "Status {$status}" : 'Semua status',
            $this->labelRentang($dari, $hingga),
        ], $bagian, 'Rekap-Ujian-Akhir'];
    }

    /** Siswa yang cocok dengan filter status & rentang tanggal ujian. */
    private function saring(Collection $siswa, Collection $ujian, Collection $hadir, string $status, string $dari, string $hingga): Collection
    {
        return $siswa->filter(function (Siswa $s) use ($ujian, $hadir, $status, $dari, $hingga): bool {
            $u = $ujian->get($s->id);

            return ($status === '' || $this->statusUjian($u, $hadir->get($s->id)) === $status)
                && ($dari === '' && $hingga === '' || $this->dalamRentang($u?->tanggal_ujian?->toDateString(), $dari, $hingga));
        });
    }

    /** Persen kehadiran tiap siswa di kelas ini (Hadir + Terlambat dibagi jumlah pertemuan); null kalau belum ada absensi. */
    private function kehadiran(Kelas $kelas): Collection
    {
        $absensi = Absensi::query()->where('kelas_id', $kelas->id)->get();
        $pertemuan = $absensi->map(fn ($a) => $a->tanggal?->toDateString())->filter()->unique()->count();

        if ($pertemuan === 0) {
            return collect();
        }

        return $absensi->groupBy('siswa_id')->map(fn ($g) => (int) round($g->filter(fn ($a) => AkademikOption::dihitungHadir((string) $a->status))->count() / $pertemuan * 100));
    }

    private function rataRata(?UjianAkhir $u): ?float
    {
        if (! $u) {
            return null;
        }

        $isi = collect(array_keys(AkademikOption::UJIAN_ASPEK))->map(fn ($a) => $u->{$a})->filter(fn ($v) => $v !== null);

        return $isi->isNotEmpty() ? round($isi->avg(fn ($v) => (float) $v), 1) : null;
    }

    /**
     * Lulus: keempat aspek terisi, rata-rata ≥ KKM, kehadiran ≥ batas.
     * Kehadiran yang belum tercatat sama sekali (null) tidak menggugurkan.
     */
    private function statusUjian(?UjianAkhir $u, ?int $hadir): string
    {
        $aspek = array_keys(AkademikOption::UJIAN_ASPEK);

        if (! $u || collect($aspek)->every(fn ($a) => $u->{$a} === null)) {
            return AkademikOption::UJIAN_BELUM;
        }

        if (collect($aspek)->contains(fn ($a) => $u->{$a} === null)) {
            return AkademikOption::UJIAN_BELUM_LENGKAP;
        }

        $lulus = $this->rataRata($u) >= AkademikOption::KKM && ($hadir === null || $hadir >= AkademikOption::UJIAN_MIN_HADIR);

        return $lulus ? AkademikOption::UJIAN_LULUS : AkademikOption::UJIAN_TIDAK_LULUS;
    }

    private function statusTerpilih(Request $request): string
    {
        $s = $request->string('status')->value();

        return in_array($s, AkademikOption::statusUjian(), true) ? $s : '';
    }
}
