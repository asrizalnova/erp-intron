<?php

declare(strict_types=1);

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\RfaRequest;
use App\Http\Resources\RfaResource;
use App\Models\RfaItem;
use App\Models\RfaKategoriBiaya;
use App\Models\RfaPengajuan;
use App\Services\ActivityLogger;
use App\Services\PenomoranService;
use App\Services\PermissionService;
use App\Services\RfaNotifier;
use App\Support\FilePreview;
use App\Support\RfaOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

/**
 * RFA Saya — pengganti sisi pemohon di RFA.gs.
 *
 * Semua staf boleh mengajukan RFA untuk divisinya, lalu Finance memeriksa
 * dan Direktur memutuskan. Halaman ini HANYA sisi pemohon: mengajukan,
 * melihat posisi pengajuan sendiri, serta mengubah atau menghapus selama
 * Finance belum menyentuhnya.
 *
 * Pemeriksaan Finance dan keputusan Direktur ada di menu terpisah, karena
 * yang mengerjakannya orang lain dengan daftar kerja yang berbeda.
 */
class RfaSayaController extends Controller
{
    private const MODULE = 'rfa-saya';

    private const FOLDER = 'rfa-bukti';

    public function __construct(
        private readonly ActivityLogger $logger,
        private readonly PenomoranService $penomoran,
        private readonly PermissionService $permissions,
        private readonly RfaNotifier $notifier,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $pengajuan = RfaPengajuan::query()
            ->milik($user->username)
            ->with(['item' => fn ($q) => $q->orderBy('id'), 'lpj:id,rfa_pengajuan_id,status'])
            ->orderByDesc('id')
            ->get()
            ->map(fn (RfaPengajuan $r): array => RfaResource::make($r)->resolve());

        return Inertia::render('Finance/Rfa/Saya', [
            'pengajuan' => $pengajuan,

            'opsi' => [
                // Hanya kategori aktif yang boleh dipilih. Kategori yang
                // dinonaktifkan Finance tetap terbaca di pengajuan lama,
                // tapi tidak bisa dipakai lagi untuk pengajuan baru.
                'kategori' => RfaKategoriBiaya::query()
                    ->aktif()
                    ->orderBy('nama')
                    ->get(['id', 'nama', 'tipe', 'perlu_lpj'])
                    ->map(fn (RfaKategoriBiaya $k): array => [
                        'nama' => $k->nama,
                        'tipe' => $k->tipe,
                        'perlu_lpj' => $k->perluLpj(),
                    ]),

                'warna_status' => RfaOption::warnaStatus(),
                'penjelasan_status' => RfaOption::penjelasanStatus(),

                // Rekening dari RFA terakhir user ini, untuk mengisi otomatis
                // form pengajuan baru.
                'rekening_terakhir' => RfaPengajuan::query()
                    ->milik($user->username)
                    ->where('bank', '!=', '')
                    ->where('nomor_rekening', '!=', '')
                    ->latest('id')
                    ->first(['bank', 'nama_rekening', 'nomor_rekening']),
            ],
        ]);
    }

