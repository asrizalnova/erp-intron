<?php

declare(strict_types=1);

namespace App\Http\Controllers\GA;

use App\Http\Controllers\Controller;
use App\Models\GaArea;
use App\Models\GaAset;
use App\Models\GaPemantauanAset;
use App\Services\ActivityLogger;
use App\Support\Excel;
use App\Support\GaOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Pemantauan kondisi aset kantor. Asetnya didaftarkan Finance (Aset & Penyusutan,
 * tabel yang sama), GA mencatat kondisinya berkala. Aset "perlu dicek ulang" kalau
 * kondisi terakhirnya bukan Baik atau sudah lebih dari 90 hari tidak dicek.
 */
class GaPemantauanAsetController extends Controller
{
    private const MODULE = 'ga-aset';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $f = $this->filter($request);
        $semua = $this->daftar();

        $tersaring = $semua
            ->filter(fn ($a) => ! $f['cari'] || str_contains(mb_strtolower($a['nama'].' '.$a['area']), mb_strtolower($f['cari'])))
            ->filter(fn ($a) => ! $f['area'] || (string) $a['area_id'] === $f['area'])
            ->filter(fn ($a) => ! $f['kondisi'] || ($f['kondisi'] === 'belum' ? $a['kondisi'] === null : $a['kondisi'] === $f['kondisi']))
            ->filter(fn ($a) => ! $f['perlu_cek'] || $a['perlu_cek'])
            ->values();

        $halaman = max(1, $request->integer('page', 1));

