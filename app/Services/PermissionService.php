<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\MenuPermission;
use App\Models\Role;
use App\Models\User;
use App\Support\PermissionAction;
use Illuminate\Support\Facades\Cache;

/**
 * Pusat pengecekan hak akses.
 *
 * Bentuk matriks hak akses:
 * [
 *     'master-users' => ['view' => true, 'create' => false, ...],
 *     'master-roles' => ['view' => true, ...],
 * ]
 */
class PermissionService
{
    private const CACHE_TTL = 3600;

    /** @var array<string, array<string, array<string, bool>>> */
    private array $memo = [];

    /**
     * Matriks hak akses milik user yang sedang login.
     *
     * @return array<string, array<string, bool>>
     */
    public function matrixFor(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $user->loadMissing('role');

        return $this->matrixForRole($user->role);
    }

    /**
     * Matriks hak akses sebuah role.
     *
     * @return array<string, array<string, bool>>
     */
    public function matrixForRole(?Role $role): array
    {
        if (! $role) {
            return [];
        }

        $key = 'role:'.$role->id;

        if (isset($this->memo[$key])) {
            return $this->memo[$key];
        }

        if ($role->is_superadmin) {
            return $this->memo[$key] = $this->fullMatrix();
        }

        return $this->memo[$key] = Cache::remember(
            $this->cacheKey($role->id),
            self::CACHE_TTL,
            fn (): array => $this->buildMatrix($role->id),
        );
    }

    /**
     * Apakah user boleh melakukan aksi tertentu pada sebuah menu?
     */
    public function allows(?User $user, string $menuSlug, string $action = PermissionAction::VIEW): bool
    {
        if (! $user || ! $user->is_active) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return (bool) ($this->matrixFor($user)[$menuSlug][$action] ?? false);
    }

    /**
     * Hapus cache hak akses satu role, atau semua role bila $roleId null.
     */
    public function forget(?int $roleId = null): void
    {
        if ($roleId !== null) {
            unset($this->memo['role:'.$roleId]);
            Cache::forget($this->cacheKey($roleId));

            return;
        }

        $this->memo = [];

        Role::withTrashed()->pluck('id')->each(
            fn (int $id) => Cache::forget($this->cacheKey($id)),
        );
    }

    /**
     * Matriks penuh (semua menu, semua aksi) untuk role superadmin.
     *
     * @return array<string, array<string, bool>>
     */
    private function fullMatrix(): array
    {
        $allowed = array_fill_keys(PermissionAction::all(), true);

        return Menu::pluck('slug')
            ->mapWithKeys(fn (string $slug): array => [$slug => $allowed])
            ->all();
    }

    /**
     * @return array<string, array<string, bool>>
     */
    private function buildMatrix(int $roleId): array
    {
        return MenuPermission::query()
            ->where('role_id', $roleId)
            ->join('system_menus', 'system_menus.id', '=', 'system_menu_permissions.menu_id')
            ->select(['system_menus.slug', ...array_map(
                fn (string $column): string => 'system_menu_permissions.'.$column,
                PermissionAction::columns(),
            )])
            ->get()
            ->mapWithKeys(function ($row): array {
                $actions = [];

                foreach (PermissionAction::all() as $action) {
                    $actions[$action] = (bool) $row->{PermissionAction::column($action)};
                }

                return [$row->slug => $actions];
            })
            ->all();
    }

    private function cacheKey(int $roleId): string
    {
        return "permissions.role.{$roleId}";
    }
}
