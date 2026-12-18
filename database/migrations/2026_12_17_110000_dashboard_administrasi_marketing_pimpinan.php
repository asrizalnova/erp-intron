<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * - Menu baru "Dashboard" Administrasi (kelengkapan dokumen siswa), untuk
 *   Admin, Direktur, dan Manajer.
 * - Dashboard Marketing dibuka untuk Direktur & Manajer (sebelumnya belum
 *   diberi hak, jadi tidak muncul di sidebar mereka).
 */
return new class extends Migration
{
    public function up(): void
    {
        $grup = DB::table('system_menus')->where('slug', 'administrasi-grup')->value('id');
        $menu = DB::table('system_menus')->where('slug', 'administrasi-dashboard')->value('id');

        if (! $menu && $grup) {
            $menu = DB::table('system_menus')->insertGetId([
                'parent_id' => $grup,
                'name' => 'Dashboard',
                'slug' => 'administrasi-dashboard',
                'route' => 'administrasi.dashboard',
                'icon' => 'dashboard',
                'sort_order' => 0,
                'is_active' => 1,
                'description' => 'Ringkasan kelengkapan dokumen siswa.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $roles = DB::table('system_roles')->pluck('id', 'slug');

        if ($menu) {
            foreach (['admin', 'direktur', 'manajer'] as $slug) {
                isset($roles[$slug]) && $this->lihat($menu, $roles[$slug]);
                isset($roles[$slug]) && $grup && $this->lihat($grup, $roles[$slug]);
            }
        }

        $marketing = DB::table('system_menus')->where('slug', 'marketing-dashboard')->value('id');
        $grupMarketing = DB::table('system_menus')->where('slug', 'marketing-grup')->value('id');

        foreach (['direktur', 'manajer'] as $slug) {
            isset($roles[$slug]) && $marketing && $this->lihat($marketing, $roles[$slug]);
            isset($roles[$slug]) && $grupMarketing && $this->lihat($grupMarketing, $roles[$slug]);
        }

        app(\App\Services\PermissionService::class)->forget();
    }

    public function down(): void
    {
        $menu = DB::table('system_menus')->where('slug', 'administrasi-dashboard')->value('id');
        if ($menu) {
            DB::table('system_menu_permissions')->where('menu_id', $menu)->delete();
            DB::table('system_menus')->where('id', $menu)->delete();
        }
        app(\App\Services\PermissionService::class)->forget();
    }

    /** Beri hak lihat tanpa mencabut hak lain yang sudah ada. */
    private function lihat(int $menuId, int $roleId): void
    {
        $kunci = ['menu_id' => $menuId, 'role_id' => $roleId];
        if (DB::table('system_menu_permissions')->where($kunci)->exists()) {
            DB::table('system_menu_permissions')->where($kunci)->update(['can_view' => 1, 'updated_at' => now()]);
        } else {
            DB::table('system_menu_permissions')->insert([...$kunci, 'can_view' => 1, 'created_at' => now(), 'updated_at' => now()]);
        }
    }
};
