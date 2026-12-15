<?php

declare(strict_types=1);

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Concerns\FilterLaporanFinance;
use App\Models\KasManual;
use App\Models\KategoriKasManual;
use App\Services\ActivityLogger;
use App\Services\ArusKasService;
use App\Support\Excel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Arus Kas — satu halaman untuk semua uang masuk & keluar beserta saldo.
 *
 * Transaksi otomatis (pembayaran siswa, dana talang, RFA cair, pengembalian
 * LPJ) hanya dibaca dari modulnya. Yang dicatat di sini hanya kas manual.
 *
 * Kategori "Keduanya" bisa dipakai untuk transaksi Masuk maupun Keluar;
 * arahnya (menambah/mengurangi saldo) ditentukan Tipe yang dipilih saat
 * mencatat, bukan oleh kategorinya.
 *
 * Halaman, ekspor Excel, dan ekspor PDF memakai filter yang sama (olah()).
 */
class ArusKasController extends Controller
{
    use FilterLaporanFinance;

    private const MODULE = 'finance-arus-kas';

    private const METODE = ['Transfer Bank', 'Tunai'];

    /** Pilihan periode cepat => label. "kustom" memakai tanggal dari/sampai. */
    private const PERIODE = [
        'hari-ini' => 'Hari ini',
        'minggu-ini' => 'Minggu ini',
        'bulan-ini' => 'Bulan ini',
        'bulan-lalu' => 'Bulan lalu',
        '3-bulan' => '3 bulan terakhir',
        'tahun-ini' => 'Tahun ini',
        'tahun-lalu' => 'Tahun lalu',
        'kustom' => 'Pilih tanggal',
    ];

    public function __construct(
        private readonly ActivityLogger $logger,
        private readonly ArusKasService $arusKas,
    ) {}

    public function index(Request $request): Response
    {
        $d = $this->olah($request);
        $tersaring = $d['tersaring']->reverse()->values(); // terbaru di atas
        $halaman = LengthAwarePaginator::resolveCurrentPage();

        return Inertia::render('Finance/ArusKas/Index', [
            'daftar' => new LengthAwarePaginator(
                $tersaring->forPage($halaman, 25)->map(fn ($r) => [
                    ...$r,
                    'tanggal' => $r['waktu']->locale('id')->translatedFormat('d M Y'),
                    'jam' => $r['waktu']->format('H:i'),
                    'waktu' => null,
                ])->values(),
                $tersaring->count(), 25, $halaman,
                ['path' => $request->url(), 'query' => $request->query()],
            ),
            'filters' => $d['filters'],
            'ringkasan' => $d['ringkasan'],
            'tren' => $this->tren($d['semua']),
            'per_kategori' => $d['tersaring']->where('tipe', ArusKasService::KELUAR)->groupBy('kategori')
                ->map(fn ($g, $k) => ['label' => (string) $k, 'jumlah' => $g->sum('jumlah')])
                ->sortByDesc('jumlah')->take(8)->values(),
            'per_sumber' => $d['tersaring']->where('tipe', ArusKasService::MASUK)->groupBy('sumber_label')
                ->map(fn ($g, $k) => ['label' => (string) $k, 'jumlah' => $g->sum('jumlah')])
                ->sortByDesc('jumlah')->values(),
            'opsi' => [
                'periode' => collect(self::PERIODE)->map(fn ($l, $v) => ['value' => $v, 'label' => $l])->values(),
                'sumber' => collect(ArusKasService::SUMBER)->map(fn ($l, $v) => ['value' => $v, 'label' => $l])->values(),
                'kategori' => $d['semua']->pluck('kategori')->unique()->sort()->values(),
                'metode' => self::METODE,
                // Untuk form manual: kategori aktif, A-Z, dengan arah berlakunya.
                'kategori_manual' => KategoriKasManual::query()->where('status', 'Aktif')->orderBy('nama')
                    ->get(['nama', 'berlaku_untuk'])->map(fn ($k) => ['nama' => $k->nama, 'berlaku' => $k->berlaku_untuk]),
                'hari_ini' => now()->format('Y-m-d'),
            ],
        ]);
    }