    /**
     * Ajukan RFA baru.
     *
     * Nama pemohon dan divisi diambil dari akun yang login, bukan dari
     * kiriman form, supaya tidak ada yang bisa mengajukan atas nama divisi
     * lain. Nomor RFA dibuat otomatis di dalam transaksi yang sama dengan
     * pengajuannya, jadi tidak ada nomor terbit tanpa pengajuan.
     */
    public function store(RfaRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        try {
            $pengajuan = DB::transaction(function () use ($data, $user): RfaPengajuan {
                $pengajuan = RfaPengajuan::create([
                    'username' => $user->username,
                    'nama_pemohon' => $user->name,
                    'divisi' => $user->division?->name ?? '',

                    'nama_proyek' => $data['nama_proyek'],
                    'alasan_pengajuan' => $data['alasan_pengajuan'],
                    'kategori_biaya' => $data['kategori_biaya'],
                    'bank' => $data['bank'],
                    'nama_rekening' => $data['nama_rekening'],
                    'nomor_rekening' => $data['nomor_rekening'],

                    'status' => RfaOption::MENUNGGU_FINANCE,

                    // Nomor asli diisi setelah id terbentuk, karena nomornya
                    // dicatat di log penomoran bersama id pengajuan sebagai
                    // referensi. Penampungnya dibuat unik, bukan string
                    // kosong: kolom form_no punya unique index, jadi dua
                    // pengajuan yang bersamaan akan saling tabrak kalau
                    // keduanya sempat berisi nilai yang sama.
                    'form_no' => 'DRAFT-'.Str::ulid(),

                    // Kolom ini NOT NULL di tabel walaupun Finance belum
                    // memproses apa pun. Diisi penanda, bukan waktu palsu,
                    // supaya tidak terbaca seolah sudah pernah diproses.
                    'tanggal_finance_diproses' => now(),
                    'finance_diproses_oleh' => '',
                ]);

                $pengajuan->update([
                    'form_no' => $this->penomoran->terbitkan(
                        $user,
                        RfaOption::KODE_DOKUMEN,
                        RfaOption::MODUL,
                        $pengajuan->id,
                    ),
                ]);

                $this->tulisItem($pengajuan, $data['items']);

                return $pengajuan;
            });
        } catch (RuntimeException $e) {
            return back()->with('error', __('Gagal membuat nomor RFA:').' '.$e->getMessage());
        }

        $this->simpanBukti($request, $pengajuan);

        $this->notifier->perluReviewFinance($pengajuan);

        $this->logger->log(
            'created',
            "Mengajukan RFA \"{$pengajuan->nama_proyek}\" ({$pengajuan->form_no})",
            self::MODULE,
            $pengajuan,
        );

        return back()->with(
            'success',
            __('RFA ":nama_proyek" diajukan dengan nomor :form_no, menunggu proses Finance.', ['nama_proyek' => $pengajuan->nama_proyek, 'form_no' => $pengajuan->form_no])
        );
    }

    /**
     * Ubah pengajuan sendiri selama masih Menunggu Finance.
     *
     * Seluruh baris item lama DIGANTI, bukan ditambah. Nomor RFA, pemohon,
     * divisi, dan status tidak ikut berubah: yang boleh direvisi isinya,
     * bukan identitas pengajuannya.
     */
    public function update(RfaRequest $request, RfaPengajuan $rfa): RedirectResponse
    {
        if (! $this->bolehDiubah($request, $rfa)) {
            return back()->with('error', $this->alasanTidakBoleh($request, $rfa));
        }

        $data = $request->validated();

        DB::transaction(function () use ($rfa, $data): void {
            $rfa->update([
                'nama_proyek' => $data['nama_proyek'],
                'alasan_pengajuan' => $data['alasan_pengajuan'],
                'kategori_biaya' => $data['kategori_biaya'],
                'bank' => $data['bank'],
                'nama_rekening' => $data['nama_rekening'],
                'nomor_rekening' => $data['nomor_rekening'],
            ]);

            $rfa->item()->delete();

            $this->tulisItem($rfa, $data['items']);
        });

        $this->simpanBukti($request, $rfa);

        $this->logger->log('updated', "Mengubah RFA \"{$rfa->nama_proyek}\" ({$rfa->form_no})", self::MODULE, $rfa);

        return back()->with('success', __('Pengajuan berhasil diperbarui.'));
    }

