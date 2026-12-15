<?php

declare(strict_types=1);

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Http\Requests\HR\JabatanRequest;
use App\Http\Resources\JabatanResource;
use App\Models\Jabatan;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Master Jabatan — master data.
 *
 * Jabatan karyawan beserta kode yang dipakai pada nomor dokumen.
 */
class JabatanController extends Controller
{
    private const MODULE = 'hr-jabatan';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->value();

        $data = Jabatan::query()
            ->when($search, function ($query, $term) {
                $like = '%'.$term.'%';

                $query->where(fn ($q) => $q->where('nama', 'like', $like)->orWhere('kode_jabatan', 'like', $like));
            })
            ->orderBy('nama')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Jabatan $item): array => JabatanResource::make($item)->resolve());

        return Inertia::render('HR/Jabatan/Index', [
            'data' => $data,
            'filters' => ['search' => $search],
        ]);
    }

    public function store(JabatanRequest $request): RedirectResponse
    {
        $item = Jabatan::create([
            ...$request->validated(),
            'status' => 'Aktif',
        ]);

        $this->logger->log('created', "Menambah {$item->nama}", self::MODULE, $item);

        return back()->with('success', __(':nama berhasil ditambahkan.', ['nama' => $item->nama]));
    }

    public function update(JabatanRequest $request, Jabatan $jabatan): RedirectResponse
    {
        $jabatan->update($request->validated());

        $this->logger->log('updated', "Memperbarui {$jabatan->nama}", self::MODULE, $jabatan);

        return back()->with('success', __(':nama berhasil diperbarui.', ['nama' => $jabatan->nama]));
    }

    public function toggleStatus(Jabatan $jabatan): RedirectResponse
    {
        $jabatan->update([
            'status' => $jabatan->status === 'Aktif' ? 'Nonaktif' : 'Aktif',
        ]);

        $this->logger->log('updated', "Master Jabatan: {$jabatan->nama} jadi {$jabatan->status}", self::MODULE, $jabatan);

        return back()->with('success', __(':nama sekarang :status.', ['nama' => $jabatan->nama, 'status' => __($jabatan->status)]));
    }

    public function destroy(Jabatan $jabatan): RedirectResponse
    {
        $nama = $jabatan->nama;

        $jabatan->delete();

        $this->logger->log('deleted', "Menghapus {$nama}", self::MODULE, $jabatan);

        return back()->with('success', __(':nama berhasil dihapus.', ['nama' => $nama]));
    }
}