    /** Excel sesuai filter: sheet transaksi (kronologis + saldo berjalan) dan ringkasan per kategori. */
    public function eksporExcel(Request $request): HttpResponse
    {
        $d = $this->olah($request);
        $ket = $d['keterangan'].' | Diekspor '.now()->locale('id')->translatedFormat('d F Y H:i').' oleh '.$request->user()->name;
        $r = $d['ringkasan'];

        $baris = Excel::kepala('LAPORAN ARUS KAS', $ket, [
            'No', 'Tanggal', 'Sumber', 'Kategori', 'Keterangan', 'Pihak Terkait', 'Metode', 'No Invoice', 'Masuk (Rp)', 'Keluar (Rp)', 'Saldo (Rp)',
        ]);

        if ($r['ada_periode']) {
            $baris[] = ['', '', '', '', Excel::tebal('Saldo awal periode'), '', '', '', '', '', Excel::totalRupiah($r['saldo_awal'])];
        }

        foreach ($d['tersaring']->values() as $i => $t) {
            $baris[] = [
                $i + 1, Excel::teks($t['waktu']->format('d/m/Y H:i')), Excel::teks($t['sumber_label']), Excel::teks($t['kategori']),
                Excel::teks($t['keterangan']), Excel::teks($t['pihak']), Excel::teks($t['metode']), Excel::teks($t['nomor_invoice'] ?? ''),
                $t['tipe'] === ArusKasService::MASUK ? Excel::rupiah($t['jumlah']) : '',
                $t['tipe'] === ArusKasService::KELUAR ? Excel::rupiah($t['jumlah']) : '',
                Excel::rupiah($t['saldo']),
            ];
        }

        $baris[] = ['', '', '', '', Excel::tebal('TOTAL'), '', '', '', Excel::totalRupiah($r['masuk']), Excel::totalRupiah($r['keluar']), ''];
        $baris[] = ['', '', '', '', Excel::tebal('Saldo saat ini (seluruh transaksi)'), '', '', '', '', '', Excel::totalRupiah($r['saldo'])];

        $ringkas = Excel::kepala('RINGKASAN PER KATEGORI', $ket, ['No', 'Tipe', 'Kategori', 'Jumlah Transaksi', 'Total (Rp)']);
        foreach ($this->perKategori($d['tersaring'])->values() as $i => $k) {
            $ringkas[] = [$i + 1, Excel::teks($k['tipe']), Excel::teks($k['kategori']), $k['n'], Excel::rupiah($k['jumlah'])];
        }

        $this->logger->log('exported', 'Ekspor Excel arus kas ('.$d['tersaring']->count().' transaksi)', self::MODULE);

        return Excel::unduh(['Arus Kas' => $baris, 'Ringkasan' => $ringkas], 'Arus_Kas_'.now()->format('Ymd_His').'.xlsx');
    }

    /** PDF sesuai filter: ringkasan, tabel transaksi + saldo berjalan, ringkasan kategori, Validasi Akhir. */
    public function eksporPdf(Request $request): HttpResponse
    {
        $d = $this->olah($request);

        $pdf = app('dompdf.wrapper')->loadView('laporan.arus-kas', [
            'kop' => $this->kopSurat(),
            'data' => $d['tersaring']->values(),
            'ringkasan' => $d['ringkasan'],
            'perKategori' => $this->perKategori($d['tersaring']),
            'keteranganFilter' => $d['keterangan'],
            'pencetak' => $request->user()->name,
            'tanggalCetak' => now()->locale('id')->translatedFormat('d F Y'),
        ])->setPaper('a4', 'landscape')->output();

        $this->logger->log('exported', 'Ekspor PDF arus kas ('.$d['tersaring']->count().' transaksi)', self::MODULE);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Arus_Kas_'.now()->format('Ymd_His').'.pdf"',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);

        $kas = KasManual::create([...$data, 'pic' => $request->user()->username]);

        $this->logger->log('created', "Catat kas {$kas->tipe} {$kas->kategori}: {$kas->keterangan} ".$this->rp((float) $kas->jumlah), self::MODULE, $kas);

        return back()->with('success', __('Transaksi kas :tipe tercatat. Saldo sudah diperbarui.', ['tipe' => __($kas->tipe)]));
    }

    public function update(Request $request, KasManual $kasManual): RedirectResponse
    {
        $kasManual->update($this->validasi($request));

        $this->logger->log('updated', "Ubah kas {$kasManual->tipe} {$kasManual->kategori}: {$kasManual->keterangan} ".$this->rp((float) $kasManual->jumlah), self::MODULE, $kasManual);

        return back()->with('success', __('Transaksi kas diperbarui.'));
    }