        return Inertia::render('GA/PemantauanAset/Index', [
            'data' => new LengthAwarePaginator($tersaring->forPage($halaman, 20)->values(), $tersaring->count(), 20, $halaman,
                ['path' => $request->url(), 'query' => $request->query()]),
            'filter' => $f,
            'ringkasan' => [
                'total' => $semua->count(),
                'baik' => $semua->where('kondisi', GaOption::KONDISI_BAIK)->count(),
                'bermasalah' => $semua->whereIn('kondisi', [GaOption::KONDISI_PERBAIKAN, GaOption::KONDISI_RUSAK, GaOption::KONDISI_HILANG])->count(),
                'perlu_cek' => $semua->where('perlu_cek', true)->count(),
            ],
            'opsi' => [
                'area' => GaArea::query()->orderBy('nama_area')->get()->map(fn ($a) => ['value' => (string) $a->id, 'label' => $a->nama_area])->values(),
                'kondisi' => array_map(fn ($k) => ['value' => $k, 'label' => $k], GaOption::kondisiAset()),
                'warna' => GaOption::warnaKondisi(),
                'interval' => GaOption::ASET_INTERVAL_HARI,
                'hari_ini' => now()->toDateString(),
            ],
        ]);
    }

    /** Riwayat kondisi satu aset (untuk popup riwayat). */
    public function riwayat(GaAset $aset): \Illuminate\Http\JsonResponse
    {
        return response()->json($aset->ga_pemantauan_aset()->orderByDesc('tanggal')->orderByDesc('id')->get()
            ->map(fn (GaPemantauanAset $p) => $this->baris($p))->values());
    }

    public function simpan(Request $request, ?GaPemantauanAset $cek = null): RedirectResponse
    {
        $data = $request->validate([
            'aset_id' => ['required', 'integer', Rule::exists('ga_master_aset', 'id')],
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'kondisi' => ['required', Rule::in(GaOption::kondisiAset())],
            'catatan' => [Rule::requiredIf(fn () => $request->input('kondisi') !== GaOption::KONDISI_BAIK), 'nullable', 'string', 'max:2000'],
        ], [
            'tanggal.before_or_equal' => __('Tanggal tidak boleh di masa depan.'),
            'catatan.required' => __('Jelaskan kondisinya (apa yang rusak / hilang).'),
        ], ['aset_id' => 'aset']);
        $data['catatan'] = trim((string) ($data['catatan'] ?? '')) ?: null;

        if ($cek) {
            $cek->update([...$data, 'dicatat_oleh' => $request->user()->name]);
        } else {
            $cek = GaPemantauanAset::create([...$data, 'dicatat_oleh' => $request->user()->name]);
        }
        $cek->load('aset');

        $this->logger->log($cek->wasRecentlyCreated ? 'created' : 'updated', "Kondisi aset {$cek->aset?->nama_aset}: {$data['kondisi']}", self::MODULE, $cek);

        return back()->with('success', __('Kondisi :aset tercatat: :kondisi.', ['aset' => $cek->aset?->nama_aset, 'kondisi' => __($data['kondisi'])]));
    }

    public function hapus(GaPemantauanAset $cek): RedirectResponse
    {
        $label = $cek->aset?->nama_aset.' '.$cek->tanggal?->format('d/m/Y');
        $cek->delete();
        $this->logger->log('deleted', "Hapus pemantauan aset {$label}", self::MODULE);

        return back()->with('success', __('Catatan kondisi :label dihapus.', ['label' => $label]));
    }

    public function ekspor(Request $request): HttpResponse
    {
        $ket = 'Diekspor '.now()->locale('id')->translatedFormat('d F Y H:i').' oleh '.$request->user()->name;

        $ringkas = Excel::kepala('PEMANTAUAN ASET - KONDISI TERAKHIR', $ket, ['Aset', 'Area', 'Kondisi Terakhir', 'Tanggal Cek', 'Hari Sejak Cek', 'Perlu Dicek Ulang', 'Catatan']);
        foreach ($this->daftar() as $a) {
            $ringkas[] = [Excel::teks($a['nama']), Excel::teks($a['area'] ?? '-'), Excel::teks($a['kondisi'] ?? 'Belum pernah dicek'), Excel::teks($a['tanggal'] ?? '-'),
                $a['hari'] ?? '-', Excel::teks($a['perlu_cek'] ? 'Ya' : 'Tidak'), Excel::teks($a['catatan'] ?? '-')];
        }

        $riwayat = Excel::kepala('RIWAYAT PEMANTAUAN ASET', $ket, ['Tanggal', 'Aset', 'Kondisi', 'Catatan', 'Dicatat Oleh']);
        foreach (GaPemantauanAset::query()->with('aset:id,nama_aset')->orderByDesc('tanggal')->orderByDesc('id')->get() as $p) {
            $riwayat[] = [$p->tanggal?->format('d/m/Y'), Excel::teks($p->aset?->nama_aset ?? '-'), Excel::teks($p->kondisi), Excel::teks($p->catatan ?: '-'), Excel::teks($p->dicatat_oleh ?: '-')];
        }

        $this->logger->log('exported', 'Unduh Excel Pemantauan Aset', self::MODULE);

        return Excel::unduh(['Kondisi Terakhir' => $ringkas, 'Riwayat' => $riwayat], 'Pemantauan-Aset-'.now()->format('Ymd_His').'.xlsx');
    }

    /** Semua aset aktif + kondisi terakhirnya. */
    private function daftar(): \Illuminate\Support\Collection
    {
        $aset = GaAset::query()->with('area:id,nama_area')->where(fn ($q) => $q->where('status', 'Aktif')->orWhereNull('status'))->orderBy('nama_aset')->get();
        $terakhir = GaPemantauanAset::query()->whereIn('aset_id', $aset->pluck('id'))->orderByDesc('tanggal')->orderByDesc('id')->get()->unique('aset_id')->keyBy('aset_id');
        $perbaikan = \App\Models\GaPemeliharaanFasilitas::query()->whereIn('aset_id', $aset->pluck('id'))->where('status', '!=', GaOption::SELESAI)->pluck('aset_id')->flip();

        return $aset->map(function (GaAset $a) use ($terakhir, $perbaikan): array {
            $p = $terakhir->get($a->id);
            $hari = $p ? (int) $p->tanggal->diffInDays(now()->startOfDay()) : null;

            return [
                'id' => $a->id,
                'nama' => $a->nama_aset,
                'area_id' => $a->area_id,
                'area' => $a->area?->nama_area,
                'diperoleh' => $a->tanggal_perolehan?->locale('id')->translatedFormat('M Y'),
                'kondisi' => $p?->kondisi,
                'tanggal' => $p?->tanggal?->locale('id')->translatedFormat('d M Y'),
                'hari' => $hari,
                'catatan' => $p?->catatan,
                'cek_id' => $p?->id,
                'perlu_cek' => ! $p || $p->kondisi !== GaOption::KONDISI_BAIK || $hari > GaOption::ASET_INTERVAL_HARI,
                'sedang_diperbaiki' => $perbaikan->has($a->id),
            ];
        });
    }

    private function baris(GaPemantauanAset $p): array
    {
        return [
            'id' => $p->id,
            'aset_id' => $p->aset_id,
            'tanggal' => $p->tanggal?->format('Y-m-d'),
            'tanggal_label' => $p->tanggal?->locale('id')->translatedFormat('d M Y'),
            'kondisi' => $p->kondisi,
            'catatan' => $p->catatan,
            'dicatat_oleh' => $p->dicatat_oleh,
        ];
    }

    private function filter(Request $request): array
    {
        $kondisi = $request->string('kondisi')->value();

        return [
            'cari' => $request->string('cari')->trim()->value(),
            'area' => $request->integer('area') ? (string) $request->integer('area') : '',
            'kondisi' => in_array($kondisi, [...GaOption::kondisiAset(), 'belum'], true) ? $kondisi : '',
            'perlu_cek' => $request->boolean('perlu_cek') ? '1' : '',
        ];
    }
}
