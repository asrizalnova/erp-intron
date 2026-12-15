<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menu Dashboard HR. Hak lihatnya disalin dari role yang sudah boleh melihat
 * Psikotes Calon Siswa atau Data Karyawan.
 */
return new class extends Migration
{
    public function up(): void
    {
        $grup = DB::table('system_menus')->where('slug', 'hr-grup')->value('id');

        if (! $grup || DB::table('system_menus')->where('slug', 'hr-dashboard')->exists()) {
            return;
        }

        $id = DB::table('system_menus')->insertGetId([
            'parent_id' => $grup,
            'name' => 'Dashboard HR',
            'slug' => 'hr-dashboard',
            'route' => 'hr.dashboard',
            'icon' => 'chartPie',
            'sort_order' => 0,
            'is_active' => 1,
            'description' => 'Grafik psikotes calon siswa dan data karyawan, plus kontrak yang hampir habis.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sumber = DB::table('system_menus')->whereIn('slug', ['hr', 'data-karyawan'])->pluck('id');

        DB::table('system_menu_permissions')->whereIn('menu_id', $sumber)->where('can_view', 1)
            ->distinct()->pluck('role_id')
            ->each(fn ($role) => DB::table('system_menu_permissions')->insert([
                'menu_id' => $id, 'role_id' => $role,
                'can_view' => 1, 'can_create' => 0, 'can_update' => 0, 'can_delete' => 0, 'can_export' => 0, 'can_approve' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]));
    }

    public function down(): void
    {
        $ids = DB::table('system_menus')->where('slug', 'hr-dashboard')->pluck('id');
        DB::table('system_menu_permissions')->whereIn('menu_id', $ids)->delete();
        DB::table('system_menus')->whereIn('id', $ids)->delete();
    }
};
