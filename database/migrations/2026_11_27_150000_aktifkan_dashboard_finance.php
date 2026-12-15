<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Menu Dashboard Finance kini punya halaman. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('system_menus')->where('slug', 'finance-dashboard')->update(['route' => 'finance.dashboard']);
    }

    public function down(): void
    {
        DB::table('system_menus')->where('slug', 'finance-dashboard')->update(['route' => null]);
    }
};
