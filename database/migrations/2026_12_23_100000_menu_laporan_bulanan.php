<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Menu "Laporan Bulanan" (semua divisi per periode) untuk Direktur & Manajer. */
return new class extends Migration
{
    public function up(): void
    {
        $menu = DB::table('system_menus')->where('slug', 'laporan-bulanan')->value('id');

        if (! $menu) {
            $menu = DB::table('system_menus')->insertGetId([
                'parent_id' => null,
                'name' => 'Laporan Bulanan',
                'slug' => 'laporan-bulanan',
                'route' => 'laporan-bulanan.index',
                'icon' => 'chartColumn',
                'sort_order' => 3,
                'is_active' => 1,
                'description' => 'Laporan bulanan semua divisi per periode, bisa diunduh PDF.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach (DB::table('system_roles')->whereIn('slug', ['direktur', 'manajer'])->pluck('id') as $roleId) {
            $kunci = ['menu_id' => $menu, 'role_id' => $roleId];
            $hak = ['can_view' => 1, 'can_export' => 1];
            DB::table('system_menu_permissions')->where($kunci)->exists()
                ? DB::table('system_menu_permissions')->where($kunci)->update([...$hak, 'updated_at' => now()])
                : DB::table('system_menu_permissions')->insert([...$kunci, ...$hak, 'created_at' => now(), 'updated_at' => now()]);
        }

        app(\App\Services\PermissionService::class)->forget();
    }

    public function down(): void
    {
        $menu = DB::table('system_menus')->where('slug', 'laporan-bulanan')->value('id');
        if ($menu) {
            DB::table('system_menu_permissions')->where('menu_id', $menu)->delete();
            DB::table('system_menus')->where('id', $menu)->delete();
        }
        app(\App\Services\PermissionService::class)->forget();
    }
};
