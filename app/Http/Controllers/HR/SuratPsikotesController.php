<?php

declare(strict_types=1);

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Karyawan;
use App\Models\Lead;
use App\Models\PenomoranLog;
use App\Models\SuratHasilPsikotes;
use App\Models\Psikotes;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\PenomoranService;
use App\Services\CalonSiswaNotifier;
use App\Services\SuratBiayaOtomatis;
use App\Support\PsikotesOption;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Surat Undangan Psikotes & Surat Pengumuman Hasil Psikotes, per batch.
 *
 * Nomor diambil dari Penomoran Dokumen (kode DSPM). Mengunduh ulang surat
 * yang sama (jenis + batch + tanggal psikotes) memakai nomor yang sudah
 * terbit, supaya nomor tidak habis tiap kali HR mengunduh ulang.
 *
 * Keluar sebagai unduhan PDF (dompdf); kalau dompdf tidak ada, sebagai halaman
 * siap cetak (Ctrl+P -> Save as PDF), sama seperti Surat Biaya.
 */
class SuratPsikotesController extends Controller
{
    private const KODE_DOKUMEN = 'DSPM';

    public function __construct(
        private readonly PenomoranService $penomoran,
        private readonly ActivityLogger $logger,
        private readonly CalonSiswaNotifier $notifier,
        private readonly SuratBiayaOtomatis $suratBiaya,
    ) {}

    /**
     * Pilihan batch untuk form di halaman Psikotes.
     *
     * @return array<string, mixed>
     */
    public static function pilihan(User $user): array
    {
        $user->loadMissing('jabatan');

        return [
            'undangan' => self::terundang(null)->groupBy('batch')
                ->map(fn ($list, $batch) => ['batch' => $batch, 'peserta' => $list->values()])
                ->values(),
            'pengumuman' => self::lulus(null, null)->groupBy('batch')
                ->map(fn ($list, $batch) => [
                    'batch' => $batch,
                    'peserta' => $list->values(),
                    'tanggal' => $list->pluck('tanggal')->filter()->unique()->sort()->values(),
                ])
                ->values(),
            'penandatangan' => [
                'nama' => $user->name,
                'jabatan' => self::jabatanKaryawan($user) ?? $user->jabatan?->nama ?? '',
            ],
        ];
    }

    public function unduh(Request $request, string $jenis): HttpResponse
    {
        $undangan = $jenis === 'undangan';

        $data = $request->validate([
            'batch' => ['required', 'string', 'max:150'],
            'tanggal_psikotes' => ['required', 'date'],
            'tanggal_surat' => ['required', 'date'],
            'penandatangan' => ['required', 'string', 'max:150'],
            'jabatan' => ['required', 'string', 'max:150'],
            'nomor' => ['nullable', 'string', 'max:50'],
            // Undangan
            'waktu' => [$undangan ? 'required' : 'nullable', 'string', 'max:100'],
            'metode' => [$undangan ? 'required' : 'nullable', 'string', 'max:150'],
            'link' => ['nullable', 'string', 'max:255'],
            // Pengumuman
            'filter_tanggal' => ['nullable', 'date'],
            'tembusan' => ['nullable', 'string', 'max:255'],
        ]);

        $peserta = $undangan
            ? self::terundang($data['batch'])
            : self::lulus($data['batch'], $data['filter_tanggal'] ?? null);

        abort_if($peserta->isEmpty(), 422, __('Tidak ada calon siswa di batch ini untuk dimasukkan ke surat.'));

        $manual = filled($data['nomor'] ?? null);
        $lama = $manual ? null : $this->nomorLama($jenis, $data);
        $nomor = $manual
            ? $data['nomor']
            : ($lama ?? $this->nomor($request->user(), $jenis, $data));

        // Beri tahu Marketing:
        // - Surat Pengumuman: SETIAP kali dicetak, karena daftar yang lulus bisa
        //   berubah dan Marketing perlu tahu versi terbaru.
        // - Surat Undangan: hanya saat PERTAMA kali terbit (nomor DSPM baru);
        //   unduh ulang surat yang sama tidak mengirim email lagi.
        if (! $undangan || (! $manual && $lama === null)) {
            $this->notifier->suratPsikotesTerbit($undangan, $nomor, $data, $peserta, $request->user());
        }

        // Pengumuman kelulusan dicatat (batch + tanggal psikotes), lalu Finance
        // otomatis mendapat draft Surat Biaya untuk siswa-siswa di dalamnya.
        if (! $undangan) {
            $this->catatPengumuman($nomor, $data, $peserta, $request->user());
        }

        $this->logger->log('exported', "Unduh surat {$jenis} psikotes {$data['batch']} ({$nomor})", 'hr');

        $tgl = fn (string $v) => Carbon::parse($v)->locale('id');

        $isi = [
            'undangan' => $undangan,
            'nomor' => $nomor,
            'batch' => $data['batch'],
            'peserta' => $peserta,
            'hariTanggal' => $tgl($data['tanggal_psikotes'])->translatedFormat('l, d F Y'),
            'tanggalSurat' => $tgl($data['tanggal_surat'])->translatedFormat('d F Y'),
            'waktu' => $data['waktu'] ?? null,
            'metode' => $data['metode'] ?? null,
            'link' => $data['link'] ?? null,
            'tembusan' => array_filter(array_map('trim', explode(',', (string) ($data['tembusan'] ?? '')))),
            'penandatangan' => $data['penandatangan'],
            'jabatan' => $data['jabatan'],
            // Kop surat sebagai data URI JPEG: dompdf bisa memuat JPEG tanpa ekstensi GD.
            'kop' => 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents(public_path('images/kop-surat-intron.jpg'))),
        ];

