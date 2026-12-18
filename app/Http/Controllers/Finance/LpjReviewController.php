<?php

declare(strict_types=1);

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Concerns\FilterLaporanFinance;
use App\Http\Requests\Finance\LpjKeputusanRequest;
use App\Http\Resources\LpjResource;
use App\Models\LpjLaporan;
use App\Services\ActivityLogger;
use App\Services\RfaNotifier;
use App\Support\Excel;
use App\Support\LampiranPdf;
use App\Support\LpjOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * LPJ Review Finance — satu tahap, pengganti sisi Finance di Lpj.gs.
 *
 * Tidak ada tahap Direktur di sini. Direktur sudah memutuskan boleh atau
 * tidaknya dana keluar waktu RFA; yang diperiksa sekarang cuma apakah
 * penggunaannya wajar dan buktinya ada, dan itu pekerjaan Finance.
 *
 * Menolak BUKAN akhir, beda dari RFA. Laporan yang ditolak dikembalikan ke
 * pelapor untuk direvisi lalu diajukan ulang, supaya satu RFA tetap punya
 * satu jejak pertanggungjawaban, bukan tumpukan laporan baru.
 */
class LpjReviewController extends Controller
{
    use FilterLaporanFinance;

    private const MODULE = 'lpj-review';

    public function __construct(
        private readonly ActivityLogger $logger,
        private readonly RfaNotifier $notifier,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $this->filters($request);

        $laporan = $this->tersaring($filters)
            ->with(['item' => fn ($q) => $q->orderBy('id'), 'rfa.item'])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (LpjLaporan $l): array => LpjResource::make($l)->resolve());

