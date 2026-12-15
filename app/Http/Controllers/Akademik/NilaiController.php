<?php

declare(strict_types=1);

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Akademik\Concerns\PilihKelas;
use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Nilai;
use App\Models\Siswa;
use App\Services\ActivityLogger;
use App\Support\AkademikOption;
use App\Support\Excel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Nilai checkpoint per kelas: lima aspek (huruf & kosakata, ekspresi,
 * bacaan, mendengar, percakapan) skala 0–100. Rata-rata di bawah KKM 75
 * berarti remedial.
 */
class NilaiController extends Controller
{
    use PilihKelas;

    private const MODULE = 'akademik-nilai';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $level = $this->levelTerpilih($request);
        $daftar = $this->daftarKelas($level);
        $kelas = $this->kelasTerpilih($request, $daftar);
        $status = $this->statusTerpilih($request);
        $siswa = $kelas ? $this->siswaKelas($kelas) : collect();
        $nilai = $kelas ? Nilai::query()->where('kelas_id', $kelas->id)->get() : collect();

        // Checkpoint yang sudah ada nilainya, urut sesuai daftar baku.
        $urutan = AkademikOption::checkpoint();
        $terisi = $this->checkpointTerisi($nilai);

        $checkpoint = $request->string('checkpoint')->value();
        if (! in_array($checkpoint, $urutan, true)) {
            $checkpoint = '';
        }

        $cp = $nilai->where('checkpoint', $checkpoint)->keyBy('siswa_id');
        $aspek = array_keys(AkademikOption::ASPEK);

