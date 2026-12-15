<?php

declare(strict_types=1);

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Akademik\Concerns\PilihKelas;
use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TesKotoba;
use App\Services\ActivityLogger;
use App\Support\AkademikOption;
use App\Support\Excel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Tes kotoba (kosakata) per bab buku いろどり: satu nilai per siswa per bab.
 * Siswa dinyatakan lulus kotoba kalau total poinnya mencapai KOTOBA_TARGET.
 */
class TesKotobaController extends Controller
{
    use PilihKelas;

    private const MODULE = 'akademik-teskotoba';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $level = $this->levelTerpilih($request);
        $daftar = $this->daftarKelas($level);
        $kelas = $this->kelasTerpilih($request, $daftar);
        [$dari, $hingga] = $this->rentang($request);
        [$buku, $bab] = $this->bukuBab($request);
        $siswa = $kelas ? $this->siswaKelas($kelas) : collect();
        $tes = $kelas ? TesKotoba::query()->where('kelas_id', $kelas->id)->get() : collect();

        $terisi = $tes->where('level', $buku)->pluck('bab')->unique()->map(fn ($b) => (int) $b);
        $ini = $bab ? $tes->where('level', $buku)->where('bab', (string) $bab)->keyBy('siswa_id') : collect();
        $tersaring = $this->saring($tes, $buku, $dari, $hingga);
        $urutanTes = $this->urutanTes($tersaring);