    public function destroy(KasManual $kasManual): RedirectResponse
    {
        $this->logger->log('deleted', "Hapus kas {$kasManual->tipe} {$kasManual->kategori}: {$kasManual->keterangan} ".$this->rp((float) $kasManual->jumlah), self::MODULE, $kasManual);

        $kasManual->delete();

        return back()->with('success', __('Transaksi kas dihapus.'));
    }

    /*
    |--------------------------------------------------------------------------
    | Internal
    |--------------------------------------------------------------------------
    */

    /**
     * Terapkan filter: periode (cepat atau tanggal), tipe, sumber, kategori, cari.
     * `tersaring` urut kronologis (lama -> baru) dengan saldo berjalan keseluruhan.
     *
     * @return array{filters: array<string, string>, semua: Collection, tersaring: Collection, ringkasan: array<string, mixed>, keterangan: string}
     */
    private function olah(Request $request): array
    {
        $filters = [
            'periode' => array_key_exists($p = $request->string('periode')->value(), self::PERIODE) ? $p : '',
            'dari' => $request->date('dari')?->format('Y-m-d') ?? '',
            'sampai' => $request->date('sampai')?->format('Y-m-d') ?? '',
            'tipe' => $request->string('tipe')->value(),
            'sumber' => $request->string('sumber')->value(),
            'kategori' => $request->string('kategori')->value(),
            'cari' => $request->string('cari')->trim()->value(),
        ];

        [$dari, $sampai] = $this->rentang($filters);

        $semua = $this->arusKas->semua();

        // Saldo di awal periode = saldo transaksi terakhir sebelum tanggal "dari".
        $saldoAwal = $dari ? (float) ($semua->filter(fn ($r) => $r['waktu']->lt($dari))->last()['saldo'] ?? 0) : 0.0;

        $periode = $semua->filter(fn ($r) => (! $dari || $r['waktu']->gte($dari)) && (! $sampai || $r['waktu']->lte($sampai)));

        $tersaring = $periode
            ->filter(fn ($r) => ! $filters['tipe'] || $r['tipe'] === $filters['tipe'])
            ->filter(fn ($r) => ! $filters['sumber'] || $r['sumber'] === $filters['sumber'])
            ->filter(fn ($r) => ! $filters['kategori'] || $r['kategori'] === $filters['kategori'])
            ->filter(fn ($r) => ! $filters['cari'] || str_contains(mb_strtolower($r['keterangan'].' '.$r['pihak'].' '.$r['kategori']), mb_strtolower($filters['cari'])))
            ->values();

        $masuk = $tersaring->where('tipe', ArusKasService::MASUK)->sum('jumlah');
        $keluar = $tersaring->where('tipe', ArusKasService::KELUAR)->sum('jumlah');

        return [
            'filters' => $filters,
            'semua' => $semua,
            'tersaring' => $tersaring,
            'ringkasan' => [
                'saldo' => (float) ($semua->last()['saldo'] ?? 0),
                'saldo_awal' => $saldoAwal,
                'masuk' => $masuk,
                'keluar' => $keluar,
                'selisih' => $masuk - $keluar,
                'saldo_akhir' => (float) ($periode->last()['saldo'] ?? $saldoAwal),
                'ada_periode' => (bool) ($dari || $sampai),
                'label_periode' => $this->labelPeriode($dari, $sampai),
            ],
            'keterangan' => $this->keterangan($filters, $dari, $sampai),
        ];
    }

    /** @return array{0: ?Carbon, 1: ?Carbon} */
    private function rentang(array $f): array
    {
        $n = now();

        return match ($f['periode']) {
            'hari-ini' => [$n->copy()->startOfDay(), $n->copy()->endOfDay()],
            'minggu-ini' => [$n->copy()->startOfWeek(), $n->copy()->endOfWeek()],
            'bulan-ini' => [$n->copy()->startOfMonth(), $n->copy()->endOfMonth()],
            'bulan-lalu' => [$n->copy()->subMonthNoOverflow()->startOfMonth(), $n->copy()->subMonthNoOverflow()->endOfMonth()],
            '3-bulan' => [$n->copy()->subMonthsNoOverflow(2)->startOfMonth(), $n->copy()->endOfMonth()],
            'tahun-ini' => [$n->copy()->startOfYear(), $n->copy()->endOfYear()],
            'tahun-lalu' => [$n->copy()->subYear()->startOfYear(), $n->copy()->subYear()->endOfYear()],
            default => [
                $f['dari'] ? Carbon::parse($f['dari'])->startOfDay() : null,
                $f['sampai'] ? Carbon::parse($f['sampai'])->endOfDay() : null,
            ],
        };
    }

