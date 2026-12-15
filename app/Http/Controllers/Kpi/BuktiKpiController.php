<?php

declare(strict_types=1);

namespace App\Http\Controllers\Kpi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kpi\BuktiRequest;
use App\Http\Requests\Kpi\NilaiBuktiRequest;
use App\Models\KpiSkor;
use App\Services\ActivityLogger;
use App\Services\PermissionService;
use App\Support\FilePreview;
use App\Support\KpiOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Bukti pendukung KPI, satu berkas per indikator.
 *
 * Di portal lama berkasnya ditaruh di Google Drive dan yang disimpan di sheet
 * cuma tautannya, jadi siapa pun yang punya tautan bisa membukanya. Di sini
 * berkasnya disimpan di disk privat dan hanya bisa diunduh lewat route yang
 * mengecek wewenang, karena isinya penilaian kinerja orang.
 *
 * Kolom `bukti_file_url` menyimpan PATH di storage, bukan URL. Nama kolomnya
 * warisan portal lama dan sengaja tidak diubah supaya migrasi datanya tidak
 * perlu menyentuh skema.
 */
class BuktiKpiController extends Controller
{
    private const MODULE = 'kpi-saya';

    /** Folder penyimpanan di disk privat. */
    private const FOLDER = 'kpi-bukti';

    public function __construct(
        private readonly ActivityLogger $logger,
        private readonly PermissionService $permissions,
    ) {}

    /**
     * Unggah atau ganti bukti satu indikator.
     *
     * Boleh dilakukan pemilik evaluasi selama evaluasinya belum Selesai, bukan
     * cuma di tahap Mandiri. Alasannya: kalau atasan menandai bukti tidak
     * diterima, yang bersangkutan harus bisa mengunggah ulang, padahal saat itu
     * tahapnya sudah berpindah.
     */
    public function store(BuktiRequest $request, KpiSkor $skor): RedirectResponse
    {
        $skor->loadMissing('evaluasi');
        $evaluasi = $skor->evaluasi;

        if (! $this->bolehUnggah($request, $skor)) {
            return back()->with('error', $evaluasi->status === KpiOption::SELESAI
                ? __('Evaluasi ini sudah selesai, buktinya tidak bisa diubah lagi.')
                : __('Bukti hanya bisa diunggah oleh karyawan yang dinilai.'));
        }

        $berkas = $request->file('bukti');

        $path = $berkas->storeAs(
            self::FOLDER.'/'.$evaluasi->id,
            Str::ulid().'.'.$berkas->getClientOriginalExtension(),
        );

        if ($path === false) {
            return back()->with('error', __('Berkas gagal disimpan. Coba ulangi.'));
        }

        // Berkas lama dihapus SETELAH yang baru tersimpan, supaya kegagalan
        // unggah tidak menghilangkan bukti yang sudah ada.
        $lama = $skor->bukti_file_url;

        $skor->update([
            'bukti_file_url' => $path,
            'bukti_file_nama' => $berkas->getClientOriginalName(),

            // Penilaian bukti direset: berkasnya sudah berganti, jadi penilaian
            // atasan atas berkas sebelumnya tidak lagi berlaku.
            'bukti_diterima' => null,
            'bukti_keterangan' => null,
        ]);

        $this->hapusBerkas($lama);

        $this->logger->log(
            'updated',
            "Mengunggah bukti KPI {$skor->area_fokus} ({$evaluasi->nama_karyawan}, {$evaluasi->periode})",
            self::MODULE,
            $evaluasi,
        );

        return back()->with('success', __('Bukti berhasil diunggah.'));
    }

    /**
     * Unduh bukti.
     *
     * Yang boleh: pemilik evaluasi, atasan yang tercatat di evaluasi itu,
     * Superadmin, dan HR yang memegang menu Kelola Indikator KPI.
     */
    public function show(Request $request, KpiSkor $skor): StreamedResponse|RedirectResponse
    {
        $skor->loadMissing('evaluasi');

        abort_unless($this->bolehLihat($request, $skor), 403, __('Anda tidak berhak membuka bukti ini.'));
        abort_if(blank($skor->bukti_file_url), 404, __('Bukti belum diunggah.'));

        // Data impor portal lama: bukti berupa tautan Google Drive.
        if (FilePreview::tautan($skor->bukti_file_url)) {
            return redirect()->away($skor->bukti_file_url);
        }
        abort_unless(Storage::exists($skor->bukti_file_url), 404, __('Berkas bukti tidak ditemukan di penyimpanan.'));

        // PDF & gambar dibuka langsung di tab browser, sisanya diunduh.
        return FilePreview::response($skor->bukti_file_url, $skor->bukti_file_nama);
    }