        return Inertia::render('Akademik/Nilai/Index', [
            'kelas' => $kelas ? $this->infoKelas($kelas) : null,
            'filter' => ['level' => $level, 'status' => $status],
            'checkpoint' => $checkpoint,
            'tanggal_ujian' => $cp->first()?->tanggal_ujian?->format('Y-m-d') ?? '',
            'sudah_diisi' => $cp->isNotEmpty(),

            'siswa' => $siswa->filter(fn (Siswa $s) => $this->cocokStatus($this->rataRata($cp->get($s->id)), $status))->map(fn (Siswa $s): array => [
                'id' => $s->id,
                'nama' => $s->nama_calon,
                'status_pelatihan' => $s->status_pelatihan,
                'nilai' => collect($aspek)->mapWithKeys(fn ($a) => [$a => $cp->get($s->id)?->{$a} !== null ? (string) (float) $cp->get($s->id)->{$a} : ''])->all(),
            ])->values(),

            // Rekap: rata-rata tiap siswa di setiap checkpoint yang sudah terisi.
            'rekap' => [
                'checkpoint' => $terisi,
                'siswa' => $siswa->map(fn (Siswa $s): array => ['id' => $s->id, 'nama' => $s->nama_calon, ...$this->rekapSiswa($nilai, $terisi, $s->id)])
                    ->filter(fn ($r) => $this->cocokStatus($r['rata'], $status))->values(),
            ],

            'opsi' => [
                'level' => AkademikOption::level(),
                'status' => AkademikOption::opsi(self::STATUS),
                'kelas' => $this->opsiKelas($daftar),
                'checkpoint' => array_map(fn ($c) => ['value' => $c, 'label' => $c.($terisi->contains($c) ? ' ✓' : '')], $urutan),
                'aspek' => AkademikOption::ASPEK,
                'kkm' => AkademikOption::KKM,
                'hari_ini' => now()->toDateString(),
            ],
        ]);
    }

    /** Simpan nilai satu checkpoint untuk satu kelas. Siswa yang semua nilainya kosong tidak dicatat. */
    public function simpan(Request $request): RedirectResponse
    {
        $aspek = array_keys(AkademikOption::ASPEK);
        $aturan = [
            'kelas_id' => ['required', 'integer', Rule::exists('akademik_kelas', 'id')],
            'checkpoint' => ['required', Rule::in(AkademikOption::checkpoint())],
            'tanggal_ujian' => ['required', 'date_format:Y-m-d', function ($attr, $value, $gagal): void {
                if ((string) $value > now()->toDateString()) {
                    $gagal(__('Tanggal ujian tidak boleh di masa depan.'));
                }
            }],
            'baris' => ['required', 'array', 'min:1'],
            'baris.*.siswa_id' => ['required', 'integer'],
        ];
        foreach ($aspek as $a) {
            $aturan["baris.*.nilai.{$a}"] = ['nullable', 'numeric', 'min:0', 'max:100'];
        }

        $data = $request->validate($aturan, [
            'baris.required' => __('Kelas ini belum punya siswa.'),
            'baris.*.nilai.*.numeric' => __('Nilai harus berupa angka.'),
            'baris.*.nilai.*.min' => __('Nilai minimal 0.'),
            'baris.*.nilai.*.max' => __('Nilai maksimal 100.'),
        ], ['tanggal_ujian' => 'tanggal ujian']);

        $kelas = Kelas::query()->findOrFail($data['kelas_id']);
        $milikKelas = Siswa::query()->where('kelas_id', $kelas->id)->pluck('id')->all();
        $oleh = $request->user()->name;
        $terisi = 0;

        DB::transaction(function () use ($data, $aspek, $kelas, $milikKelas, $oleh, &$terisi): void {
            foreach ($data['baris'] as $b) {
                if (! in_array((int) $b['siswa_id'], $milikKelas, true)) {
                    continue;
                }

                $isi = collect($aspek)->mapWithKeys(fn ($a) => [$a => filled($b['nilai'][$a] ?? null) ? round((float) $b['nilai'][$a], 2) : null]);
                $kunci = ['kelas_id' => $kelas->id, 'siswa_id' => (int) $b['siswa_id'], 'checkpoint' => $data['checkpoint']];

                if ($isi->filter(fn ($v) => $v !== null)->isEmpty()) {
                    Nilai::query()->where($kunci)->delete();

                    continue;
                }

                Nilai::query()->updateOrCreate($kunci, [...$isi->all(), 'tanggal_ujian' => $data['tanggal_ujian'], 'dicatat_oleh' => $oleh]);
                $terisi++;
            }
        });

        $this->logger->log('updated', "Nilai {$data['checkpoint']} {$kelas->nama_kelas}: {$terisi} siswa", self::MODULE, $kelas);

        return back()->with('success', __('Nilai :cp :kelas tersimpan (:n siswa).', ['cp' => $data['checkpoint'], 'kelas' => $kelas->nama_kelas, 'n' => $terisi]));
    }

    /** Excel rekap nilai sesuai filter (isi sama dengan PDF), satu sheet per kelas. */
    public function ekspor(Request $request): HttpResponse
    {
        return $this->unduhExcel($request, ...$this->rekap($request));
    }

    public function pdf(Request $request): HttpResponse
    {
        return $this->unduhPdf($request, ...$this->rekap($request));
    }

    /**
     * Data rekap nilai sesuai filter untuk Excel & PDF. Kalau checkpoint dipilih:
     * rincian lima aspek checkpoint itu; kalau tidak: rata-rata per checkpoint.
     */
    private function rekap(Request $request): array
    {
        $status = $this->statusTerpilih($request);
        $checkpoint = in_array($request->string('checkpoint')->value(), AkademikOption::checkpoint(), true) ? $request->string('checkpoint')->value() : '';
        $daftar = $this->kelasPdf($request);
        $kkm = AkademikOption::KKM;

        $bagian = $daftar->map(function (Kelas $k) use ($status, $checkpoint, $kkm): array {
            $nilai = Nilai::query()->where('kelas_id', $k->id)->get();
            $siswa = $this->siswaKelas($k);
            $sub = "Level {$k->level} · Sensei {$k->pengajar} · Status kelas {$k->status}";

            if ($checkpoint !== '') {
                $cp = $nilai->where('checkpoint', $checkpoint)->keyBy('siswa_id');
                $tgl = $cp->first()?->tanggal_ujian?->format('d/m/Y');
                $baris = $siswa->filter(fn ($s) => $this->cocokStatus($this->rataRata($cp->get($s->id)), $status))->values()
                    ->map(function (Siswa $s, int $i) use ($cp): array {
                        $n = $cp->get($s->id);
                        $r = $this->rataRata($n);

                        return [$i + 1, $s->nama_calon, ...array_map(fn ($a) => $n?->{$a} !== null ? (float) $n->{$a} : '-', array_keys(AkademikOption::ASPEK)), $r ?? '-', $this->ketStatus($r)];
                    })->all();

                return ['judul' => "{$k->nama_kelas} – {$checkpoint}", 'sub' => $sub.($tgl ? " · Tanggal ujian {$tgl}" : ''),
                    'kolom' => ['No', 'Nama Siswa', ...array_values(AkademikOption::ASPEK), 'Rata-rata', 'Keterangan'], 'baris' => $baris,
                    'catatan' => "KKM {$kkm}. Rata-rata di bawah KKM berarti remedial."];
            }

            $terisi = $this->checkpointTerisi($nilai);
            $baris = $siswa->map(fn (Siswa $s) => [$s, $this->rekapSiswa($nilai, $terisi, $s->id)])
                ->filter(fn ($x) => $this->cocokStatus($x[1]['rata'], $status))->values()
                ->map(fn ($x, int $i) => [$i + 1, $x[0]->nama_calon, ...$terisi->map(fn ($c) => $x[1]['nilai'][$c] ?? '-')->all(), $x[1]['rata'] ?? '-', $this->ketStatus($x[1]['rata'])])
                ->all();

            return ['judul' => $k->nama_kelas, 'sub' => $sub, 'kolom' => ['No', 'Nama Siswa', ...$terisi->map(fn ($c) => str_replace('Checkpoint ', 'CP ', $c))->all(), 'Rata-rata', 'Keterangan'],
                'baris' => $baris, 'catatan' => "Angka = rata-rata lima aspek di checkpoint itu. KKM {$kkm}."];
        })->all();

        $level = $this->levelTerpilih($request);
        $kelas = $daftar->count() === 1 && $request->integer('kelas') ? $daftar->first()->nama_kelas : null;

        return ['Rekap Nilai Checkpoint', [
            $level ? "Level {$level}" : 'Semua level',
            $kelas ? "Kelas {$kelas}" : 'Semua kelas',
            $checkpoint ?: 'Semua checkpoint',
            $status ? "Status {$status}" : 'Semua status',
        ], $bagian, 'Rekap-Nilai-Checkpoint'];
    }

    private const STATUS = ['Tuntas', 'Remedial', 'Belum dinilai'];

    private function statusTerpilih(Request $request): string
    {
        $s = $request->string('status')->value();

        return in_array($s, self::STATUS, true) ? $s : '';
    }

    private function ketStatus(?float $rata): string
    {
        return $rata === null ? 'Belum dinilai' : ($rata >= AkademikOption::KKM ? 'Tuntas' : 'Remedial');
    }

    private function cocokStatus(?float $rata, string $status): bool
    {
        return $status === '' || $this->ketStatus($rata) === $status;
    }

    private function checkpointTerisi(\Illuminate\Support\Collection $nilai): \Illuminate\Support\Collection
    {
        $urutan = AkademikOption::checkpoint();

        return $nilai->pluck('checkpoint')->filter()->unique()
            ->sortBy(fn ($c) => ($i = array_search($c, $urutan, true)) === false ? 99 : $i)->values();
    }

    /** Rata-rata tiap checkpoint, rata-rata keseluruhan & jumlah remedial satu siswa. */
    private function rekapSiswa(\Illuminate\Support\Collection $nilai, \Illuminate\Support\Collection $terisi, int $siswaId): array
    {
        $per = $terisi->mapWithKeys(fn ($c) => [$c => $this->rataRata($nilai->first(fn ($n) => $n->siswa_id === $siswaId && $n->checkpoint === $c))]);
        $ada = $per->filter(fn ($v) => $v !== null);

        return [
            'nilai' => $per,
            'rata' => $ada->isNotEmpty() ? round($ada->avg(), 1) : null,
            'remedial' => $ada->filter(fn ($v) => $v < AkademikOption::KKM)->count(),
        ];
    }

    /** Rata-rata aspek yang terisi, atau null kalau belum ada nilai. */
    private function rataRata(?Nilai $n): ?float
    {
        if (! $n) {
            return null;
        }

        $isi = collect(array_keys(AkademikOption::ASPEK))->map(fn ($a) => $n->{$a})->filter(fn ($v) => $v !== null);

        return $isi->isNotEmpty() ? round($isi->avg(fn ($v) => (float) $v), 1) : null;
    }
}
