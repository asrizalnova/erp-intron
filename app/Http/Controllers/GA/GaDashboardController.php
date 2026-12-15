<?php

declare(strict_types=1);

namespace App\Http\Controllers\GA;

use App\Http\Controllers\Controller;
use App\Models\GaArea;
use App\Models\GaAset;
use App\Models\GaBarangInventaris;
use App\Models\GaChecklist5s;
use App\Models\GaPemantauanAset;
use App\Models\GaPemeliharaanFasilitas;
use App\Models\GaPengajuanInventaris;
use App\Support\GaOption;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard GA: ringkasan Inventaris & Pengadaan, Pemeliharaan Fasilitas,
 * Pemantauan Aset, dan Checklist 5S dalam satu layar, dengan daftar hal yang
 * perlu ditindaklanjuti lebih dulu.
 */
class GaDashboardController extends Controller
{
    public function __invoke(): Response
    {
        $hariIni = now()->startOfDay();
        $awalBulan = now()->startOfMonth()->toDateString();

        // ----- Inventaris -----
        $menipis = GaBarangInventaris::query()->where('status', GaOption::AKTIF)->where('stok_minimum', '>', 0)
            ->whereColumn('stok_saat_ini', '<=', 'stok_minimum')->orderByRaw('stok_saat_ini / stok_minimum')->get();

        $pengajuan = GaPengajuanInventaris::query()->selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status');

        // ----- Pemeliharaan -----
        $terbuka = GaPemeliharaanFasilitas::query()->with(['area:id,nama_area', 'aset:id,nama_aset'])
            ->where('status', '!=', GaOption::SELESAI)
            ->orderByRaw("FIELD(prioritas, 'Tinggi', 'Sedang', 'Rendah')")->orderBy('tanggal_lapor')->get();

        $mulaiTren = now()->startOfMonth()->subMonths(11);
        $lapor = GaPemeliharaanFasilitas::query()->where('tanggal_lapor', '>=', $mulaiTren)->get(['tanggal_lapor']);
        $selesai = GaPemeliharaanFasilitas::query()->where('status', GaOption::SELESAI)->where('tanggal_selesai', '>=', $mulaiTren)->get(['tanggal_selesai', 'biaya']);
        $tren = collect(range(0, 11))->map(function (int $i) use ($mulaiTren, $lapor, $selesai): array {
            $bulan = $mulaiTren->copy()->addMonths($i);
            $kunci = $bulan->format('Y-m');

            return [
                'bulan' => $kunci,
                'label' => $bulan->locale('id')->translatedFormat('M y'),
                'jumlah' => $lapor->filter(fn ($p) => $p->tanggal_lapor->format('Y-m') === $kunci)->count(),
                'lulus' => $selesai->filter(fn ($p) => $p->tanggal_selesai->format('Y-m') === $kunci)->count(),
            ];
        });

        // ----- Aset: kondisi terakhir tiap aset aktif -----
        $aset = GaAset::query()->where(fn ($q) => $q->where('status', 'Aktif')->orWhereNull('status'))->get(['id', 'nama_aset']);
        $terakhir = GaPemantauanAset::query()->whereIn('aset_id', $aset->pluck('id'))->orderByDesc('tanggal')->orderByDesc('id')->get()->unique('aset_id')->keyBy('aset_id');
        $kondisi = $aset->map(fn ($a) => $terakhir->get($a->id)?->kondisi ?? 'Belum dicek');
        $perluCekAset = $aset->filter(function ($a) use ($terakhir, $hariIni): bool {
            $p = $terakhir->get($a->id);

            return ! $p || $p->kondisi !== GaOption::KONDISI_BAIK || $p->tanggal->diffInDays($hariIni) > GaOption::ASET_INTERVAL_HARI;
        })->count();

        // ----- 5S: pemeriksaan terakhir tiap area aktif -----
        $area = GaArea::query()->where('status', GaOption::AKTIF)->orderBy('nama_area')->get(['id', 'nama_area']);
        $cek5s = GaChecklist5s::query()->whereIn('area_id', $area->pluck('id'))->orderByDesc('tanggal')->orderByDesc('id')->get()->unique('area_id')->keyBy('area_id');
        $skorArea = $area->map(function ($a) use ($cek5s, $hariIni): array {
            $c = $cek5s->get($a->id);
            $rata = $c?->rataRata();

            return [
                'nama' => $a->nama_area,
                'rata' => $rata,
                'status' => $rata === null ? null : GaOption::status5s($rata),
                'hari' => $c ? (int) $c->tanggal->diffInDays($hariIni) : null,
            ];
        });
        $area5sPerhatian = $skorArea->filter(fn ($a) => $a['status'] === null || $a['status'] === GaOption::PERBAIKAN || $a['hari'] > GaOption::LIMA_S_INTERVAL_HARI)->values();

        $tgl = fn (?Carbon $d) => $d?->locale('id')->translatedFormat('d M Y');

        return Inertia::render('GA/Dashboard', [
            'ringkasan' => [
                'menipis' => $menipis->count(),
                'barang_aktif' => GaBarangInventaris::query()->where('status', GaOption::AKTIF)->count(),
                'menunggu_persetujuan' => (int) ($pengajuan[GaOption::DIAJUKAN] ?? 0),
                'pengajuan_proses' => (int) (($pengajuan[GaOption::DISETUJUI] ?? 0) + ($pengajuan[GaOption::DIBELI] ?? 0)),
                'kerusakan_terbuka' => $terbuka->count(),
                'mendesak' => $terbuka->where('prioritas', 'Tinggi')->count(),
                'selesai_bulan_ini' => GaPemeliharaanFasilitas::query()->where('status', GaOption::SELESAI)->where('tanggal_selesai', '>=', $awalBulan)->count(),
                'biaya_bulan_ini' => (float) GaPemeliharaanFasilitas::query()->where('status', GaOption::SELESAI)->where('tanggal_selesai', '>=', $awalBulan)->sum('biaya'),
                'aset_total' => $aset->count(),
                'aset_perlu_cek' => $perluCekAset,
                'area_total' => $area->count(),
                'area_perhatian' => $area5sPerhatian->count(),
                'rata_5s' => $skorArea->whereNotNull('rata')->count() ? round($skorArea->whereNotNull('rata')->avg('rata'), 1) : null,
            ],
            'tren_pemeliharaan' => $tren,
            'kondisi_aset' => collect([...GaOption::kondisiAset(), 'Belum dicek'])
                ->map(fn ($k) => ['label' => $k, 'jumlah' => $kondisi->filter(fn ($x) => $x === $k)->count()])
                ->filter(fn ($r) => $r['jumlah'] > 0)->values(),
            'status_pengajuan' => collect(GaOption::statusPengajuan())
                ->map(fn ($s) => ['label' => $s, 'jumlah' => (int) ($pengajuan[$s] ?? 0)])
                ->filter(fn ($r) => $r['jumlah'] > 0)->values(),
            'kerusakan_per_area' => $terbuka->groupBy(fn ($p) => $p->area?->nama_area ?? '-')
                ->map(fn ($g, $nama) => ['label' => $nama, 'jumlah' => $g->count()])->sortByDesc('jumlah')->take(8)->values(),
            'skor_5s' => $skorArea->whereNotNull('rata')->sortBy('rata')->map(fn ($a) => ['label' => $a['nama'], 'jumlah' => $a['rata']])->values(),
            // Daftar tindak lanjut (maks. 5 per jenis).
            'kerusakan' => $terbuka->take(5)->map(fn (GaPemeliharaanFasilitas $p) => [
                'id' => $p->id,
                'area' => $p->area?->nama_area,
                'aset' => $p->aset?->nama_aset,
                'deskripsi' => $p->deskripsi,
                'prioritas' => $p->prioritas,
                'status' => $p->status,
                'hari' => (int) $p->tanggal_lapor->diffInDays($hariIni),
            ])->values(),
            'stok_menipis' => $menipis->take(5)->map(fn (GaBarangInventaris $b) => [
                'id' => $b->id,
                'nama' => $b->nama_barang,
                'stok' => $b->stok_saat_ini,
                'minimum' => $b->stok_minimum,
                'satuan' => $b->satuan,
            ])->values(),
            'area_5s' => $area5sPerhatian->take(5),
            'pengajuan_terbaru' => GaPengajuanInventaris::query()->where('status', GaOption::DIAJUKAN)->orderBy('created_at')->take(5)->get()
                ->map(fn (GaPengajuanInventaris $p) => [
                    'id' => $p->id, 'nama' => $p->nama_barang, 'jumlah' => $p->jumlah, 'satuan' => $p->satuan,
                    'estimasi' => $p->estimasi_harga === null ? null : (float) $p->estimasi_harga, 'diajukan' => $tgl($p->created_at),
                ])->values(),
            'warna' => [
                'kondisi' => GaOption::warnaKondisi(),
                'prioritas' => GaOption::warnaPrioritas(),
                'pemeliharaan' => GaOption::warnaPemeliharaan(),
                '5s' => GaOption::warna5s(),
            ],
            'interval' => ['aset' => GaOption::ASET_INTERVAL_HARI, 'lima_s' => GaOption::LIMA_S_INTERVAL_HARI],
        ]);
    }
}
