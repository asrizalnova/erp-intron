<?php

declare(strict_types=1);

namespace App\Http\Controllers\GA;

use App\Http\Controllers\Controller;
use App\Models\GaArea;
use App\Models\GaChecklist5s;
use App\Services\ActivityLogger;
use App\Support\Excel;
use App\Support\GaOption;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Checklist 5S per area: skor 1-5 untuk Seiri, Seiton, Seiso, Seiketsu, Shitsuke.
 * Status dari rata-rata (>= 4 Baik, >= 3 Cukup, < 3 Perlu perbaikan).
 * Satu area satu catatan per tanggal.
 */
class GaLimaSController extends Controller
{
    private const MODULE = 'ga-5s';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $f = $this->filter($request);
        $areaAktif = GaArea::query()->where('status', GaOption::AKTIF)->orderBy('nama_area')->get();

        // Pemeriksaan terakhir tiap area aktif.
        $terakhir = GaChecklist5s::query()->whereIn('area_id', $areaAktif->pluck('id'))
            ->orderByDesc('tanggal')->orderByDesc('id')->get()->unique('area_id')->keyBy('area_id');

        $kartu = $areaAktif->map(function (GaArea $a) use ($terakhir): array {
            $c = $terakhir->get($a->id);
            $rata = $c?->rataRata();
            $hari = $c ? (int) $c->tanggal->diffInDays(now()->startOfDay()) : null;

            return [
                'id' => $a->id,
                'nama' => $a->nama_area,
                'tanggal' => $c?->tanggal?->locale('id')->translatedFormat('d M Y'),
                'hari' => $hari,
                'rata' => $rata,
                'status' => $rata === null ? null : GaOption::status5s($rata),
                'perlu_cek' => $hari === null || $hari > GaOption::LIMA_S_INTERVAL_HARI,
                'skor' => $c ? collect(array_keys(GaOption::LIMA_S))->mapWithKeys(fn ($s) => [$s => (int) $c->{'skor_'.$s}])->all() : null,
            ];
        });

        $riwayat = $this->query($f)->with('area:id,nama_area')
            ->orderByDesc('tanggal')->orderByDesc('id')
            ->get()
            // Filter status dihitung dari rata-rata, jadi disaring setelah diambil.
            ->filter(fn (GaChecklist5s $c) => ! $f['status'] || GaOption::status5s($c->rataRata()) === $f['status'])
            ->values();

        $halaman = max(1, $request->integer('page', 1));

