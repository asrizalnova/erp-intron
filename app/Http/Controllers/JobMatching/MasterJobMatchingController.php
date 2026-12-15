<?php

declare(strict_types=1);

namespace App\Http\Controllers\JobMatching;

use App\Http\Controllers\Controller;
use App\Http\Requests\JobMatching\MasterJobMatchingRequest;
use App\Http\Resources\MasterJobMatchingResource;
use App\Models\MasterJobMatching;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Master Data Job Matching — master data.
 *
 * Pilihan yang muncul di form kandidat, dikelompokkan per kategori.
 */
class MasterJobMatchingController extends Controller
{
    private const MODULE = 'jobmatching-masterdata';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->value();

        $data = MasterJobMatching::query()
            ->when($search, function ($query, $term) {
                $like = '%'.$term.'%';

                $query->where(fn ($q) => $q->where('kategori', 'like', $like)->orWhere('nilai', 'like', $like));
            })
            ->orderBy('kategori')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (MasterJobMatching $item): array => MasterJobMatchingResource::make($item)->resolve());

        return Inertia::render('JobMatching/MasterData/Index', [
            'data' => $data,
            'filters' => ['search' => $search],
        ]);
    }

    public function store(MasterJobMatchingRequest $request): RedirectResponse
    {
        $item = MasterJobMatching::create([
            ...$request->validated(),
        ]);

        $this->logger->log('created', "Menambah {$item->kategori}", self::MODULE, $item);

        return back()->with('success', __(':kategori berhasil ditambahkan.', ['kategori' => $item->kategori]));
    }

    public function update(MasterJobMatchingRequest $request, MasterJobMatching $master_job_matching): RedirectResponse
    {
        $master_job_matching->update($request->validated());

        $this->logger->log('updated', "Memperbarui {$master_job_matching->kategori}", self::MODULE, $master_job_matching);

        return back()->with('success', __(':kategori berhasil diperbarui.', ['kategori' => $master_job_matching->kategori]));
    }

    public function destroy(MasterJobMatching $master_job_matching): RedirectResponse
    {
        $nama = $master_job_matching->kategori;

        $master_job_matching->delete();

        $this->logger->log('deleted', "Menghapus {$nama}", self::MODULE, $master_job_matching);

        return back()->with('success', __(':nama berhasil dihapus.', ['nama' => $nama]));
    }
}
