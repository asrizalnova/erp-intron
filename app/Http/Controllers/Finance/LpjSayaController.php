<?php

declare(strict_types=1);

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\LpjRequest;
use App\Http\Resources\LpjResource;
use App\Models\LpjItem;
use App\Models\LpjLaporan;
use App\Models\RfaKategoriBiaya;
use App\Models\RfaPengajuan;
use App\Services\ActivityLogger;
use App\Services\PermissionService;
use App\Services\RfaNotifier;
use App\Support\FilePreview;
use App\Support\LpjOption;
use App\Support\RfaOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

/**
 * LPJ Saya — pengganti sisi pelapor di Lpj.gs.
 *
 * Setiap staf mempertanggungjawabkan dana RFA yang sudah cair ke rekeningnya.
 * Satu laporan menempel pada satu RFA.
 *
 * Beda dari RFA, alurnya cuma SATU tahap: Finance menyetujui atau menolak,
 * tanpa Direktur. Dan penolakan di sini BUKAN akhir: laporan yang ditolak
 * direvisi lalu diajukan ulang, bukan diganti laporan baru, supaya satu RFA
 * tetap punya satu jejak pertanggungjawaban.
 *
 * Satu perbedaan yang disengaja dari portal lama: di sana laporan tidak bisa
 * disentuh sama sekali setelah dikirim, jadi salah ketik harus menunggu
 * ditolak Finance dulu. Di sini pelapor masih bisa merevisi selama Finance
 * belum menyetujui.
 */
class LpjSayaController extends Controller
{
    private const MODULE = 'lpj-saya';

    private const FOLDER = 'lpj-bukti';

    public function __construct(
        private readonly ActivityLogger $logger,
        private readonly PermissionService $permissions,
        private readonly RfaNotifier $notifier,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $laporan = LpjLaporan::query()
            ->milik($user->username)
            ->with(['item' => fn ($q) => $q->orderBy('id'), 'rfa.item'])
            ->orderByDesc('id')
            ->get()
            ->map(fn (LpjLaporan $l): array => LpjResource::make($l)->resolve());

        return Inertia::render('Finance/Lpj/Saya', [
            'laporan' => $laporan,

            // RFA yang siap dilaporkan: milik sendiri, dananya sudah cair,
            // kategorinya wajib LPJ, dan belum punya laporan aktif.
            'rfaSiap' => $this->rfaSiapDilaporkan($user->username),

            'opsi' => [
                'jenis' => LpjOption::jenis(),
                'status' => LpjOption::status(),
                'warna_status' => LpjOption::warnaStatus(),
            ],
        ]);
    }

    /**
     * Ajukan laporan baru untuk satu RFA.
     *
     * Empat gerbang dicek ulang di server, bukan cuma disaring di daftar
     * pilihan: kepemilikan, status dana, kewajiban LPJ kategorinya, dan
     * belum adanya laporan aktif. Daftar pilihan bisa basi kalau tab
     * dibiarkan terbuka lama.
     */
    public function store(LpjRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $rfa = RfaPengajuan::query()->find($data['rfa_pengajuan_id']);

        if ($pesan = $this->tolakKalauRfaTidakLayak($request, $rfa)) {
            return back()->with('error', $pesan);
        }

        $laporan = DB::transaction(function () use ($data, $user, $rfa): LpjLaporan {
            $laporan = LpjLaporan::create([
                'rfa_pengajuan_id' => $rfa->id,
                'username' => $user->username,
                'nama_pelapor' => $user->name,
                'divisi' => $user->division?->name ?? '',
                'status' => LpjOption::MENUNGGU_REVIEW,

                // Tiga kolom ini NOT NULL di tabel walaupun Finance belum
                // memproses apa pun. Diisi penanda kosong, dan tampilan
                // memakai finance_diproses_oleh untuk tahu sudah diproses
                // atau belum.
                'tanggal_finance_diproses' => now(),
                'finance_diproses_oleh' => '',
                'catatan_finance' => '',
            ]);

            $this->sinkronkanItem($laporan, $data['items']);

            return $laporan;
        });

        $this->notifier->lpjPerluReviewFinance($laporan);

        $this->logger->log(
            'created',
            "Mengajukan LPJ untuk RFA {$rfa->form_no} (".count($data['items']).' item)',
            self::MODULE,
            $laporan,
        );

        return back()->with('success', __('LPJ untuk RFA :form_no diajukan, menunggu review Finance.', ['form_no' => $rfa->form_no]));
    }

