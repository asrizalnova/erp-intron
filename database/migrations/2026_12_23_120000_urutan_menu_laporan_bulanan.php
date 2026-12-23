<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Laporan Bulanan ikut bagian "Lainnya" di sidebar (setelah To Do List), bukan di paling atas. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('system_menus')->where('slug', 'laporan-bulanan')->update(['sort_order' => 115, 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('system_menus')->where('slug', 'laporan-bulanan')->update(['sort_order' => 3, 'updated_at' => now()]);
    }
};
