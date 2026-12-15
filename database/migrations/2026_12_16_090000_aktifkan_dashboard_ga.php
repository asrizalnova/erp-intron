<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Menu "Beranda GA" jadi Dashboard GA (hak akses GA & Direktur sudah ada). */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('system_menus')->where('slug', 'ga')->update([
            'name' => 'Dashboard', 'route' => 'ga.dashboard', 'icon' => 'dashboard', 'is_active' => 1,
            'description' => 'Ringkasan stok, pengadaan, kerusakan fasilitas, kondisi aset, dan 5S.', 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('system_menus')->where('slug', 'ga')->update(['name' => 'Beranda GA', 'route' => null, 'icon' => 'briefcase']);
    }
};
