<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menu "Kelola Kode Dokumen" (penomoran-kelola) digabung ke "Penomoran Dokumen"
 * (penomoran). Hak akses CRUD kini dibaca dari menu penomoran.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('system_menus')->where('slug', 'penomoran')->update(['route' => 'penomoran.kode.index']);

        $ids = DB::table('system_menus')->where('slug', 'penomoran-kelola')->pluck('id');
        DB::table('system_menu_permissions')->whereIn('menu_id', $ids)->delete();
        DB::table('system_menus')->whereIn('id', $ids)->delete();
    }

    public function down(): void
    {
        // Sengaja kosong: jalankan MenuIntronSeeder versi lama bila perlu mengembalikan.
    }
};
