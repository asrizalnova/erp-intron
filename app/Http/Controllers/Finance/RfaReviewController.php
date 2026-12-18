<?php

declare(strict_types=1);

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Concerns\FilterLaporanFinance;
use App\Http\Requests\Finance\RfaKeputusanRequest;
use App\Http\Requests\Finance\RfaKoreksiRequest;
use App\Http\Resources\RfaResource;
use App\Models\RfaKategoriBiaya;
use App\Models\RfaPengajuan;
use App\Services\ActivityLogger;
use App\Services\RfaNotifier;
use App\Support\Excel;
use App\Support\LampiranPdf;
use App\Support\RfaOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * RFA Review Finance — tahap pertama, pengganti sisi Finance di RFA.gs.
 *
 * Finance memeriksa pengajuan seluruh divisi, lalu ACC atau menolak. Setelah
 * Direktur menyetujui, Finance juga yang menandai dananya sudah ditransfer.
 *
 * "Finance" di sini bukan satu orang yang ditugaskan per pengajuan: siapa pun
 * yang punya hak approve pada menu ini bisa memproses pengajuan mana pun.
 * Itu disengaja, supaya pengajuan tidak menggantung saat satu staf cuti.
 *
 * Pencairan sengaja dipisah dari persetujuan Direktur, karena menyetujui dan
 * mentransfer bisa beda hari, dan LPJ baru boleh diajukan setelah uangnya
 * benar-benar keluar.
 */
class RfaReviewController extends Controller
{
    use FilterLaporanFinance;

    private const MODULE = 'rfa-review';

    public function __construct(
        private readonly ActivityLogger $logger,
        private readonly RfaNotifier $notifier,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $this->filters($request);

        $pengajuan = $this->tersaring($filters)
            ->with(['item' => fn ($q) => $q->orderBy('id'), 'lpj:id,rfa_pengajuan_id,status'])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (RfaPengajuan $r): array => RfaResource::make($r)->resolve());

