<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Menu Aset & Penyusutan kini punya halaman. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('system_menus')->where('slug', 'finance-aset')->update(['route' => 'finance.aset.index']);
    }

    public function down(): void
    {
        DB::table('system_menus')->where('slug', 'finance-aset')->update(['route' => null]);
    }
};
