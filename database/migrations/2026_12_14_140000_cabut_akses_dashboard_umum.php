<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard umum (statistik sistem) hanya untuk Superadmin. Sisa hak akses
 * bawaan seeder lama dicabut supaya menunya tidak muncul di sidebar role lain;
 * role lain tetap masuk ke dashboard divisinya / menu pertama yang boleh dibuka.
 */
return new class extends Migration
{
    public function up(): void
    {
        $menu = DB::table('system_menus')->where('slug', 'dashboard')->value('id');
        if (! $menu) {
            return;
        }

        DB::table('system_menu_permissions')->where('menu_id', $menu)->delete();
        app(\App\Services\PermissionService::class)->forget();
        Cache::flush();
    }

    public function down(): void
    {
        // Tidak dikembalikan: hak akses bisa diatur lagi lewat menu Hak Akses Role.
    }
};
