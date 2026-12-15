<?php

declare(strict_types=1);

namespace App\Http\Controllers\Kpi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kpi\BuktiRequest;
use App\Http\Requests\Kpi\SuggestionRequest;
use App\Http\Requests\Kpi\SuggestionReviewRequest;
use App\Http\Resources\SuggestionResource;
use App\Models\SuggestionSystem;
use App\Services\ActivityLogger;
use App\Services\PenomoranService;
use App\Services\PermissionService;
use App\Support\FilePreview;
use App\Support\SuggestionOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Suggestion System (Kaizen) — pengganti SuggestionSystem.gs.
 *
 * Satu halaman, dua sisi, dibedakan hak akses pada menu yang sama:
 *
 *   view/create/delete  -> semua staf: mengajukan dan melihat usulan sendiri
 *   approve             -> HR dan Superadmin: meninjau semua usulan
 *
 * Kaizen memang bottom-up, jadi hak mengajukan diberikan ke seluruh role,
 * sedangkan hak menilai cukup ke HRD.
 *
 * Di portal lama, pengajuan menempel di bundel KPI Saya dan menu sidebarnya
 * khusus HR. Di sini keduanya digabung jadi satu halaman supaya KPI Saya tidak
 * membengkak dan staf tidak perlu mencari form Kaizen di dalam halaman KPI.
 */
class SuggestionController extends Controller
{
    private const MODULE = 'suggestion-system';

    private const FOLDER = 'kaizen-bukti';

    /** @var array<int, string> */
    private const SISI = ['sebelum', 'setelah'];

    public function __construct(
        private readonly ActivityLogger $logger,
        private readonly PermissionService $permissions,
        private readonly PenomoranService $penomoran,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $peninjau = $this->bolehMeninjau($request);

        $filters = [
            'cari' => $request->string('cari')->trim()->value(),
            'status' => $request->string('status')->value(),
            'kriteria' => $request->string('kriteria')->value(),
        ];

        $usulanSaya = SuggestionSystem::query()
            ->milik($user->username)
            ->orderByDesc('id')
            ->get()
            ->map(fn (SuggestionSystem $s): array => SuggestionResource::make($s)->resolve());

        return Inertia::render('Kpi/Suggestion/Index', [
            'usulanSaya' => $usulanSaya,

            // Daftar lengkap hanya dikirim ke peninjau. Tanpa pemisahan ini,
            // staf biasa akan menerima seluruh usulan orang lain di payload
            // Inertia walaupun tabelnya tidak dirender.
            'semuaUsulan' => $peninjau
                ? SuggestionSystem::query()
                    ->cari($filters['cari'])
                    ->when($filters['status'], fn ($q, $v) => $q->where('status_reward', $v))
                    ->when($filters['kriteria'], fn ($q, $v) => $q->where('kriteria_ss', $v))
                    ->orderByDesc('id')
                    ->paginate(15)
                    ->withQueryString()
                    ->through(fn (SuggestionSystem $s): array => SuggestionResource::make($s)->resolve())
                : null,

            'filters' => $filters,
            'bolehTinjau' => $peninjau,

            'opsi' => [
                'kriteria' => SuggestionOption::kriteria(),
                'penjelasan_kriteria' => SuggestionOption::penjelasanKriteria(),
                'status' => SuggestionOption::statusReward(),
                'warna_status' => SuggestionOption::warnaStatus(),
                'warna_kriteria' => SuggestionOption::warnaKriteria(),
                'belum_dinilai' => SuggestionOption::BELUM_DINILAI,
            ],
        ]);
    }