        return Inertia::render('Finance/Lpj/Review', [
            'laporan' => $laporan,
            'filters' => $filters,

            'menunggu' => LpjLaporan::query()->where('status', LpjOption::MENUNGGU_REVIEW)->count(),

            'opsi' => [
                'status' => LpjOption::status(),
                'warna_status' => LpjOption::warnaStatus(),
                'jenis' => LpjOption::jenis(),
                'divisi' => LpjLaporan::query()->distinct()->orderBy('divisi')
                    ->pluck('divisi')->filter()->values(),
                ...$this->opsiTanggal(LpjLaporan::query()),
            ],
        ]);
    }

    /**
     * Ekspor Excel sesuai filter halaman: sheet ringkasan LPJ + sheet rincian baris.
     */
    public function eksporExcel(Request $request): HttpResponse
    {
        $filters = $this->filters($request);
        $data = $this->tersaring($filters)->with(['item' => fn ($q) => $q->orderBy('id'), 'rfa.item'])->orderBy('created_at')->get();

        $keterangan = $this->keteranganFilter($filters, 'Semua laporan').' | Diekspor '.now()->locale('id')->translatedFormat('d F Y H:i').' oleh '.$request->user()->name;

        $ringkas = Excel::kepala('LAPORAN LPJ', $keterangan, [
            'No', 'Nomor RFA', 'Proyek', 'Pelapor', 'Divisi', 'Tgl Diajukan', 'Status',
            'Dana Cair (Rp)', 'Pengeluaran (Rp)', 'Pengembalian (Rp)', 'Selisih (Rp)', 'Diproses Finance', 'Catatan Finance',
        ]);
        $rincian = Excel::kepala('RINCIAN LPJ', $keterangan, [
            'No', 'Nomor RFA', 'Pelapor', 'Jenis', 'Keterangan', 'Nominal (Rp)', 'Tgl Penggunaan', 'No Invoice', 'Bukti',
        ]);

        $n = 0;
        $total = ['cair' => 0.0, 'keluar' => 0.0, 'kembali' => 0.0];
        foreach ($data as $i => $l) {
            $cair = $l->rfa ? $l->rfa->total() : 0.0;
            $keluar = $l->totalPengeluaran();
            $kembali = $l->totalPengembalian();
            $total['cair'] += $cair;
            $total['keluar'] += $keluar;
            $total['kembali'] += $kembali;

            $ringkas[] = [
                $i + 1, Excel::teks($l->rfa?->form_no), Excel::teks($l->rfa?->nama_proyek), Excel::teks($l->nama_pelapor),
                Excel::teks($l->divisi), Excel::teks($l->created_at?->format('d/m/Y')), Excel::teks($l->status),
                Excel::rupiah($cair), Excel::rupiah($keluar), Excel::rupiah($kembali), Excel::rupiah($cair - $keluar - $kembali),
                Excel::teks(trim(($l->finance_diproses_oleh ?? '').' '.($l->tanggal_finance_diproses?->format('d/m/Y') ?? ''))),
                Excel::teks($l->catatan_finance),
            ];

            foreach ($l->item as $it) {
                $rincian[] = [
                    ++$n, Excel::teks($l->rfa?->form_no), Excel::teks($l->nama_pelapor), Excel::teks($it->jenis),
                    Excel::teks($it->keterangan), Excel::rupiah($it->nominal), Excel::teks($it->tanggal_penggunaan?->format('d/m/Y')),
                    Excel::teks($it->nomor_invoice), Excel::teks($it->namaBukti()),
                ];
            }
        }

        $ringkas[] = array_merge(array_fill(0, 6, ''), [
            Excel::tebal('TOTAL ('.$data->count().' laporan)'),
            Excel::totalRupiah($total['cair']), Excel::totalRupiah($total['keluar']), Excel::totalRupiah($total['kembali']),
            Excel::totalRupiah($total['cair'] - $total['keluar'] - $total['kembali']),
        ]);

        $this->logger->log('exported', 'Ekspor Excel LPJ ('.$data->count().' laporan)', self::MODULE);

        return Excel::unduh(['LPJ' => $ringkas, 'Rincian' => $rincian], 'Laporan_LPJ_'.now()->format('Ymd_His').'.xlsx');
    }

    /**
     * Laporan LPJ (PDF) sesuai filter halaman: tabel ringkas + total + Validasi
     * Akhir, lalu seluruh bukti baris LPJ sebagai lampiran.
     */
    public function ekspor(Request $request): HttpResponse
    {
        $filters = $this->filters($request);
        $data = $this->tersaring($filters)->with(['item' => fn ($q) => $q->orderBy('id'), 'rfa.item'])->orderBy('created_at')->get();

        $baris = $data->map(fn (LpjLaporan $l) => $this->ringkasan($l));

        $pdf = app('dompdf.wrapper')->loadView('laporan.lpj', [
            'kop' => $this->kopSurat(),
            'baris' => $baris,
            'total' => [
                'cair' => $baris->sum('cair'),
                'keluar' => $baris->sum('keluar'),
                'kembali' => $baris->sum('kembali'),
                'selisih' => $baris->sum('selisih'),
            ],
            'keteranganFilter' => $this->keteranganFilter($filters, 'Semua laporan'),
            ...$this->pencetak($request),
        ])->setPaper('a4', 'landscape')->output();

        $lampiran = $data->flatMap(fn (LpjLaporan $l) => $this->lampiran($l))->values()->all();
        $pdf = $this->gabungLampiran($pdf, $lampiran, 'Laporan LPJ', $request);

        $this->logger->log('exported', 'Ekspor PDF LPJ ('.$data->count().' laporan, '.count($lampiran).' bukti)', self::MODULE);

        return $this->unduhPdf($pdf, 'Laporan_LPJ_'.now()->format('Ymd_His').'.pdf');
    }

    /**
     * PDF satu LPJ: info, rincian baris, ringkasan dana, riwayat, Validasi
     * Akhir, lalu bukti tiap baris sebagai lampiran.
     */
    public function pdf(Request $request, LpjLaporan $lpj): HttpResponse
    {
        $pdf = $this->susunPdf($lpj, $request->user()->name);

        $nomor = $lpj->rfa?->form_no ?: 'LPJ-'.$lpj->id;
        $this->logger->log('exported', "Ekspor PDF LPJ {$nomor}", self::MODULE, $lpj);

        return $this->unduhPdf($pdf, $this->namaPdf($lpj));
    }

    /**
     * PDF detail LPJ beserta bukti-buktinya. Dipakai tombol Ekspor PDF dan
     * lampiran email ke Direktur saat LPJ disetujui.
     */
    private function susunPdf(LpjLaporan $lpj, string $namaPencetak): string
    {
        $lpj->load(['item' => fn ($q) => $q->orderBy('id'), 'rfa.item']);
        $tanggal = now()->locale('id')->translatedFormat('d F Y');

        $pdf = app('dompdf.wrapper')->loadView('laporan.lpj-detail', [
            'kop' => $this->kopSurat(),
            'l' => $lpj,
            'ringkas' => $this->ringkasan($lpj),
            'pencetak' => $namaPencetak,
            'tanggalCetak' => $tanggal,
        ])->setPaper('a4')->output();

        $lampiran = $this->lampiran($lpj)->all();

        return $lampiran === []
            ? $pdf
            : LampiranPdf::gabung($pdf, $lampiran, "LPK INTRON GLOBAL ACADEMY - Detail LPJ    |    Dicetak {$tanggal} oleh {$namaPencetak}");
    }

    private function namaPdf(LpjLaporan $lpj): string
    {
        return 'LPJ_'.preg_replace('/[^A-Za-z0-9_-]+/', '-', $lpj->rfa?->form_no ?: 'LPJ-'.$lpj->id).'.pdf';
    }

    /** @param  array<string, string>  $filters */
    private function tersaring(array $filters): Builder
    {
        return $this->saring(LpjLaporan::query(), $filters);
    }

    /** @return array<string, mixed> */
    private function ringkasan(LpjLaporan $l): array
    {
        $cair = $l->rfa ? $l->rfa->total() : 0.0;
        $keluar = $l->totalPengeluaran();
        $kembali = $l->totalPengembalian();

        return [
            'lpj' => $l,
            'cair' => $cair,
            'keluar' => $keluar,
            'kembali' => $kembali,
            'selisih' => $cair - $keluar - $kembali,
        ];
    }

    /** Bukti tiap baris LPJ yang berkasnya masih ada. */
    private function lampiran(LpjLaporan $l): Collection
    {
        $nomor = $l->rfa?->form_no ?: 'LPJ #'.$l->id;

        return $l->item
            ->filter(fn ($it) => $it->punyaBukti() && Storage::exists($it->bukti_file_url))
            ->map(fn ($it) => [
                'judul' => $nomor.' - '.$it->jenis.': '.$it->keterangan.' (Rp '.number_format((float) $it->nominal, 0, ',', '.').')',
                'nama' => (string) $it->namaBukti(),
                'isi' => (string) Storage::get($it->bukti_file_url),
            ])
            ->values();
    }

    /** @return array{pencetak: string, tanggalCetak: string} */
    private function pencetak(Request $request): array
    {
        return [
            'pencetak' => $request->user()->name,
            'tanggalCetak' => now()->locale('id')->translatedFormat('d F Y'),
        ];
    }

    private function gabungLampiran(string $pdf, array $lampiran, string $judul, Request $request): string
    {
        if ($lampiran === []) {
            return $pdf;
        }

        ['pencetak' => $nama, 'tanggalCetak' => $tgl] = $this->pencetak($request);

        return LampiranPdf::gabung($pdf, $lampiran, "LPK INTRON GLOBAL ACADEMY - {$judul}    |    Dicetak {$tgl} oleh {$nama}");
    }

    private function unduhPdf(string $pdf, string $nama): HttpResponse
    {
        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$nama.'"',
        ]);
    }

    /**
     * Setujui laporan. Catatan opsional.
     */
    public function acc(LpjKeputusanRequest $request, LpjLaporan $lpj): RedirectResponse
    {
        if ($lpj->status !== LpjOption::MENUNGGU_REVIEW) {
            return back()->with('error', $this->salahTahap($lpj));
        }

        $lpj->update([
            'status' => LpjOption::DISETUJUI,
            'tanggal_finance_diproses' => now(),
            'finance_diproses_oleh' => $request->user()->username,

            // Kolom ini NOT NULL, jadi catatan kosong disimpan sebagai
            // string kosong, bukan null.
            'catatan_finance' => $request->validated('catatan') ?? '',
        ]);

        $pencetak = $request->user()->name;
        $this->notifier->lpjDisetujui($lpj, fn (): array => [$this->namaPdf($lpj) => $this->susunPdf($lpj, $pencetak)]);

        $this->logger->log('approved', "ACC LPJ #{$lpj->id} ({$lpj->nama_pelapor})", self::MODULE, $lpj);

        return back()->with('success', __('LPJ :nama_pelapor disetujui.', ['nama_pelapor' => $lpj->nama_pelapor]));
    }

    /**
     * Kembalikan laporan untuk direvisi. Alasan wajib.
     *
     * Disebut "tolak" mengikuti istilah lama, tapi efeknya mengembalikan:
     * pelapor memperbaiki laporan yang sama lalu mengirimnya lagi.
     */
    public function tolak(LpjKeputusanRequest $request, LpjLaporan $lpj): RedirectResponse
    {
        if ($lpj->status !== LpjOption::MENUNGGU_REVIEW) {
            return back()->with('error', $this->salahTahap($lpj));
        }

        $lpj->update([
            'status' => LpjOption::DITOLAK_FINANCE,
            'tanggal_finance_diproses' => now(),
            'finance_diproses_oleh' => $request->user()->username,
            'catatan_finance' => $request->validated('catatan'),
        ]);

        $this->logger->log('rejected', "Tolak LPJ #{$lpj->id} ({$lpj->nama_pelapor})", self::MODULE, $lpj);

        return back()->with('success', __('LPJ :nama_pelapor dikembalikan untuk direvisi.', ['nama_pelapor' => $lpj->nama_pelapor]));
    }

    private function salahTahap(LpjLaporan $lpj): string
    {
        return __('Laporan ini sudah bukan di tahap :tahap (status sekarang: :status). Mungkin ada orang lain yang memprosesnya lebih dulu. Muat ulang halaman untuk melihat yang terbaru.', [
            'tahap' => __(LpjOption::MENUNGGU_REVIEW),
            'status' => __($lpj->status),
        ]);
    }
}