<?php

declare(strict_types=1);

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Marketing\TandaJadiRequest;
use App\Models\Lead;
use App\Models\TandaJadi;
use App\Services\ActivityLogger;
use App\Services\CalonSiswaNotifier;
use App\Services\PembayaranService;
use App\Services\PermissionService;
use App\Support\MarketingOption;
use App\Support\PembayaranOption;
use App\Support\FilePreview;
use App\Support\TandaJadiOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Tanda Jadi (Marketing) — pengganti sisi Marketing di TandaJadi.gs.
 *
 * Marketing menginput bukti transfer Tanda Jadi siswa yang sudah lulus
 * psikotes, lalu Finance memverifikasi nominal dan buktinya.
 *
 * Yang penting dipahami: begitu disimpan, uangnya LANGSUNG masuk ledger
 * pembayaran, sebelum diverifikasi. Itu disengaja dan dibawa dari portal
 * lama. Gerbang Administrasi dan Akademik terbuka berdasarkan ledger, dan
 * menahannya sampai Finance sempat memeriksa akan menghambat siswa yang sudah
 * benar-benar membayar. Penolakan Finance membatalkan baris ledgernya.
 */
class TandaJadiController extends Controller
{
    private const MODULE = 'marketing-tanda-jadi';

    private const FOLDER = 'tanda-jadi-bukti';

    public function __construct(
        private readonly ActivityLogger $logger,
        private readonly PembayaranService $pembayaran,
        private readonly PermissionService $permissions,
        private readonly CalonSiswaNotifier $notifier,
    ) {}

    public function index(Request $request): Response
    {
        $filters = [
            'cari' => $request->string('cari')->trim()->value(),
            'status' => $request->string('status')->value(),
            'batch' => $request->string('batch')->value(),
        ];

        $setelan = $this->pembayaran->setelan();

        [$leads, $semua] = $this->semuaBaris($setelan);

        $baris = $semua
            ->when($filters['cari'], fn ($c, $v) => $c->filter(
                fn (array $b): bool => str_contains(mb_strtolower($b['nama_calon'].' '.$b['batch']), mb_strtolower($v)),
            ))
            ->when($filters['status'], fn ($c, $v) => $c->where('status_siswa', $v))
            ->when($filters['batch'], fn ($c, $v) => $c->where('batch', $v))
            // Yang perlu dikerjakan di atas, lalu batch terbaru dulu, lalu
            // nama. Dibandingkan sekaligus supaya urutannya stabil.
            ->sort(fn (array $a, array $b): int => [$a['urutan'], $b['batch'], $a['nama_calon']]
                <=> [$b['urutan'], $a['batch'], $b['nama_calon']])
            ->values();

        return Inertia::render('Marketing/TandaJadi/Index', [
            'baris' => $baris,
            'filters' => $filters,

            'ringkasan' => [
                'perlu_input' => $baris->whereIn('status_siswa', [TandaJadiOption::SISWA_BELUM, TandaJadiOption::SISWA_DITOLAK])->count(),
                'menunggu' => $baris->where('status_siswa', TandaJadiOption::SISWA_MENUNGGU)->count(),
                'nominal_tanda_jadi' => $setelan[PembayaranOption::KUNCI_TANDA_JADI],
            ],

            'opsi' => [
                'status' => array_keys(TandaJadiOption::urutanSiswa()),
                'warna_status' => TandaJadiOption::warnaStatus(),
                'penjelasan' => TandaJadiOption::penjelasanSiswa(),
                'batch' => $leads->pluck('batch')->filter()->unique()->sortDesc()->values(),
                'maks_bukti_mb' => (int) (TandaJadiOption::MAKS_BUKTI_KB / 1024),
                'setelan_belum_lengkap' => $this->pembayaran->setelanBelumLengkap(),
                'hari_ini' => now()->format('Y-m-d'),
            ],
        ]);
    }

