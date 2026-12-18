<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menu "Dashboard Eksekutif": pemantauan & grafik semua divisi untuk Direktur
 * dan Manajer. Diletakkan tepat di bawah Dashboard umum.
 */
return new class extends Migration
{
    public function up(): void
    {
        $menu = DB::table('system_menus')->where('slug', 'dashboard-eksekutif')->value('id');

        if (! $menu) {
            $menu = DB::table('system_menus')->insertGetId([
                'parent_id' => null,
                'name' => 'Dashboard Eksekutif',
                'slug' => 'dashboard-eksekutif',
                'route' => 'eksekutif.dashboard',
                'icon' => 'dashboard',
                'sort_order' => 2,
                'is_active' => 1,
                'description' => 'Pemantauan dan grafik semua divisi untuk Direktur & Manajer.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach (DB::table('system_roles')->whereIn('slug', ['direktur', 'manajer'])->pluck('id') as $roleId) {
            $kunci = ['menu_id' => $menu, 'role_id' => $roleId];
            if (DB::table('system_menu_permissions')->where($kunci)->exists()) {
                DB::table('system_menu_permissions')->where($kunci)->update(['can_view' => 1, 'updated_at' => now()]);
            } else {
                DB::table('system_menu_permissions')->insert([...$kunci, 'can_view' => 1, 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        app(\App\Services\PermissionService::class)->forget();
    }

    public function down(): void
    {
        $menu = DB::table('system_menus')->where('slug', 'dashboard-eksekutif')->value('id');
        if ($menu) {
            DB::table('system_menu_permissions')->where('menu_id', $menu)->delete();
            DB::table('system_menus')->where('id', $menu)->delete();
        }
        app(\App\Services\PermissionService::class)->forget();
    }
};
