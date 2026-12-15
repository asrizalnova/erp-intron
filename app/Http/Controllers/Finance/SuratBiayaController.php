<?php

declare(strict_types=1);

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\SuratBiayaRequest;
use App\Http\Resources\SuratBiayaResource;
use App\Models\Lead;
use App\Models\SuratBiaya;
use App\Services\ActivityLogger;
use App\Services\PembayaranService;
use App\Services\PenomoranService;
use App\Services\PermissionService;
use App\Services\SuratBiayaOtomatis;
use App\Support\MarketingOption;
use App\Support\SuratBiayaOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Surat Biaya (Finance) — pengganti sisi Finance di SuratBiaya.gs.
 *
 * Finance membuat surat pemberitahuan biaya pelatihan per siswa yang sudah
 * lulus psikotes, menerbitkannya dengan nomor resmi, lalu Marketing
 * menyampaikannya ke siswa.
 *
 * Dua hal yang beda dari portal lama dan disengaja:
 *
 *   1. Surat ini TIDAK menunggu Surat Pengumuman Hasil Psikotes dari HR.
 *      Modul HR itu belum ada di sistem ini, dan menunggunya berarti menu
 *      ini kosong terus. Kolom `surat_psikotes_id` sudah disiapkan untuk
 *      disambungkan nanti.
 *
 *   2. Rincian biaya DIBEKUKAN ke baris surat saat diterbitkan, bukan dibaca
 *      ulang dari setelan biaya. Surat yang sudah dikirim adalah dokumen,
 *      angkanya tidak boleh berubah karena setelan diganti bulan depan.
 */
class SuratBiayaController extends Controller
{
    private const MODULE = 'finance-surat-biaya';

    public function __construct(
        private readonly ActivityLogger $logger,
        private readonly PembayaranService $pembayaran,
        private readonly PenomoranService $penomoran,
        private readonly PermissionService $permissions,
        private readonly SuratBiayaOtomatis $otomatis,
    ) {}

