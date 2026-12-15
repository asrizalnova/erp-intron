<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\DivisionRequest;
use App\Http\Resources\DivisionResource;
use App\Models\Division;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DivisionController extends Controller
{
    private const MODULE = 'master-divisions';

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $filters = [
            'search' => $request->string('search')->trim()->value(),
        ];

        $divisions = Division::query()
            ->withCount('users')
            ->search($filters['search'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Division $division): array => DivisionResource::make($division)->resolve());

        return Inertia::render('Master/Divisions/Index', [
            'divisions' => $divisions,
            'filters' => $filters,
        ]);
    }

    public function store(DivisionRequest $request): RedirectResponse
    {
        $division = Division::create($request->validated());

        $this->logger->log('created', "Menambah divisi {$division->name}", self::MODULE, $division);

        return back()->with('success', __('Divisi :name berhasil ditambahkan.', ['name' => $division->name]));
    }

    public function update(DivisionRequest $request, Division $division): RedirectResponse
    {
        $division->update($request->validated());

        $this->logger->log('updated', "Memperbarui divisi {$division->name}", self::MODULE, $division);

        return back()->with('success', __('Divisi :name berhasil diperbarui.', ['name' => $division->name]));
    }

    public function destroy(Division $division): RedirectResponse
    {
        if ($division->users()->exists()) {
            return back()->with('error', __('Divisi masih memiliki pengguna. Pindahkan penggunanya terlebih dahulu.'));
        }

        $name = $division->name;
        $division->delete();

        $this->logger->log('deleted', "Menghapus divisi {$name}", self::MODULE, $division);

        return back()->with('success', __('Divisi :name berhasil dihapus.', ['name' => $name]));
    }
}
