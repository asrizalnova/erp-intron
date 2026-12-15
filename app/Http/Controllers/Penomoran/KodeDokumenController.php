<?php

declare(strict_types=1);

namespace App\Http\Controllers\Penomoran;

use App\Http\Controllers\Controller;
use App\Http\Requests\Penomoran\KodeDokumenRequest;
use App\Http\Resources\KodeDokumenResource;
use App\Models\KodeDokumen;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Penomoran Dokumen — master data.
 *
 * Kode yang dipakai menyusun nomor surat, contoh RFA-HR-ASH/11/26/0004.
 */
class KodeDokumenController extends Controller
{
    private const MODULE = 'penomoran';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->value();

        $data = KodeDokumen::query()
            ->when($search, function ($query, $term) {
                $like = '%'.$term.'%';

                $query->where(fn ($q) => $q->where('kode', 'like', $like)->orWhere('nama', 'like', $like));
            })
            ->orderBy('kode')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (KodeDokumen $item): array => KodeDokumenResource::make($item)->resolve());

        return Inertia::render('Penomoran/KodeDokumen/Index', [
            'data' => $data,
            'filters' => ['search' => $search],
        ]);
    }

    public function store(KodeDokumenRequest $request): RedirectResponse
    {
        $item = KodeDokumen::create([
            ...$request->validated(),
            'status' => 'Aktif',
        ]);

        $this->logger->log('created', "Menambah {$item->kode}", self::MODULE, $item);

        return back()->with('success', __(':kode berhasil ditambahkan.', ['kode' => $item->kode]));
    }

    public function update(KodeDokumenRequest $request, KodeDokumen $kode_dokumen): RedirectResponse
    {
        $kode_dokumen->update($request->validated());

        $this->logger->log('updated', "Memperbarui {$kode_dokumen->kode}", self::MODULE, $kode_dokumen);

        return back()->with('success', __(':kode berhasil diperbarui.', ['kode' => $kode_dokumen->kode]));
    }

    public function toggleStatus(KodeDokumen $kode_dokumen): RedirectResponse
    {
        $kode_dokumen->update([
            'status' => $kode_dokumen->status === 'Aktif' ? 'Nonaktif' : 'Aktif',
        ]);

        $this->logger->log('updated', "Kode Dokumen: {$kode_dokumen->kode} jadi {$kode_dokumen->status}", self::MODULE, $kode_dokumen);

        return back()->with('success', __(':kode sekarang :status.', ['kode' => $kode_dokumen->kode, 'status' => __($kode_dokumen->status)]));
    }

    public function destroy(KodeDokumen $kode_dokumen): RedirectResponse
    {
        $nama = $kode_dokumen->kode;

        $kode_dokumen->delete();

        $this->logger->log('deleted', "Menghapus {$nama}", self::MODULE, $kode_dokumen);

        return back()->with('success', __(':nama berhasil dihapus.', ['nama' => $nama]));
    }
}
