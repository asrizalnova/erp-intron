<?php

declare(strict_types=1);

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Akademik\Concerns\PilihKelas;
use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\LaporanHarian;
use App\Models\Sensei;
use App\Services\ActivityLogger;
use App\Support\AkademikOption;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Jurnal harian sensei: materi yang diajarkan, kendala, dan catatan per kelas
 * per hari. Kehadiran hari itu diambil dari menu Absensi.
 */
class JurnalController extends Controller
{
    use PilihKelas;

    private const MODULE = 'akademik-jurnal';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $f = $this->filter($request);
        $daftar = $this->daftarKelas($f['level']);

        $jurnal = $this->query($f)
            ->with('kelas:id,nama_kelas')
            ->orderByDesc('tanggal')->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $hadir = $this->kehadiran(collect($jurnal->items()));

        return Inertia::render('Akademik/Jurnal/Index', [
            'data' => $jurnal->through(fn (LaporanHarian $j): array => [
                'id' => $j->id,
                'tanggal' => $j->tanggal?->format('Y-m-d'),
                'tanggal_label' => $j->tanggal?->locale('id')->translatedFormat('D, d M Y'),
                'kelas_id' => $j->kelas_id,
                'kelas' => $j->kelas?->nama_kelas,
                'level' => $j->level,
                'nama_sensei' => $j->nama_sensei,
                'materi' => $j->materi,
                'kendala' => $j->kendala,
                'catatan' => $j->catatan,
                'dicatat_oleh' => $j->dicatat_oleh,
                'kehadiran' => $hadir->get($j->kelas_id.'|'.$j->tanggal?->toDateString()),
            ]),
            'filter' => $f,
            'ringkasan' => [
                'total' => $this->query($f)->count(),
                'kendala' => $this->query($f)->whereNotNull('kendala')->where('kendala', '!=', '')->count(),
                'bulan_ini' => $this->query($f)->whereBetween('tanggal', [now()->startOfMonth()->toDateString(), now()->toDateString()])->count(),
            ],
            'opsi' => [
                'level' => AkademikOption::level(),
                'kelas' => $this->opsiKelas($daftar),
                // Form tambah: hanya kelas yang belum selesai.
                'kelas_aktif' => $this->opsiKelas($this->daftarKelas()->whereIn('status', [AkademikOption::KELAS_BERJALAN, AkademikOption::KELAS_PERSIAPAN])),
                // Sensei diisi otomatis dari akun penulis, jadi pilihan filternya diambil dari jurnal yang sudah ada.
                'sensei' => AkademikOption::opsi(LaporanHarian::query()->whereNotNull('nama_sensei')->distinct()->orderBy('nama_sensei')->pluck('nama_sensei')->all()),
                'hari_ini' => now()->toDateString(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        // Sensei diisi otomatis: sensei yang terhubung ke akun ini, kalau tidak ada nama akunnya.
        $sensei = Sensei::query()->where('login', $request->user()->username)->value('nama_sensei') ?? $request->user()->name;
        $jurnal = LaporanHarian::create([...$data, 'nama_sensei' => $sensei, 'dicatat_oleh' => $request->user()->name]);

        $this->logger->log('created', "Jurnal {$jurnal->kelas?->nama_kelas} {$data['tanggal']}", self::MODULE, $jurnal);

        return back()->with('success', __('Jurnal :kelas tanggal :tgl tersimpan.', ['kelas' => $jurnal->kelas?->nama_kelas, 'tgl' => Carbon::parse($data['tanggal'])->format('d/m/Y')]));
    }

    public function update(Request $request, LaporanHarian $jurnal): RedirectResponse
    {
        $data = $this->validasi($request);
        $jurnal->update([...$data, 'dicatat_oleh' => $request->user()->name]); // sensei penulis tetap

        $this->logger->log('updated', "Ubah jurnal {$jurnal->kelas?->nama_kelas} {$data['tanggal']}", self::MODULE, $jurnal);

        return back()->with('success', __('Jurnal diperbarui.'));
    }

    public function destroy(LaporanHarian $jurnal): RedirectResponse
    {
        $label = $jurnal->kelas?->nama_kelas.' '.$jurnal->tanggal?->format('d/m/Y');
        $jurnal->delete();

        $this->logger->log('deleted', "Hapus jurnal {$label}", self::MODULE);

        return back()->with('success', __('Jurnal :label dihapus.', ['label' => $label]));
    }

    public function ekspor(Request $request): HttpResponse
    {
        return $this->unduhExcel($request, ...$this->rekap($request));
    }

    public function pdf(Request $request): HttpResponse
    {
        return $this->unduhPdf($request, ...$this->rekap($request));
    }

    /** Rekap jurnal sesuai filter untuk Excel & PDF, satu tabel per kelas, urut tanggal. */
    private function rekap(Request $request): array
    {
        $f = $this->filter($request);
        $daftar = $this->kelasPdf($request);
        $jurnal = $this->query($f)->whereIn('kelas_id', $daftar->pluck('id'))->orderBy('tanggal')->orderBy('id')->get();
        $hadir = $this->kehadiran($jurnal);

        $bagian = $daftar->map(fn (Kelas $k): array => [
            'judul' => $k->nama_kelas,
            'sub' => "Level {$k->level} · Sensei {$k->pengajar} · Status kelas {$k->status}",
            'kolom' => ['No', 'Tanggal', 'Sensei', 'Materi', 'Kendala', 'Catatan', 'Kehadiran'],
            'kiri' => [2, 3, 4, 5],
            'baris' => $jurnal->where('kelas_id', $k->id)->values()->map(fn (LaporanHarian $j, int $i): array => [
                $i + 1, $j->tanggal?->format('d/m/Y') ?? '-', $j->nama_sensei ?: '-', $j->materi ?: '-', $j->kendala ?: '-', $j->catatan ?: '-',
                $hadir->get($j->kelas_id.'|'.$j->tanggal?->toDateString()) ?? '-',
            ])->all(),
            'catatan' => 'Kehadiran = Hadir + Terlambat / siswa yang diabsen hari itu (dari menu Absensi).',
        ])
            // Tanpa kelas terpilih: kelas yang tidak punya jurnal di filter ini tidak perlu dicetak.
            ->filter(fn ($b) => $b['baris'] !== [] || $request->integer('kelas'))
            ->values()->all();

        $kelas = $daftar->count() === 1 && $request->integer('kelas') ? $daftar->first()->nama_kelas : null;

        return ['Jurnal Harian', [
            $f['level'] ? "Level {$f['level']}" : 'Semua level',
            $kelas ? "Kelas {$kelas}" : 'Semua kelas',
            $f['sensei'] ? "Sensei {$f['sensei']}" : 'Semua sensei',
            $this->labelRentang($f['dari'], $f['hingga']),
            $f['cari'] ? "Kata kunci \"{$f['cari']}\"" : '',
        ], $bagian, 'Jurnal-Harian'];
    }

    /** @return array{level: string, kelas: string, sensei: string, dari: string, hingga: string, cari: string} */
    private function filter(Request $request): array
    {
        [$dari, $hingga] = $this->rentang($request);

        return [
            'level' => $this->levelTerpilih($request),
            'kelas' => $request->integer('kelas') ? (string) $request->integer('kelas') : '',
            'sensei' => $request->string('sensei')->trim()->value(),
            'dari' => $dari,
            'hingga' => $hingga,
            'cari' => $request->string('cari')->trim()->value(),
        ];
    }

    private function query(array $f): Builder
    {
        return LaporanHarian::query()
            ->when($f['level'], fn ($q, $v) => $q->where('level', $v))
            ->when($f['kelas'], fn ($q, $v) => $q->where('kelas_id', (int) $v))
            ->when($f['sensei'], fn ($q, $v) => $q->where('nama_sensei', $v))
            ->when($f['dari'], fn ($q, $v) => $q->where('tanggal', '>=', $v))
            ->when($f['hingga'], fn ($q, $v) => $q->where('tanggal', '<=', $v))
            ->when($f['cari'], fn ($q, $v) => $q->where(fn ($w) => $w->where('materi', 'like', "%{$v}%")
                ->orWhere('kendala', 'like', "%{$v}%")->orWhere('catatan', 'like', "%{$v}%")));
    }

    /** Kehadiran "hadir/diabsen" per "kelas|tanggal" untuk jurnal-jurnal ini. */
    private function kehadiran(Collection $jurnal): Collection
    {
        if ($jurnal->isEmpty()) {
            return collect();
        }

        return Absensi::query()
            ->whereIn('kelas_id', $jurnal->pluck('kelas_id')->unique())
            ->whereIn('tanggal', $jurnal->map(fn ($j) => $j->tanggal?->toDateString())->filter()->unique())
            ->get()
            ->groupBy(fn ($a) => $a->kelas_id.'|'.$a->tanggal?->toDateString())
            ->map(fn ($g) => $g->filter(fn ($a) => AkademikOption::dihitungHadir((string) $a->status))->count().'/'.$g->count());
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d', function ($attr, $value, $gagal): void {
                if ((string) $value > now()->toDateString()) {
                    $gagal(__('Tanggal jurnal tidak boleh di masa depan.'));
                }
            }],
            'kelas_id' => ['required', 'integer', Rule::exists('akademik_kelas', 'id')],
            'materi' => ['required', 'string', 'max:5000'],
            'kendala' => ['nullable', 'string', 'max:5000'],
            'catatan' => ['nullable', 'string', 'max:5000'],
        ], [
            'kelas_id.required' => __('Kelas wajib dipilih.'),
            'materi.required' => __('Materi yang diajarkan wajib diisi.'),
        ], ['tanggal' => 'tanggal']);

        $data['level'] = Kelas::query()->whereKey($data['kelas_id'])->value('level');
        $data['kendala'] = trim((string) ($data['kendala'] ?? '')) ?: null;
        $data['catatan'] = trim((string) ($data['catatan'] ?? '')) ?: null;

        return $data;
    }
}
