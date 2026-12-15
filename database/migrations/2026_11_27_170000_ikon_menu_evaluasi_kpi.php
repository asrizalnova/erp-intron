<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Menu Evaluasi KPI (dibuat lewat Menu Aplikasi) belum punya ikon. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('system_menus')->where('slug', 'kpi-evaluasi')->whereNull('icon')->update(['icon' => 'chartLine']);
    }

    public function down(): void
    {
        DB::table('system_menus')->where('slug', 'kpi-evaluasi')->update(['icon' => null]);
    }
};
