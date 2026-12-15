<?php

declare(strict_types=1);

namespace App\Http\Controllers\RFA;

use App\Http\Controllers\Controller;
use App\Http\Requests\RFA\RfaKategoriBiayaRequest;
use App\Http\Resources\RfaKategoriBiayaResource;
use App\Models\RfaKategoriBiaya;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kelola Kategori RFA — master data.
 *
 * Kategori biaya yang bisa dipilih saat mengajukan RFA.
 */
class RfaKategoriBiayaController extends Controller
{
    private const MODULE = 'rfa-kategori';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->value();

        $data = RfaKategoriBiaya::query()
            ->when($search, function ($query, $term) {
                $like = '%'.$term.'%';

                $query->where(fn ($q) => $q->where('nama', 'like', $like));
            })
            ->orderBy('nama')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (RfaKategoriBiaya $item): array => RfaKategoriBiayaResource::make($item)->resolve());

        return Inertia::render('RFA/KategoriBiaya/Index', [
            'data' => $data,
            'filters' => ['search' => $search],
        ]);
    }

    public function store(RfaKategoriBiayaRequest $request): RedirectResponse
    {
        $item = RfaKategoriBiaya::create([
            ...$request->validated(),
            'status' => 'Aktif',
        ]);

        $this->logger->log('created', "Menambah {$item->nama}", self::MODULE, $item);

        return back()->with('success', __(':nama berhasil ditambahkan.', ['nama' => $item->nama]));
    }

    public function update(RfaKategoriBiayaRequest $request, RfaKategoriBiaya $rfa_kategori_biaya): RedirectResponse
    {
        $rfa_kategori_biaya->update($request->validated());

        $this->logger->log('updated', "Memperbarui {$rfa_kategori_biaya->nama}", self::MODULE, $rfa_kategori_biaya);

        return back()->with('success', __(':nama berhasil diperbarui.', ['nama' => $rfa_kategori_biaya->nama]));
    }

    public function toggleStatus(RfaKategoriBiaya $rfa_kategori_biaya): RedirectResponse
    {
        $rfa_kategori_biaya->update([
            'status' => $rfa_kategori_biaya->status === 'Aktif' ? 'Nonaktif' : 'Aktif',
        ]);

        $this->logger->log('updated', "Kelola Kategori RFA: {$rfa_kategori_biaya->nama} jadi {$rfa_kategori_biaya->status}", self::MODULE, $rfa_kategori_biaya);

        return back()->with('success', __(':nama sekarang :status.', ['nama' => $rfa_kategori_biaya->nama, 'status' => __($rfa_kategori_biaya->status)]));
    }

    public function destroy(RfaKategoriBiaya $rfa_kategori_biaya): RedirectResponse
    {
        $nama = $rfa_kategori_biaya->nama;

        $rfa_kategori_biaya->delete();

        $this->logger->log('deleted', "Menghapus {$nama}", self::MODULE, $rfa_kategori_biaya);

        return back()->with('success', __(':nama berhasil dihapus.', ['nama' => $nama]));
    }
}
