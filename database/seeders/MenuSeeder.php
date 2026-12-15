<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        /**
         * Struktur menu aplikasi.
         *
         * slug  -> identitas hak akses (dipakai di middleware permission:{slug},{aksi})
         * route -> nama route Laravel, null berarti menu grup
         */
        $menus = [
            [
                'name' => 'Dashboard',
                'slug' => 'dashboard',
                'route' => 'dashboard',
                'icon' => 'dashboard',
                'sort_order' => 1,
            ],
            [
                'name' => 'Master Data',
                'slug' => 'master-data',
                'route' => null,
                'icon' => 'database',
                'sort_order' => 90,
                'children' => [
                    [
                        'name' => 'Pengguna',
                        'slug' => 'master-users',
                        'route' => 'master.users.index',
                        'icon' => 'users',
                        'sort_order' => 1,
                        'description' => 'Kelola akun pengguna beserta role dan divisinya',
                    ],
                    [
                        'name' => 'Role & Hak Akses',
                        'slug' => 'master-roles',
                        'route' => 'master.roles.index',
                        'icon' => 'shield',
                        'sort_order' => 2,
                        'description' => 'Kelola role dan atur hak akses per menu',
                    ],
                    [
                        'name' => 'Divisi',
                        'slug' => 'master-divisions',
                        'route' => 'master.divisions.index',
                        'icon' => 'building',
                        'sort_order' => 3,
                        'description' => 'Kelola divisi / departemen perusahaan',
                    ],
                    [
                        'name' => 'Menu Aplikasi',
                        'slug' => 'master-menus',
                        'route' => 'master.menus.index',
                        'icon' => 'list',
                        'sort_order' => 4,
                        'description' => 'Daftar menu yang bisa diatur hak aksesnya',
                    ],
                    [
                        'name' => 'Log Aktivitas',
                        'slug' => 'master-activity-logs',
                        'route' => 'master.activity-logs.index',
                        'icon' => 'history',
                        'sort_order' => 5,
                        'description' => 'Rekam jejak aktivitas pengguna',
                    ],
                ],
            ],
        ];

        $this->createMenus($menus);
    }

    /**
     * @param  array<int, array<string, mixed>>  $menus
     */
    private function createMenus(array $menus, ?int $parentId = null): void
    {
        foreach ($menus as $menu) {
            $children = $menu['children'] ?? [];
            unset($menu['children']);

            $record = Menu::updateOrCreate(
                ['slug' => $menu['slug']],
                array_merge($menu, [
                    'parent_id' => $parentId,
                    'is_active' => $menu['is_active'] ?? true,
                ]),
            );

            if ($children !== []) {
                $this->createMenus($children, $record->id);
            }
        }
    }
}
