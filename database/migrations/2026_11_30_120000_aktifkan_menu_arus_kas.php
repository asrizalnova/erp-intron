<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menu Arus Kas kini punya halaman. Kategori "Saldo Awal" ditambahkan supaya
 * Finance bisa mencatat saldo kas yang sudah ada sebelum sistem dipakai.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('system_menus')->where('slug', 'finance-arus-kas')->update(['route' => 'finance.arus-kas.index']);

        if (! DB::table('finance_kategori_kas_manual')->where('nama', 'Saldo Awal')->exists()) {
            DB::table('finance_kategori_kas_manual')->insert([
                'nama' => 'Saldo Awal', 'berlaku_untuk' => 'Masuk', 'status' => 'Aktif',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('system_menus')->where('slug', 'finance-arus-kas')->update(['route' => null]);
    }
};
