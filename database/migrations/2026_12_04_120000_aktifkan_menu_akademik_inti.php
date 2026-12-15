<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Aktifkan Dashboard, Manajemen Kelas, Manajemen Sensei & Manajemen Siswa
 * Akademik (pasang route-nya) dan beri akses ke role Japanese Teacher.
 */
return new class extends Migration
{
    private const ROUTE = [
        'akademik-dashboard' => 'akademik.dashboard',
        'akademik-kelas' => 'akademik.kelas.index',
        'akademik-sensei' => 'akademik.sensei.index',
        'akademik-siswa' => 'akademik.siswa.index',
    ];

    public function up(): void
    {
        foreach (self::ROUTE as $slug => $route) {
            DB::table('system_menus')->where('slug', $slug)->update(['route' => $route, 'is_active' => 1, 'updated_at' => now()]);
        }

        $guru = DB::table('system_roles')->where('slug', 'japanese-teacher')->value('id');

        if (! $guru) {
            return;
        }

        foreach (array_keys(self::ROUTE) as $slug) {
            $menu = DB::table('system_menus')->where('slug', $slug)->value('id');
            $kelola = $slug === 'akademik-dashboard' ? 0 : 1;

            if ($menu) {
                DB::table('system_menu_permissions')->updateOrInsert(
                    ['menu_id' => $menu, 'role_id' => $guru],
                    ['can_view' => 1, 'can_create' => $kelola, 'can_update' => $kelola, 'can_delete' => $kelola,
                        'can_export' => $kelola, 'can_approve' => 0, 'created_at' => now(), 'updated_at' => now()],
                );
            }
        }
    }

    public function down(): void
    {
        foreach (array_keys(self::ROUTE) as $slug) {
            DB::table('system_menus')->where('slug', $slug)->update(['route' => null]);
        }
    }
};