    /**
     * Hapus bukti.
     */
    public function destroy(Request $request, KpiSkor $skor): RedirectResponse
    {
        $skor->loadMissing('evaluasi');

        if (! $this->bolehUnggah($request, $skor)) {
            return back()->with('error', __('Bukti ini tidak bisa kamu hapus.'));
        }

        if (blank($skor->bukti_file_url)) {
            return back()->with('error', __('Belum ada bukti yang diunggah.'));
        }

        $path = $skor->bukti_file_url;

        $skor->update([
            'bukti_file_url' => null,
            'bukti_file_nama' => null,
            'bukti_diterima' => null,
            'bukti_keterangan' => null,
        ]);

        $this->hapusBerkas($path);

        $this->logger->log(
            'deleted',
            "Menghapus bukti KPI {$skor->area_fokus} ({$skor->evaluasi->nama_karyawan})",
            self::MODULE,
            $skor->evaluasi,
        );

        return back()->with('success', __('Bukti dihapus.'));
    }

    /**
     * Atasan atau pimpinan menandai bukti diterima atau tidak.
     *
     * Dipisah dari pengisian skor karena menilai bukti sering dilakukan sambil
     * membaca, sebelum semua indikator siap disubmit. Kalau digabung, atasan
     * harus menyelesaikan seluruh penilaian dulu baru bisa menandai satu bukti.
     */
    public function nilai(NilaiBuktiRequest $request, KpiSkor $skor): RedirectResponse
    {
        $skor->loadMissing('evaluasi');

        if (! $this->bolehMenilaiBukti($request, $skor)) {
            return back()->with('error', __('Hanya penilai pada tahap yang sedang berjalan yang bisa menandai bukti.'));
        }

        if (blank($skor->bukti_file_url)) {
            return back()->with('error', __('Belum ada bukti yang bisa dinilai.'));
        }

        $skor->update($request->validated());

        $this->logger->log(
            'updated',
            "Menandai bukti KPI {$skor->area_fokus} sebagai {$request->validated('bukti_diterima')}",
            self::MODULE,
            $skor->evaluasi,
        );

        return back()->with('success', __('Penilaian bukti tersimpan.'));
    }

    /*
    |--------------------------------------------------------------------------
    | Wewenang
    |--------------------------------------------------------------------------
    */

    private function bolehUnggah(Request $request, KpiSkor $skor): bool
    {
        $evaluasi = $skor->evaluasi;

        if ($evaluasi === null || $evaluasi->status === KpiOption::SELESAI) {
            return false;
        }

        return $this->samaDengan($request->user()->username, $evaluasi->username);
    }

    private function bolehMenilaiBukti(Request $request, KpiSkor $skor): bool
    {
        $user = $request->user();
        $evaluasi = $skor->evaluasi;

        if ($evaluasi === null) {
            return false;
        }

        return match ($evaluasi->status) {
            KpiOption::MENUNGGU_ATASAN => $user->isSuperAdmin()
                || $this->samaDengan($user->username, $evaluasi->atasan_username),
            KpiOption::MENUNGGU_PIMPINAN => $user->bolehNilaiPimpinanKpi(),
            default => false,
        };
    }

    private function bolehLihat(Request $request, KpiSkor $skor): bool
    {
        $user = $request->user();
        $evaluasi = $skor->evaluasi;

        if ($evaluasi === null) {
            return false;
        }

        return $user->isSuperAdmin()
            || $user->bolehNilaiPimpinanKpi()
            || $this->samaDengan($user->username, $evaluasi->username)
            || $this->samaDengan($user->username, $evaluasi->atasan_username)
            || $this->permissions->allows($user, 'kpi-indikator', 'view');
    }

    private function samaDengan(?string $a, ?string $b): bool
    {
        return filled($a) && filled($b) && mb_strtolower($a) === mb_strtolower($b);
    }

    private function hapusBerkas(?string $path): void
    {
        if (filled($path) && Storage::exists($path)) {
            Storage::delete($path);
        }
    }
}