    /**
     * Ajukan usulan baru.
     *
     * Nama dan jabatan pengaju diambil dari akun yang login, bukan dari
     * kiriman form, supaya tidak ada yang bisa mengajukan atas nama orang lain.
     * Nomor registrasi dibuat otomatis di dalam transaksi yang sama dengan
     * penyimpanan usulannya, jadi tidak ada nomor terbit tanpa usulan.
     */
    public function store(SuggestionRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->loadMissing('jabatan');

        try {
            $usulan = DB::transaction(function () use ($request, $user): SuggestionSystem {
                $usulan = SuggestionSystem::create([
                    ...$request->validated(),
                    'username' => $user->username,
                    'nama_pengaju' => $user->name,
                    'jabatan_pengaju' => $user->jabatan?->nama ?? $user->position ?? '',
                    'status_reward' => SuggestionOption::BELUM_DINILAI,

                    // Diisi setelah id terbentuk, karena nomornya dicatat di log
                    // penomoran bersama id usulan sebagai referensi.
                    'no_registrasi_ss' => '',
                ]);

                $usulan->update([
                    'no_registrasi_ss' => $this->penomoran->terbitkan(
                        $user,
                        SuggestionOption::KODE_DOKUMEN,
                        SuggestionOption::MODUL,
                        $usulan->id,
                    ),
                ]);

                return $usulan;
            });
        } catch (RuntimeException $e) {
            return back()->with('error', __('Gagal membuat nomor registrasi:').' '.$e->getMessage());
        }

        $this->logger->log(
            'created',
            "Mengajukan Kaizen \"{$usulan->judul_ss}\" ({$usulan->no_registrasi_ss})",
            self::MODULE,
            $usulan,
        );

        return back()->with(
            'success',
            __('Usulan ":judul_ss" diajukan dengan nomor :no_registrasi_ss. Terima kasih atas kontribusinya.', ['judul_ss' => $usulan->judul_ss, 'no_registrasi_ss' => $usulan->no_registrasi_ss])
        );
    }

    public function update(SuggestionRequest $request, SuggestionSystem $suggestion): RedirectResponse
    {
        if (! $this->bolehDiubahPengaju($request, $suggestion)) {
            return back()->with('error', $this->alasanTidakBoleh($request, $suggestion));
        }

        $suggestion->update($request->validated());

        $this->logger->log('updated', "Mengubah Kaizen \"{$suggestion->judul_ss}\"", self::MODULE, $suggestion);

        return back()->with('success', __('Usulan berhasil diperbarui.'));
    }

    public function destroy(Request $request, SuggestionSystem $suggestion): RedirectResponse
    {
        if (! $this->bolehDiubahPengaju($request, $suggestion)) {
            return back()->with('error', $this->alasanTidakBoleh($request, $suggestion));
        }

        $judul = $suggestion->judul_ss;

        foreach (self::SISI as $sisi) {
            $this->hapusBerkas($suggestion->pathBukti($sisi));
        }

        $suggestion->delete();

        $this->logger->log('deleted', "Menghapus Kaizen \"{$judul}\"", self::MODULE, $suggestion);

        return back()->with('success', __('Usulan ":judul" dihapus.', ['judul' => $judul]));
    }

    /*
    |--------------------------------------------------------------------------
    | Bukti sebelum dan setelah
    |--------------------------------------------------------------------------
    */

    /**
     * Unggah bukti.
     *
     * Boleh dilakukan pengaju maupun HR, karena di lapangan foto kondisi
     * sebelum dan setelah sering dikirim lewat HR.
     */
    public function unggahBukti(BuktiRequest $request, SuggestionSystem $suggestion, string $sisi): RedirectResponse
    {
        $this->pastikanSisiValid($sisi);

        if (! $this->bolehMenyentuhBukti($request, $suggestion)) {
            return back()->with('error', __('Bukti hanya bisa diunggah oleh pengaju atau HR.'));
        }

        $berkas = $request->file('bukti');

        $path = $berkas->storeAs(
            self::FOLDER.'/'.$suggestion->id,
            Str::ulid().'.'.$berkas->getClientOriginalExtension(),
        );

        if ($path === false) {
            return back()->with('error', __('Berkas gagal disimpan. Coba ulangi.'));
        }

        // Berkas lama dihapus setelah yang baru tersimpan, supaya kegagalan
        // unggah tidak menghilangkan bukti yang sudah ada.
        $lama = $suggestion->pathBukti($sisi);

        $suggestion->update([
            "bukti_{$sisi}_url" => $path,
            "bukti_{$sisi}_nama" => $berkas->getClientOriginalName(),
        ]);

        $this->hapusBerkas($lama);

        $this->logger->log(
            'updated',
            "Mengunggah bukti {$sisi} Kaizen \"{$suggestion->judul_ss}\"",
            self::MODULE,
            $suggestion,
        );

        return back()->with('success', __('Bukti :sisi berhasil diunggah.', ['sisi' => __($sisi)]));
    }