        return Inertia::render('Finance/Rfa/Review', [
            'pengajuan' => $pengajuan,
            'filters' => $filters,

            // Jumlah yang menunggu tindakan Finance, supaya staf tahu ada
            // pekerjaan tanpa harus menyaring dulu.
            'menunggu' => [
                'periksa' => RfaPengajuan::query()->where('status', RfaOption::MENUNGGU_FINANCE)->count(),
                'cairkan' => RfaPengajuan::query()->where('status', RfaOption::DISETUJUI)->count(),
            ],

            'opsi' => [
                'status' => RfaOption::status(),
                'warna_status' => RfaOption::warnaStatus(),
                'penjelasan_status' => RfaOption::penjelasanStatus(),
                'divisi' => RfaPengajuan::query()->distinct()->orderBy('divisi')
                    ->pluck('divisi')->filter()->values(),
                'kategori' => RfaKategoriBiaya::query()->aktif()->orderBy('nama')->pluck('nama'),
                ...$this->opsiTanggal(RfaPengajuan::query()),
            ],
        ]);
    }

    /**
     * Laporan RFA (PDF) sesuai filter yang sedang dipakai di halaman ini.
     *
     * Halaman pertama tabel + total + kotak TTD dan stempel Finance; halaman
     * berikutnya lampiran bukti. Bukti gambar ditampilkan, bukti berkas lain
     * (PDF/Word/Excel) hanya dicantumkan namanya karena dompdf tidak bisa
     * menempelkan isi berkas tersebut.
     */
    public function ekspor(Request $request): HttpResponse
    {
        $filters = $this->filters($request);

        $data = $this->tersaring($filters)->with('item')->orderBy('created_at')->get();

        $user = $request->user();
        $tanggalCetak = now()->locale('id')->translatedFormat('d F Y');

        $isi = [
            'kop' => $this->kopSurat(),
            'data' => $data,
            'total' => $data->sum(fn (RfaPengajuan $r) => $r->total()),
            'keteranganFilter' => $this->keteranganFilter($filters, 'Semua pengajuan'),
            'pencetak' => $user->name,
            'tanggalCetak' => $tanggalCetak,
        ];

        $laporan = app('dompdf.wrapper')->loadView('laporan.rfa', $isi)->setPaper('a4', 'landscape')->output();

        // Semua bukti (gambar, PDF, maupun berkas lain) ikut sebagai lampiran.
        $lampiran = $data->filter(fn (RfaPengajuan $r) => filled($r->bukti_file_url) && Storage::exists($r->bukti_file_url))
            ->map(fn (RfaPengajuan $r) => [
                'judul' => ($r->form_no ?: 'RFA #'.$r->id).' - '.$r->nama_proyek.' ('.$r->nama_pemohon.', '.$r->divisi.')',
                'nama' => $r->bukti_file_nama ?: basename((string) $r->bukti_file_url),
                'isi' => (string) Storage::get($r->bukti_file_url),
            ])
            ->values()
            ->all();

        if ($lampiran !== []) {
            $laporan = LampiranPdf::gabung($laporan, $lampiran, "LPK INTRON GLOBAL ACADEMY - Laporan RFA    |    Dicetak {$tanggalCetak} oleh {$user->name}");
        }

        $this->logger->log('exported', 'Ekspor laporan RFA ('.$data->count().' pengajuan, '.count($lampiran).' bukti)', self::MODULE);

        return response($laporan, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Laporan_RFA_'.now()->format('Ymd_His').'.pdf"',
        ]);
    }

    /**
     * PDF satu RFA: info, rincian item, riwayat proses, Validasi Akhir,
     * lalu bukti (bila ada) sebagai lampiran.
     */
    public function pdf(Request $request, RfaPengajuan $rfa): HttpResponse
    {
        $rfa->load(['item' => fn ($q) => $q->orderBy('id')]);
        $user = $request->user();
        $tanggalCetak = now()->locale('id')->translatedFormat('d F Y');

        $pdf = app('dompdf.wrapper')->loadView('laporan.rfa-detail', [
            'r' => $rfa,
            'kop' => $this->kopSurat(),
            'pencetak' => $user->name,
            'tanggalCetak' => $tanggalCetak,
        ])->setPaper('a4')->output();

        if (filled($rfa->bukti_file_url) && Storage::exists($rfa->bukti_file_url)) {
            $pdf = LampiranPdf::gabung($pdf, [[
                'judul' => ($rfa->form_no ?: 'RFA #'.$rfa->id).' - '.$rfa->nama_proyek,
                'nama' => $rfa->bukti_file_nama ?: basename((string) $rfa->bukti_file_url),
                'isi' => (string) Storage::get($rfa->bukti_file_url),
            ]], "LPK INTRON GLOBAL ACADEMY - Detail RFA    |    Dicetak {$tanggalCetak} oleh {$user->name}");
        }

        $this->logger->log('exported', "Ekspor PDF RFA {$rfa->form_no}", self::MODULE, $rfa);

        $nama = 'RFA_'.preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) ($rfa->form_no ?: $rfa->id)).'.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$nama.'"',
        ]);
    }

    /**
     * Ekspor Excel sesuai filter halaman: sheet ringkasan RFA + sheet rincian item.
     */
    public function eksporExcel(Request $request): HttpResponse
    {
        $filters = $this->filters($request);
        $data = $this->tersaring($filters)->with(['item' => fn ($q) => $q->orderBy('id')])->orderBy('created_at')->get();
        $keterangan = $this->keteranganFilter($filters, 'Semua pengajuan').' | Diekspor '.now()->locale('id')->translatedFormat('d F Y H:i').' oleh '.$request->user()->name;

        $ringkas = Excel::kepala('LAPORAN RFA', $keterangan, [
            'No', 'Nomor RFA', 'Tgl Diajukan', 'Pemohon', 'Divisi', 'Proyek', 'Kategori',
            'Alasan Pengajuan', 'Bank', 'Nama Rekening', 'No Rekening', 'Status', 'Dicairkan', 'Total (Rp)',
        ]);
        $rincian = Excel::kepala('RINCIAN ITEM RFA', $keterangan, [
            'No', 'Nomor RFA', 'Proyek', 'Pemohon', 'Item', 'Merek/Material', 'Harga Satuan (Rp)', 'Qty', 'Subtotal (Rp)', 'Tgl Penggunaan',
        ]);

        $n = 0;
        foreach ($data as $i => $r) {
            $ringkas[] = [
                $i + 1, Excel::teks($r->form_no), Excel::teks($r->created_at?->format('d/m/Y')),
                Excel::teks($r->nama_pemohon), Excel::teks($r->divisi), Excel::teks($r->nama_proyek),
                Excel::teks($r->kategori_biaya), Excel::teks($r->alasan_pengajuan), Excel::teks($r->bank),
                Excel::teks($r->nama_rekening), Excel::teks($r->nomor_rekening), Excel::teks($r->status),
                Excel::teks($r->tanggal_dicairkan?->format('d/m/Y')), Excel::rupiah($r->total()),
            ];

            foreach ($r->item as $it) {
                $rincian[] = [
                    ++$n, Excel::teks($r->form_no), Excel::teks($r->nama_proyek), Excel::teks($r->nama_pemohon),
                    Excel::teks($it->nama_item), Excel::teks($it->merek_material), Excel::rupiah($it->harga_satuan),
                    $it->qty, Excel::rupiah($it->subtotal()), Excel::teks($it->tanggal_penggunaan?->format('d/m/Y')),
                ];
            }
        }

        $ringkas[] = array_merge(array_fill(0, 12, ''), [Excel::tebal('TOTAL ('.$data->count().' pengajuan)'), Excel::totalRupiah($data->sum(fn (RfaPengajuan $r) => $r->total()))]);

        $this->logger->log('exported', 'Ekspor Excel RFA ('.$data->count().' pengajuan)', self::MODULE);

        return Excel::unduh(['RFA' => $ringkas, 'Rincian Item' => $rincian], 'Laporan_RFA_'.now()->format('Ymd_His').'.xlsx');
    }

    /**
     * ACC: lanjut ke tahap Direktur. Catatan opsional.
     */
    public function acc(RfaKeputusanRequest $request, RfaPengajuan $rfa): RedirectResponse
    {
        if ($rfa->status !== RfaOption::MENUNGGU_FINANCE) {
            return back()->with('error', $this->salahTahap($rfa, RfaOption::MENUNGGU_FINANCE));
        }

        $rfa->update([
            'status' => RfaOption::MENUNGGU_DIREKTUR,
            'tanggal_finance_diproses' => now(),
            'finance_diproses_oleh' => $request->user()->username,
            'catatan_finance' => $request->validated('catatan'),
        ]);

        $this->notifier->perluPersetujuanDirektur($rfa);

        $this->logger->log('approved', "ACC Finance RFA \"{$rfa->nama_proyek}\" ({$rfa->form_no})", self::MODULE, $rfa);

        return back()->with('success', __('RFA ":nama_proyek" di-ACC, lanjut ke tahap Direktur.', ['nama_proyek' => $rfa->nama_proyek]));
    }

    /**
     * Tolak di tahap Finance. Alasan wajib, dan ini berhenti di sini:
     * tidak ada revisi, pemohon mengajukan baru kalau masih perlu.
     */
    public function tolak(RfaKeputusanRequest $request, RfaPengajuan $rfa): RedirectResponse
    {
        if ($rfa->status !== RfaOption::MENUNGGU_FINANCE) {
            return back()->with('error', $this->salahTahap($rfa, RfaOption::MENUNGGU_FINANCE));
        }

        $rfa->update([
            'status' => RfaOption::DITOLAK_FINANCE,
            'tanggal_finance_diproses' => now(),
            'finance_diproses_oleh' => $request->user()->username,
            'catatan_finance' => $request->validated('catatan'),
        ]);

        $this->logger->log('rejected', "Tolak Finance RFA \"{$rfa->nama_proyek}\" ({$rfa->form_no})", self::MODULE, $rfa);

        return back()->with('success', __('RFA ":nama_proyek" ditolak di tahap Finance.', ['nama_proyek' => $rfa->nama_proyek]));
    }

    /**
     * Tandai dana sudah ditransfer.
     *
     * Hanya dari status Disetujui. Catatan opsional, biasanya diisi nomor
     * referensi transfer.
     */
    public function cairkan(RfaKeputusanRequest $request, RfaPengajuan $rfa): RedirectResponse
    {
        if ($rfa->status !== RfaOption::DISETUJUI) {
            return back()->with('error', $this->salahTahap($rfa, RfaOption::DISETUJUI));
        }

        $rfa->update([
            'status' => RfaOption::DANA_DICAIRKAN,
            'tanggal_dicairkan' => now(),
            'dicairkan_oleh' => $request->user()->username,
            'catatan_pencairan' => $request->validated('catatan'),
        ]);

        $this->notifier->danaDicairkan($rfa);

        $this->logger->log('updated', "Cairkan dana RFA \"{$rfa->nama_proyek}\" ({$rfa->form_no})", self::MODULE, $rfa);

        return back()->with('success', __('RFA ":nama_proyek" ditandai dana sudah dicairkan.', ['nama_proyek' => $rfa->nama_proyek]));
    }

    /**
     * Koreksi nomor RFA dan kategori biaya.
     *
     * Sengaja TANPA gerbang status. Dua kolom ini dipakai untuk pelaporan,
     * bukan bagian dari keputusan, jadi salah ketik harus bisa dibetulkan
     * kapan pun termasuk setelah dana cair.
     */
    public function koreksi(RfaKoreksiRequest $request, RfaPengajuan $rfa): RedirectResponse
    {
        $lama = $rfa->form_no;

        $rfa->update($request->validated());

        $this->logger->log(
            'updated',
            "Koreksi RFA {$lama} jadi {$rfa->form_no} / {$rfa->kategori_biaya}",
            self::MODULE,
            $rfa,
        );

        return back()->with('success', __('Nomor dan kategori berhasil diperbarui.'));
    }

    private function salahTahap(RfaPengajuan $rfa, string $diharapkan): string
    {
        return __('Pengajuan ini sudah bukan di tahap :tahap (status sekarang: :status). Mungkin ada orang lain yang memprosesnya lebih dulu. Muat ulang halaman untuk melihat yang terbaru.', [
            'tahap' => __($diharapkan),
            'status' => __($rfa->status),
        ]);
    }

    /** @param  array<string, string>  $filters */
    private function tersaring(array $filters): Builder
    {
        return $this->saring(RfaPengajuan::query(), $filters);
    }
}
