<?php

declare(strict_types=1);

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\DanaTalang;
use App\Models\Lead;
use App\Models\LpjLaporan;
use App\Models\PembayaranPelatihan;
use App\Models\RfaItem;
use App\Models\RfaPengajuan;
use App\Models\SuratBiaya;
use App\Models\TandaJadi;
use App\Services\PembayaranService;
use App\Support\LpjOption;
use App\Support\MarketingOption;
use App\Support\RfaOption;
use App\Support\SuratBiayaOption;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard Finance — ringkasan grafik piutang siswa, uang masuk, dana
 * talang, RFA/LPJ, dan antrean pekerjaan Finance.
 */
class DashboardController extends Controller
{
    public function __construct(private readonly PembayaranService $pembayaran) {}

    public function __invoke(): Response
    {
        $siswa = $this->piutangSiswa();

        $talangan = (float) DanaTalang::query()->where('tipe', DanaTalang::TALANGAN)->sum('jumlah');
        $pelunasan = (float) DanaTalang::query()->where('tipe', DanaTalang::PELUNASAN)->sum('jumlah');

        return Inertia::render('Finance/Dashboard', [
            'ringkasan' => [
                'tagihan' => $siswa->sum('tagihan'),
                'dibayar' => $siswa->sum('dibayar'),
                'sisa' => $siswa->sum('sisa'),
                'siswa' => $siswa->count(),
                'talang_sisa' => $talangan - $pelunasan,
                'talangan' => $talangan,
                'masuk_bulan_ini' => (float) PembayaranPelatihan::query()
                    ->where('created_at', '>=', now()->startOfMonth())->sum('jumlah_bayar'),
            ],

            'antrean' => [
                ['label' => 'Tanda Jadi menunggu verifikasi', 'jumlah' => TandaJadi::query()->menunggu()->count(), 'url' => '/finance/tanda-jadi', 'menu' => 'finance-tanda-jadi', 'icon' => 'fileCheck'],
                ['label' => 'RFA menunggu diperiksa', 'jumlah' => RfaPengajuan::query()->where('status', RfaOption::MENUNGGU_FINANCE)->count(), 'url' => '/rfa/review?status='.urlencode(RfaOption::MENUNGGU_FINANCE), 'menu' => 'rfa-finance', 'icon' => 'history'],
                ['label' => 'RFA disetujui, belum dicairkan', 'jumlah' => RfaPengajuan::query()->where('status', RfaOption::DISETUJUI)->count(), 'url' => '/rfa/review?status='.urlencode(RfaOption::DISETUJUI), 'menu' => 'rfa-finance', 'icon' => 'wallet'],
                ['label' => 'LPJ menunggu review', 'jumlah' => LpjLaporan::query()->where('status', LpjOption::MENUNGGU_REVIEW)->count(), 'url' => '/lpj/review?status='.urlencode(LpjOption::MENUNGGU_REVIEW), 'menu' => 'lpj-finance', 'icon' => 'clipboard'],
                ['label' => 'Draft surat biaya belum terbit', 'jumlah' => SuratBiaya::query()->where('status', SuratBiayaOption::DRAFT)->count(), 'url' => '/finance/surat-biaya?status='.SuratBiayaOption::DRAFT, 'menu' => 'finance-surat-biaya', 'icon' => 'invoice'],
            ],

            'tren' => $this->tren(),

            'status_bayar' => [
                ['label' => 'Lunas', 'jumlah' => $siswa->where('status', 'Lunas')->count()],
                ['label' => 'Sebagian', 'jumlah' => $siswa->where('status', 'Sebagian')->count()],
                ['label' => 'Belum bayar', 'jumlah' => $siswa->where('status', 'Belum bayar')->count()],
            ],

            'per_jenis' => PembayaranPelatihan::query()
                ->selectRaw('jenis_pembayaran AS label, SUM(jumlah_bayar) AS jumlah')
                ->groupBy('jenis_pembayaran')->orderByDesc('jumlah')->get()
                ->map(fn ($r): array => ['label' => (string) $r->label, 'jumlah' => (float) $r->jumlah]),

            'sisa_per_batch' => $siswa->groupBy(fn ($s) => $s['batch'] ?: 'Tanpa batch')
                ->map(fn (Collection $g, $batch): array => ['label' => (string) $batch, 'jumlah' => $g->sum('sisa')])
                ->filter(fn ($r) => $r['jumlah'] > 0)->sortByDesc('jumlah')->take(8)->values(),

            'rfa_status' => RfaPengajuan::query()
                ->selectRaw('status AS label, COUNT(*) AS jumlah')->groupBy('status')->get()
                ->sortBy(fn ($r) => array_search($r->label, RfaOption::status(), true))
                ->map(fn ($r): array => ['label' => (string) $r->label, 'jumlah' => (int) $r->jumlah])->values(),

            'rfa_kategori' => RfaItem::query()
                ->join('finance_rfa_pengajuan', 'finance_rfa_pengajuan.id', '=', 'finance_rfa_item.rfa_pengajuan_id')
                ->whereNotIn('finance_rfa_pengajuan.status', [RfaOption::DITOLAK_FINANCE, RfaOption::DITOLAK_DIREKTUR])
                ->whereYear('finance_rfa_pengajuan.created_at', now()->year)
                ->selectRaw("COALESCE(NULLIF(finance_rfa_pengajuan.kategori_biaya, ''), 'Belum diisi') AS label, SUM(finance_rfa_item.harga_satuan * finance_rfa_item.qty) AS jumlah")
                ->groupBy('label')->orderByDesc('jumlah')->limit(8)->get()
                ->map(fn ($r): array => ['label' => (string) $r->label, 'jumlah' => (float) $r->jumlah]),

            'tahun' => now()->year,
            'setelan_belum_lengkap' => $this->pembayaran->setelanBelumLengkap(),
        ]);
    }

