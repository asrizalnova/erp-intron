<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Aktifkan menu Tes Kotoba (Akademik). Hak akses Japanese Teacher sudah ada. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('system_menus')->where('slug', 'akademik-teskotoba')
            ->update(['route' => 'akademik.teskotoba.index', 'is_active' => 1, 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('system_menus')->where('slug', 'akademik-teskotoba')->update(['route' => null]);
    }
};
