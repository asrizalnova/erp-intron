<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Aktifkan menu Jurnal Harian (Akademik). Hak akses Japanese Teacher sudah ada. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('system_menus')->where('slug', 'akademik-jurnal')
            ->update(['route' => 'akademik.jurnal.index', 'is_active' => 1, 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('system_menus')->where('slug', 'akademik-jurnal')->update(['route' => null]);
    }
};