    /**
     * Revisi laporan sendiri.
     *
     * Dipakai dua keadaan sekaligus: mengoreksi laporan yang masih menunggu
     * review, dan merevisi laporan yang ditolak lalu mengajukannya ulang.
     * Keduanya menghasilkan hal yang sama, jadi tidak perlu dua endpoint.
     */
    public function update(LpjRequest $request, LpjLaporan $lpj): RedirectResponse
    {
        if (! $this->pemilik($request, $lpj)) {
            return back()->with('error', __('Laporan ini bukan milikmu.'));
        }

        if (! $lpj->bisaDiubahPelapor()) {
            return back()->with('error', __('Laporan ini sudah disetujui Finance, jadi sudah jadi catatan resmi dan tidak bisa diubah lagi.'));
        }

        $ditolakSebelumnya = $lpj->ditolak();

        DB::transaction(function () use ($lpj, $request, $ditolakSebelumnya): void {
            $this->sinkronkanItem($lpj, $request->validated('items'));

            if ($ditolakSebelumnya) {
                // Diajukan ulang: catatan penolakan lama dikosongkan supaya
                // tidak terbaca seolah laporan baru ini juga sudah ditolak.
                $lpj->update([
                    'status' => LpjOption::MENUNGGU_REVIEW,
                    'tanggal_finance_diproses' => now(),
                    'finance_diproses_oleh' => '',
                    'catatan_finance' => '',
                ]);
            } else {
                $lpj->touch();
            }
        });

        if ($ditolakSebelumnya) {
            $this->notifier->lpjPerluReviewFinance($lpj->refresh(), diajukanUlang: true);
        }

        $this->logger->log('updated', "Merevisi LPJ #{$lpj->id}", self::MODULE, $lpj);

        return back()->with('success', $ditolakSebelumnya
            ? __('Laporan direvisi dan diajukan ulang, menunggu review Finance.')
            : __('Laporan berhasil diperbarui.'));
    }

    /**
     * Batalkan laporan sendiri.
     *
     * Baris item ikut terhapus lewat cascade, tapi berkas buktinya tidak,
     * jadi dihapus manual dulu supaya tidak menumpuk tanpa pemilik.
     */
    public function destroy(Request $request, LpjLaporan $lpj): RedirectResponse
    {
        if (! $this->pemilik($request, $lpj)) {
            return back()->with('error', __('Laporan ini bukan milikmu.'));
        }

        if (! $lpj->bisaDiubahPelapor()) {
            return back()->with('error', __('Laporan yang sudah disetujui Finance tidak bisa dibatalkan.'));
        }

        $lpj->loadMissing('item');

        foreach ($lpj->item as $item) {
            $this->hapusBerkas($item->bukti_file_url);
        }

        $lpj->delete();

        $this->logger->log('deleted', "Membatalkan LPJ #{$lpj->id}", self::MODULE, $lpj);

        return back()->with('success', __('Laporan dibatalkan. RFA-nya bisa dilaporkan ulang kapan saja.'));
    }

    /*
    |--------------------------------------------------------------------------
    | Bukti dan nomor invoice per baris
    |--------------------------------------------------------------------------
    */

    /**
     * Unggah atau ganti bukti satu baris.
     *
     * Boleh dilakukan pelapor maupun Finance. Finance ikut diberi akses
     * karena saat mereview sering menemukan bukti yang tertukar barisnya,
     * dan menunggu pelapor memperbaiki cuma menunda review.
     */
    public function unggahBukti(Request $request, LpjItem $item): RedirectResponse
    {
        $request->validate([
            'bukti' => ['required', ...LpjRequest::ATURAN_BUKTI],
        ], [
            'bukti.max' => 'Ukuran berkas maksimal 5 MB.',
            'bukti.mimes' => 'Jenis berkas tidak didukung. Pakai PDF, gambar, Word, atau Excel.',
        ]);

        $item->loadMissing('laporan');

        if (! $this->bolehSentuhBaris($request, $item)) {
            return back()->with('error', __('Bukti ini tidak bisa kamu ubah.'));
        }

        $berkas = $request->file('bukti');

        $path = $berkas->store(self::FOLDER.'/'.$item->lpj_laporan_id);

        if ($path === false) {
            return back()->with('error', __('Berkas gagal disimpan. Coba ulangi.'));
        }

        // Berkas lama dihapus setelah yang baru tersimpan, supaya kegagalan
        // unggah tidak menghilangkan bukti yang sudah ada.
        $lama = $item->bukti_file_url;

        $item->update([
            'bukti_file_url' => $path,
            'bukti_file_nama' => $berkas->getClientOriginalName(),
        ]);

        $this->hapusBerkas($lama);

        $this->logger->log('updated', "Mengunggah bukti LPJ \"{$item->keterangan}\"", self::MODULE, $item->laporan);

        return back()->with('success', __('Bukti berhasil diunggah.'));
    }

