<?php

declare(strict_types=1);

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\MarketingBatch;
use App\Services\ActivityLogger;
use App\Support\MarketingOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Kelola daftar batch calon siswa: HANYA Superadmin. Role lain memilih batch
 * dari dropdown di form calon siswa (masih bisa diganti), tapi tidak bisa
 * menambah atau mengubah daftar batchnya.
 */
class BatchController extends Controller
{
    private const MODULE = 'marketing';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function store(Request $request): RedirectResponse
    {
        $this->superadmin($request);

        $data = $request->validate([
            'nomor' => ['required', 'integer', 'min:'.MarketingOption::BATCH_NOMOR_MIN, 'max:'.MarketingOption::BATCH_NOMOR_MAKS],
            'bulan' => ['required', Rule::in(MarketingOption::bulan())],
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
        ], [], ['nomor' => 'nomor batch']);

        $nama = MarketingOption::susunBatch((int) $data['nomor'], $data['bulan'], (int) $data['tahun']);
        if (MarketingBatch::query()->where('nama', $nama)->exists()) {
            return back()->withErrors(['nomor' => __(':nama sudah ada di daftar.', ['nama' => $nama])]);
        }

        $batch = MarketingBatch::create([...$data, 'nama' => $nama, 'status' => 'Aktif']);
        $this->logger->log('created', "Tambah batch {$nama}", self::MODULE, $batch);

        return back()->with('success', __(':nama ditambahkan.', ['nama' => $nama]));
    }

    public function status(Request $request, MarketingBatch $batch): RedirectResponse
    {
        $this->superadmin($request);

        // Batch berjalan yang dinonaktifkan tidak lagi berjalan.
        $aktif = $batch->status !== 'Aktif';
        $batch->update(['status' => $aktif ? 'Aktif' : 'Nonaktif', 'berjalan' => $aktif && $batch->berjalan]);
        $this->logger->log('updated', "Batch {$batch->nama} jadi {$batch->status}", self::MODULE, $batch);

        return back()->with('success', __(':nama sekarang :status.', ['nama' => $batch->nama, 'status' => __($batch->status)]));
    }

    /** Jadikan batch ini batch berjalan: otomatis dipakai setiap calon siswa baru. */
    public function berjalan(Request $request, MarketingBatch $batch): RedirectResponse
    {
        $this->superadmin($request);

        \Illuminate\Support\Facades\DB::transaction(function () use ($batch): void {
            MarketingBatch::query()->where('berjalan', true)->update(['berjalan' => false]);
            $batch->update(['berjalan' => true, 'status' => 'Aktif']);
        });
        $this->logger->log('updated', "Batch berjalan diatur ke {$batch->nama}", self::MODULE, $batch);

        return back()->with('success', __('Calon siswa baru sekarang otomatis masuk :nama.', ['nama' => $batch->nama]));
    }

    public function destroy(Request $request, MarketingBatch $batch): RedirectResponse
    {
        $this->superadmin($request);

        $dipakai = Lead::query()->where('batch', $batch->nama)->count();
        if ($dipakai > 0) {
            return back()->with('error', __(':nama masih dipakai :n calon siswa. Nonaktifkan saja supaya tidak muncul lagi di pilihan.', ['nama' => $batch->nama, 'n' => $dipakai]));
        }

        $nama = $batch->nama;
        $batch->delete();
        $this->logger->log('deleted', "Hapus batch {$nama}", self::MODULE);

        return back()->with('success', __(':nama dihapus.', ['nama' => $nama]));
    }

    private function superadmin(Request $request): void
    {
        abort_unless($request->user()?->isSuperAdmin(), 403, __('Hanya Superadmin yang bisa mengatur batch.'));
    }
}
