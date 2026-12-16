<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Grup GA dipindah ke atas KPI dan RFA & LPJ, sama seperti grup divisi lain
 * (Marketing 10 ... Finance 60, lalu grup bersama KPI 70, RFA & LPJ 80).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('system_menus')->where('slug', 'ga-grup')->update(['sort_order' => 65, 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('system_menus')->where('slug', 'ga-grup')->update(['sort_order' => 90]);
    }
};
