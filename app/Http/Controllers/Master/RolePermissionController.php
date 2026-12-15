<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\RolePermissionRequest;
use App\Models\MenuPermission;
use App\Models\Role;
use App\Services\ActivityLogger;
use App\Services\MenuService;
use App\Services\PermissionService;
use App\Support\PermissionAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class RolePermissionController extends Controller
{
    private const MODULE = 'master-roles';

    public function __construct(
        private readonly MenuService $menus,
        private readonly PermissionService $permissions,
        private readonly ActivityLogger $logger,
    ) {}

    /**
     * Halaman matriks hak akses: baris = menu, kolom = aksi.
     */
    public function edit(Role $role): Response
    {
        $current = MenuPermission::query()
            ->where('role_id', $role->id)
            ->get()
            ->mapWithKeys(fn (MenuPermission $permission): array => [
                $permission->menu_id => $permission->toMatrix(),
            ])
            ->all();

        return Inertia::render('Master/Roles/Permissions', [
            'role' => [
                'id' => $role->id,
                'name' => $role->name,
                'slug' => $role->slug,
                'description' => $role->description,
                'is_superadmin' => $role->is_superadmin,
                'is_locked' => $role->is_locked,
                'users_count' => $role->users()->count(),
            ],
            'menus' => $this->menus->flatList(),
            'actions' => PermissionAction::labels(),
            'permissions' => $current,
        ]);
    }

    public function update(RolePermissionRequest $request, Role $role): RedirectResponse
    {
        if ($role->is_superadmin) {
            return back()->with('error', __('Role superadmin selalu memiliki akses penuh dan tidak perlu diatur.'));
        }

        $matrix = $request->matrix();

        DB::transaction(function () use ($role, $matrix): void {
            foreach ($matrix as $menuId => $actions) {
                $columns = [];

                foreach ($actions as $action => $allowed) {
                    $columns[PermissionAction::column($action)] = $allowed;
                }

                // Baris tanpa satu pun hak akses lebih baik dihapus agar tabel bersih.
                if (! in_array(true, $actions, true)) {
                    MenuPermission::where('role_id', $role->id)->where('menu_id', $menuId)->delete();

                    continue;
                }

                MenuPermission::updateOrCreate(
                    ['role_id' => $role->id, 'menu_id' => $menuId],
                    $columns,
                );
            }

            // Menu yang tidak dikirim sama sekali dianggap tanpa hak akses.
            MenuPermission::where('role_id', $role->id)
                ->whereNotIn('menu_id', array_keys($matrix))
                ->delete();
        });

        $this->permissions->forget($role->id);

        $this->logger->log(
            'updated',
            "Memperbarui hak akses role {$role->name}",
            self::MODULE,
            $role,
            ['menus' => count($matrix)],
        );

        return back()->with('success', __('Hak akses role :name berhasil disimpan.', ['name' => $role->name]));
    }
}
