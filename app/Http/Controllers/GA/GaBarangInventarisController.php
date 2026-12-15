<?php

declare(strict_types=1);

namespace App\Http\Controllers\GA;

use App\Http\Controllers\Controller;
use App\Http\Requests\GA\GaBarangInventarisRequest;
use App\Http\Resources\GaBarangInventarisResource;
use App\Models\GaBarangInventaris;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Master Barang Inventaris — master data.
 *
 * Daftar barang inventaris beserta stok dan batas minimumnya.
 */
class GaBarangInventarisController extends Controller
{
    private const MODULE = 'ga-inventaris';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->value();

        $data = GaBarangInventaris::query()
            ->when($search, function ($query, $term) {
                $like = '%'.$term.'%';

                $query->where(fn ($q) => $q->where('nama_barang', 'like', $like));
            })
            ->orderBy('nama_barang')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (GaBarangInventaris $item): array => GaBarangInventarisResource::make($item)->resolve());

        return Inertia::render('GA/BarangInventaris/Index', [
            'data' => $data,
            'filters' => ['search' => $search],
        ]);
    }

    public function store(GaBarangInventarisRequest $request): RedirectResponse
    {
        $item = GaBarangInventaris::create([
            ...$request->validated(),
            'status' => 'Aktif',
        ]);

        $this->logger->log('created', "Menambah {$item->nama_barang}", self::MODULE, $item);

        return back()->with('success', __(':nama_barang berhasil ditambahkan.', ['nama_barang' => $item->nama_barang]));
    }

    public function update(GaBarangInventarisRequest $request, GaBarangInventaris $ga_barang_inventaris): RedirectResponse
    {
        $ga_barang_inventaris->update($request->validated());

        $this->logger->log('updated', "Memperbarui {$ga_barang_inventaris->nama_barang}", self::MODULE, $ga_barang_inventaris);

        return back()->with('success', __(':nama_barang berhasil diperbarui.', ['nama_barang' => $ga_barang_inventaris->nama_barang]));
    }

    public function toggleStatus(GaBarangInventaris $ga_barang_inventaris): RedirectResponse
    {
        $ga_barang_inventaris->update([
            'status' => $ga_barang_inventaris->status === 'Aktif' ? 'Nonaktif' : 'Aktif',
        ]);

        $this->logger->log('updated', "Master Barang Inventaris: {$ga_barang_inventaris->nama_barang} jadi {$ga_barang_inventaris->status}", self::MODULE, $ga_barang_inventaris);

        return back()->with('success', __(':nama_barang sekarang :status.', ['nama_barang' => $ga_barang_inventaris->nama_barang, 'status' => __($ga_barang_inventaris->status)]));
    }

    public function destroy(GaBarangInventaris $ga_barang_inventaris): RedirectResponse
    {
        $nama = $ga_barang_inventaris->nama_barang;

        $ga_barang_inventaris->delete();

        $this->logger->log('deleted', "Menghapus {$nama}", self::MODULE, $ga_barang_inventaris);

        return back()->with('success', __(':nama berhasil dihapus.', ['nama' => $nama]));
    }
}
