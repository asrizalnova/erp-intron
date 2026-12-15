<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\RoleRequest;
use App\Http\Resources\RoleResource;
use App\Models\Role;
use App\Services\ActivityLogger;
use App\Services\PermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    private const MODULE = 'master-roles';

    public function __construct(
        private readonly ActivityLogger $logger,
        private readonly PermissionService $permissions,
    ) {}

    public function index(Request $request): Response
    {
        $filters = [
            'search' => $request->string('search')->trim()->value(),
        ];

        $roles = Role::query()
            ->withCount(['users', 'menuPermissions'])
            ->search($filters['search'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Role $role): array => RoleResource::make($role)->resolve());

        return Inertia::render('Master/Roles/Index', [
            'roles' => $roles,
            'filters' => $filters,
        ]);
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] ??= Str::slug($data['name']);

        $role = Role::create($data);

        $this->logger->log('created', "Menambah role {$role->name}", self::MODULE, $role);

        return redirect()
            ->route('master.roles.permissions.edit', $role)
            ->with('success', __('Role :name dibuat. Silakan atur hak aksesnya.', ['name' => $role->name]));
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        $data = $request->validated();

        if ($role->is_locked) {
            // Role sistem: slug dan status tidak boleh diubah.
            unset($data['slug']);
            $data['is_active'] = true;
        }

        $role->update($data);

        $this->permissions->forget($role->id);

        $this->logger->log('updated', "Memperbarui role {$role->name}", self::MODULE, $role);

        return back()->with('success', __('Role :name berhasil diperbarui.', ['name' => $role->name]));
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->is_locked || $role->is_superadmin) {
            return back()->with('error', __('Role sistem tidak boleh dihapus.'));
        }

        if ($role->users()->exists()) {
            return back()->with('error', __('Role masih dipakai pengguna. Pindahkan penggunanya terlebih dahulu.'));
        }

        $name = $role->name;

        $role->menuPermissions()->delete();
        $role->delete();

        $this->permissions->forget($role->id);

        $this->logger->log('deleted', "Menghapus role {$name}", self::MODULE, $role);

        return back()->with('success', __('Role :name berhasil dihapus.', ['name' => $name]));
    }
}
