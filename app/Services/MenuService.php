<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\User;
use Illuminate\Support\Collection;

class MenuService
{
    public function __construct(
        private readonly PermissionService $permissions,
        private readonly MenuBadgeService $badges,
    ) {}

    public function navigationFor(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $menus = Menu::query()->active()->ordered()->get()->groupBy('parent_id');
        $matrix = $this->permissions->matrixFor($user);

        $tree = $this->buildTree($menus, null, $user, $matrix);
        $badges = $this->badges->untuk($user, $this->slugs($tree));

        return $this->pasangBadge($tree, $badges);
    }

    /** @return list<string> */
    private function slugs(array $items): array
    {
        $slugs = [];

        foreach ($items as $item) {
            $slugs[] = $item['slug'];
            array_push($slugs, ...$this->slugs($item['children']));
        }

        return $slugs;
    }

    /** Badge grup = jumlah badge anak-anaknya (dipakai saat grup dilipat). */
    private function pasangBadge(array $items, array $badges): array
    {
        foreach ($items as &$item) {
            $item['children'] = $this->pasangBadge($item['children'], $badges);
            $item['badge'] = $item['children'] !== []
                ? array_sum(array_column($item['children'], 'badge'))
                : ($badges[$item['slug']] ?? 0);
        }

        return $items;
    }

    public function flatList(): array
    {
        $menus = Menu::query()->ordered()->get()->groupBy('parent_id');

        return $this->flatten($menus, null, 0);
    }

    private function buildTree(Collection $grouped, ?int $parentId, User $user, array $matrix): array
    {
        $items = [];

        /** @var Menu $menu */
        foreach ($grouped->get($parentId, collect()) as $menu) {
            // Superadmin tidak perlu melihat menu To Do List pribadi.
            if ($user->isSuperAdmin() && $menu->slug === 'todolist') {
                continue;
            }

            $children = $this->buildTree($grouped, $menu->id, $user, $matrix);

            $canView = $user->isSuperAdmin() || ($matrix[$menu->slug]['view'] ?? false);

            if ($menu->isGroup()) {
                if ($children === []) {
                    continue;
                }
            } elseif (! $canView) {
                continue;
            }

            $items[] = [
                'id' => $menu->id,
                'name' => $menu->name,
                'slug' => $menu->slug,
                'icon' => $menu->icon,
                'url' => $menu->url(),
                'children' => $children,
            ];
        }

        return $items;
    }

    private function flatten(Collection $grouped, ?int $parentId, int $depth): array
    {
        $items = [];

        /** @var Menu $menu */
        foreach ($grouped->get($parentId, collect()) as $menu) {
            $items[] = [
                'id' => $menu->id,
                'parent_id' => $menu->parent_id,
                'name' => $menu->name,
                'slug' => $menu->slug,
                'route' => $menu->route,
                'icon' => $menu->icon,
                'sort_order' => $menu->sort_order,
                'is_active' => $menu->is_active,
                'is_group' => $menu->isGroup(),
                'description' => $menu->description,
                'depth' => $depth,
            ];

            $items = array_merge($items, $this->flatten($grouped, $menu->id, $depth + 1));
        }

        return $items;
    }
}