        $namaBerkas = ($undangan ? 'Surat_Undangan_Psikotes_' : 'Surat_Pengumuman_Psikotes_')
            .str_replace('/', '-', $nomor).'.pdf';

        if (! app()->bound('dompdf.wrapper')) {
            return response()->view('surat.psikotes', $isi);
        }

        return app('dompdf.wrapper')->loadView('surat.psikotes', $isi)->setPaper('a4')->download($namaBerkas);
    }

    /**
     * Nomor DSPM; dipakai ulang kalau surat yang sama sudah pernah terbit.
     *
     * @param  array<string, mixed>  $data
     */
    private function nomor(User $user, string $jenis, array $data): string
    {
        return $this->nomorLama($jenis, $data)
            ?? $this->penomoran->terbitkan($user, self::KODE_DOKUMEN, "psikotes-{$jenis}", self::referensi($data));
    }

    /**
     * Simpan/perbarui catatan Surat Pengumuman Hasil Psikotes (satu per batch +
     * tanggal psikotes) dan sinkronkan draft Surat Biaya Finance.
     *
     * @param  array<string, mixed>  $data
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>>  $peserta
     */
    private function catatPengumuman(string $nomor, array $data, $peserta, User $user): void
    {
        SuratHasilPsikotes::query()->updateOrCreate(
            ['batch' => $data['batch'], 'tanggal_psikotes' => Carbon::parse($data['tanggal_psikotes'])->toDateString()],
            [
                'nomor_surat' => $nomor,
                'jumlah_lulus' => $peserta->count(),
                'lead_ids' => $peserta->pluck('lead_id')->filter()->unique()->values()->all(),
                'tanggal_surat' => Carbon::parse($data['tanggal_surat'])->toDateString(),
                'pembuat_username' => $user->username,
                'pembuat_nama' => $user->name,
            ],
        );

        $this->suratBiaya->sinkron();
    }

    /**
     * Nomor surat yang sama (jenis + batch + tanggal psikotes) yang sudah pernah terbit.
     *
     * @param  array<string, mixed>  $data
     */
    private function nomorLama(string $jenis, array $data): ?string
    {
        return PenomoranLog::query()
            ->where('modul', "psikotes-{$jenis}")
            ->where('referensi_id', self::referensi($data))
            ->value('nomor_lengkap');
    }

    /** @param  array<string, mixed>  $data */
    private static function referensi(array $data): string
    {
        return md5($data['batch'].'|'.$data['tanggal_psikotes']);
    }

    /**
     * Jabatan dari Data Karyawan (mis. "HR Generalist Staff"). Akun dan Data
     * Karyawan tidak berelasi, jadi dicocokkan lewat nama lengkap.
     */
    private static function jabatanKaryawan(User $user): ?string
    {
        $norm = fn (?string $v) => mb_strtolower(preg_replace('/\s+/', ' ', trim((string) $v)));
        $nama = $norm($user->name);

        $karyawan = Karyawan::query()
            ->get(['nama_depan', 'nama_belakang', 'jabatan'])
            ->first(fn (Karyawan $k) => $norm($k->nama_depan.' '.$k->nama_belakang) === $nama);

        return $karyawan?->jabatan ?: null;
    }

    /**
     * Calon siswa berstatus Siap Psikotes.
     *
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private static function terundang(?string $batch)
    {
        return Lead::query()
            ->where('status', PsikotesOption::STATUS_ANTRIAN)
            ->when($batch, fn ($q, $b) => $q->where('batch', $b))
            ->orderBy('nama_calon')
            ->get(['nama_calon', 'provinsi', 'kota_kabupaten', 'batch'])
            ->map(fn (Lead $l) => [
                'nama' => $l->nama_calon,
                'daerah' => $l->provinsi ?: ($l->kota_kabupaten ?: '-'),
                'batch' => $l->batch ?: '-',
            ]);
    }

    /**
     * Calon siswa yang hasil psikotesnya Lulus.
     *
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private static function lulus(?string $batch, ?string $tanggal)
    {
        return Psikotes::query()
            ->with('lead:id,batch,provinsi,kota_kabupaten')
            ->where('hasil', PsikotesOption::LULUS)
            ->when($batch, fn ($q, $b) => $q->whereHas('lead', fn ($l) => $l->where('batch', $b)))
            ->when($tanggal, fn ($q, $t) => $q->whereDate('tanggal_psikotes', $t))
            ->orderBy('nama_calon')
            ->get()
            ->map(fn (Psikotes $p) => [
                'lead_id' => $p->lead_id,
                'nama' => $p->nama_calon,
                'daerah' => $p->lead?->provinsi ?: ($p->lead?->kota_kabupaten ?: '-'),
                'batch' => $p->lead?->batch ?: '-',
                'tanggal' => $p->tanggal_psikotes?->format('Y-m-d'),
            ]);
    }
}
