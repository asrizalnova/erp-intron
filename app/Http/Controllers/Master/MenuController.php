<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\MenuRequest;
use App\Models\Menu;
use App\Services\ActivityLogger;
use App\Services\MenuService;
use App\Services\PermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class MenuController extends Controller
{
    private const MODULE = 'master-menus';

    public function __construct(
        private readonly MenuService $menus,
        private readonly PermissionService $permissions,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Master/Menus/Index', [
            'menus' => $this->menus->flatList(),

            'parentOptions' => Menu::query()
                ->whereNull('parent_id')
                ->ordered()
                ->get(['id', 'name'])
                ->map(fn (Menu $menu): array => ['id' => $menu->id, 'name' => $menu->name]),

            // Daftar nama route halaman yang tersedia, membantu saat menambah menu modul baru.
            'routeOptions' => collect(Route::getRoutes()->getRoutesByName())
                ->filter(fn ($route, string $name): bool => in_array('GET', $route->methods(), true)
                    && ! str_contains($route->uri(), '{')
                    && ! in_array($name, ['login', 'logout'], true))
                ->keys()
                ->sort()
                ->values(),
        ]);
    }

    public function store(MenuRequest $request): RedirectResponse
    {
        $menu = Menu::create($request->validated());

        $this->permissions->forget();

        $this->logger->log('created', "Menambah menu {$menu->name}", self::MODULE, $menu);

        return back()->with('success', __('Menu :name berhasil ditambahkan. Atur hak aksesnya di halaman Role.', ['name' => $menu->name]));
    }

    public function update(MenuRequest $request, Menu $menu): RedirectResponse
    {
        $menu->update($request->validated());

        $this->permissions->forget();

        $this->logger->log('updated', "Memperbarui menu {$menu->name}", self::MODULE, $menu);

        return back()->with('success', __('Menu :name berhasil diperbarui.', ['name' => $menu->name]));
    }

    public function destroy(Menu $menu): RedirectResponse
    {
        if ($menu->children()->exists()) {
            return back()->with('error', __('Hapus atau pindahkan sub menu terlebih dahulu.'));
        }

        $name = $menu->name;

        $menu->permissions()->delete();
        $menu->delete();

        $this->permissions->forget();

        $this->logger->log('deleted', "Menghapus menu {$name}", self::MODULE, $menu);

        return back()->with('success', __('Menu :name berhasil dihapus.', ['name' => $name]));
    }

    /**
     * Simpan ulang urutan menu. Body: items => [{ id, sort_order }]
     */
    public function reorder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array'],
            'items.*.id' => ['required', 'integer', 'exists:system_menus,id'],
            'items.*.sort_order' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        DB::transaction(function () use ($validated): void {
            foreach ($validated['items'] as $item) {
                Menu::where('id', $item['id'])->update(['sort_order' => $item['sort_order']]);
            }
        });

        $this->logger->log('updated', 'Memperbarui urutan menu', self::MODULE);

        return back()->with('success', __('Urutan menu berhasil disimpan.'));
    }
}