    public function index(Request $request): Response
    {
        // Draft dibuat/diperbarui otomatis untuk semua siswa Lulus Psikotes.
        $this->otomatis->sinkron();

        $filters = [
            'cari' => $request->string('cari')->trim()->value(),
            'status' => $request->string('status')->value(),
            'batch' => $request->string('batch')->value(),
        ];

        $daftar = SuratBiaya::query()
            ->with('lead')
            ->cari($filters['cari'])
            ->when($filters['status'], fn ($q, $v) => $q->where('status', $v))
            ->when($filters['batch'], fn ($q, $v) => $q->where('batch', $v))

            // Draft di atas: itu yang masih perlu dikerjakan Finance.
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [SuratBiayaOption::DRAFT])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (SuratBiaya $s): array => SuratBiayaResource::make($s)->resolve());

        return Inertia::render('Finance/SuratBiaya/Index', [
            'daftar' => $daftar,
            'filters' => $filters,

            'ringkasan' => [
                'draft' => SuratBiaya::query()->where('status', SuratBiayaOption::DRAFT)->count(),
                'terbit' => SuratBiaya::query()->terbit()->count(),
                'belum_dibuat' => $this->siswaBelumBersurat()->count(),
            ],

            // Siswa lulus psikotes yang belum punya surat. Ini daftar kerja
            // Finance, bukan sekadar isian dropdown.
            'calon' => $this->siswaBelumBersurat()
                ->map(fn (Lead $lead): array => [
                    'id' => $lead->id,
                    'nama_calon' => $lead->nama_calon,
                    'batch' => (string) ($lead->batch ?? ''),
                    'skema' => $lead->skema_pembayaran,
                    'label' => $lead->nama_calon.($lead->batch ? " ({$lead->batch})" : ''),
                ])
                ->values(),

            'opsi' => [
                'status' => SuratBiayaOption::status(),
                'warna_status' => SuratBiayaOption::warnaStatus(),
                'penjelasan' => SuratBiayaOption::penjelasanStatus(),
                'bawaan' => SuratBiayaOption::bawaan(),
                'batch' => SuratBiaya::query()->distinct()->pluck('batch')->filter()->sortDesc()->values(),
                'hari_ini' => now()->format('Y-m-d'),
                'setelan_belum_lengkap' => $this->pembayaran->setelanBelumLengkap(),
                'pdf_tersedia' => $this->pdfTersedia(),
            ],
        ]);
    }

    /**
     * Buat draft surat.
     *
     * Rincian biaya diisi dari tangga tagihan siswa saat ini, tapi belum
     * dibekukan: selama masih draft, Finance boleh mengubah isinya dan
     * rinciannya dihitung ulang.
     */
    public function store(SuratBiayaRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $lead = Lead::find($data['lead_id']);

        if ($lead === null) {
            return back()->with('error', 'Data siswa tidak ditemukan.');
        }

        if ($lead->status !== MarketingOption::STATUS_LULUS_PSIKOTES) {
            return back()->with('error', "{$lead->nama_calon} belum berstatus Lulus Psikotes, jadi surat biaya belum bisa dibuat.");
        }

        $sudahAda = SuratBiaya::query()
            ->where('lead_id', $lead->id)
            ->whereIn('status', [SuratBiayaOption::DRAFT, SuratBiayaOption::TERBIT, SuratBiayaOption::TERKIRIM])
            ->first();

        if ($sudahAda !== null) {
            return back()->with(
                'error',
                "{$lead->nama_calon} sudah punya surat biaya (status {$sudahAda->status}). "
                .'Hapus dulu draftnya kalau mau dibuat ulang.',
            );
        }

        $surat = SuratBiaya::create([
            ...$this->isiSurat($data, $lead),

            'lead_id' => $lead->id,

            // Nama dan batch disnapshot: surat adalah dokumen dan harus tetap
            // terbaca atas nama yang tercantum saat diterbitkan.
            'nama_calon' => $lead->nama_calon,
            'batch' => $lead->batch,
            'skema_pembayaran' => $lead->skema_pembayaran,

            'status' => SuratBiayaOption::DRAFT,
            'dibuat_oleh' => $request->user()->username,
            'dibuat_nama' => $request->user()->name,
        ]);

        $this->logger->log(
            'created',
            "Buat draft surat biaya {$lead->nama_calon}",
            self::MODULE,
            $surat,
        );

        return back()->with('success', "Draft surat biaya {$lead->nama_calon} tersimpan. Periksa isinya, lalu terbitkan.");
    }

    /**
     * Ubah draft.
     *
     * Surat yang sudah bernomor tidak bisa diubah. Mengubah isi dokumen yang
     * sudah terbit berarti nomor surat yang sama beredar dengan dua isi
     * berbeda, dan tidak ada cara membuktikan mana yang dipegang siswa.
     */
    public function update(SuratBiayaRequest $request, SuratBiaya $suratBiaya): RedirectResponse
    {
        if (! $suratBiaya->bolehDiubah()) {
            return back()->with(
                'error',
                "Surat {$suratBiaya->nomor_surat} sudah terbit, isinya tidak bisa diubah lagi. "
                .'Kalau ada yang salah, buat surat pengganti dan catat pembatalannya.',
            );
        }

        $lead = $suratBiaya->lead;

        if ($lead === null) {
            return back()->with('error', 'Data siswa untuk surat ini sudah tidak ada.');
        }

        // Setelah diubah Finance, draft bukan lagi "milik sistem", jadi rekening &
        // penandatangannya tidak ditimpa lagi oleh nilai bawaan (lihat SuratBiayaOtomatis).
        $suratBiaya->update([
            ...$this->isiSurat($request->validated(), $lead),
            'dibuat_oleh' => $request->user()->username,
            'dibuat_nama' => $request->user()->name,
        ]);

        $this->logger->log(
            'updated',
            "Ubah draft surat biaya {$suratBiaya->nama_calon}",
            self::MODULE,
            $suratBiaya,
        );

        return back()->with('success', 'Draft surat biaya diperbarui.');
    }

    /**
     * Terbitkan surat: nomor resmi keluar dan isinya dibekukan.
     *
     * Penomoran dan perubahan status dibungkus satu transaksi. Nomor yang
     * sudah terbit tapi tidak menempel ke surat mana pun akan membuat urutan
     * nomor berlubang tanpa penjelasan.
     */
    public function terbitkan(Request $request, SuratBiaya $suratBiaya): RedirectResponse
    {
        if (! $suratBiaya->draft()) {
            return back()->with('error', "Surat ini sudah terbit dengan nomor {$suratBiaya->nomor_surat}.");
        }

        if ($suratBiaya->rincian() === []) {
            return back()->with('error', 'Rincian biaya surat ini kosong. Periksa setelan biaya dan skema pembayaran siswa dulu.');
        }

        try {
            DB::transaction(function () use ($suratBiaya, $request): void {
                // Kalau signature PenomoranService di project kamu berbeda,
                // ini satu-satunya baris yang perlu disesuaikan.
                $nomor = $this->penomoran->terbitkan(
                    $request->user(),
                    SuratBiayaOption::KODE_DOKUMEN,
                    self::MODULE,
                    $suratBiaya->id,
                );

                $suratBiaya->update([
                    'nomor_surat' => $nomor,
                    'status' => SuratBiayaOption::TERBIT,
                    'terbit_oleh' => $request->user()->username,
                    'terbit_nama' => $request->user()->name,
                    'tanggal_terbit' => now(),
                ]);
            });
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Nomor surat gagal diterbitkan, jadi suratnya dibiarkan tetap draft. Coba lagi.');
        }

        $this->logger->log(
            'approved',
            "Terbitkan surat biaya {$suratBiaya->nomor_surat} untuk {$suratBiaya->nama_calon}",
            self::MODULE,
            $suratBiaya,
        );

        return back()->with('success', "Surat terbit dengan nomor {$suratBiaya->fresh()->nomor_surat}. Marketing sudah bisa mengunduhnya.");
    }

    /**
     * Hapus draft.
     *
     * Hanya draft. Surat yang sudah bernomor adalah dokumen resmi yang
     * mungkin sudah dipegang siswa, dan menghapusnya menghilangkan jejak
     * nomor yang sudah beredar.
     */
    public function destroy(SuratBiaya $suratBiaya): RedirectResponse
    {
        if (! $suratBiaya->draft()) {
            return back()->with('error', 'Hanya draft yang bisa dihapus. Surat yang sudah bernomor harus tetap tercatat.');
        }

        $nama = $suratBiaya->nama_calon;

        $this->logger->log('deleted', "Hapus draft surat biaya {$nama}", self::MODULE, $suratBiaya);

        $suratBiaya->delete();

        return back()->with('success', "Draft surat biaya {$nama} dihapus.");
    }

    /**
     * Cetak surat.
     *
     * Kalau barryvdh/laravel-dompdf terpasang, keluar sebagai PDF. Kalau
     * belum, keluar sebagai halaman siap cetak yang bisa disimpan jadi PDF
     * lewat Ctrl+P di browser. Dibuat begitu supaya menu ini langsung bisa
     * dipakai tanpa menunggu composer require.
     *
     * Finance dan Marketing sama-sama boleh mencetak: Finance untuk arsip,
     * Marketing untuk disampaikan ke siswa.
     */
    public function cetak(Request $request, SuratBiaya $suratBiaya): HttpResponse
    {
        $boleh = $this->permissions->allows($request->user(), self::MODULE, 'view')
            || $this->permissions->allows($request->user(), 'marketing-surat-biaya', 'view');

        abort_unless($boleh, 403, 'Anda tidak berhak membuka surat ini.');

        abort_unless(
            $suratBiaya->bolehDicetak(),
            403,
            'Surat ini masih draft dan belum bernomor, jadi belum bisa dicetak.',
        );

        $data = [
            'surat' => $suratBiaya,
            // Data URI supaya dompdf memuat kop tanpa akses jaringan/berkas.
            'kop' => 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents(public_path('images/kop-surat-intron-surat.jpg'))),
        ];

        if (! $this->pdfTersedia()) {
            // Halaman biasa; browser yang mencetaknya.
            return response()->view('surat.biaya', $data);
        }

        /** @var mixed $pdf */
        $pdf = app('dompdf.wrapper');

        $pdf->loadView('surat.biaya', $data)->setPaper('a4');

        // ?unduh=1 (tombol Ekspor PDF Finance) langsung mengunduh berkas;
        // tanpa itu dibuka di tab browser (tombol Buka Surat Marketing).
        return $request->boolean('unduh')
            ? $pdf->download($suratBiaya->namaBerkas())
            : $pdf->stream($suratBiaya->namaBerkas());
    }

    /*
    |--------------------------------------------------------------------------
    | Internal
    |--------------------------------------------------------------------------
    */

    /**
     * Isi surat dari input Finance, dengan rincian biaya dihitung dari tangga
     * tagihan siswa.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function isiSurat(array $data, Lead $lead): array
    {
        $bawaan = SuratBiayaOption::bawaan();

        return [
            'tanggal_surat' => $data['tanggal_surat'],
            'batas_bayar' => $data['batas_bayar'] ?? null,
            'catatan' => $data['catatan'] ?? null,

            'bank' => $data['bank'] ?: $bawaan['bank'],
            'nomor_rekening' => $data['nomor_rekening'] ?: $bawaan['nomor_rekening'],
            'nama_rekening' => $data['nama_rekening'] ?: $bawaan['nama_rekening'],

            'penandatangan_nama' => $data['penandatangan_nama'] ?: $bawaan['penandatangan_nama'],
            'penandatangan_jabatan' => $data['penandatangan_jabatan'] ?: $bawaan['penandatangan_jabatan'],
            'tembusan' => $data['tembusan'] ?? $bawaan['tembusan'],

            ...$this->otomatis->rincian($lead),
        ];
    }

    /**
     * Siswa lulus psikotes yang belum punya surat biaya sama sekali.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Lead>
     */
    private function siswaBelumBersurat()
    {
        return Lead::query()
            ->where('status', MarketingOption::STATUS_LULUS_PSIKOTES)
            ->whereNotExists(function ($q): void {
                $q->selectRaw('1')
                    ->from('finance_surat_biaya')
                    ->whereColumn('finance_surat_biaya.lead_id', 'marketing_leads.id');
            })
            ->orderByDesc('batch')
            ->orderBy('nama_calon')
            ->get();
    }

    private function pdfTersedia(): bool
    {
        return class_exists(\Barryvdh\DomPDF\ServiceProvider::class);
    }
}