    /**
     * Hapus pengajuan sendiri selama masih Menunggu Finance.
     *
     * Aman tanpa pengecekan LPJ: LPJ baru bisa dibuat setelah dananya cair,
     * dan di status ini dananya jelas belum pernah cair. Baris item ikut
     * terhapus lewat cascade di foreign key.
     */
    public function destroy(Request $request, RfaPengajuan $rfa): RedirectResponse
    {
        if (! $this->bolehDiubah($request, $rfa)) {
            return back()->with('error', $this->alasanTidakBoleh($request, $rfa));
        }

        $nama = $rfa->nama_proyek;
        $nomor = $rfa->form_no;

        $rfa->delete();

        Storage::deleteDirectory(self::FOLDER.'/'.$rfa->id);

        $this->logger->log('deleted', "Menghapus RFA \"{$nama}\" ({$nomor})", self::MODULE, $rfa);

        return back()->with('success', __('Pengajuan ":nama" dihapus.', ['nama' => $nama]));
    }

    /**
     * Buka bukti di tab baru. Boleh untuk pemohon, Finance, dan Direktur.
     */
    public function unduhBukti(Request $request, RfaPengajuan $rfa)
    {
        $user = $request->user();

        abort_unless(
            $this->pemilik($request, $rfa)
                || $this->permissions->allows($user, 'rfa-finance', 'view')
                || $this->permissions->allows($user, 'rfa-direktur', 'view'),
            403,
            __('Anda tidak berhak membuka bukti ini.'),
        );
        abort_if(blank($rfa->bukti_file_url), 404, __('Bukti belum diunggah.'));

        // Data impor portal lama: bukti berupa tautan Google Drive.
        if (FilePreview::tautan($rfa->bukti_file_url)) {
            return redirect()->away($rfa->bukti_file_url);
        }

        abort_unless(Storage::exists($rfa->bukti_file_url), 404, __('Berkas bukti tidak ditemukan di penyimpanan.'));

        return FilePreview::response($rfa->bukti_file_url, $rfa->bukti_file_nama ?: basename($rfa->bukti_file_url));
    }

    /*
    |--------------------------------------------------------------------------
    | Internal
    |--------------------------------------------------------------------------
    */

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function tulisItem(RfaPengajuan $pengajuan, array $items): void
    {
        foreach ($items as $item) {
            RfaItem::create([
                'rfa_pengajuan_id' => $pengajuan->id,
                'nama_item' => $item['nama_item'],
                'merek_material' => $item['merek_material'] ?? null,
                'harga_satuan' => $item['harga_satuan'],
                'qty' => $item['qty'],
                'tanggal_penggunaan' => $item['tanggal_penggunaan'],
            ]);
        }
    }

    /**
     * Bukti opsional. Kalau ada file baru, file lama diganti dan dihapus
     * setelah yang baru tersimpan.
     */
    private function simpanBukti(Request $request, RfaPengajuan $rfa): void
    {
        $berkas = $request->file('bukti');

        if ($berkas === null) {
            return;
        }

        $path = $berkas->store(self::FOLDER.'/'.$rfa->id);

        if ($path === false) {
            return;
        }

        $lama = $rfa->bukti_file_url;

        $rfa->update([
            'bukti_file_url' => $path,
            'bukti_file_nama' => $berkas->getClientOriginalName(),
        ]);

        if (filled($lama) && $lama !== $path && Storage::exists($lama)) {
            Storage::delete($lama);
        }
    }

    private function pemilik(Request $request, RfaPengajuan $rfa): bool
    {
        return mb_strtolower((string) $request->user()->username) === mb_strtolower((string) $rfa->username);
    }

    private function bolehDiubah(Request $request, RfaPengajuan $rfa): bool
    {
        return $this->pemilik($request, $rfa) && $rfa->bisaDiubahPemohon();
    }

    private function alasanTidakBoleh(Request $request, RfaPengajuan $rfa): string
    {
        if (! $this->pemilik($request, $rfa)) {
            return __('Pengajuan ini bukan milikmu.');
        }

        return __('Finance sudah memproses pengajuan ini (status: :status), jadi isinya tidak bisa diubah lagi. Ajukan RFA baru kalau memang perlu perubahan.', [
            'status' => __($rfa->status),
        ]);
    }
}