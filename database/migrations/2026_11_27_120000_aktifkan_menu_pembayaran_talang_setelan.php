<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Aktifkan menu Finance yang sebelumnya belum punya halaman, dan tambahkan
 * kode dokumen SB untuk penomoran Surat Biaya Pelatihan.
 */
return new class extends Migration
{
    private const ROUTE = [
        'finance' => 'finance.pembayaran.index',
        'finance-dana-talang' => 'finance.dana-talang.index',
        'finance-setelan-biaya' => 'finance.setelan-biaya.index',
    ];

    public function up(): void
    {
        foreach (self::ROUTE as $slug => $route) {
            DB::table('system_menus')->where('slug', $slug)->update(['route' => $route]);
        }

        if (! DB::table('penomoran_kode_dokumen')->where('kode', 'SB')->exists()) {
            DB::table('penomoran_kode_dokumen')->insert([
                'kode' => 'SB',
                'nama' => 'Surat Biaya Pelatihan',
                'status' => 'Aktif',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('system_menus')->whereIn('slug', array_keys(self::ROUTE))->update(['route' => null]);
    }
};
