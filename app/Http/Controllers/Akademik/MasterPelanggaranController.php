<?php

declare(strict_types=1);

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Http\Requests\Akademik\MasterPelanggaranRequest;
use App\Http\Resources\MasterPelanggaranResource;
use App\Models\MasterPelanggaran;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Master Pelanggaran — master data.
 *
 * Daftar jenis pelanggaran siswa beserta poinnya.
 */
class MasterPelanggaranController extends Controller
{
    private const MODULE = 'akademik-pelanggaran';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->value();

        $data = MasterPelanggaran::query()
            ->when($search, function ($query, $term) {
                $like = '%'.$term.'%';

                $query->where(fn ($q) => $q->where('deskripsi', 'like', $like));
            })
            ->orderBy('kode')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (MasterPelanggaran $item): array => MasterPelanggaranResource::make($item)->resolve());

        return Inertia::render('Akademik/MasterPelanggaran/Index', [
            'data' => $data,
            'filters' => ['search' => $search],
        ]);
    }

    public function store(MasterPelanggaranRequest $request): RedirectResponse
    {
        $item = MasterPelanggaran::create([
            ...$request->validated(),
        ]);

        $this->logger->log('created', "Menambah {$item->kode}", self::MODULE, $item);

        return back()->with('success', __(':kode berhasil ditambahkan.', ['kode' => $item->kode]));
    }

    public function update(MasterPelanggaranRequest $request, MasterPelanggaran $master_pelanggaran): RedirectResponse
    {
        $master_pelanggaran->update($request->validated());

        $this->logger->log('updated', "Memperbarui {$master_pelanggaran->kode}", self::MODULE, $master_pelanggaran);

        return back()->with('success', __(':kode berhasil diperbarui.', ['kode' => $master_pelanggaran->kode]));
    }

    public function destroy(MasterPelanggaran $master_pelanggaran): RedirectResponse
    {
        $nama = $master_pelanggaran->kode;

        $master_pelanggaran->delete();

        $this->logger->log('deleted', "Menghapus {$nama}", self::MODULE, $master_pelanggaran);

        return back()->with('success', __(':nama berhasil dihapus.', ['nama' => $nama]));
    }
}