        return Inertia::render('GA/LimaS/Index', [
            'kartu' => $kartu,
            'riwayat' => new LengthAwarePaginator(
                $riwayat->forPage($halaman, 20)->values()->map(fn (GaChecklist5s $c) => $this->baris($c)),
                $riwayat->count(), 20, $halaman,
                ['path' => $request->url(), 'query' => $request->query()],
            ),
            'filter' => $f,
            'ringkasan' => [
                'area' => $areaAktif->count(),
                'baik' => $kartu->where('status', GaOption::BAIK)->count(),
                'perbaikan' => $kartu->where('status', GaOption::PERBAIKAN)->count(),
                'perlu_cek' => $kartu->where('perlu_cek', true)->count(),
            ],
            'opsi' => [
                'area' => $areaAktif->map(fn ($a) => ['value' => (string) $a->id, 'label' => $a->nama_area])->values(),
                'semua_area' => GaArea::query()->orderBy('nama_area')->get()->map(fn ($a) => ['value' => (string) $a->id, 'label' => $a->nama_area])->values(),
                'lima_s' => collect(GaOption::LIMA_S)->map(fn ($v, $k) => ['kunci' => $k, 'nama' => $v[0], 'arti' => $v[1]])->values(),
                'skor' => GaOption::SKOR,
                'status' => array_map(fn ($s) => ['value' => $s, 'label' => $s], [GaOption::BAIK, GaOption::CUKUP, GaOption::PERBAIKAN]),
                'warna' => GaOption::warna5s(),
                'interval' => GaOption::LIMA_S_INTERVAL_HARI,
                'hari_ini' => now()->toDateString(),
            ],
        ]);
    }

    public function simpan(Request $request, ?GaChecklist5s $cek = null): RedirectResponse
    {
        $aturan = [
            'area_id' => ['required', 'integer', Rule::exists('ga_master_area', 'id')],
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today',
                Rule::unique('ga_checklist_5s')->where(fn ($q) => $q->where('area_id', $request->integer('area_id')))->ignore($cek?->id)],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ];
        foreach (array_keys(GaOption::LIMA_S) as $s) {
            $aturan['skor_'.$s] = ['required', 'integer', 'between:1,5'];
        }

        $data = $request->validate($aturan, [
            'tanggal.unique' => __('Area ini sudah dicek di tanggal itu. Ubah catatan yang ada saja.'),
            'tanggal.before_or_equal' => __('Tanggal tidak boleh di masa depan.'),
            'skor_*.required' => __('Semua skor 5S wajib diisi.'),
            'skor_*.between' => __('Skor 5S harus 1 sampai 5.'),
            'skor_*.integer' => __('Skor 5S harus 1 sampai 5.'),
        ], ['area_id' => 'area']);
        $data['catatan'] = trim((string) ($data['catatan'] ?? '')) ?: null;

        if ($cek) {
            $cek->update([...$data, 'dicatat_oleh' => $request->user()->name]);
        } else {
            $cek = GaChecklist5s::create([...$data, 'dicatat_oleh' => $request->user()->name]);
        }
        $cek->load('area');

        $status = GaOption::status5s($cek->rataRata());
        $this->logger->log($cek->wasRecentlyCreated ? 'created' : 'updated', "Checklist 5S {$cek->area?->nama_area} {$data['tanggal']}: {$cek->rataRata()} ({$status})", self::MODULE, $cek);

        return back()->with('success', __('Checklist 5S :area tersimpan: rata-rata :rata (:status).', ['area' => $cek->area?->nama_area, 'rata' => $cek->rataRata(), 'status' => __($status)]));
    }

    public function hapus(GaChecklist5s $cek): RedirectResponse
    {
        $label = $cek->area?->nama_area.' '.$cek->tanggal?->format('d/m/Y');
        $cek->delete();
        $this->logger->log('deleted', "Hapus checklist 5S {$label}", self::MODULE);

        return back()->with('success', __('Checklist 5S :label dihapus.', ['label' => $label]));
    }

    public function ekspor(Request $request): HttpResponse
    {
        $f = $this->filter($request);
        $nama = collect(GaOption::LIMA_S)->map(fn ($v) => $v[0])->values()->all();
        $baris = Excel::kepala('CHECKLIST 5S', 'Skor 1-5 · Diekspor '.now()->locale('id')->translatedFormat('d F Y H:i').' oleh '.$request->user()->name,
            ['Tanggal', 'Area', ...$nama, 'Rata-rata', 'Status', 'Catatan', 'Dicatat Oleh']);

        foreach ($this->query($f)->with('area:id,nama_area')->orderByDesc('tanggal')->get() as $c) {
            $rata = $c->rataRata();
            if ($f['status'] && GaOption::status5s($rata) !== $f['status']) {
                continue;
            }
            $baris[] = [$c->tanggal?->format('d/m/Y'), Excel::teks($c->area?->nama_area ?? '-'),
                ...array_map(fn ($s) => (int) $c->{'skor_'.$s}, array_keys(GaOption::LIMA_S)),
                $rata, Excel::teks(GaOption::status5s($rata)), Excel::teks($c->catatan ?: '-'), Excel::teks($c->dicatat_oleh ?: '-')];
        }

        $this->logger->log('exported', 'Unduh Excel Checklist 5S', self::MODULE);

        return Excel::unduh(['Checklist 5S' => $baris], 'Checklist-5S-'.now()->format('Ymd_His').'.xlsx');
    }

    private function baris(GaChecklist5s $c): array
    {
        $rata = $c->rataRata();

        return [
            'id' => $c->id,
            'area_id' => $c->area_id,
            'area' => $c->area?->nama_area,
            'tanggal' => $c->tanggal?->format('Y-m-d'),
            'tanggal_label' => $c->tanggal?->locale('id')->translatedFormat('d M Y'),
            'skor' => collect(array_keys(GaOption::LIMA_S))->mapWithKeys(fn ($s) => [$s => (int) $c->{'skor_'.$s}])->all(),
            'rata' => $rata,
            'status' => GaOption::status5s($rata),
            'catatan' => $c->catatan,
            'dicatat_oleh' => $c->dicatat_oleh,
        ];
    }

    private function filter(Request $request): array
    {
        $tgl = fn (string $k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $v = $request->string($k)->value()) ? $v : '';

        return [
            'area' => $request->integer('area') ? (string) $request->integer('area') : '',
            'status' => in_array($s = $request->string('status')->value(), [GaOption::BAIK, GaOption::CUKUP, GaOption::PERBAIKAN], true) ? $s : '',
            'dari' => $tgl('dari'),
            'hingga' => $tgl('hingga'),
        ];
    }

    private function query(array $f): Builder
    {
        return GaChecklist5s::query()
            ->when($f['area'], fn ($q, $v) => $q->where('area_id', (int) $v))
            ->when($f['dari'], fn ($q, $v) => $q->where('tanggal', '>=', $v))
            ->when($f['hingga'], fn ($q, $v) => $q->where('tanggal', '<=', $v));
    }
}