        return Inertia::render('Akademik/TesKotoba/Index', [
            'kelas' => $kelas ? $this->infoKelas($kelas) : null,
            'filter' => ['level' => $level, 'dari' => $dari, 'hingga' => $hingga],
            'buku' => $buku,
            'bab' => $bab,
            'tanggal' => $ini->first()?->tanggal?->format('Y-m-d') ?? '',
            'sudah_diisi' => $ini->isNotEmpty(),

            'siswa' => $siswa->map(fn (Siswa $s): array => [
                'id' => $s->id,
                'nama' => $s->nama_calon,
                'status_pelatihan' => $s->status_pelatihan,
                'nilai' => $ini->get($s->id)?->nilai !== null ? (string) (float) $ini->get($s->id)->nilai : '',
                'total' => $this->total($tes, $s->id),
            ])->values(),

            'rekap' => [
                'tes' => $urutanTes->map(fn ($k) => ['kunci' => $k, 'label' => str_replace('|', ' Bab ', $k)])->values(),
                'siswa' => $siswa->map(fn (Siswa $s): array => [
                    'id' => $s->id,
                    'nama' => $s->nama_calon,
                    'nilai' => $tersaring->where('siswa_id', $s->id)->mapWithKeys(fn ($t) => ["{$t->level}|{$t->bab}" => (float) $t->nilai]),
                    'total' => $this->total($tes, $s->id),
                ])->values(),
            ],

            'opsi' => [
                'level' => AkademikOption::level(),
                'kelas' => $this->opsiKelas($daftar),
                'buku' => AkademikOption::opsi(AkademikOption::KOTOBA_BUKU),
                'bab' => array_map(fn ($b) => ['value' => (string) $b, 'label' => "Bab {$b}".($terisi->contains($b) ? ' ✓' : '')], range(1, AkademikOption::KOTOBA_BAB)),
                'target' => AkademikOption::KOTOBA_TARGET,
                'hari_ini' => now()->toDateString(),
            ],
        ]);
    }

    /** Simpan nilai satu bab untuk satu kelas. Nilai yang dikosongkan dihapus. */
    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::exists('akademik_kelas', 'id')],
            'buku' => ['required', Rule::in(AkademikOption::KOTOBA_BUKU)],
            'bab' => ['required', 'integer', 'min:1', 'max:'.AkademikOption::KOTOBA_BAB],
            'tanggal' => ['required', 'date_format:Y-m-d', function ($attr, $value, $gagal): void {
                if ((string) $value > now()->toDateString()) {
                    $gagal(__('Tanggal tes tidak boleh di masa depan.'));
                }
            }],
            'baris' => ['required', 'array', 'min:1'],
            'baris.*.siswa_id' => ['required', 'integer'],
            'baris.*.nilai' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [
            'baris.required' => __('Kelas ini belum punya siswa.'),
            'baris.*.nilai.numeric' => __('Nilai harus berupa angka.'),
            'baris.*.nilai.min' => __('Nilai minimal 0.'),
            'baris.*.nilai.max' => __('Nilai maksimal 100.'),
        ], ['tanggal' => 'tanggal tes']);

        $kelas = Kelas::query()->findOrFail($data['kelas_id']);
        $milikKelas = Siswa::query()->where('kelas_id', $kelas->id)->pluck('id')->all();
        $oleh = $request->user()->name;
        $terisi = 0;

        DB::transaction(function () use ($data, $kelas, $milikKelas, $oleh, &$terisi): void {
            foreach ($data['baris'] as $b) {
                if (! in_array((int) $b['siswa_id'], $milikKelas, true)) {
                    continue;
                }

                $kunci = ['kelas_id' => $kelas->id, 'siswa_id' => (int) $b['siswa_id'], 'level' => $data['buku'], 'bab' => (string) $data['bab']];

                if (! filled($b['nilai'] ?? null)) {
                    TesKotoba::query()->where($kunci)->delete();

                    continue;
                }

                TesKotoba::query()->updateOrCreate($kunci, ['nilai' => round((float) $b['nilai'], 2), 'tanggal' => $data['tanggal'], 'dicatat_oleh' => $oleh]);
                $terisi++;
            }
        });

        $label = "{$data['buku']} Bab {$data['bab']}";
        $this->logger->log('updated', "Tes Kotoba {$label} {$kelas->nama_kelas}: {$terisi} siswa", self::MODULE, $kelas);

        return back()->with('success', __('Tes kotoba :tes :kelas tersimpan (:n siswa).', ['tes' => $label, 'kelas' => $kelas->nama_kelas, 'n' => $terisi]));
    }

    /** Excel rekap sesuai filter (isi sama dengan PDF), satu sheet per kelas. */
    public function ekspor(Request $request): HttpResponse
    {
        return $this->unduhExcel($request, ...$this->rekap($request));
    }

    public function pdf(Request $request): HttpResponse
    {
        return $this->unduhPdf($request, ...$this->rekap($request));
    }

    /**
     * Data rekap sesuai filter untuk Excel & PDF. Buku + bab dipilih: nilai bab
     * itu saja; selain itu: semua tes (buku & rentang tanggal tersaring) per siswa.
     */
    private function rekap(Request $request): array
    {
        [$dari, $hingga] = $this->rentang($request);
        [$buku, $bab] = $this->bukuBab($request);
        $daftar = $this->kelasPdf($request);
        $target = AkademikOption::KOTOBA_TARGET;
        $ket = fn (float $total) => $total >= $target ? 'Lulus' : 'Belum';

        $bagian = $daftar->map(function (Kelas $k) use ($dari, $hingga, $buku, $bab, $target, $ket): array {
            $tes = TesKotoba::query()->where('kelas_id', $k->id)->get();
            $siswa = $this->siswaKelas($k)->values();
            $sub = "Level {$k->level} · Sensei {$k->pengajar} · Status kelas {$k->status}";
            $catatan = "Total poin = jumlah nilai semua bab yang pernah dites. Lulus kotoba kalau total mencapai {$target} poin.";

            if ($bab) {
                $ini = $this->saring($tes, $buku, $dari, $hingga)->where('bab', (string) $bab)->keyBy('siswa_id');

                return ['judul' => "{$k->nama_kelas} – {$buku} Bab {$bab}", 'sub' => $sub, 'catatan' => $catatan,
                    'kolom' => ['No', 'Nama Siswa', 'Tanggal Tes', 'Nilai', 'Total Poin', 'Keterangan'],
                    'baris' => $siswa->map(fn (Siswa $s, int $i) => [
                        $i + 1, $s->nama_calon, $ini->get($s->id)?->tanggal?->format('d/m/Y') ?? '-',
                        $ini->get($s->id) ? (float) $ini->get($s->id)->nilai : '-', $this->total($tes, $s->id), $ket($this->total($tes, $s->id)),
                    ])->all()];
            }

            $tersaring = $this->saring($tes, $buku, $dari, $hingga);
            $urutan = $this->urutanTes($tersaring);

            return ['judul' => $k->nama_kelas, 'sub' => $sub, 'catatan' => $catatan,
                'kolom' => ['No', 'Nama Siswa', ...$urutan->map(fn ($x) => str_replace('|', ' Bab ', $x))->all(), 'Total Poin', 'Keterangan'],
                'baris' => $siswa->map(function (Siswa $s, int $i) use ($tes, $tersaring, $urutan, $ket): array {
                    $milik = $tersaring->where('siswa_id', $s->id);

                    return [$i + 1, $s->nama_calon,
                        ...$urutan->map(fn ($x) => ($n = $milik->first(fn ($t) => "{$t->level}|{$t->bab}" === $x)) ? (float) $n->nilai : '-')->all(),
                        $this->total($tes, $s->id), $ket($this->total($tes, $s->id))];
                })->all()];
        })->all();

        $level = $this->levelTerpilih($request);
        $kelas = $daftar->count() === 1 && $request->integer('kelas') ? $daftar->first()->nama_kelas : null;

        return ['Rekap Tes Kotoba', [
            $level ? "Level {$level}" : 'Semua level',
            $kelas ? "Kelas {$kelas}" : 'Semua kelas',
            $buku ? "Buku {$buku}".($bab ? " Bab {$bab}" : '') : 'Semua buku',
            $this->labelRentang($dari, $hingga),
        ], $bagian, 'Rekap-Tes-Kotoba'];
    }

    /** Buku & bab dari query; bab hanya berlaku kalau bukunya dipilih. @return array{0: string, 1: int} */
    private function bukuBab(Request $request): array
    {
        $buku = in_array($request->string('buku')->value(), AkademikOption::KOTOBA_BUKU, true) ? $request->string('buku')->value() : '';
        $bab = $request->integer('bab');

        return [$buku, $buku !== '' && $bab >= 1 && $bab <= AkademikOption::KOTOBA_BAB ? $bab : 0];
    }

    private function saring(Collection $tes, string $buku, string $dari, string $hingga): Collection
    {
        return $tes->filter(fn (TesKotoba $t) => ($buku === '' || $t->level === $buku)
            && ($dari === '' && $hingga === '' || $this->dalamRentang($t->tanggal?->toDateString(), $dari, $hingga)));
    }

    /** Kunci "buku|bab" yang sudah ada nilainya, urut buku lalu bab. */
    private function urutanTes(Collection $tes): Collection
    {
        return $tes->map(fn ($t) => ['buku' => $t->level, 'bab' => (int) $t->bab])
            ->unique(fn ($x) => "{$x['buku']}|{$x['bab']}")
            ->sortBy(fn ($x) => sprintf('%02d-%03d', array_search($x['buku'], AkademikOption::KOTOBA_BUKU, true) ?: 0, $x['bab']))
            ->map(fn ($x) => "{$x['buku']}|{$x['bab']}")
            ->values();
    }

    private function total(Collection $tes, int $siswaId): float
    {
        return round((float) $tes->where('siswa_id', $siswaId)->sum(fn ($t) => (float) $t->nilai), 2);
    }
}