    /**
     * Tagihan per siswa Lulus Psikotes (atau yang sudah membayar).
     *
     * @return Collection<int, array{batch: string, tagihan: float, dibayar: float, sisa: float, status: string}>
     */
    private function piutangSiswa(): Collection
    {
        $setelan = $this->pembayaran->setelan();

        return Lead::query()
            ->where(fn ($q) => $q->where('status', MarketingOption::STATUS_LULUS_PSIKOTES)->orWhereHas('pembayaran'))
            ->withSum('pembayaran', 'jumlah_bayar')
            ->get()
            ->map(function (Lead $l) use ($setelan): array {
                $r = $this->pembayaran->ringkasan($l, (float) ($l->pembayaran_sum_jumlah_bayar ?? 0), $setelan);

                return [
                    'batch' => (string) ($l->batch ?? ''),
                    'tagihan' => $r['total_tagihan'],
                    'dibayar' => $r['dibayar'],
                    'sisa' => $r['sisa'],
                    'status' => $r['lunas'] ? 'Lunas' : ($r['dibayar'] > 0 ? 'Sebagian' : 'Belum bayar'),
                ];
            });
    }

    /**
     * 12 bulan terakhir: uang masuk pembayaran siswa (kolom) vs dana RFA
     * yang dicairkan (garis). Keduanya rupiah.
     *
     * @return array<int, array{bulan: string, label: string, masuk: float, keluar: float}>
     */
    private function tren(): array
    {
        $mulai = now()->startOfMonth()->subMonths(11);

        $masuk = PembayaranPelatihan::query()
            ->where('created_at', '>=', $mulai)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') AS bln, SUM(jumlah_bayar) AS n")
            ->groupBy('bln')->pluck('n', 'bln');

        $keluar = RfaItem::query()
            ->join('finance_rfa_pengajuan', 'finance_rfa_pengajuan.id', '=', 'finance_rfa_item.rfa_pengajuan_id')
            ->where('finance_rfa_pengajuan.status', RfaOption::DANA_DICAIRKAN)
            ->where('finance_rfa_pengajuan.tanggal_dicairkan', '>=', $mulai)
            ->selectRaw("DATE_FORMAT(finance_rfa_pengajuan.tanggal_dicairkan, '%Y-%m') AS bln, SUM(finance_rfa_item.harga_satuan * finance_rfa_item.qty) AS n")
            ->groupBy('bln')->pluck('n', 'bln');

        return collect(range(0, 11))->map(function (int $i) use ($mulai, $masuk, $keluar): array {
            $bln = $mulai->copy()->addMonths($i);
            $k = $bln->format('Y-m');

            return [
                'bulan' => $k,
                'label' => $bln->locale('id')->translatedFormat('M y'),
                'masuk' => (float) ($masuk[$k] ?? 0),
                'keluar' => (float) ($keluar[$k] ?? 0),
            ];
        })->all();
    }
}