    private function labelPeriode(?Carbon $dari, ?Carbon $sampai): string
    {
        $f = fn (Carbon $c) => $c->locale('id')->translatedFormat('d M Y');

        return match (true) {
            $dari && $sampai => $f($dari).' - '.$f($sampai),
            (bool) $dari => 'Sejak '.$f($dari),
            (bool) $sampai => 'Sampai '.$f($sampai),
            default => 'Semua periode',
        };
    }

    private function keterangan(array $f, ?Carbon $dari, ?Carbon $sampai): string
    {
        $bagian = ['Periode '.$this->labelPeriode($dari, $sampai)];

        if ($f['tipe']) {
            $bagian[] = 'Tipe '.$f['tipe'];
        }
        if ($f['sumber']) {
            $bagian[] = 'Sumber '.(ArusKasService::SUMBER[$f['sumber']] ?? $f['sumber']);
        }
        if ($f['kategori']) {
            $bagian[] = 'Kategori '.$f['kategori'];
        }
        if ($f['cari']) {
            $bagian[] = 'Pencarian "'.$f['cari'].'"';
        }

        return implode(' · ', $bagian);
    }

    /** @return Collection<int, array{tipe: string, kategori: string, n: int, jumlah: float}> */
    private function perKategori(Collection $data): Collection
    {
        return $data->groupBy(fn ($r) => $r['tipe'].'|'.$r['kategori'])
            ->map(fn ($g) => ['tipe' => $g->first()['tipe'], 'kategori' => $g->first()['kategori'], 'n' => $g->count(), 'jumlah' => $g->sum('jumlah')])
            ->sortBy([['tipe', 'desc'], ['jumlah', 'desc']])
            ->values();
    }

    /** @return array<string, mixed> */
    private function validasi(Request $request): array
    {
        $tipe = $request->string('tipe')->value();

        // Kategori harus aktif dan berlaku untuk tipe ini (atau "Keduanya").
        $kategori = KategoriKasManual::query()->where('status', 'Aktif')
            ->whereIn('berlaku_untuk', [$tipe, 'Keduanya'])->pluck('nama')->all();

        return $request->validate([
            'tanggal' => ['required', 'date'],
            'tipe' => ['required', Rule::in([ArusKasService::MASUK, ArusKasService::KELUAR])],
            'kategori' => ['required', Rule::in($kategori)],
            'keterangan' => ['required', 'string', 'max:100'],
            'jumlah' => ['required', 'numeric', 'min:1', 'max:99999999999'],
            'metode' => ['required', Rule::in(self::METODE)],
            'pihak_terkait' => ['nullable', 'string', 'max:150'],
            'nomor_invoice' => ['nullable', 'string', 'max:50'],
        ], ['kategori.in' => __('Kategori ini tidak berlaku untuk transaksi :tipe.', ['tipe' => __($tipe)])], [
            'pihak_terkait' => 'pihak terkait', 'nomor_invoice' => 'nomor invoice',
        ]);
    }

    /** 12 bulan terakhir: total masuk (kolom) vs keluar (garis). */
    private function tren(Collection $semua): array
    {
        $mulai = now()->startOfMonth()->subMonths(11);
        $perBulan = $semua->filter(fn ($r) => $r['waktu']->gte($mulai))->groupBy(fn ($r) => $r['waktu']->format('Y-m'));

        return collect(range(0, 11))->map(function (int $i) use ($mulai, $perBulan): array {
            $bln = $mulai->copy()->addMonths($i);
            $g = $perBulan->get($bln->format('Y-m'), collect());

            return [
                'bulan' => $bln->format('Y-m'),
                'label' => $bln->locale('id')->translatedFormat('M y'),
                'masuk' => $g->where('tipe', ArusKasService::MASUK)->sum('jumlah'),
                'keluar' => $g->where('tipe', ArusKasService::KELUAR)->sum('jumlah'),
            ];
        })->all();
    }

    private function rp(float $n): string
    {
        return 'Rp '.number_format($n, 0, ',', '.');
    }
}