    /**
     * Simpan input Tanda Jadi beserta buktinya.
     *
     * Baris ledger dan baris tanda jadi ditulis dalam satu transaksi: input
     * tanpa ledger akan membuat siswa terlihat sudah bayar padahal uangnya
     * tidak tercatat, dan ledger tanpa input akan membuat Finance tidak punya
     * bukti untuk diperiksa.
     */
    public function store(TandaJadiRequest $request, Lead $lead): RedirectResponse
    {
        if ($lead->status !== MarketingOption::STATUS_LULUS_PSIKOTES) {
            return back()->with('error', "{$lead->nama_calon} belum berstatus Lulus Psikotes, jadi Tanda Jadi belum bisa diinput.");
        }

        $terakhir = TandaJadi::query()->where('lead_id', $lead->id)->orderByDesc('id')->first();

        if ($terakhir?->menunggu()) {
            return back()->with('error', 'Input sebelumnya masih menunggu verifikasi Finance.');
        }

        if ($terakhir !== null && $terakhir->status === TandaJadiOption::TERVERIFIKASI) {
            return back()->with('error', 'Tanda Jadi siswa ini sudah terverifikasi.');
        }

        $data = $request->validated();
        $nominal = (float) $data['jumlah'];
        $berkas = $request->file('bukti');

        try {
            $tandaJadi = DB::transaction(function () use ($lead, $nominal, $data, $berkas, $request): TandaJadi {
                $ids = $this->pembayaran->catat(
                    $lead,
                    $nominal,
                    'Diinput Marketing, menunggu verifikasi Finance',
                    $request->user()->username,
                );

                $tandaJadi = TandaJadi::create([
                    'lead_id' => $lead->id,

                    // Nama dan batch disnapshot: baris ini jadi catatan
                    // keuangan dan harus tetap terbaca apa adanya walaupun
                    // data siswanya berubah belakangan.
                    'nama_calon' => $lead->nama_calon,
                    'batch' => $lead->batch,

                    'jumlah_diajukan' => $nominal,
                    'jumlah' => $nominal,
                    'tanggal_transfer' => $data['tanggal_transfer'],
                    'diinput_oleh' => $request->user()->username,
                    'diinput_nama' => $request->user()->name,
                    'status' => TandaJadiOption::MENUNGGU,
                    'pembayaran_ids' => implode(',', $ids),
                ]);

                // Berkas disimpan setelah barisnya ada, karena foldernya
                // memakai id baris supaya bukti tiap input tidak tercampur.
                $nama = Str::ulid().'.'.$berkas->getClientOriginalExtension();
                $berkas->storeAs(self::FOLDER.'/'.$tandaJadi->id, $nama);

                $tandaJadi->update([
                    'bukti_file_id' => $nama,
                    'nama_file_bukti' => $berkas->getClientOriginalName(),
                ]);

                return $tandaJadi;
            });
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->notifier->tandaJadiDiinput($tandaJadi);

        $this->logger->log(
            'created',
            "Input Tanda Jadi {$lead->nama_calon} sebesar ".number_format($nominal, 0, ',', '.'),
            self::MODULE,
            $tandaJadi,
        );

        return back()->with(
            'success',
            "Tanda Jadi {$lead->nama_calon} tersimpan dan menunggu verifikasi Finance.",
        );
    }

    /**
     * Ubah input yang belum diproses Finance.
     *
     * Kalau nominal berubah, baris ledger lama dibatalkan lalu dicatat ulang,
     * sama seperti koreksi Finance, supaya pecahan per tahap tetap benar.
     */
    public function update(TandaJadiRequest $request, TandaJadi $tandaJadi): RedirectResponse
    {
        if (! $tandaJadi->menunggu()) {
            return back()->with('error', __('Input ini sudah diproses Finance, jadi tidak bisa diubah atau dihapus lagi.'));
        }

        $lead = $tandaJadi->lead;

        if ($lead === null) {
            return back()->with('error', __('Data siswa untuk input ini sudah tidak ada.'));
        }

        $data = $request->validated();
        $nominal = (float) $data['jumlah'];
        $berkas = $request->file('bukti');
        $buktiLama = $tandaJadi->pathBukti();

        try {
            DB::transaction(function () use ($tandaJadi, $lead, $nominal, $data, $berkas, $request): void {
                if (abs($nominal - (float) $tandaJadi->jumlah) >= 0.01) {
                    $this->pembayaran->batalkan($tandaJadi->pembayaranIds());
                    $tandaJadi->setPembayaranIds($this->pembayaran->catat(
                        $lead,
                        $nominal,
                        'Diinput Marketing, menunggu verifikasi Finance',
                        $request->user()->username,
                    ));
                }

                $tandaJadi->fill([
                    'jumlah_diajukan' => $nominal,
                    'jumlah' => $nominal,
                    'tanggal_transfer' => $data['tanggal_transfer'],
                ]);

                if ($berkas !== null) {
                    $nama = Str::ulid().'.'.$berkas->getClientOriginalExtension();
                    $berkas->storeAs(self::FOLDER.'/'.$tandaJadi->id, $nama);

                    $tandaJadi->bukti_file_id = $nama;
                    $tandaJadi->nama_file_bukti = $berkas->getClientOriginalName();
                }

                $tandaJadi->save();
            });
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        // Bukti lama dihapus setelah transaksi berhasil, supaya kegagalan tidak menghilangkan bukti.
        if ($berkas !== null && $buktiLama !== null && $buktiLama !== $tandaJadi->pathBukti()) {
            Storage::delete($buktiLama);
        }

        $this->logger->log(
            'updated',
            "Ubah input Tanda Jadi {$tandaJadi->nama_calon} jadi ".number_format($nominal, 0, ',', '.'),
            self::MODULE,
            $tandaJadi,
        );

        return back()->with('success', __('Input Tanda Jadi :nama diperbarui.', ['nama' => $tandaJadi->nama_calon]));
    }

    /**
     * Hapus input yang belum diproses Finance, beserta baris ledger dan buktinya.
     */
    public function destroy(TandaJadi $tandaJadi): RedirectResponse
    {
        if (! $tandaJadi->menunggu()) {
            return back()->with('error', __('Input ini sudah diproses Finance, jadi tidak bisa diubah atau dihapus lagi.'));
        }

        DB::transaction(function () use ($tandaJadi): void {
            $this->pembayaran->batalkan($tandaJadi->pembayaranIds());
            $tandaJadi->delete();
        });

        Storage::deleteDirectory(self::FOLDER.'/'.$tandaJadi->id);

        $this->logger->log('deleted', "Hapus input Tanda Jadi {$tandaJadi->nama_calon}", self::MODULE, $tandaJadi);

        return back()->with('success', __('Input Tanda Jadi :nama dihapus.', ['nama' => $tandaJadi->nama_calon]));
    }

    /**
     * Unduh bukti transfer.
     *
     * Marketing dan Finance sama-sama boleh membukanya: Marketing untuk
     * memastikan yang diunggah benar, Finance untuk memverifikasi.
     */
    public function bukti(Request $request, TandaJadi $tandaJadi): HttpResponse
    {
        $boleh = $this->permissions->allows($request->user(), self::MODULE, 'view')
            || $this->permissions->allows($request->user(), 'finance-tanda-jadi', 'view');

        abort_unless($boleh, 403, 'Anda tidak berhak membuka bukti ini.');

        $path = $tandaJadi->pathBukti();

        abort_if($path === null, 404, 'Bukti belum diunggah.');

        // Data impor portal lama menyimpan tautan Google Drive, bukan berkas.
        if (FilePreview::tautan($path)) {
            return redirect()->away($path);
        }
        abort_unless(Storage::exists($path), 404, 'Berkas bukti tidak ditemukan di penyimpanan.');

        // Foto/PDF dibuka di tab browser (inline), bukan diunduh.
        return FilePreview::response($path, $tandaJadi->nama_file_bukti ?: basename($path));
    }

    /**
     * Jumlah siswa yang Tanda Jadi-nya perlu diinput Marketing (belum diinput
     * atau ditolak Finance). Dipakai titik notifikasi menu di sidebar, jadi
     * hitungannya sama persis dengan kartu "Perlu input" di halaman ini.
     */
    public function jumlahPerluInput(): int
    {
        return $this->semuaBaris($this->pembayaran->setelan())[1]
            ->whereIn('status_siswa', [TandaJadiOption::SISWA_BELUM, TandaJadiOption::SISWA_DITOLAK])
            ->count();
    }

    /**
     * Semua siswa Lulus Psikotes beserta status Tanda Jadi-nya (tanpa filter).
     *
     * @param  array<string, float>  $setelan
     * @return array{0: \Illuminate\Support\Collection<int, Lead>, 1: \Illuminate\Support\Collection<int, array<string, mixed>>}
     */
    private function semuaBaris(array $setelan): array
    {
        // Hanya siswa yang sudah lulus psikotes. Sebelum itu belum ada yang
        // perlu dibayar, dan menampilkannya cuma menambah kebisingan.
        $leads = Lead::query()
            ->where('status', MarketingOption::STATUS_LULUS_PSIKOTES)
            ->orderByDesc('batch')
            ->orderBy('nama_calon')
            ->get();

        $totalDibayar = $this->pembayaran->totalDibayarBanyak($leads->pluck('id')->all());

        // Input TERAKHIR per siswa. Siswa bisa punya beberapa input kalau yang
        // sebelumnya ditolak, dan yang menentukan statusnya adalah yang
        // terbaru.
        $terakhir = TandaJadi::query()
            ->whereIn('lead_id', $leads->pluck('id'))
            ->orderBy('id')
            ->get()
            ->keyBy('lead_id');

        return [$leads, $leads->map(fn (Lead $lead): array => $this->barisSiswa($lead, $terakhir->get($lead->id), $totalDibayar[$lead->id] ?? 0.0, $setelan))];
    }

    /**
     * Satu baris siswa di daftar Marketing.
     *
     * Status siswa DIHITUNG, bukan disimpan: diturunkan dari input terakhir
     * digabung dengan ledger. Siswa yang inputnya ditolak tapi uangnya sudah
     * terlanjur tercatat di ledger lewat jalur lain tetap terbaca sebagai
     * sudah bayar, bukan sebagai ditolak.
     *
     * @param  array<string, float>  $setelan
     * @return array<string, mixed>
     */
    private function barisSiswa(Lead $lead, ?TandaJadi $terakhir, float $dibayar, array $setelan): array
    {
        $ringkasan = $this->pembayaran->ringkasan($lead, $dibayar, $setelan);

        $tandaJadiLunas = collect($ringkasan['tangga'])
            ->firstWhere('jenis', PembayaranOption::TANDA_JADI)['lunas'] ?? false;

        $status = match (true) {
            $terakhir === null => $tandaJadiLunas ? TandaJadiOption::SISWA_TERCATAT : TandaJadiOption::SISWA_BELUM,
            $terakhir->menunggu() => TandaJadiOption::SISWA_MENUNGGU,
            $terakhir->status === TandaJadiOption::TERVERIFIKASI => TandaJadiOption::SISWA_TERVERIFIKASI,

            // Ditolak tapi uangnya sudah ada di ledger lewat jalur lain:
            // yang benar adalah ledger.
            $tandaJadiLunas => TandaJadiOption::SISWA_TERCATAT,

            default => TandaJadiOption::SISWA_DITOLAK,
        };

        return [
            'lead_id' => $lead->id,
            'nama_calon' => $lead->nama_calon,
            'batch' => (string) ($lead->batch ?? ''),
            'skema' => $lead->skema_pembayaran,
            'status_siswa' => $status,
            'urutan' => TandaJadiOption::urutanSiswa()[$status] ?? 9,

            'boleh_input' => in_array($status, [TandaJadiOption::SISWA_BELUM, TandaJadiOption::SISWA_DITOLAK], true),

            // Ubah/hapus hanya selama Finance belum memproses input terakhir.
            'boleh_ubah' => (bool) $terakhir?->menunggu(),
            'tanggal_transfer_iso' => $terakhir?->tanggal_transfer?->format('Y-m-d'),

            'record_id' => $terakhir?->id,
            'jumlah' => $terakhir ? round((float) $terakhir->jumlah, 2) : 0.0,
            'tanggal_transfer' => $terakhir?->tanggal_transfer?->translatedFormat('d M Y'),
            'catatan_finance' => $terakhir?->catatan_finance,
            'ada_bukti' => (bool) $terakhir?->punyaBukti(),

            'tagihan' => $ringkasan,
        ];
    }
}