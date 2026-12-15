<?php

declare(strict_types=1);

namespace App\Http\Controllers\GA;

use App\Http\Controllers\Controller;
use App\Http\Requests\GA\GaAreaRequest;
use App\Http\Resources\GaAreaResource;
use App\Models\GaArea;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Master Area — master data.
 *
 * Area kantor yang dipakai checklist 5S dan pendataan aset.
 */
class GaAreaController extends Controller
{
    private const MODULE = 'ga-masterdata';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->value();

        $data = GaArea::query()
            ->when($search, function ($query, $term) {
                $like = '%'.$term.'%';

                $query->where(fn ($q) => $q->where('nama_area', 'like', $like));
            })
            ->orderBy('nama_area')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (GaArea $item): array => GaAreaResource::make($item)->resolve());

        return Inertia::render('GA/Area/Index', [
            'data' => $data,
            'filters' => ['search' => $search],
        ]);
    }

    public function store(GaAreaRequest $request): RedirectResponse
    {
        $item = GaArea::create([
            ...$request->validated(),
            'status' => 'Aktif',
        ]);

        $this->logger->log('created', "Menambah {$item->nama_area}", self::MODULE, $item);

        return back()->with('success', __(':nama_area berhasil ditambahkan.', ['nama_area' => $item->nama_area]));
    }

    public function update(GaAreaRequest $request, GaArea $ga_area): RedirectResponse
    {
        $ga_area->update($request->validated());

        $this->logger->log('updated', "Memperbarui {$ga_area->nama_area}", self::MODULE, $ga_area);

        return back()->with('success', __(':nama_area berhasil diperbarui.', ['nama_area' => $ga_area->nama_area]));
    }

    public function toggleStatus(GaArea $ga_area): RedirectResponse
    {
        $ga_area->update([
            'status' => $ga_area->status === 'Aktif' ? 'Nonaktif' : 'Aktif',
        ]);

        $this->logger->log('updated', "Master Area: {$ga_area->nama_area} jadi {$ga_area->status}", self::MODULE, $ga_area);

        return back()->with('success', __(':nama_area sekarang :status.', ['nama_area' => $ga_area->nama_area, 'status' => __($ga_area->status)]));
    }

    public function destroy(GaArea $ga_area): RedirectResponse
    {
        $nama = $ga_area->nama_area;

        $ga_area->delete();

        $this->logger->log('deleted', "Menghapus {$nama}", self::MODULE, $ga_area);

        return back()->with('success', __(':nama berhasil dihapus.', ['nama' => $nama]));
    }
}
