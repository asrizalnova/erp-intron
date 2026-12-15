<?php

namespace Database\Seeders;

use App\Models\Division;
use App\Models\Menu;
use App\Models\MenuPermission;
use App\Models\Role;
use App\Support\PermissionAction;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $divisionIds = Division::pluck('id', 'code');

        $roles = [
            [
                'name' => 'Super Admin',
                'slug' => 'super-admin',
                'description' => 'Akses penuh ke seluruh sistem termasuk pengaturan hak akses',
                'division' => null,
                'is_superadmin' => true,
                'is_locked' => true,
                'sort_order' => 1,
                'permissions' => [],
            ],
            [
                'name' => 'Direktur',
                'slug' => 'direktur',
                'description' => 'Pimpinan perusahaan, akses laporan dan pemantauan',
                'division' => null,
                'sort_order' => 2,
                'permissions' => [
                    'master-data' => ['view'],
                    'master-users' => ['view', 'export'],
                    'master-roles' => ['view'],
                    'master-divisions' => ['view'],
                    'master-activity-logs' => ['view', 'export'],
                ],
            ],
            [
                'name' => 'Manajer',
                'slug' => 'manajer',
                'description' => 'Mengelola tim dan operasional antar divisi',
                'division' => null,
                'sort_order' => 3,
                'permissions' => [
                    'master-data' => ['view'],
                    'master-users' => ['view', 'create', 'update', 'export'],
                    'master-divisions' => ['view'],
                    'master-activity-logs' => ['view'],
                ],
            ],
            [
                'name' => 'HRD',
                'slug' => 'hrd',
                'description' => 'Mengelola data karyawan dan sumber daya manusia',
                'division' => 'HRD',
                'sort_order' => 4,
                'permissions' => [
                    'master-data' => ['view'],
                    'master-users' => ['view', 'create', 'update', 'delete', 'export'],
                    'master-divisions' => ['view', 'create', 'update'],
                    'master-activity-logs' => ['view'],
                ],
            ],
            [
                'name' => 'Finance',
                'slug' => 'finance',
                'description' => 'Mengelola keuangan dan pelaporan biaya',
                'division' => 'FIN',
                'sort_order' => 5,
                'permissions' => [
                ],
            ],
            [
                // Role lama dipertahankan untuk kompatibilitas akun lama.
                'name' => 'Marketing',
                'slug' => 'marketing',
                'description' => 'Role lama Marketing untuk kompatibilitas akun yang sudah ada',
                'division' => 'MKT',
                'sort_order' => 6,
                'permissions' => [
                ],
            ],
            [
                'name' => 'Admin',
                'slug' => 'admin',
                'description' => 'Administrasi dokumen dan operasional harian',
                'division' => 'ADM',
                'sort_order' => 7,
                'permissions' => [
                    'master-data' => ['view'],
                    'master-users' => ['view'],
                ],
            ],
            [
                'name' => 'Japanese Teacher',
                'slug' => 'japanese-teacher',
                'description' => 'Pengajar bahasa Jepang dan pendamping kelas',
                'division' => 'AKD',
                'sort_order' => 8,
                'permissions' => [
                ],
            ],
            [
                'name' => 'Content Creator',
                'slug' => 'content-creator',
                'description' => 'Mengelola produksi konten dan materi kreatif Marketing',
                'division' => 'MKT',
                'sort_order' => 9,
                'permissions' => [
                ],
            ],
            [
                'name' => 'Digital Marketing',
                'slug' => 'digital-marketing',
                'description' => 'Mengelola pemasaran digital dan kampanye Marketing',
                'division' => 'MKT',
                'sort_order' => 10,
                'permissions' => [
                ],
            ],
            [
                'name' => 'IT Staff',
                'slug' => 'it',
                'description' => 'Mengelola dukungan teknologi informasi dan sistem',
                'division' => 'MKT',
                'sort_order' => 11,
                'permissions' => [
                ],
            ],
        ];

        $menuIds = Menu::pluck('id', 'slug');

        foreach ($roles as $data) {
            $permissions = $data['permissions'];
            $divisionCode = $data['division'];

            unset($data['permissions'], $data['division']);

            $data['division_id'] = $divisionCode
                ? $divisionIds->get($divisionCode)
                : null;

            if ($divisionCode && ! $data['division_id']) {
                $this->command->warn(
                    "Divisi [{$divisionCode}] tidak ditemukan untuk role [{$data['slug']}]."
                );

                continue;
            }

            $role = Role::updateOrCreate(
                ['slug' => $data['slug']],
                array_merge($data, ['is_active' => true]),
            );

            if ($role->is_superadmin) {
                continue;
            }

            foreach ($permissions as $menuSlug => $actions) {
                if (! $menuIds->has($menuSlug)) {
                    continue;
                }

                $values = PermissionAction::emptyMatrix();

                foreach ($actions as $action) {
                    if (PermissionAction::isValid($action)) {
                        $values[$action] = true;
                    }
                }

                $columns = [];

                foreach ($values as $action => $allowed) {
                    $columns[PermissionAction::column($action)] = $allowed;
                }

                MenuPermission::updateOrCreate(
                    [
                        'role_id' => $role->id,
                        'menu_id' => $menuIds->get($menuSlug),
                    ],
                    $columns,
                );
            }
        }
    }
}
