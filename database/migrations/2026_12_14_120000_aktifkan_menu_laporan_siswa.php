<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Aktifkan menu Laporan Siswa (Akademik). Japanese Teacher & Akademik sudah
 * boleh lihat & cetak; ditambah hak ubah supaya bisa mengisi catatan laporan.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('system_menus')->where('slug', 'akademik-laporan')
            ->update(['route' => 'akademik.laporan.index', 'is_active' => 1, 'updated_at' => now()]);

        $menu = DB::table('system_menus')->where('slug', 'akademik-laporan')->value('id');
        $role = DB::table('system_roles')->whereIn('slug', ['japanese-teacher', 'akademik'])->pluck('id');

        if ($menu) {
            DB::table('system_menu_permissions')->where('menu_id', $menu)->whereIn('role_id', $role)
                ->update(['can_update' => 1, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('system_menus')->where('slug', 'akademik-laporan')->update(['route' => null]);
    }
};