    public function unduhBukti(Request $request, LpjItem $item)
    {
        $item->loadMissing('laporan');

        abort_unless($this->bolehLihatBaris($request, $item), 403, __('Anda tidak berhak membuka bukti ini.'));
        abort_if(blank($item->bukti_file_url), 404, __('Bukti belum diunggah.'));

        // Data impor portal lama: bukti berupa tautan Google Drive, bukan berkas di penyimpanan.
        if ($item->buktiTautan()) {
            return redirect()->away($item->bukti_file_url);
        }

        abort_unless(Storage::exists($item->bukti_file_url), 404, __('Berkas bukti tidak ditemukan di penyimpanan.'));

        return FilePreview::response($item->bukti_file_url, $item->namaBukti());
    }

    public function hapusBukti(Request $request, LpjItem $item): RedirectResponse
    {
        $item->loadMissing('laporan');

        if (! $this->bolehSentuhBaris($request, $item)) {
            return back()->with('error', __('Bukti ini tidak bisa kamu hapus.'));
        }

        if (blank($item->bukti_file_url)) {
            return back()->with('error', __('Belum ada bukti yang diunggah.'));
        }

        $path = $item->bukti_file_url;

        $item->update(['bukti_file_url' => null, 'bukti_file_nama' => null]);

        $this->hapusBerkas($path);

        $this->logger->log('deleted', "Menghapus bukti LPJ \"{$item->keterangan}\"", self::MODULE, $item->laporan);

        return back()->with('success', __('Bukti dihapus.'));
    }

    /**
     * Simpan nomor invoice satu baris.
     *
     * Opsional, dan dipisah dari form utama karena nomornya sering baru
     * didapat belakangan, setelah laporan terkirim.
     */
    public function simpanInvoice(Request $request, LpjItem $item): RedirectResponse
    {
        $data = $request->validate([
            'nomor_invoice' => ['nullable', 'string', 'max:50'],
        ], [], ['nomor_invoice' => 'nomor invoice']);

        $item->loadMissing('laporan');

        if (! $this->bolehSentuhBaris($request, $item)) {
            return back()->with('error', __('Baris ini tidak bisa kamu ubah.'));
        }

        $item->update(['nomor_invoice' => $data['nomor_invoice'] ?: null]);

        return back()->with('success', __('Nomor invoice tersimpan.'));
    }

    /*
    |--------------------------------------------------------------------------
    | Internal
    |--------------------------------------------------------------------------
    */