    /**
     * Unduh bukti. Pengaju, HR, dan Superadmin.
     */
    public function unduhBukti(Request $request, SuggestionSystem $suggestion, string $sisi): StreamedResponse
    {
        $this->pastikanSisiValid($sisi);

        abort_unless($this->bolehMenyentuhBukti($request, $suggestion), 403, __('Anda tidak berhak membuka bukti ini.'));

        $path = $suggestion->pathBukti($sisi);

        abort_if(blank($path), 404, __('Bukti belum diunggah.'));
        abort_unless(Storage::exists($path), 404, __('Berkas bukti tidak ditemukan di penyimpanan.'));

        // PDF & gambar dibuka langsung di tab browser, sisanya diunduh.
        return FilePreview::response($path, $suggestion->namaBukti($sisi));
    }

    public function hapusBukti(Request $request, SuggestionSystem $suggestion, string $sisi): RedirectResponse
    {
        $this->pastikanSisiValid($sisi);

        if (! $this->bolehMenyentuhBukti($request, $suggestion)) {
            return back()->with('error', __('Bukti ini tidak bisa kamu hapus.'));
        }

        $path = $suggestion->pathBukti($sisi);

        if (blank($path)) {
            return back()->with('error', __('Belum ada bukti yang diunggah.'));
        }

        $suggestion->update([
            "bukti_{$sisi}_url" => null,
            "bukti_{$sisi}_nama" => null,
        ]);

        $this->hapusBerkas($path);

        $this->logger->log(
            'deleted',
            "Menghapus bukti {$sisi} Kaizen \"{$suggestion->judul_ss}\"",
            self::MODULE,
            $suggestion,
        );

        return back()->with('success', __('Bukti :sisi dihapus.', ['sisi' => __($sisi)]));
    }

    /*
    |--------------------------------------------------------------------------
    | Sisi HR
    |--------------------------------------------------------------------------
    */

    /**
     * Tetapkan status reward dan catatan HR.
     *
     * Nomor registrasi ikut bisa dikoreksi di sini, karena usulan lama hasil
     * migrasi ada yang nomornya kosong atau salah ketik.
     */
    public function tinjau(SuggestionReviewRequest $request, SuggestionSystem $suggestion): RedirectResponse
    {
        if (! $this->bolehMeninjau($request)) {
            return back()->with('error', __('Hanya HR dan Superadmin yang bisa menilai usulan Kaizen.'));
        }

        $data = $request->validated();

        // Nomor registrasi dibiarkan apa adanya kalau tidak diisi, supaya
        // menyimpan status reward saja tidak mengosongkan nomor yang sudah ada.
        if (blank($data['no_registrasi_ss'] ?? null)) {
            unset($data['no_registrasi_ss']);
        }

        $suggestion->update($data);

        $this->logger->log(
            'approved',
            "Menilai Kaizen \"{$suggestion->judul_ss}\" jadi {$suggestion->status_reward}",
            self::MODULE,
            $suggestion,
        );

        return back()->with('success', __('Usulan ditandai ":status_reward".', ['status_reward' => __($suggestion->status_reward)]));
    }

    /*
    |--------------------------------------------------------------------------
    | Wewenang
    |--------------------------------------------------------------------------
    */

    private function bolehMeninjau(Request $request): bool
    {
        return $this->permissions->allows($request->user(), self::MODULE, 'approve');
    }

    private function pemilik(Request $request, SuggestionSystem $suggestion): bool
    {
        return mb_strtolower((string) $request->user()->username) === mb_strtolower((string) $suggestion->username);
    }

    private function bolehDiubahPengaju(Request $request, SuggestionSystem $suggestion): bool
    {
        return $this->pemilik($request, $suggestion) && $suggestion->bisaDiubah();
    }

    private function bolehMenyentuhBukti(Request $request, SuggestionSystem $suggestion): bool
    {
        return $this->pemilik($request, $suggestion) || $this->bolehMeninjau($request);
    }

    private function alasanTidakBoleh(Request $request, SuggestionSystem $suggestion): string
    {
        if (! $this->pemilik($request, $suggestion)) {
            return __('Usulan ini bukan milikmu. Hanya pengaju sendiri yang bisa mengubah atau menghapusnya.');
        }

        return __('Usulan ini sudah dinilai HR, jadi sudah menjadi riwayat resmi dan tidak bisa diubah lagi.');
    }

    private function pastikanSisiValid(string $sisi): void
    {
        if (! in_array($sisi, self::SISI, true)) {
            throw ValidationException::withMessages([
                'bukti' => __('Sisi bukti harus "sebelum" atau "setelah".'),
            ]);
        }
    }

    private function hapusBerkas(?string $path): void
    {
        if (filled($path) && Storage::exists($path)) {
            Storage::delete($path);
        }
    }
}