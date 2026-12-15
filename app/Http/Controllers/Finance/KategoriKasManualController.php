<?php

declare(strict_types=1);

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\KategoriKasManualRequest;
use App\Http\Resources\KategoriKasManualResource;
use App\Models\KategoriKasManual;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kelola Kategori Arus Kas — master data.
 *
 * Kategori yang muncul saat mencatat transaksi kas manual.
 */
class KategoriKasManualController extends Controller
{
    private const MODULE = 'arus-kas-kategori';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->value();

        $data = KategoriKasManual::query()
            ->when($search, function ($query, $term) {
                $like = '%'.$term.'%';

                $query->where(fn ($q) => $q->where('nama', 'like', $like));
            })
            ->orderBy('nama')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (KategoriKasManual $item): array => KategoriKasManualResource::make($item)->resolve());

        return Inertia::render('Finance/KategoriKas/Index', [
            'data' => $data,
            'filters' => ['search' => $search],
        ]);
    }

    public function store(KategoriKasManualRequest $request): RedirectResponse
    {
        $item = KategoriKasManual::create([
            ...$request->validated(),
            'status' => 'Aktif',
        ]);

        $this->logger->log('created', "Menambah {$item->nama}", self::MODULE, $item);

        return back()->with('success', __(':nama berhasil ditambahkan.', ['nama' => $item->nama]));
    }

    public function update(KategoriKasManualRequest $request, KategoriKasManual $kategori_kas_manual): RedirectResponse
    {
        $kategori_kas_manual->update($request->validated());

        $this->logger->log('updated', "Memperbarui {$kategori_kas_manual->nama}", self::MODULE, $kategori_kas_manual);

        return back()->with('success', __(':nama berhasil diperbarui.', ['nama' => $kategori_kas_manual->nama]));
    }

    public function toggleStatus(KategoriKasManual $kategori_kas_manual): RedirectResponse
    {
        $kategori_kas_manual->update([
            'status' => $kategori_kas_manual->status === 'Aktif' ? 'Nonaktif' : 'Aktif',
        ]);

        $this->logger->log('updated', "Kelola Kategori Arus Kas: {$kategori_kas_manual->nama} jadi {$kategori_kas_manual->status}", self::MODULE, $kategori_kas_manual);

        return back()->with('success', __(':nama sekarang :status.', ['nama' => $kategori_kas_manual->nama, 'status' => __($kategori_kas_manual->status)]));
    }

    public function destroy(KategoriKasManual $kategori_kas_manual): RedirectResponse
    {
        $nama = $kategori_kas_manual->nama;

        $kategori_kas_manual->delete();

        $this->logger->log('deleted', "Menghapus {$nama}", self::MODULE, $kategori_kas_manual);

        return back()->with('success', __(':nama berhasil dihapus.', ['nama' => $nama]));
    }
}