    /**
     * Samakan baris item dengan kiriman form.
     *
     * Baris yang sudah ada DIPERBARUI di tempat, bukan dihapus lalu ditulis
     * ulang, supaya berkas bukti dan nomor invoice yang sudah menempel tidak
     * ikut hilang setiap kali laporan direvisi. Baris yang tidak lagi ada di
     * kiriman baru dihapus beserta berkasnya.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    private function sinkronkanItem(LpjLaporan $laporan, array $items): void
    {
        $lama = $laporan->item()->get()->keyBy('id');
        $dipertahankan = [];

        foreach ($items as $kiriman) {
            $isi = [
                'keterangan' => $kiriman['keterangan'],
                'nominal' => $kiriman['nominal'],
                'tanggal_penggunaan' => $kiriman['tanggal_penggunaan'] ?? null,
                'jenis' => $kiriman['jenis'],
                'nomor_invoice' => $kiriman['nomor_invoice'] ?? null,
            ];

            $id = $kiriman['id'] ?? null;

            $berkas = $kiriman['bukti'] ?? null;
            $buktiLama = null;

            if ($berkas instanceof UploadedFile) {
                $path = $berkas->store(self::FOLDER.'/'.$laporan->id);

                // Lempar exception supaya transaksi batal, bukan baris tersimpan tanpa buktinya.
                throw_if($path === false, new RuntimeException('Berkas bukti gagal disimpan. Coba ulangi.'));

                $isi['bukti_file_url'] = $path;
                $isi['bukti_file_nama'] = $berkas->getClientOriginalName();
            }

            if ($id !== null && $lama->has($id)) {
                $buktiLama = isset($isi['bukti_file_url']) ? $lama[$id]->bukti_file_url : null;
                $lama[$id]->update($isi);
                $dipertahankan[] = $id;
            } else {
                $baru = LpjItem::create([...$isi, 'lpj_laporan_id' => $laporan->id]);
                $dipertahankan[] = $baru->id;
            }

            // Berkas lama dihapus setelah yang baru menempel, sama seperti unggahBukti.
            $this->hapusBerkas($buktiLama);
        }

        foreach ($lama as $id => $item) {
            if (in_array($id, $dipertahankan, true)) {
                continue;
            }

            $this->hapusBerkas($item->bukti_file_url);
            $item->delete();
        }

        $laporan->unsetRelation('item');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function rfaSiapDilaporkan(string $username): array
    {
        $tidakPerluLpj = RfaKategoriBiaya::query()
            ->where('perlu_lpj', RfaKategoriBiaya::TIDAK_PERLU_LPJ)
            ->pluck('nama');

        return RfaPengajuan::query()
            ->with('item')
            ->milik($username)
            ->where('status', RfaOption::DANA_DICAIRKAN)
            ->whereNotIn('kategori_biaya', $tidakPerluLpj)
            ->whereDoesntHave('lpj', fn ($q) => $q->aktif())
            ->orderByDesc('id')
            ->get()
            ->map(fn (RfaPengajuan $r): array => [
                'id' => $r->id,
                'form_no' => $r->form_no,
                'nama_proyek' => $r->nama_proyek,
                'kategori_biaya' => $r->kategori_biaya,
                'total' => round($r->total(), 2),
                'dicairkan' => $r->tanggal_dicairkan?->translatedFormat('d M Y'),
            ])
            ->all();
    }

    private function tolakKalauRfaTidakLayak(Request $request, ?RfaPengajuan $rfa): ?string
    {
        if ($rfa === null) {
            return __('RFA tidak ditemukan.');
        }

        if (mb_strtolower((string) $rfa->username) !== mb_strtolower((string) $request->user()->username)) {
            return __('RFA ini bukan milikmu.');
        }

        if ($rfa->status !== RfaOption::DANA_DICAIRKAN) {
            return __('Dana RFA ini belum dicairkan (status sekarang: :status). LPJ baru bisa diajukan setelah uangnya benar-benar diterima.', ['status' => __($rfa->status)]);
        }

        $kategori = RfaKategoriBiaya::query()->where('nama', $rfa->kategori_biaya)->first();

        if ($kategori !== null && ! $kategori->perluLpj()) {
            return __('RFA kategori ":kategori" tidak perlu LPJ.', ['kategori' => $rfa->kategori_biaya]);
        }

        if ($rfa->lpj()->aktif()->exists()) {
            return __('RFA ini sudah punya laporan LPJ yang berjalan.');
        }

        return null;
    }

    private function pemilik(Request $request, LpjLaporan $laporan): bool
    {
        return mb_strtolower((string) $request->user()->username) === mb_strtolower((string) $laporan->username);
    }

    /**
     * Finance boleh menyentuh bukti dan invoice baris mana pun, pelapor cuma
     * barisnya sendiri dan selama laporannya belum disetujui.
     */
    private function bolehSentuhBaris(Request $request, LpjItem $item): bool
    {
        $laporan = $item->laporan;

        if ($laporan === null) {
            return false;
        }

        if ($this->peninjau($request)) {
            return true;
        }

        return $this->pemilik($request, $laporan) && $laporan->bisaDiubahPelapor();
    }

    private function bolehLihatBaris(Request $request, LpjItem $item): bool
    {
        $laporan = $item->laporan;

        return $laporan !== null
            && ($this->peninjau($request) || $this->pemilik($request, $laporan));
    }

    /**
     * Finance peninjau, yaitu pemegang hak approve pada menu review LPJ.
     * Superadmin otomatis termasuk lewat bypass hak akses.
     */
    private function peninjau(Request $request): bool
    {
        return $this->permissions->allows($request->user(), 'lpj-finance', 'approve');
    }

    private function hapusBerkas(?string $path): void
    {
        if (filled($path) && Storage::exists($path)) {
            Storage::delete($path);
        }
    }
}